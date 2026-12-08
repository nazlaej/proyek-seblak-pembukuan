<?php

namespace Tests\Feature;

use App\Models\JurnalPenjualan;
use App\Models\User;
use App\Pembukuan\CatatPenjualan;
use App\Pembukuan\ReconcileJournalStatuses;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StatusJurnalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
    }

    public function test_status_event_updates_existing_journal_idempotently_and_retains_cancellation_reason(): void
    {
        $catat = app(CatatPenjualan::class);
        $created = ['event_id' => 'created-abc', 'event' => 'order.created', 'occurred_at' => '2026-11-10T10:00:00+07:00', 'data' => ['id' => 812, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga' => 24000, 'total_harga' => 24000, 'status' => 'diterima', 'status_pembayaran' => 'lunas', 'sumber_pesanan' => 'whatsapp']];
        $status = ['event_id' => 'status-def', 'event' => 'order.status_changed', 'order_created_event_id' => 'created-abc', 'occurred_at' => '2026-11-10T10:05:00+07:00', 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran', 'data' => array_replace($created['data'], ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran'])];

        $this->assertTrue($catat($created, 'created-abc'));
        $this->assertFalse($catat($status, 'status-def'));
        $this->assertFalse($catat($status, 'status-def'));
        $this->assertDatabaseCount('jurnal_penjualan', 1);
        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 812, 'message_id' => 'created-abc', 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran', 'sumber_pesanan' => 'whatsapp']);
    }

    public function test_cancellation_with_null_payment_status_updates_journal_and_excludes_income(): void
    {
        $catat = app(CatatPenjualan::class);
        $created = [
            'event_id' => 'created-cancel-null',
            'event' => 'order.created',
            'occurred_at' => '2026-11-10T10:00:00+07:00',
            'data' => ['id' => 814, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga' => 12000, 'status' => 'menunggu', 'metode_pembayaran' => 'QRIS', 'status_pembayaran' => 'lunas'],
        ];
        $cancelled = [
            'event_id' => 'cancel-null-payment',
            'event' => 'order.status_changed',
            'order_created_event_id' => 'created-cancel-null',
            'occurred_at' => '2026-11-10T10:05:00+07:00',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Pesanan dibatalkan',
            'data' => array_replace($created['data'], ['status' => 'dibatalkan', 'status_pembayaran' => null, 'alasan_pembatalan' => 'Pesanan dibatalkan']),
        ];
        $catat($created, 'created-cancel-null');

        $this->assertFalse($catat($cancelled, 'cancel-null-payment'));

        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 814,
            'status' => 'dibatalkan',
            'status_pembayaran' => 'lunas',
            'alasan_pembatalan' => 'Pesanan dibatalkan',
        ]);
        $this->getJson('/dashboard/jurnal?status=semua')->assertOk()->assertJsonPath('total_omzet', 0);
    }

    public function test_order_73_cancellation_with_null_payment_is_idempotent_and_rejects_stale_status(): void
    {
        $createdEventId = '41aa8d26-58f6-4778-9e53-143cc8461eb6';
        $cancellationEvent = [
            'event_id' => '2b683ef8-1ef6-4c67-960e-f0ba863001c5',
            'event' => 'order.status_changed',
            'order_created_event_id' => $createdEventId,
            'occurred_at' => '2026-12-03T08:01:23.516663Z',
            'previous_status' => 'diterima',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'tdk jdi pesan',
            'data' => [
                'id' => 73,
                'nama_menu' => 'Air Mineral, Bakso Daging, Bakso Ikan, Bakso Urat Jumbo, Batagor Kering, Cilok',
                'jumlah' => 6,
                'harga' => '25000.00',
                'total_harga' => '25000.00',
                'status' => 'dibatalkan',
                'status_pembayaran' => null,
                'metode_pembayaran' => 'tunai',
                'sumber_pesanan' => 'lokal',
                'alasan_pembatalan' => 'tdk jdi pesan',
            ],
        ];
        JurnalPenjualan::query()->create([
            'message_id' => $createdEventId,
            'order_id' => 73,
            'nama_menu' => $cancellationEvent['data']['nama_menu'],
            'jumlah' => 6,
            'harga_satuan' => 0,
            'total' => 25000,
            'terjadi_pada' => '2026-11-20T06:23:08Z',
            'status' => 'diterima',
            'status_pembayaran' => null,
            'metode_pembayaran' => 'tunai',
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-20T06:23:08Z',
        ]);
        $catat = app(CatatPenjualan::class);

        $this->assertFalse($catat($cancellationEvent, $cancellationEvent['event_id']));
        $this->assertFalse($catat($cancellationEvent, $cancellationEvent['event_id']));

        $olderEvent = array_replace($cancellationEvent, [
            'event_id' => 'older-event-order-73',
            'occurred_at' => '2026-12-03T08:00:00Z',
            'status' => 'diterima',
            'alasan_pembatalan' => null,
            'data' => array_replace($cancellationEvent['data'], [
                'status' => 'diterima',
                'alasan_pembatalan' => null,
            ]),
        ]);

        $this->assertFalse($catat($olderEvent, $olderEvent['event_id']));

        $this->assertDatabaseCount('jurnal_penjualan', 1);
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 73,
            'message_id' => $createdEventId,
            'status' => 'dibatalkan',
            'status_pembayaran' => null,
            'alasan_pembatalan' => 'tdk jdi pesan',
        ]);
    }

    public function test_older_status_event_cannot_overwrite_newer_journal_status(): void
    {
        $catat = app(CatatPenjualan::class);
        $created = ['event_id' => 'created-order-815', 'event' => 'order.created', 'occurred_at' => '2026-11-10T10:00:00+07:00', 'data' => ['id' => 815, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga' => 12000, 'status' => 'menunggu', 'status_pembayaran' => 'lunas']];
        $newer = ['event_id' => 'newer-status-815', 'event' => 'order.status_changed', 'order_created_event_id' => 'created-order-815', 'occurred_at' => '2026-11-10T10:10:00+07:00', 'status' => 'dimasak', 'data' => array_replace($created['data'], ['status' => 'dimasak'])];
        $older = ['event_id' => 'older-status-815', 'event' => 'order.status_changed', 'order_created_event_id' => 'created-order-815', 'occurred_at' => '2026-11-10T10:05:00+07:00', 'status' => 'diterima', 'data' => array_replace($created['data'], ['status' => 'diterima'])];
        $catat($created, 'created-order-815');
        $catat($newer, 'newer-status-815');

        $this->assertFalse($catat($older, 'older-status-815'));

        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 815, 'status' => 'dimasak']);
    }

    public function test_status_filter_reads_actual_journal_rows_and_separates_cancelled_from_completed(): void
    {
        JurnalPenjualan::create(['message_id' => 'done-1', 'order_id' => 1, 'nama_menu' => 'Selesai', 'jumlah' => 1, 'harga_satuan' => 10000, 'total' => 10000, 'terjadi_pada' => now(), 'status' => 'selesai', 'status_pembayaran' => 'lunas', 'sumber_pesanan' => 'lokal', 'status_updated_at' => now()]);
        JurnalPenjualan::create(['message_id' => 'cancel-2', 'order_id' => 2, 'nama_menu' => 'Batal', 'jumlah' => 1, 'harga_satuan' => 9000, 'total' => 9000, 'terjadi_pada' => now(), 'status' => 'dibatalkan', 'status_pembayaran' => 'lunas', 'alasan_pembatalan' => 'Stok habis', 'sumber_pesanan' => 'gofood', 'status_updated_at' => now()]);
        JurnalPenjualan::create(['message_id' => 'accepted-3', 'order_id' => 3, 'nama_menu' => 'Diterima', 'jumlah' => 1, 'harga_satuan' => 5000, 'total' => 5000, 'terjadi_pada' => now(), 'status' => 'diterima', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::create(['message_id' => 'cooking-4', 'order_id' => 4, 'nama_menu' => 'Dimasak', 'jumlah' => 1, 'harga_satuan' => 6000, 'total' => 6000, 'terjadi_pada' => now(), 'status' => 'dimasak', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::create(['message_id' => 'ready-5', 'order_id' => 5, 'nama_menu' => 'Siap', 'jumlah' => 1, 'harga_satuan' => 7000, 'total' => 7000, 'terjadi_pada' => now(), 'status' => 'siap', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::create(['message_id' => 'waiting-6', 'order_id' => 6, 'nama_menu' => 'Menunggu', 'jumlah' => 1, 'harga_satuan' => 8000, 'total' => 8000, 'terjadi_pada' => now(), 'status' => 'menunggu', 'status_pembayaran' => 'lunas']);

        $this->getJson('/dashboard/jurnal?status=selesai')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.status', 'selesai');
        $this->getJson('/dashboard/jurnal?status=dibatalkan')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.status', 'dibatalkan')->assertJsonPath('baris.0.alasan_pembatalan', 'Stok habis');
        $this->getJson('/dashboard/jurnal?status=diterima')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.order_id', 3)->assertJsonPath('baris.0.status', 'diterima');
        $this->getJson('/dashboard/jurnal?status=dimasak')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.order_id', 4)->assertJsonPath('baris.0.status', 'dimasak');
        $this->getJson('/dashboard/jurnal?status=siap')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.order_id', 5)->assertJsonPath('baris.0.status', 'siap');
        $this->getJson('/dashboard/jurnal?status=menunggu')->assertOk()->assertJsonCount(1, 'baris')->assertJsonPath('baris.0.status', 'menunggu');
        $this->getJson('/dashboard/jurnal?status=semua')->assertOk()->assertJsonCount(6, 'baris')->assertJsonPath('total_omzet', 36000)->assertJsonPath('total_unit', 5);
        $this->getJson('/dashboard/jurnal?status=dibatalkan')->assertJsonPath('total_omzet', 0)->assertJsonPath('total_unit', 0);
    }

    public function test_null_status_updated_at_is_returned_and_rendered_as_placeholder_on_dashboard(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'null-status-time',
            'order_id' => 90,
            'nama_menu' => 'Seblak',
            'jumlah' => 1,
            'harga_satuan' => 10000,
            'total' => 10000,
            'terjadi_pada' => now(),
            'status' => 'diterima',
            'status_updated_at' => null,
        ]);

        $this->getJson('/dashboard/jurnal')->assertOk()->assertJsonPath('baris.0.status_updated_at', null);
        $view = file_get_contents(resource_path('views/dashboard.blade.php'));
        $this->assertStringContainsString('Waktu transaksi', $view);
        $this->assertStringContainsString('Perubahan status', $view);
        $this->assertStringContainsString("journal.status_updated_at ? waktu.format(new Date(journal.status_updated_at)) : '—'", $view);
    }

    public function test_date_and_status_filters_apply_to_journal_rows_and_summary(): void
    {
        JurnalPenjualan::create(['message_id' => 'date-done-1', 'order_id' => 71, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga_satuan' => 12000, 'total' => 24000, 'terjadi_pada' => '2026-11-10 10:00:00', 'status' => 'selesai', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::create(['message_id' => 'date-cancel-2', 'order_id' => 72, 'nama_menu' => 'Ceker', 'jumlah' => 1, 'harga_satuan' => 7000, 'total' => 7000, 'terjadi_pada' => '2026-11-11 11:00:00', 'status' => 'dibatalkan', 'status_pembayaran' => 'lunas']);
        JurnalPenjualan::create(['message_id' => 'date-done-3', 'order_id' => 73, 'nama_menu' => 'Ceker', 'jumlah' => 3, 'harga_satuan' => 5000, 'total' => 15000, 'terjadi_pada' => '2026-12-01 12:00:00', 'status' => 'selesai', 'status_pembayaran' => 'lunas']);

        $response = $this->getJson('/dashboard/jurnal?status=selesai&dari=2026-11-01&sampai=2026-11-30');

        $response->assertOk()
            ->assertJsonCount(1, 'baris')
            ->assertJsonPath('baris.0.order_id', 71)
            ->assertJsonPath('jumlah_transaksi', 1)
            ->assertJsonPath('total_omzet', 24000)
            ->assertJsonPath('total_unit', 2)
            ->assertJsonPath('produk_unik', 1);
    }

    public function test_payment_method_and_order_source_are_stored_filtered_and_old_methods_remain_unrecorded(): void
    {
        $catat = app(CatatPenjualan::class);
        $data = ['id' => 901, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga' => 12000, 'total_harga' => 12000, 'status' => 'diterima', 'metode_pembayaran' => 'QRIS', 'status_pembayaran' => 'lunas', 'sumber_pesanan' => 'whatsapp'];
        $catat(['event_id' => 'paid-qris-event-901', 'event' => 'order.created', 'occurred_at' => now()->toISOString(), 'data' => $data], 'paid-qris-901');
        JurnalPenjualan::create(['message_id' => 'legacy-902', 'order_id' => 902, 'nama_menu' => 'Ceker', 'jumlah' => 1, 'harga_satuan' => 8000, 'total' => 8000, 'terjadi_pada' => now(), 'status' => 'diterima']);

        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 901, 'metode_pembayaran' => 'QRIS', 'sumber_pesanan' => 'whatsapp']);
        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 902, 'status_pembayaran' => null]);
        $this->getJson('/dashboard/jurnal?metode_pembayaran=QRIS&sumber_pesanan=whatsapp')
            ->assertOk()
            ->assertJsonCount(1, 'baris')
            ->assertJsonPath('baris.0.metode_pembayaran', 'QRIS')
            ->assertJsonPath('baris.0.sumber_pesanan', 'whatsapp');
        $this->getJson('/dashboard/jurnal?metode_pembayaran=belum_tercatat')
            ->assertOk()
            ->assertJsonCount(1, 'baris')
            ->assertJsonPath('baris.0.order_id', 902);
        $this->getJson('/dashboard/jurnal?status=semua')->assertOk()->assertJsonPath('total_omzet', 12000);
    }

    public function test_unpaid_qris_order_created_event_is_acknowledged_without_creating_revenue(): void
    {
        $recorded = app(CatatPenjualan::class)([
            'event' => 'order.created',
            'data' => ['id' => 903, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga' => 12000, 'total_harga' => 12000, 'status' => 'menunggu', 'metode_pembayaran' => 'QRIS', 'status_pembayaran' => 'menunggu_pembayaran'],
            'event_id' => 'unpaid-qris-event',
            'occurred_at' => now()->toISOString(),
        ], 'unpaid-qris-903');

        $this->assertFalse($recorded);
        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_unpaid_external_order_created_event_is_not_recorded_regardless_of_payment_method(): void
    {
        $recorded = app(CatatPenjualan::class)([
            'event_id' => 'unpaid-external-event',
            'event' => 'order.created',
            'occurred_at' => now()->toISOString(),
            'data' => [
                'id' => 907,
                'nama_menu' => 'Seblak',
                'jumlah' => 1,
                'harga' => 12000,
                'total_harga' => 12000,
                'status' => 'menunggu',
                'metode_pembayaran' => 'Tunai',
                'status_pembayaran' => 'menunggu_pembayaran',
                'sumber_pesanan' => 'gofood',
            ],
        ], 'unpaid-external-event');

        $this->assertFalse($recorded);
        $this->assertDatabaseCount('jurnal_penjualan', 0);
    }

    public function test_transaction_csv_exports_payment_method_and_order_source_as_separate_columns(): void
    {
        $today = now()->toDateString();
        JurnalPenjualan::create([
            'message_id' => 'csv-qris-whatsapp',
            'order_id' => 904,
            'nama_menu' => 'Seblak',
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'total' => 12000,
            'terjadi_pada' => now(),
            'status' => 'selesai',
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'QRIS',
            'sumber_pesanan' => 'whatsapp',
        ]);
        JurnalPenjualan::create([
            'message_id' => 'csv-cancelled',
            'order_id' => 905,
            'nama_menu' => 'Ceker',
            'jumlah' => 1,
            'harga_satuan' => 8000,
            'total' => 8000,
            'terjadi_pada' => now(),
            'status' => 'dibatalkan',
            'status_pembayaran' => null,
            'metode_pembayaran' => 'Tunai',
            'sumber_pesanan' => 'lokal',
            'alasan_pembatalan' => 'Pesanan dibatalkan',
        ]);

        $response = $this->get('/dashboard/laporan.csv?dari='.$today.'&sampai='.$today.'&metode_pembayaran=QRIS&sumber_pesanan=whatsapp');
        $response->assertOk()->assertDownload();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('"Metode Pembayaran";"Sumber Pesanan"', $csv);
        $this->assertStringContainsString('QRIS;WhatsApp', $csv);
        $this->assertStringContainsString("\n904;", $csv);
        $this->assertStringNotContainsString("\n905;", $csv);
    }

    public function test_dashboard_and_consumer_remain_compatible_while_payment_method_migration_is_pending(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->dropColumn('metode_pembayaran');
        });

        try {
            $event = [
                'event' => 'order.created',
                'event_id' => 'legacy-schema-order-906',
                'occurred_at' => now()->toISOString(),
                'data' => ['id' => 906, 'nama_menu' => 'Seblak', 'jumlah' => 1, 'harga' => 12000, 'total_harga' => 12000, 'metode_pembayaran' => 'Tunai', 'status' => 'diterima', 'status_pembayaran' => 'lunas', 'sumber_pesanan' => 'lokal'],
            ];

            app(CatatPenjualan::class)($event, $event['event_id']);

            $this->getJson('/dashboard/jurnal')
                ->assertOk()
                ->assertJsonCount(0, 'metode_pembayaran_options')
                ->assertJsonPath('baris.0.order_id', 906);
            $this->getJson('/dashboard/jurnal?metode_pembayaran=QRIS')
                ->assertOk()
                ->assertJsonCount(0, 'baris');
            $this->getJson('/dashboard/jurnal?metode_pembayaran=belum_tercatat')
                ->assertOk()
                ->assertJsonCount(1, 'baris');
        } finally {
            if (! Schema::hasColumn('jurnal_penjualan', 'metode_pembayaran')) {
                Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                    $table->string('metode_pembayaran', 50)->nullable();
                });
            }
        }
    }

    public function test_reversed_date_filter_range_returns_validation_error(): void
    {
        $this->getJson('/dashboard/jurnal?dari=2026-11-30&sampai=2026-11-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sampai');
    }

    public function test_status_event_before_created_event_keeps_status_reason_and_single_journal_row(): void
    {
        $catat = app(CatatPenjualan::class);
        $data = ['id' => 813, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga' => 24000, 'total_harga' => 24000, 'sumber_pesanan' => 'whatsapp'];
        $status = [
            'event_id' => 'status-first',
            'event' => 'order.status_changed',
            'order_created_event_id' => 'created-later',
            'occurred_at' => '2026-11-10T10:05:00+07:00',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Pelanggan membatalkan',
            'data' => $data + ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan membatalkan'],
        ];
        $created = [
            'event_id' => 'created-later',
            'event' => 'order.created',
            'occurred_at' => '2026-11-10T10:00:00+07:00',
            'data' => $data + ['status' => 'diterima', 'status_pembayaran' => 'lunas'],
        ];

        $this->assertTrue($catat($status, 'status-first'));
        $this->assertFalse($catat($created, 'created-later'));
        $this->assertFalse($catat($status, 'status-first'));

        $this->assertDatabaseCount('jurnal_penjualan', 1);
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 813,
            'message_id' => 'created-later',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Pelanggan membatalkan',
            'sumber_pesanan' => 'whatsapp',
        ]);
    }

    public function test_reconciliation_dry_run_and_apply_update_existing_rows_without_duplicates(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'reconcile-event-501',
            'nama_menu' => 'Ceker',
            'jumlah' => 2,
            'harga_satuan' => 12000,
            'total' => 24000,
            'terjadi_pada' => '2026-11-01T10:00:00Z',
            'status' => 'diterima',
        ]);
        $snapshot = [[
            'order_id' => 501,
            'order_created_event_id' => 'reconcile-event-501',
            'status' => 'selesai',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'gofood',
            'status_updated_at' => '2026-11-02T10:00:00+07:00',
        ]];
        $reconciler = app(ReconcileJournalStatuses::class);

        $dryRun = $reconciler->reconcile($snapshot, false);
        $this->assertSame(1, $dryRun['updated']);
        $this->assertDatabaseHas('jurnal_penjualan', ['message_id' => 'reconcile-event-501', 'status' => 'diterima']);

        $applied = $reconciler->reconcile($snapshot, true);
        $this->assertSame(1, $applied['updated']);
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 501,
            'message_id' => 'reconcile-event-501',
            'status' => 'selesai',
            'sumber_pesanan' => 'gofood',
        ]);
        $this->assertSame(1, $reconciler->reconcile($snapshot, true)['unchanged']);
        $this->assertDatabaseCount('jurnal_penjualan', 1);

        $missing = $reconciler->reconcile([[
            'order_id' => 502,
            'order_created_event_id' => 'not-in-journal',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T10:00:00Z',
        ]], true);
        $this->assertSame(1, $missing['journal_missing']);
        $this->assertDatabaseCount('jurnal_penjualan', 1);
    }

    public function test_reconciliation_advances_status_timestamp_to_prevent_stale_event_regression(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'reconcile-event-601',
            'order_id' => 601,
            'nama_menu' => 'Ceker',
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'total' => 12000,
            'terjadi_pada' => '2026-11-01T10:00:00Z',
            'status' => 'selesai',
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T02:00:00Z',
        ]);
        $snapshot = [[
            'order_id' => 601,
            'order_created_event_id' => 'reconcile-event-601',
            'status' => 'selesai',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T03:00:00Z',
        ]];

        $result = app(ReconcileJournalStatuses::class)->reconcile($snapshot, true);

        $this->assertSame(1, $result['updated']);
        $this->assertSame('2026-11-02 03:00:00', JurnalPenjualan::sole()->status_updated_at->format('Y-m-d H:i:s'));
    }
}
