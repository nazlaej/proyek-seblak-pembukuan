<?php

namespace App\Pembukuan;

use App\Models\JurnalPenjualan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class CatatPenjualan
{
    private const FIELD_WAJIB = ['id', 'nama_menu', 'jumlah', 'harga'];

    /**
     * Apply an order-created or order-status event to one journal row.
     *
     * @return bool Whether this call created the journal row
     */
    public function __invoke(array $event, string $messageId): bool
    {
        if (! is_string($event['event_id'] ?? null) || trim($event['event_id']) === '' || strlen($event['event_id']) > 255) {
            throw new PesanTidakValid('ID event tidak valid.');
        }

        $data = $event['data'] ?? null;
        if (! is_array($data)) {
            throw new PesanTidakValid('Pesan tidak memiliki data pesanan.');
        }

        foreach (self::FIELD_WAJIB as $field) {
            if (! array_key_exists($field, $data)) {
                throw new PesanTidakValid("Field {$field} tidak ada.");
            }
        }

        $eventName = $event['event'] ?? 'order.created';
        if (! in_array($eventName, ['order.created', 'order.status_changed'], true)) {
            throw new PesanTidakValid('Jenis event pesanan tidak didukung.');
        }

        if (! $this->isPositiveInteger($data['id'])
            || ! is_string($data['nama_menu'])
            || trim($data['nama_menu']) === ''
            || ! $this->isPositiveInteger($data['jumlah'])
            || ! $this->isNonNegativeNumber($data['harga'])
            || (array_key_exists('total_harga', $data) && ! $this->isNonNegativeNumber($data['total_harga']))
            || (array_key_exists('metode_pembayaran', $data) && $data['metode_pembayaran'] !== null && ! is_string($data['metode_pembayaran']))
            || (array_key_exists('sumber_pesanan', $data) && $data['sumber_pesanan'] !== null && ! is_string($data['sumber_pesanan']))
            || (array_key_exists('daily_number', $data) && $data['daily_number'] !== null && ! $this->isPositiveInteger($data['daily_number']))
            || (array_key_exists('nama_pelanggan', $data) && $data['nama_pelanggan'] !== null && ! is_string($data['nama_pelanggan']))) {
            throw new PesanTidakValid('Struktur atau nilai pesanan tidak valid.');
        }

        if ($eventName === 'order.status_changed'
            && (! is_string($event['order_created_event_id'] ?? null)
                || trim($event['order_created_event_id']) === ''
                || strlen($event['order_created_event_id']) > 255)) {
            throw new PesanTidakValid('ID event pembuatan pesanan tidak valid.');
        }

        $orderId = (int) $data['id'];
        $createdEventId = $event['order_created_event_id'] ?? null;
        $eventId = $event['event_id'] ?? null;
        if (strlen($messageId) > 255) {
            throw new PesanTidakValid('ID pesan terlalu panjang.');
        }
        $journalMessageId = $messageId !== ''
            ? $messageId
            : (is_string($eventId) && $eventId !== '' ? $eventId : 'order-'.$orderId);
        $createdMessageId = is_string($createdEventId) && $createdEventId !== ''
            ? $createdEventId
            : $journalMessageId;

        $jumlah = (int) $data['jumlah'];
        $total = (int) round((float) ($data['total_harga'] ?? $data['harga']));
        $occurredAtValue = $event['occurred_at'] ?? null;
        if (! is_string($occurredAtValue) || trim($occurredAtValue) === '') {
            throw new PesanTidakValid('Waktu event tidak valid.');
        }
        try {
            $occurredAt = Carbon::parse($occurredAtValue)->utc();
        } catch (\Throwable) {
            throw new PesanTidakValid('Waktu event tidak valid.');
        }
        $sumberPesanan = array_key_exists('sumber_pesanan', $data) && is_string($data['sumber_pesanan'])
            ? (trim($data['sumber_pesanan']) ?: null)
            : null;
        $metodePembayaran = array_key_exists('metode_pembayaran', $data) && is_string($data['metode_pembayaran'])
            ? (trim($data['metode_pembayaran']) ?: null)
            : null;
        $namaPelanggan = array_key_exists('nama_pelanggan', $data) && is_string($data['nama_pelanggan'])
            ? (trim($data['nama_pelanggan']) ?: null)
            : null;
        $dailyNumber = array_key_exists('daily_number', $data) && $data['daily_number'] !== null
            ? (int) $data['daily_number']
            : null;
        if (array_key_exists('status_pembayaran', $data)
            && $data['status_pembayaran'] !== null
            && ! in_array($data['status_pembayaran'], ['menunggu_pembayaran', 'menunggu_konfirmasi_admin', 'lunas', 'ditolak', 'gagal', 'dikembalikan'], true)) {
            throw new PesanTidakValid('Status pembayaran pada event tidak valid.');
        }
        $status = $eventName === 'order.status_changed'
            ? ($event['status'] ?? null)
            : ($data['status'] ?? null);
        if ($eventName === 'order.status_changed' && ($data['status'] ?? null) !== $status) {
            throw new PesanTidakValid('Status event tidak konsisten dengan data pesanan.');
        }
        if (! in_array($status, ['menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'], true)) {
            throw new PesanTidakValid('Status pesanan pada event tidak valid.');
        }

        $alasanPembatalan = $event['alasan_pembatalan'] ?? $data['alasan_pembatalan'] ?? null;
        if ($eventName === 'order.status_changed' && $status === 'dibatalkan'
            && (! is_string($alasanPembatalan) || trim($alasanPembatalan) === '')) {
            throw new PesanTidakValid('Event pembatalan tidak memiliki alasan pembatalan.');
        }
        if ($status !== 'dibatalkan') {
            $alasanPembatalan = null;
        }

        if ($eventName === 'order.created' && ($data['status_pembayaran'] ?? null) !== 'lunas') {
            return false;
        }

        $journal = $this->findJournal($orderId, $createdMessageId);
        $created = false;

        if (! $journal) {
            $journalAttributes = [
                'message_id' => $eventName === 'order.status_changed' ? $createdMessageId : $journalMessageId,
                'order_id' => $orderId,
                'nama_menu' => $data['nama_menu'],
                'jumlah' => $jumlah,
                'total' => $total,
                'terjadi_pada' => $occurredAt,
                'status' => $status,
                'alasan_pembatalan' => $alasanPembatalan,
                'sumber_pesanan' => $sumberPesanan,
                'status_updated_at' => $occurredAt,
            ];
            if (Schema::hasColumn('jurnal_penjualan', 'status_pembayaran')) {
                $journalAttributes['status_pembayaran'] = $data['status_pembayaran'] ?? null;
            }
            if (Schema::hasColumn('jurnal_penjualan', 'metode_pembayaran')) {
                $journalAttributes['metode_pembayaran'] = $metodePembayaran;
            }
            if (Schema::hasColumn('jurnal_penjualan', 'nama_pelanggan')) {
                $journalAttributes['nama_pelanggan'] = $namaPelanggan;
            }
            if (Schema::hasColumn('jurnal_penjualan', 'daily_number')) {
                $journalAttributes['daily_number'] = $dailyNumber;
            }
            $journal = JurnalPenjualan::query()->create($journalAttributes);
            $created = true;
        } else {
            if ($journal->order_id === null) {
                $journal->order_id = $orderId;
            }

            $isCurrentEvent = $journal->status_updated_at === null
                || $occurredAt->greaterThanOrEqualTo($journal->status_updated_at);
            if (! $isCurrentEvent) {
                return false;
            }

            if ($eventName === 'order.status_changed') {
                $journal->status = $status;
                $journal->alasan_pembatalan = $alasanPembatalan;
                $journal->status_updated_at = $occurredAt;
            }

            if (Schema::hasColumn('jurnal_penjualan', 'status_pembayaran')
                && array_key_exists('status_pembayaran', $data)
                && ($data['status_pembayaran'] !== null || $journal->status_pembayaran === null)) {
                $journal->status_pembayaran = $data['status_pembayaran'];
            }

            if (Schema::hasColumn('jurnal_penjualan', 'metode_pembayaran') && array_key_exists('metode_pembayaran', $data)) {
                $journal->metode_pembayaran = $metodePembayaran;
            }
            if (array_key_exists('sumber_pesanan', $data)) {
                $journal->sumber_pesanan = $sumberPesanan;
            }
            if (Schema::hasColumn('jurnal_penjualan', 'nama_pelanggan')
                && $namaPelanggan !== null
                && ($journal->nama_pelanggan === null || $journal->nama_pelanggan === '')) {
                $journal->nama_pelanggan = $namaPelanggan;
            }
            if (Schema::hasColumn('jurnal_penjualan', 'daily_number') && $dailyNumber !== null) {
                $journal->daily_number = $dailyNumber;
            }
            $journal->save();
        }

        return $created;
    }

    private function isPositiveInteger(mixed $value): bool
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value))) && (int) $value > 0;
    }

    private function isNonNegativeNumber(mixed $value): bool
    {
        return (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)))
            && is_finite((float) $value)
            && (float) $value >= 0;
    }

    private function findJournal(int $orderId, string $messageId): ?JurnalPenjualan
    {
        return JurnalPenjualan::query()
            ->where('order_id', $orderId)
            ->first()
            ?? JurnalPenjualan::query()->where('message_id', $messageId)->first()
            ?? JurnalPenjualan::query()->where('message_id', 'order-'.$orderId)->first();
    }
}
