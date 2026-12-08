# Handover Checkpoint 2 — Layanan Pembukuan

Audit berdasarkan kode, konfigurasi, test dan snapshot runtime tanggal 28 November 2026. Tidak ada akun/transaksi atau perubahan migration/database yang dibuat.

## Gambaran, integrasi, dan URL

| Layanan | Repository / fungsi | URL | GET 28 Nov |
|---|---|---|---|
| Pesanan | /home/nazla/layanan-pesanan — POS, order, outbox | http://localhost:8082/kasir | 200 |
| Dapur | /home/nazla/layanan-dapur — consumer antrean | http://localhost:8083/login dan / | 200 dan 302 |
| Pembukuan | /home/nazla/layanan-pembukuan — jurnal/dashboard | http://localhost:8084/login dan / | 200 dan 200 |

Pesanan menerbitkan order.created melalui exchange seblak.events. Queue pembukuan.orders menerima salinan terpisah dari queue Dapur. Pembukuan dirancang mencatat satu baris per order. Tidak ada transaksi baru yang diuji end-to-end.

GET/curl bukan pemeriksaan visual browser; screenshot tidak tersedia. Dashboard root merespons 200 tanpa login pada snapshot, bertentangan dengan ekspektasi test akses dan perlu ditinjau.

## Menjalankan layanan

Urutan: Pesanan, Dapur, Pembukuan. Dari masing-masing direktori jalankan:

    docker compose config --quiet
    docker compose up -d

Saat audit, preflight ketiga repository gagal karena MYSQL_ROOT_PASSWORD wajib belum ada di environment lokal. Jangan jalankan up hingga pemilik environment menyiapkannya dan preflight lolos. Jangan menimpa .env atau mencatat secret di Git. Tidak ada container yang dijalankan/dihentikan.

Default Pembukuan: HTTP 8084, Vite 5177, MySQL host port 3311. Ia menggunakan external network layanan-pesanan_sail dan RabbitMQ host rabbitmq:5672. Compose mendefinisikan service pembukuan-consumer. Pada snapshot consumer berjalan di container aplikasi dan broker menunjukkan satu consumer. Periksa proses sebelum menambah consumer manual.

Setelah environment valid, periksa:

    docker ps --format 'table {{.Names}}\t{{.Status}}\t{{.Ports}}'
    curl -i http://localhost:8084/up

## Konfigurasi, role, akun

- Exchange seblak.events, queue pembukuan.orders, routing key order.created; kode juga memiliki DLQ.
- Role kode: pembukuan dan pemilik.
- AUTH_SHARED_ENABLED=false ada dalam Compose dan default config; nilai container aktif belum diverifikasi. Shared Auth harus tetap nonaktif.
- Username lokal belum terverifikasi. pembukuan@seblakngakak.local tidak terbukti sebagai akun. pembukuan-e2e@example.invalid adalah placeholder fixture, bukan akun lokal terkonfirmasi. Jangan menebak password atau menjalankan fixture pada DB biasa.
- MYSQL_ROOT_PASSWORD wajib untuk Compose; jangan menyimpan nilainya ke dokumen/repository.

## Status

### Selesai pada level kode/diperiksa
- Consumer, pencatatan jurnal per order, dashboard, filter, ekspor dan pengelolaan pengeluaran ada dalam kode; keberadaan kode tidak membuktikan semua fitur berjalan.
- total adalah total order; jumlah adalah jumlah agregat unit. harga_satuan dipertahankan sebagai kolom legacy nullable dan transaksi baru tidak mengisinya.
- Migration 2026_11_28_125132_make_harga_satuan_nullable_on_jurnal_penjualan_table.php belum diterapkan ke database live.

### Test otomatis
- Test terpilih pencatatan/consumer/status: 24 test/121 assertion lulus.
- Full PHPUnit dengan SQLite in-memory: 52 test, 48 lulus, 3 gagal, 1 error, 243 assertion.
- Gagal: BookkeepingAccessTest::test_guest_is_sent_to_login_and_kasir_role_is_forbidden (guest 200, ekspektasi redirect).
- Gagal: BookkeepingAccessTest::test_inactive_user_with_existing_session_is_denied_but_can_log_out (200, ekspektasi 403).
- Gagal: ExampleTest::test_the_application_returns_a_successful_response (200, ekspektasi redirect).
- Error: BookkeepingAccessTest::test_active_and_inactive_bearer_tokens_are_checked_and_revoked_tokens_are_rejected; setup membuat personal_access_tokens yang telah dibuat migration.
- Ini blocker. Test berjalan pada SQLite in-memory, bukan database live.

### Runtime dan yang belum diverifikasi
Login 200, dashboard root 200; status login/dashboard data belum terverifikasi. Health endpoint 200. Snapshot broker menunjukkan satu consumer dan queue kosong. Belum diuji login, token, role, dashboard visual, ekspor, rekonsiliasi, transaksi E2E, retry/DLQ, dan screenshot. Database live dan nilai Shared Auth container belum diverifikasi. Compose preflight gagal.

## Migration

Terdapat dua migration create jurnal_penjualan dalam source; urutan/status DB target perlu ditinjau sebelum setup baru. Migration baru untuk nullable harga_satuan belum dijalankan ke DB live. Pertahankan data historis; verifikasi urutan dan target sebelum penerapan. Jangan menjalankan migration saat startup tanpa pemeriksaan.

## Pekerjaan lanjutan

1. Selesaikan 3 kegagalan dan 1 error suite Pembukuan; periksa perbedaan respons root runtime dan test.
2. Siapkan environment hingga Compose preflight berhasil.
3. Konfirmasi akun sah; uji login, token, role, 401/403 dan revoke.
4. Tinjau dashboard di browser dan ambil screenshot.
5. Verifikasi riwayat migration dan database target; terapkan migration nullable hanya setelah disetujui.
6. Dengan persetujuan/data terisolasi, uji satu transaksi Pesanan dan cocokkan order ID, jumlah, total dan satu baris jurnal.
7. Uji idempotensi, status, ekspor, rekonsiliasi, error dan DLQ.
8. Susun laporan Checkpoint 2 dengan status kode/test/runtime terpisah.

## Catatan Git

Branch main, commit terakhir 11ebdf5. Banyak modifikasi tracked dan file untracked sudah ada sebelumnya, termasuk kode, migration, Compose dan test. Periksa git status --short dan pertahankan semuanya. Dokumen ini baru/untracked. Tidak ada staging, commit atau push.

