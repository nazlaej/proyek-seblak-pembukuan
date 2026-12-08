<?php

namespace App\Console\Commands;

use App\Exceptions\ConsumerDeadlineExceeded;
use App\Messaging\RabbitMQ;
use App\Pembukuan\CatatPenjualan;
use App\Pembukuan\PesanTidakValid;
use App\Support\ConsumerDeadline;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class KonsumsiPenjualan extends Command
{
    private bool $drainRequested = false;

    private ?int $drainSignal = null;

    private ?ConsumerDeadline $handlerDeadline = null;

    private ?ConsumerDeadline $databaseDeadline = null;

    protected $signature = 'pembukuan:konsumsi';

    protected $description = 'Mengonsumsi event penjualan dari RabbitMQ dan mencatatnya ke jurnal';

    public function handle(CatatPenjualan $catat): int
    {
        $this->validateDeadlineConfiguration();
        $this->registerDrainSignals();

        $koneksi = RabbitMQ::koneksi();
        $channel = $koneksi->channel();
        RabbitMQ::siapkanTopologi($channel);

        // Ambil satu pesan dulu, ack, baru ambil berikutnya.
        $channel->basic_qos(0, 1, false);

        $this->info('Menunggu pesan di queue pembukuan.orders. Tekan Ctrl+C untuk berhenti.');

        $consumerTag = $channel->basic_consume('pembukuan.orders', '', false, false, false, false, $this->consumerCallback($catat));

        try {
            // Loop dengan timeout agar sinyal SIGTERM/SIGINT dapat diamati saat idle.
            while ($channel->is_consuming() && ! $this->drainRequested) {
                try {
                    $channel->wait(null, false, 1);
                } catch (AMQPTimeoutException) {
                    // Tidak ada pesan dalam 1 detik; kembali memeriksa sinyal.
                }
            }

            if ($this->drainRequested && $channel->is_consuming()) {
                try {
                    $channel->basic_cancel($consumerTag, false, true);
                    $channel->wait(['60,31'], false, $this->requiredDeadlineSeconds('cancel_deadline_seconds'));
                } catch (Throwable $exception) {
                    $this->warn('Cancel RabbitMQ tidak terkonfirmasi: '.$exception->getMessage());
                }
            }
        } finally {
            try {
                $channel->close();
            } catch (Throwable $exception) {
                $this->warn('Channel RabbitMQ gagal ditutup: '.$exception->getMessage());
            }

            try {
                if ($koneksi->isConnected()) {
                    $koneksi->close();
                }
            } catch (Throwable $exception) {
                $this->warn('Koneksi RabbitMQ gagal ditutup: '.$exception->getMessage());
            }
        }

        if ($this->drainRequested) {
            $this->info('Consumer berhenti dengan rapi'.($this->drainSignal !== null ? ' (sinyal '.$this->drainSignal.')' : '').'.');
        }

        return self::SUCCESS;
    }

    private function registerDrainSignals(): void
    {
        if (! function_exists('pcntl_signal') || ! function_exists('pcntl_async_signals')) {
            $this->warn('pcntl tidak tersedia; SIGTERM/SIGINT tidak dapat ditangani secara graceful.');

            return;
        }

        pcntl_async_signals(true);

        $handler = function (int $signal): void {
            $this->drainRequested = true;
            $this->drainSignal = $signal;
            $this->line('Sinyal '.$signal.' diterima; berhenti setelah pesan saat ini selesai.');
        };

        pcntl_signal(SIGTERM, $handler);
        pcntl_signal(SIGINT, $handler);
    }

    public function consumerCallback(CatatPenjualan $catat): Closure
    {
        return function (AMQPMessage $pesan) use ($catat): void {
            if ($this->drainRequested) {
                // Jangan mulai pekerjaan baru saat drain; kembalikan pesan ke queue tanpa ACK.
                $pesan->nack(true);

                return;
            }

            $event = null;
            $this->handlerDeadline = ConsumerDeadline::afterSeconds($this->requiredDeadlineSeconds('handler_deadline_seconds'));
            $this->databaseDeadline = ConsumerDeadline::afterSeconds($this->requiredDeadlineSeconds('database_deadline_seconds'));

            try {
                $event = json_decode($pesan->getBody(), true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($event)) {
                    throw new PesanTidakValid('Payload pesan bukan objek JSON.');
                }
                $messageId = $pesan->has('message_id') ? $pesan->get('message_id') : '';
                if (! is_string($messageId)) {
                    throw new PesanTidakValid('ID pesan tidak valid.');
                }

                $eventName = $event['event'] ?? 'order.created';
                $this->prepareDatabaseOperation();
                $baru = DB::transaction(function () use ($catat, $event, $messageId): bool {
                    $result = $catat($event, $messageId);
                    $this->assertDatabaseDeadline();

                    return $result;
                }, attempts: 1);
                $this->assertHandlerDeadline();
                $result = $baru
                    ? 'processed'
                    : ($eventName === 'order.created' && ($event['data']['status_pembayaran'] ?? null) !== 'lunas'
                        ? 'ignored_unpaid'
                        : 'duplicate_or_updated');
                $this->line(json_encode([
                    'event_id' => $event['event_id'] ?? null,
                    'order_id' => $event['data']['id'] ?? null,
                    'event' => $eventName,
                    'result' => $result,
                ], JSON_THROW_ON_ERROR));
                $pesan->ack();
            } catch (PesanTidakValid|JsonException $exception) {
                $this->line(json_encode([
                    ...$this->eventLogContext($event, $exception),
                    'result' => 'rejected',
                ], JSON_THROW_ON_ERROR));
                $pesan->nack(false);
            } catch (Throwable $exception) {
                $this->line(json_encode([
                    ...$this->eventLogContext($event, $exception),
                    'result' => 'failed',
                ], JSON_THROW_ON_ERROR));
                $pesan->nack(! $pesan->isRedelivered());
            } finally {
                $this->handlerDeadline = null;
                $this->databaseDeadline = null;
            }
        };
    }

    private function prepareDatabaseOperation(): void
    {
        $this->assertDatabaseDeadline();

        if ($this->databaseDeadline === null || DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $remainingSeconds = $this->databaseDeadline->remainingSeconds();
        $remainingMilliseconds = max(1, (int) floor($remainingSeconds * 1000));
        // Lock wait dibatasi agar query yang menunggu row lock tidak memblokir shutdown.
        $lockWaitSeconds = max(1, (int) floor(min($remainingSeconds, 20)));
        DB::statement('SET SESSION innodb_lock_wait_timeout = '.$lockWaitSeconds);
        // Metadata lock (mis. tertahan DDL/LOCK TABLES) juga dibatasi.
        DB::statement('SET SESSION lock_wait_timeout = '.$lockWaitSeconds);
        // max_execution_time MySQL hanya berlaku untuk SELECT (read-only), bukan DML.
        DB::statement('SET SESSION max_execution_time = '.$remainingMilliseconds);
        $this->assertDatabaseDeadline();
    }

    private function assertHandlerDeadline(): void
    {
        $this->handlerDeadline?->throwIfExpired();
    }

    private function assertDatabaseDeadline(): void
    {
        $this->databaseDeadline?->throwIfExpired();
    }

    private function requiredDeadlineSeconds(string $key): float
    {
        $value = config('graceful_drain.'.$key);

        if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value <= 0) {
            throw new \RuntimeException('Konfigurasi graceful_drain.'.$key.' harus diisi dengan angka positif.');
        }

        return (float) $value;
    }

    private function validateDeadlineConfiguration(): void
    {
        foreach ([
            'handler_deadline_seconds',
            'database_deadline_seconds',
            'publisher_confirm_deadline_seconds',
            'cancel_deadline_seconds',
            'channel_rpc_timeout_seconds',
            'connection_close_timeout_seconds',
        ] as $key) {
            $this->requiredDeadlineSeconds($key);
        }

        if ($this->requiredDeadlineSeconds('database_deadline_seconds') > $this->requiredDeadlineSeconds('handler_deadline_seconds')) {
            throw new \RuntimeException('Database deadline tidak boleh melebihi handler deadline.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $event
     * @return array{event_id: ?string, order_id: ?int, event_type: ?string, exception_class: string, reason: string}
     */
    private function eventLogContext(?array $event, Throwable $exception): array
    {
        $eventId = $event['event_id'] ?? null;
        $data = is_array($event['data'] ?? null) ? $event['data'] : [];
        $orderId = $data['id'] ?? null;
        if (is_string($orderId)) {
            $orderId = filter_var($orderId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        }
        $eventType = $event['event'] ?? null;

        return [
            'event_id' => is_string($eventId) && preg_match('/\A[A-Za-z0-9._:-]{1,255}\z/', $eventId) === 1 ? $eventId : null,
            'order_id' => is_int($orderId) && $orderId > 0 ? $orderId : null,
            'event_type' => is_string($eventType) && preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $eventType) === 1 ? $eventType : null,
            'exception_class' => $exception::class,
            'reason' => $this->safeDiagnosticReason($exception),
        ];
    }

    private function safeDiagnosticReason(Throwable $exception): string
    {
        if (! $exception instanceof PesanTidakValid) {
            return $exception instanceof JsonException
                ? 'Payload JSON tidak valid.'
                : 'Kesalahan internal saat memproses event.';
        }

        $reason = preg_replace('/[\x00-\x1F\x7F]/', ' ', $exception->getMessage());

        return substr($reason ?? 'Validasi event gagal.', 0, 240);
    }
}
