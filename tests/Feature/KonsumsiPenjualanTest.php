<?php

namespace Tests\Feature;

use App\Console\Commands\KonsumsiPenjualan;
use App\Models\JurnalPenjualan;
use App\Pembukuan\CatatPenjualan;
use App\Pembukuan\PesanTidakValid;
use Illuminate\Console\OutputStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class KonsumsiPenjualanTest extends TestCase
{
    use RefreshDatabase;

    public function test_consumer_acknowledges_valid_payload_after_idempotent_journal_write(): void
    {
        $command = new KonsumsiPenjualan;
        $buffer = new BufferedOutput;
        $command->setOutput(new OutputStyle(new ArrayInput([]), $buffer));
        $channel = Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_ack')->once()->with(1, false);
        $channel->shouldReceive('basic_ack')->once()->with(2, false);
        $payload = json_encode(['event_id' => 'evt-1', 'event' => 'order.created', 'occurred_at' => '2026-11-01T10:00:00+07:00', 'data' => ['id' => 44, 'nama_pelanggan' => 'Nama privat', 'catatan_pesanan' => 'Catatan privat', 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga' => 30000, 'total_harga' => 30000, 'status' => 'menunggu', 'status_pembayaran' => 'lunas']], JSON_THROW_ON_ERROR);
        $callback = $command->consumerCallback(app(CatatPenjualan::class));

        foreach ([1, 2] as $tag) {
            $message = new AMQPMessage($payload, ['message_id' => 'evt-1']);
            $callback($message->setChannel($channel)->setDeliveryInfo($tag, false, 'seblak.events', 'order.created'));
        }

        $this->assertDatabaseCount('jurnal_penjualan', 1);
        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 44, 'message_id' => 'evt-1', 'total' => 30000]);
        $output = $buffer->fetch();
        $this->assertStringNotContainsString('Seblak', $output);
        $this->assertStringNotContainsString('Nama privat', $output);
        $this->assertStringNotContainsString('Catatan privat', $output);
        $this->assertStringContainsString('evt-1', $output);
    }

    public function test_consumer_acknowledges_pending_qris_without_creating_journal(): void
    {
        $command = new KonsumsiPenjualan;
        $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $channel = Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_ack')->once()->with(8, false);
        $payload = json_encode([
            'event_id' => 'evt-qris-pending',
            'event' => 'order.created',
            'occurred_at' => '2026-11-01T10:00:00+07:00',
            'data' => [
                'id' => 48,
                'nama_menu' => 'Seblak',
                'jumlah' => 1,
                'harga' => 12000,
                'total_harga' => 12000,
                'status' => 'menunggu',
                'metode_pembayaran' => 'QRIS',
                'status_pembayaran' => 'menunggu_pembayaran',
            ],
        ], JSON_THROW_ON_ERROR);
        $message = new AMQPMessage($payload, ['message_id' => 'evt-qris-pending']);

        ($command->consumerCallback(app(CatatPenjualan::class)))($message->setChannel($channel)->setDeliveryInfo(8, false, 'seblak.events', 'order.created'));

        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_consumer_rejects_invalid_json_without_requeueing_it(): void
    {
        $command = new KonsumsiPenjualan;
        $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $message = Mockery::mock(AMQPMessage::class);
        $message->shouldReceive('getBody')->once()->andReturn('{invalid');
        $message->shouldReceive('nack')->once()->with(false);

        ($command->consumerCallback(app(CatatPenjualan::class)))($message);

        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_consumer_rejects_payload_missing_required_order_fields_to_dead_letter(): void
    {
        $command = new KonsumsiPenjualan;
        $command->setOutput(new OutputStyle(new ArrayInput([]), new BufferedOutput));
        $message = Mockery::mock(AMQPMessage::class);
        $message->shouldReceive('getBody')->once()->andReturn(json_encode(['event' => 'order.created', 'data' => ['id' => 46]], JSON_THROW_ON_ERROR));
        $message->shouldReceive('has')->once()->with('message_id')->andReturn(false);
        $message->shouldReceive('nack')->once()->with(false);

        ($command->consumerCallback(app(CatatPenjualan::class)))($message);

        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_consumer_logs_safe_rejection_context_without_logging_order_details(): void
    {
        $command = new KonsumsiPenjualan;
        $buffer = new BufferedOutput;
        $command->setOutput(new OutputStyle(new ArrayInput([]), $buffer));
        $channel = Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_nack')->once()->with(12, false, false);
        $payload = json_encode([
            'event_id' => 'event-rejected-73',
            'event' => 'order.status_changed',
            'order_created_event_id' => 'created-73',
            'occurred_at' => '2026-12-03T08:01:23.516663Z',
            'status' => 'status-tidak-valid',
            'data' => [
                'id' => 73,
                'nama_menu' => 'MENU-RAHASIA',
                'nama_pelanggan' => 'PELANGGAN-RAHASIA',
                'catatan_pesanan' => 'CATATAN-RAHASIA',
                'jumlah' => 1,
                'harga' => 25000,
                'status' => 'status-tidak-valid',
                'status_pembayaran' => null,
            ],
        ], JSON_THROW_ON_ERROR);
        $message = new AMQPMessage($payload, ['message_id' => 'event-rejected-73']);

        ($command->consumerCallback(app(CatatPenjualan::class)))($message->setChannel($channel)->setDeliveryInfo(12, false, 'seblak.events', 'order.status_changed'));

        $output = $buffer->fetch();
        $diagnostic = json_decode(trim($output), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([
            'event_id' => 'event-rejected-73',
            'order_id' => 73,
            'event_type' => 'order.status_changed',
            'exception_class' => PesanTidakValid::class,
            'reason' => 'Status pesanan pada event tidak valid.',
            'result' => 'rejected',
        ], $diagnostic);
        $this->assertStringNotContainsString('MENU-RAHASIA', $output);
        $this->assertStringNotContainsString('PELANGGAN-RAHASIA', $output);
        $this->assertStringNotContainsString('CATATAN-RAHASIA', $output);
        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_consumer_does_not_create_a_second_journal_row_for_a_duplicate_order(): void
    {
        $catat = app(CatatPenjualan::class);
        $event = ['event_id' => 'event-45', 'event' => 'order.created', 'occurred_at' => now()->toISOString(), 'data' => ['id' => 45, 'nama_menu' => 'Ceker', 'jumlah' => 1, 'harga' => 12000, 'total_harga' => 12000, 'status_pembayaran' => 'lunas', 'status' => 'menunggu']];
        $this->assertTrue($catat($event, 'first-delivery'));
        $this->assertFalse($catat($event, 'redelivery'));
        $this->assertSame(1, JurnalPenjualan::query()->where('order_id', 45)->count());
    }
}
