<?php

namespace App\Http\Controllers;

use App\Models\JurnalPenjualan;
use App\Models\Pengeluaran;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const REPORTING_TIMEZONE = 'Asia/Jakarta';

    public function index(): View
    {
        return view('dashboard');
    }

    public function jurnal(Request $request): array
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['semua', 'menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'])],
            'metode_pembayaran' => ['nullable', 'string', 'max:50'],
            'sumber_pesanan' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'cursor' => ['nullable', 'string', 'max:512'],
        ]);
        $query = $this->filteredJournalQuery($validated);
        $supportsPaymentMethod = $this->paymentMethodColumnExists();
        $salesQuery = $this->incomeQuery(clone $query);
        $page = (clone $query)->orderByDesc('terjadi_pada')->orderByDesc('id')->cursorPaginate(50, ['*'], 'cursor', $validated['cursor'] ?? null);

        return [
            'baris' => $page->items(),
            'next_cursor' => $page->nextCursor()?->encode(),
            'metode_pembayaran_options' => $supportsPaymentMethod
                ? JurnalPenjualan::query()->whereNotNull('metode_pembayaran')->where('metode_pembayaran', '!=', '')->distinct()->orderBy('metode_pembayaran')->pluck('metode_pembayaran')->values()
                : collect(),
            'sumber_pesanan_options' => JurnalPenjualan::query()->whereNotNull('sumber_pesanan')->where('sumber_pesanan', '!=', '')->distinct()->orderBy('sumber_pesanan')->pluck('sumber_pesanan')->values(),
            'jumlah_transaksi' => (int) (clone $salesQuery)->count(),
            'total_omzet' => (int) (clone $salesQuery)->sum('total'),
            'total_unit' => (int) (clone $salesQuery)->sum('jumlah'),
            'produk_unik' => (int) (clone $salesQuery)->distinct()->count('nama_menu'),
        ];
    }

    public function keuangan(Request $request): array
    {
        $filters = $this->validateDates($request);
        [$dari, $sampai, $awalUtc, $akhirUtc] = $this->dateRange($filters);
        $sales = $this->incomeQuery(JurnalPenjualan::query()->whereBetween('terjadi_pada', [$awalUtc, $akhirUtc]));
        $expenses = Pengeluaran::query()->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai);
        $grouping = CarbonImmutable::parse($dari)->diffInDays(CarbonImmutable::parse($sampai)) > 45 ? 'Y-m' : 'Y-m-d';
        $chart = [];

        foreach ((clone $sales)->select(['terjadi_pada', 'total'])->orderBy('terjadi_pada')->cursor() as $transaction) {
            $key = $transaction->terjadi_pada->timezone(self::REPORTING_TIMEZONE)->format($grouping);
            $chart[$key] ??= ['periode' => $key, 'omzet' => 0, 'pengeluaran' => 0];
            $chart[$key]['omzet'] += (int) $transaction->total;
        }

        foreach ((clone $expenses)->select(['tanggal', 'nominal'])->orderBy('tanggal')->cursor() as $expense) {
            $key = CarbonImmutable::parse($expense->tanggal)->format($grouping);
            $chart[$key] ??= ['periode' => $key, 'omzet' => 0, 'pengeluaran' => 0];
            $chart[$key]['pengeluaran'] += (int) $expense->nominal;
        }
        ksort($chart);

        $totalOmzet = (int) (clone $sales)->sum('total');
        $totalPengeluaran = (int) (clone $expenses)->sum('nominal');
        $timezone = self::REPORTING_TIMEZONE;
        $today = now($timezone)->toDateString();
        $monthStart = now($timezone)->startOfMonth()->toDateString();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'total_omzet' => $totalOmzet,
            'jumlah_transaksi' => (int) (clone $sales)->count(),
            'total_pengeluaran' => $totalPengeluaran,
            'laba_bersih' => $totalOmzet - $totalPengeluaran,
            'pengeluaran_harian' => (int) Pengeluaran::query()->whereDate('tanggal', $today)->sum('nominal'),
            'pengeluaran_bulanan' => (int) Pengeluaran::query()->whereDate('tanggal', '>=', $monthStart)->whereDate('tanggal', '<=', $today)->sum('nominal'),
            'grafik' => array_values($chart),
        ];
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['semua', 'menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'])],
            'metode_pembayaran' => ['nullable', 'string', 'max:50'],
            'sumber_pesanan' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
        [$dari, $sampai, $awalUtc, $akhirUtc] = $this->dateRange($filters);
        $transactionRows = $this->filteredJournalQuery($filters)
            ->whereBetween('terjadi_pada', [$awalUtc, $akhirUtc]);
        $filename = 'laporan-transaksi-'.$dari.'-sampai-'.$sampai.'.csv';

        return response()->streamDownload(function () use ($transactionRows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['ID Pesanan', 'Tanggal dan Waktu', 'Nama Pelanggan', 'Rincian Menu', 'Status Pesanan', 'Metode Pembayaran', 'Sumber Pesanan', 'Total Transaksi', 'Catatan'], ';', '"', '');

            foreach ((clone $transactionRows)->orderBy('terjadi_pada')->orderBy('order_id')->cursor() as $transaction) {
                $menuDetails = $transaction->nama_menu.' × '.$transaction->jumlah;
                $notes = $transaction->status === 'dibatalkan' ? $transaction->alasan_pembatalan : null;

                fputcsv($output, [
                    $transaction->order_id,
                    $transaction->terjadi_pada->timezone(self::REPORTING_TIMEZONE)->format('Y-m-d H:i:s').' WIB',
                    $this->safeCsv($transaction->nama_pelanggan),
                    $this->safeCsv($menuDetails),
                    $this->safeCsv($transaction->status),
                    $this->safeCsv($this->paymentMethodLabel($transaction->metode_pembayaran)),
                    $this->safeCsv($this->sourceLabel($transaction->sumber_pesanan)),
                    $transaction->status === 'dibatalkan' ? 0 : (int) $transaction->total,
                    $this->safeCsv($notes),
                ], ';', '"', '');
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportExpenses(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        [$dari, $sampai] = $this->dateRange($filters);
        $search = $filters['q'] ?? null;
        $expenses = Pengeluaran::query()
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->when(isset($filters['kategori']) && $filters['kategori'] !== '', fn (Builder $query): Builder => $query->where('kategori', $filters['kategori']))
            ->when($search !== null && $search !== '', fn (Builder $query): Builder => $query->where(fn (Builder $matches): Builder => $matches->where('nama', 'like', '%'.$search.'%')->orWhere('catatan', 'like', '%'.$search.'%')));

        return response()->streamDownload(function () use ($expenses): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Tanggal', 'Nama Pengeluaran', 'Kategori', 'Nominal', 'Catatan'], ';', '"', '');

            foreach ((clone $expenses)->orderBy('tanggal')->orderBy('id')->cursor() as $expense) {
                fputcsv($output, [
                    $expense->tanggal->toDateString(),
                    $this->safeCsv($expense->nama),
                    $this->safeCsv($expense->kategori),
                    (int) $expense->nominal,
                    $this->safeCsv($expense->catatan),
                ], ';', '"', '');
            }
            fclose($output);
        }, 'laporan-pengeluaran-'.$dari.'-sampai-'.$sampai.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param array{status?: string, dari?: string, sampai?: string} $filters */
    private function filteredJournalQuery(array $filters): Builder
    {
        $timezone = self::REPORTING_TIMEZONE;
        if (isset($filters['dari']) || isset($filters['sampai'])) {
            $filters['dari'] ??= now($timezone)->startOfMonth()->toDateString();
            $filters['sampai'] ??= now($timezone)->toDateString();
        }

        return JurnalPenjualan::query()
            ->when(isset($filters['status']) && $filters['status'] !== 'semua', fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['metode_pembayaran']), function (Builder $query) use ($filters): void {
                if (! $this->paymentMethodColumnExists()) {
                    if ($filters['metode_pembayaran'] !== 'belum_tercatat') {
                        $query->whereRaw('1 = 0');
                    }

                    return;
                }
                $this->applyOptionalValueFilter($query, 'metode_pembayaran', $filters['metode_pembayaran']);
            })
            ->when(isset($filters['sumber_pesanan']), function (Builder $query) use ($filters): void {
                $this->applyOptionalValueFilter($query, 'sumber_pesanan', $filters['sumber_pesanan']);
            })
            ->when(isset($filters['dari']), fn (Builder $query): Builder => $query->where('terjadi_pada', '>=', CarbonImmutable::parse($filters['dari'], $timezone)->startOfDay()->utc()))
            ->when(isset($filters['sampai']), fn (Builder $query): Builder => $query->where('terjadi_pada', '<=', CarbonImmutable::parse($filters['sampai'], $timezone)->endOfDay()->utc()));
    }

    private function applyOptionalValueFilter(Builder $query, string $column, string $value): void
    {
        if ($value === 'belum_tercatat') {
            $query->where(fn (Builder $nested): Builder => $nested->whereNull($column)->orWhere($column, ''));

            return;
        }

        $query->where($column, $value);
    }

    private function paymentMethodColumnExists(): bool
    {
        return Schema::hasColumn('jurnal_penjualan', 'metode_pembayaran');
    }

    private function incomeQuery(Builder $query): Builder
    {
        // Selalu kecualikan pesanan yang dibatalkan.
        $query->where(fn (Builder $sales): Builder => $sales->whereNull('status')->orWhere('status', '!=', 'dibatalkan'));

        if (! Schema::hasColumn('jurnal_penjualan', 'status_pembayaran')) {
            // Kolom belum tersedia: hitung berdasarkan status pesanan non-batal.
            return $query;
        }

        // Hanya yang sudah lunas; NULL (belum lunas / tanpa bukti) bukan pendapatan.
        return $query->where('status_pembayaran', 'lunas');
    }

    private function paymentMethodLabel(?string $method): string
    {
        return match (strtolower(trim((string) $method))) {
            '' => 'Belum tercatat',
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            default => $method,
        };
    }

    private function sourceLabel(?string $source): string
    {
        return match (strtolower(trim((string) $source))) {
            '' => 'Belum tercatat',
            'lokal' => 'Kasir/Offline',
            'whatsapp' => 'WhatsApp',
            'gofood' => 'GoFood',
            'shopee' => 'Shopee',
            default => 'Sumber lainnya ('.$source.')',
        };
    }

    /** @return array<string, string> */
    private function validateDates(Request $request): array
    {
        return $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
    }

    /** @param array{dari?: string, sampai?: string} $filters
     * @return array{string, string, CarbonImmutable, CarbonImmutable}
     */
    private function dateRange(array $filters): array
    {
        $timezone = self::REPORTING_TIMEZONE;
        $today = now($timezone)->toDateString();
        $dari = $filters['dari'] ?? now($timezone)->startOfMonth()->toDateString();
        $sampai = $filters['sampai'] ?? $today;

        return [
            $dari,
            $sampai,
            CarbonImmutable::parse($dari, $timezone)->startOfDay()->utc(),
            CarbonImmutable::parse($sampai, $timezone)->endOfDay()->utc(),
        ];
    }

    private function safeCsv(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[=+@\-\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
