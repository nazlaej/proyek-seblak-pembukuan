<?php

namespace Tests\Feature;

use App\Models\JurnalPenjualan;
use App\Pembukuan\CatatPenjualan;
use App\Pembukuan\PesanTidakValid;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatatPenjualanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membentuk event order.created sesuai format layanan pesanan:
     * { event, data, occurred_at }.
     *
     * Pada event Seblak, harga/total_harga sudah berupa TOTAL pesanan
     * (bukan harga satuan), jadi tidak dikalikan dengan jumlah.
     */
    private function eventPesanan(array $ubah = []): array
    {
        $data = array_merge([
            'id' => 1,
            'nama_menu' => 'Ceker',
            'jumlah' => 3,
            'harga' => 6000,
            'total_harga' => 6000,
            'status' => 'menunggu',
            'status_pembayaran' => 'lunas',
        ], $ubah);

        return [
            'event_id' => 'event-order-'.($data['id'] ?? '1'),
            'event' => 'order.created',
            'data' => $data,
            'occurred_at' => '2026-10-01T10:15:00+07:00',
        ];
    }

    public function test_penjualan_dicatat_ke_jurnal(): void
    {
        $baru = app(CatatPenjualan::class)($this->eventPesanan(), 'pesan-1');

        $this->assertTrue($baru);
        $jurnal = JurnalPenjualan::sole();
        $this->assertSame('Ceker', $jurnal->nama_menu);
        $this->assertSame(3, $jurnal->jumlah);
        $this->assertNull($jurnal->harga_satuan);
        $this->assertSame(6000, $jurnal->total);
    }

    public function test_daily_number_dari_event_disimpan_ke_jurnal(): void
    {
        $this->assertTrue(app(CatatPenjualan::class)($this->eventPesanan(['daily_number' => 5]), 'harian-1'));

        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 1, 'daily_number' => 5]);
    }

    public function test_status_event_melengkapi_daily_number_jurnal(): void
    {
        $catat = app(CatatPenjualan::class);
        $catat($this->eventPesanan(), 'harian-2');

        $event = $this->eventPesanan(['daily_number' => 6, 'status' => 'diterima']);
        $event['event'] = 'order.status_changed';
        $event['event_id'] = 'event-status-1';
        $event['order_created_event_id'] = 'event-order-1';
        $event['previous_status'] = 'menunggu';
        $event['status'] = 'diterima';
        $event['occurred_at'] = '2026-10-01T10:16:00+07:00';

        $catat($event, 'harian-3');

        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 1, 'daily_number' => 6]);
    }

    public function test_paid_local_cash_order_is_recorded_as_revenue(): void
    {
        $event = $this->eventPesanan(['metode_pembayaran' => 'tunai', 'status_pembayaran' => 'lunas']);

        $this->assertTrue(app(CatatPenjualan::class)($event, 'cash-order-1'));

        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 1,
            'metode_pembayaran' => 'tunai',
            'status_pembayaran' => 'lunas',
        ]);
    }

    public function test_pending_qris_order_is_not_created_as_revenue(): void
    {
        $event = $this->eventPesanan(['metode_pembayaran' => 'QRIS', 'status_pembayaran' => 'menunggu_pembayaran']);

        $this->assertFalse(app(CatatPenjualan::class)($event, 'pending-qris-1'));

        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_confirmed_qris_order_is_recorded_as_revenue(): void
    {
        $event = $this->eventPesanan(['metode_pembayaran' => 'QRIS', 'status_pembayaran' => 'lunas']);

        $this->assertTrue(app(CatatPenjualan::class)($event, 'paid-qris-1'));

        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 1,
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'lunas',
        ]);
    }

    public function test_pesan_yang_sama_tidak_dicatat_dua_kali(): void
    {
        $catat = app(CatatPenjualan::class);

        $catat($this->eventPesanan(), 'pesan-1');
        $baru = $catat($this->eventPesanan(), 'pesan-1');

        $this->assertFalse($baru);
        $this->assertSame(1, JurnalPenjualan::count());
    }

    public function test_tanpa_message_id_memakai_id_pesanan_sebagai_kunci(): void
    {
        $catat = app(CatatPenjualan::class);

        $catat($this->eventPesanan(['id' => 99]), '');
        $baru = $catat($this->eventPesanan(['id' => 99]), '');

        // Pesan dengan id pesanan sama tidak dicatat dua kali.
        $this->assertFalse($baru);
        $this->assertSame(1, JurnalPenjualan::count());

        $jurnal = JurnalPenjualan::sole();
        $this->assertSame('event-order-99', $jurnal->message_id);
    }

    public function test_event_id_payload_menjadi_kunci_idempoten_tanpa_header(): void
    {
        $event = $this->eventPesanan(['id' => 101]);
        $event['event_id'] = 'f829dc8a-3268-4f47-b170-6cc4b9625c2e';
        $catat = app(CatatPenjualan::class);

        $this->assertTrue($catat($event, ''));
        $this->assertFalse($catat($event, ''));

        $this->assertDatabaseCount('jurnal_penjualan', 1);
        $this->assertDatabaseHas('jurnal_penjualan', ['message_id' => $event['event_id']]);
    }

    public function test_pesan_tanpa_field_wajib_ditolak(): void
    {
        $this->expectException(PesanTidakValid::class);

        $event = $this->eventPesanan();
        unset($event['data']['harga']);

        app(CatatPenjualan::class)($event, 'pesan-3');
    }

    public function test_pesan_tanpa_data_ditolak(): void
    {
        $this->expectException(PesanTidakValid::class);

        app(CatatPenjualan::class)(['event' => 'order.created'], 'pesan-4');
    }

    public function test_migrasi_baseline_mengadopsi_tabel_lama_tanpa_menghapus_jurnal(): void
    {
        $defaultConnection = config('database.default');
        config(['database.connections.legacy_probe' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('legacy_probe');
        config(['database.default' => 'legacy_probe']);

        try {
            Schema::create('jurnal_penjualan', function (Blueprint $table) {
                $table->id();
                $table->string('message_id')->unique();
                $table->string('sku', 7);
                $table->unsignedInteger('jumlah');
                $table->unsignedBigInteger('harga_satuan');
                $table->unsignedBigInteger('total');
                $table->timestamp('terjadi_pada');
                $table->timestamps();
            });
            DB::table('jurnal_penjualan')->insert([
                'message_id' => 'order-lama-7',
                'sku' => 'CEKER',
                'jumlah' => 2,
                'harga_satuan' => 2000,
                'total' => 4000,
                'terjadi_pada' => '2026-10-01 10:00:00',
                'created_at' => '2026-10-01 10:00:00',
                'updated_at' => '2026-10-01 10:00:00',
            ]);

            $migration = require database_path('migrations/2026_10_19_031404_create_jurnal_penjualan_table.php');
            $migration->up();
            $migration->down();

            $this->assertDatabaseHas('jurnal_penjualan', [
                'message_id' => 'order-lama-7',
                'sku' => 'CEKER',
                'total' => 4000,
            ]);
        } finally {
            config(['database.default' => $defaultConnection]);
            DB::purge('legacy_probe');
        }
    }
}
