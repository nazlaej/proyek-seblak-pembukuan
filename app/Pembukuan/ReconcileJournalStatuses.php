<?php

namespace App\Pembukuan;

use App\Models\JurnalPenjualan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReconcileJournalStatuses
{
    private const STATUSES = ['menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'];

    /** @param array<int, array<string, mixed>> $orders */
    public function reconcile(array $orders, bool $apply): array
    {
        $operation = function () use ($orders, $apply): array {
            $result = ['updated' => 0, 'unchanged' => 0, 'stale' => 0, 'journal_missing' => 0];
            $seenOrderIds = [];

            foreach ($orders as $order) {
                $this->validateSnapshot($order);
                $orderId = (int) $order['order_id'];
                if (isset($seenOrderIds[$orderId])) {
                    throw new PesanTidakValid('Snapshot memuat order_id duplikat: '.$orderId);
                }
                $seenOrderIds[$orderId] = true;
                $createdEventId = $order['order_created_event_id'] ?? null;
                $journal = $this->findJournal($orderId, is_string($createdEventId) ? $createdEventId : null);

                if (! $journal) {
                    $result['journal_missing']++;

                    continue;
                }

                $updatedAt = Carbon::parse($order['status_updated_at'])->utc();
                if ($journal->status_updated_at !== null && $updatedAt->lessThan($journal->status_updated_at)) {
                    $result['stale']++;

                    continue;
                }

                $reason = $order['status'] === 'dibatalkan'
                    ? (is_string($order['alasan_pembatalan'] ?? null) ? $order['alasan_pembatalan'] : null)
                    : null;
                $hasChanges = $journal->status !== $order['status']
                    || $journal->alasan_pembatalan !== $reason
                    || $journal->sumber_pesanan !== $order['sumber_pesanan']
                    || $journal->status_updated_at === null
                    || $updatedAt->greaterThan($journal->status_updated_at)
                    || $journal->order_id === null;

                if (! $hasChanges) {
                    $result['unchanged']++;

                    continue;
                }

                $result['updated']++;
                if ($apply) {
                    $journal->forceFill([
                        'order_id' => $journal->order_id ?? $orderId,
                        'status' => $order['status'],
                        'alasan_pembatalan' => $reason,
                        'sumber_pesanan' => $order['sumber_pesanan'],
                        'status_updated_at' => $updatedAt,
                    ])->save();
                }
            }

            return $result;
        };

        return $apply ? DB::transaction($operation) : $operation();
    }

    private function validateSnapshot(mixed $order): void
    {
        if (! is_array($order)
            || ! isset($order['order_id'])
            || ! filter_var($order['order_id'], FILTER_VALIDATE_INT)
            || ! in_array($order['status'] ?? null, self::STATUSES, true)
            || ! in_array($order['sumber_pesanan'] ?? null, ['lokal', 'whatsapp', 'gofood'], true)
            || ! is_string($order['status_updated_at'] ?? null)
            || trim($order['status_updated_at']) === '') {
            throw new PesanTidakValid('Snapshot rekonsiliasi memiliki field pesanan yang tidak valid.');
        }

        if (isset($order['order_created_event_id']) && ! is_string($order['order_created_event_id'])) {
            throw new PesanTidakValid('ID event pembuatan pesanan tidak valid.');
        }

        if (isset($order['alasan_pembatalan']) && ! is_string($order['alasan_pembatalan'])) {
            throw new PesanTidakValid('Alasan pembatalan pada snapshot tidak valid.');
        }

        try {
            Carbon::parse($order['status_updated_at']);
        } catch (\Throwable $exception) {
            throw new PesanTidakValid('Timestamp status pesanan tidak valid: '.$exception->getMessage());
        }
    }

    private function findJournal(int $orderId, ?string $createdEventId): ?JurnalPenjualan
    {
        return JurnalPenjualan::query()
            ->where('order_id', $orderId)
            ->first()
            ?? ($createdEventId !== null && $createdEventId !== ''
                ? JurnalPenjualan::query()->where('message_id', $createdEventId)->first()
                : null)
            ?? JurnalPenjualan::query()->where('message_id', 'order-'.$orderId)->first();
    }
}
