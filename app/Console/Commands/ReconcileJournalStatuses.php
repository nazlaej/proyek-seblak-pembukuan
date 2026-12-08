<?php

namespace App\Console\Commands;

use App\Pembukuan\PesanTidakValid;
use App\Pembukuan\ReconcileJournalStatuses as Reconciler;
use Illuminate\Console\Command;
use JsonException;

class ReconcileJournalStatuses extends Command
{
    protected $signature = 'pembukuan:rekonsiliasi-status {file : Snapshot JSON yang diekspor dari Layanan Pesanan} {--apply : Terapkan perubahan; tanpa opsi ini hanya dry-run}';

    protected $description = 'Menyelaraskan status jurnal yang sudah ada dengan snapshot Layanan Pesanan';

    public function handle(Reconciler $reconciler): int
    {
        $file = $this->argument('file');
        if (! is_file($file) || ! is_readable($file)) {
            $this->error('File snapshot tidak ditemukan atau tidak dapat dibaca.');

            return self::FAILURE;
        }

        try {
            $snapshot = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->error('Snapshot bukan JSON valid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! is_array($snapshot) || ($snapshot['schema_version'] ?? null) !== 1 || ! is_array($snapshot['orders'] ?? null)) {
            $this->error('Format snapshot tidak didukung.');

            return self::FAILURE;
        }

        try {
            $apply = (bool) $this->option('apply');
            $result = $reconciler->reconcile($snapshot['orders'], $apply);
        } catch (PesanTidakValid $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Hasil', 'Jumlah'], collect($result)->map(fn (int $count, string $key) => [$key, $count])->values()->all());
        $this->info($apply ? 'Rekonsiliasi diterapkan.' : 'Dry-run selesai; database tidak diubah. Tambahkan --apply setelah meninjau hasil.');

        return self::SUCCESS;
    }
}
