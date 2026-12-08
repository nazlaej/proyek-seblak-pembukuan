<?php

namespace Tests\Feature;

use App\Models\JurnalPenjualan;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
    }

    public function test_financial_summary_and_chart_share_date_range_and_exclude_cancelled_sales(): void
    {
        JurnalPenjualan::query()->create(['message_id' => 'sale-done', 'order_id' => 101, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga_satuan' => 120000, 'total' => 120000, 'terjadi_pada' => '2026-11-06 01:30:00', 'status' => 'selesai', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::query()->create(['message_id' => 'sale-cancelled', 'order_id' => 102, 'nama_menu' => 'Ceker', 'jumlah' => 1, 'harga_satuan' => 40000, 'total' => 40000, 'terjadi_pada' => '2026-11-06 02:00:00', 'status' => 'dibatalkan', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::query()->create(['message_id' => 'sale-legacy', 'nama_menu' => 'Teh', 'jumlah' => 1, 'harga_satuan' => 20000, 'total' => 20000, 'terjadi_pada' => '2026-11-06 03:00:00']);
        Pengeluaran::query()->create(['tanggal' => '2026-11-06', 'nama' => 'Gas', 'kategori' => 'Operasional', 'nominal' => 30000]);
        Pengeluaran::query()->create(['tanggal' => '2026-11-07', 'nama' => 'Listrik', 'kategori' => 'Utilitas', 'nominal' => 80000]);

        $this->getJson(route('pembukuan.keuangan', ['dari' => '2026-11-06', 'sampai' => '2026-11-06']))
            ->assertOk()
            ->assertJsonPath('total_omzet', 120000)
            ->assertJsonPath('jumlah_transaksi', 1)
            ->assertJsonPath('total_pengeluaran', 30000)
            ->assertJsonPath('laba_bersih', 90000)
            ->assertJsonCount(1, 'grafik')
            ->assertJsonPath('grafik.0.omzet', 120000)
            ->assertJsonPath('grafik.0.pengeluaran', 30000);
    }

    public function test_empty_period_returns_zero_values_and_empty_chart(): void
    {
        $this->getJson(route('pembukuan.keuangan', ['dari' => '2026-08-01', 'sampai' => '2026-08-01']))
            ->assertOk()
            ->assertJsonPath('total_omzet', 0)
            ->assertJsonPath('jumlah_transaksi', 0)
            ->assertJsonPath('total_pengeluaran', 0)
            ->assertJsonPath('laba_bersih', 0)
            ->assertJsonPath('grafik', []);
    }

    public function test_journal_at_utc_day_boundary_uses_jakarta_reporting_date(): void
    {
        config(['app.timezone' => 'UTC']);
        JurnalPenjualan::query()->create([
            'message_id' => 'jakarta-boundary-sale',
            'order_id' => 109,
            'nama_menu' => 'Seblak',
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'total' => 15000,
            'terjadi_pada' => '2026-11-05 17:30:00',
            'status' => 'selesai',
            'status_pembayaran' => 'lunas',
        ]);

        $this->getJson(route('pembukuan.keuangan', ['dari' => '2026-11-06', 'sampai' => '2026-11-06']))
            ->assertOk()
            ->assertJsonPath('total_omzet', 15000)
            ->assertJsonPath('grafik.0.periode', '2026-11-06');
    }

    public function test_legacy_payment_status_null_is_not_counted_as_revenue(): void
    {
        JurnalPenjualan::query()->create([
            'message_id' => 'legacy-null-payment',
            'order_id' => 110,
            'nama_menu' => 'Ceker',
            'jumlah' => 2,
            'harga_satuan' => 9000,
            'total' => 18000,
            'terjadi_pada' => now(),
            'status' => 'selesai',
            'status_pembayaran' => null,
        ]);

        $this->getJson(route('pembukuan.keuangan'))
            ->assertOk()
            ->assertJsonPath('total_omzet', 0)
            ->assertJsonPath('jumlah_transaksi', 0);
        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 110, 'status_pembayaran' => null]);
    }

    public function test_expense_daily_and_monthly_summaries_use_expense_date(): void
    {
        $this->travelTo('2026-11-20 14:00:00');
        Pengeluaran::query()->create(['tanggal' => '2026-11-20', 'nama' => 'Gas hari ini', 'kategori' => 'Operasional', 'nominal' => 12000]);
        Pengeluaran::query()->create(['tanggal' => '2026-11-03', 'nama' => 'Listrik bulan ini', 'kategori' => 'Utilitas', 'nominal' => 45000]);
        Pengeluaran::query()->create(['tanggal' => '2026-10-31', 'nama' => 'Biaya bulan lalu', 'kategori' => 'Operasional', 'nominal' => 70000]);

        $this->getJson(route('pembukuan.keuangan', ['dari' => '2026-11-20', 'sampai' => '2026-11-20']))
            ->assertOk()
            ->assertJsonPath('pengeluaran_harian', 12000)
            ->assertJsonPath('pengeluaran_bulanan', 57000);
    }

    public function test_journal_table_uses_cursor_pages_and_keeps_summary_over_full_result(): void
    {
        foreach (range(1, 51) as $number) {
            JurnalPenjualan::query()->create(['message_id' => 'page-'.$number, 'order_id' => $number, 'nama_menu' => 'Menu', 'jumlah' => 1, 'harga_satuan' => 1000, 'total' => 1000, 'terjadi_pada' => '2026-11-10 12:00:00', 'status' => 'selesai', 'status_pembayaran' => 'lunas']);
        }

        $response = $this->getJson(route('pembukuan.jurnal'));

        $response->assertOk()->assertJsonCount(50, 'baris')->assertJsonPath('jumlah_transaksi', 51)->assertJsonPath('total_omzet', 51000);
        $this->assertNotNull($response->json('next_cursor'));
    }

    public function test_transaction_csv_is_excel_compatible_and_keeps_cancelled_orders_out_of_revenue(): void
    {
        JurnalPenjualan::query()->create(['message_id' => 'csv-sale', 'order_id' => 301, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga_satuan' => 25000, 'total' => 25000, 'terjadi_pada' => '2026-11-12 10:00:00', 'status' => 'selesai', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::query()->create(['message_id' => 'csv-cancelled', 'order_id' => 302, 'nama_menu' => 'Batal', 'jumlah' => 1, 'harga_satuan' => 9000, 'total' => 9000, 'terjadi_pada' => '2026-11-12 11:00:00', 'status' => 'dibatalkan', 'status_pembayaran' => 'lunas']);
        Pengeluaran::query()->create(['tanggal' => '2026-11-12', 'nama' => 'Gas dapur', 'kategori' => 'Operasional', 'nominal' => 5000]);

        $response = $this->get(route('pembukuan.export', ['dari' => '2026-11-12', 'sampai' => '2026-11-12', 'status' => 'semua']));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $rows = array_map(fn (string $row): array => str_getcsv($row, ';', '"', ''), array_filter(explode("\n", trim(substr($csv, 3)))));
        $this->assertSame(['ID Pesanan', 'Tanggal dan Waktu', 'Nama Pelanggan', 'Rincian Menu', 'Status Pesanan', 'Metode Pembayaran', 'Sumber Pesanan', 'Total Transaksi', 'Catatan'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame('301', $rows[1][0]);
        $this->assertSame('Seblak × 1', $rows[1][3]);
        $this->assertSame('25000', $rows[1][7]);
        $this->assertSame('302', $rows[2][0]);
        $this->assertSame('dibatalkan', $rows[2][4]);
        $this->assertSame('0', $rows[2][7]);
        $this->assertStringNotContainsString('Gas dapur', $csv);
    }

    public function test_expense_csv_respects_period_category_and_search_filters(): void
    {
        Pengeluaran::query()->create(['tanggal' => '2026-11-12', 'nama' => 'Gas dapur', 'kategori' => 'Operasional', 'nominal' => 5000, 'catatan' => 'Tabung']);
        Pengeluaran::query()->create(['tanggal' => '2026-11-12', 'nama' => 'Listrik', 'kategori' => 'Utilitas', 'nominal' => 7000]);
        Pengeluaran::query()->create(['tanggal' => '2026-11-13', 'nama' => 'Gas cadangan', 'kategori' => 'Operasional', 'nominal' => 9000]);

        $response = $this->get(route('pembukuan.export-expenses', [
            'dari' => '2026-11-12',
            'sampai' => '2026-11-12',
            'kategori' => 'Operasional',
            'q' => 'gas',
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Gas dapur', $csv);
        $this->assertStringNotContainsString('Listrik', $csv);
        $this->assertStringNotContainsString('Gas cadangan', $csv);
        $this->assertStringContainsString(';5000;', $csv);
    }
}
