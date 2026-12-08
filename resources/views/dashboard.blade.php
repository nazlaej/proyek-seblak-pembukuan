<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#7f1915">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Warung Seblak Ngakak · Pembukuan</title>
    <style>
        :root { color-scheme: light; --ink:#293945; --muted:#74818a; --line:#dce6eb; --paper:#fffefa; --canvas:#f3f7f8; --brand:#456d88; --accent:#c5a16e; }
        * { box-sizing:border-box; }
        body { margin:0; background:radial-gradient(ellipse at 90% 0%,#e2edf3 0,transparent 30%),var(--canvas); color:var(--ink); font:15px/1.5 Inter,ui-sans-serif,system-ui,sans-serif; }
        button,input,select,textarea { font:inherit; }
        button { border:0; border-radius:10px; background:var(--brand); color:white; padding:10px 14px; font-weight:700; cursor:pointer; }
        button:hover { background:#345c78; }
        button:disabled { cursor:wait; opacity:.6; }
        input,select,textarea { width:100%; border:1px solid #e5cfb7; border-radius:9px; padding:10px 11px; color:var(--ink); background:white; }
        :focus-visible { outline:3px solid #ed8b2460; outline-offset:2px; }
        .shell { min-height:100vh; display:grid; grid-template-columns:245px minmax(0,1fr); }
        aside { position:sticky; top:0; height:100vh; padding:24px 16px; background:linear-gradient(180deg,#edf4f7,#f8f7f2); border-right:1px solid var(--line); }
        .brand { padding:4px 8px 24px; }
        .brand img { width:100%; max-width:200px; border-radius:12px; }
        .brand p { margin:10px 0 0; color:var(--muted); font-size:13px; }
        nav { display:grid; gap:5px; }
        nav a { padding:10px 12px; border-radius:9px; color:#57453c; text-decoration:none; font-weight:650; }
        nav a:hover { color:var(--brand); background:#e5eff4; }
        .logout { position:absolute; bottom:22px; left:20px; right:20px; }
        main { min-width:0; padding:28px clamp(16px,3vw,38px) 36px; }
        .topline { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:22px; padding:15px 18px; border:1px solid #ffffffd4; border-radius:20px; background:#fffefae0; box-shadow:0 8px 24px #304c5d0b; backdrop-filter:blur(12px); }
        .service-heading { display:flex; align-items:center; gap:15px; min-width:0; }
        .header-logo { width:clamp(130px,14vw,165px); height:auto; }
        .service-divider { height:42px; border-left:1px solid var(--line); }
        .service-kicker { margin:0; color:#7894a3; font-size:10px; font-weight:800; letter-spacing:.17em; text-transform:uppercase; }
        .topline h1 { margin:0; font-size:clamp(23px,3vw,32px); letter-spacing:-.03em; }
        .topline p { margin:4px 0 0; color:var(--muted); }
        .live { color:#527a42; font-size:13px; }
        .filters,.panel,.metric { background:var(--paper); border:1px solid var(--line); border-radius:18px; box-shadow:0 8px 26px #68291608; }
        .filters { display:flex; align-items:end; flex-wrap:wrap; gap:12px; padding:16px; margin-bottom:18px; }
        .filters label,.expense-form label { display:grid; gap:5px; color:var(--muted); font-size:12px; font-weight:700; }
        .filter-actions { display:flex; gap:8px; }
        .button-light { background:#e8f0f3; color:#3d637b; }
        .button-light:hover { background:#dbe8ee; }
        .metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:13px; margin-bottom:18px; }
        .metric { min-width:0; padding:18px; border-top:3px solid var(--accent); }
        .metric span { display:block; color:var(--muted); font-size:12px; font-weight:750; text-transform:uppercase; letter-spacing:.05em; }
        .metric strong { display:block; margin-top:6px; font-size:clamp(20px,2.2vw,29px); overflow-wrap:anywhere; }
        .metric small { display:block; margin-top:3px; color:var(--muted); }
        .panel { padding:20px; margin-bottom:18px; scroll-margin-top:18px; }
        .panel-head { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
        .panel h2 { margin:0; font-size:18px; }
        .panel-head p { margin:4px 0 0; color:var(--muted); font-size:13px; }
        .chart-legend { display:flex; gap:16px; color:var(--muted); font-size:12px; }
        .legend-dot { display:inline-block; width:9px; height:9px; margin-right:5px; border-radius:50%; background:#5f8ba3; }
        .legend-dot.cost { background:#c5a16e; }
        .chart { display:flex; align-items:stretch; gap:10px; min-height:220px; overflow-x:auto; padding:12px 4px 0; }
        .chart-item { display:flex; min-width:54px; flex:1; flex-direction:column; align-items:center; justify-content:flex-end; gap:8px; }
        .bars { display:flex; width:100%; height:170px; align-items:flex-end; justify-content:center; gap:5px; border-bottom:1px solid var(--line); }
        .bar { width:min(28px,40%); min-height:2px; border-radius:6px 6px 0 0; }
        .bar.sales { background:linear-gradient(#7fa8bd,#456d88); }
        .bar.expense { background:linear-gradient(#e4c895,#b9945f); }
        .chart-label { max-width:74px; overflow:hidden; color:var(--muted); font-size:11px; text-overflow:ellipsis; white-space:nowrap; }
        .table-wrap { overflow-x:auto; border:1px solid var(--line); border-radius:12px; }
        table { width:100%; border-collapse:collapse; font-size:13px; }
        th,td { padding:11px 10px; border-bottom:1px solid #f3e7d9; text-align:left; vertical-align:top; }
        th { background:#edf3f6; color:var(--muted); font-size:11px; text-transform:uppercase; white-space:nowrap; }
        tr:last-child td { border-bottom:0; }
        .num { text-align:right; white-space:nowrap; }
        .status { display:inline-block; padding:3px 8px; border-radius:999px; background:#f5ecd9; font-size:11px; font-weight:750; }
        .muted { color:var(--muted); }
        .empty,.error { padding:22px; text-align:center; color:var(--muted); }
        .error { margin:0 0 14px; border-radius:10px; color:#a12820; background:#fff0ee; }
        .success { margin:10px 0; padding:10px 13px; border:1px solid #cfe5d1; border-radius:10px; background:#eef8ef; color:#32623a; }
        .expense-tools { display:flex; flex-wrap:wrap; gap:9px; align-items:end; margin-bottom:14px; }
        .expense-tools label { display:grid; gap:4px; color:var(--muted); font-size:12px; }
        .expense-tools input,.expense-tools select { min-width:150px; }
        .expense-form { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; padding:15px; margin-bottom:16px; border:1px solid var(--line); border-radius:12px; background:#fff9f0; }
        .expense-form .wide { grid-column:span 2; }
        .expense-form .form-actions { display:flex; align-items:end; gap:8px; }
        .actions { display:flex; flex-wrap:wrap; gap:6px; }
        .actions button { padding:7px 9px; font-size:12px; }
        .danger { background:#a72e28; }
        .pagination { display:flex; justify-content:center; padding-top:14px; }
        .totals-inline { display:flex; flex-wrap:wrap; gap:16px; color:var(--muted); font-size:13px; }
        .totals-inline strong { color:var(--ink); }
        .disclaimer { margin:0; color:var(--muted); font-size:12px; }
        @media (max-width:1050px) { .shell { grid-template-columns:190px minmax(0,1fr); } aside { padding:18px 12px; } .metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media (max-width:720px) { .shell { display:block; } aside { position:static; width:100%; height:auto; padding:12px 14px; border-right:0; border-bottom:1px solid var(--line); } .brand { display:flex; align-items:center; gap:12px; padding:0 0 10px; } .brand img { width:118px; } .brand p { margin:0; } nav { display:flex; overflow:auto; } nav a { white-space:nowrap; } .logout { position:static; margin-top:8px; } main { padding:20px 13px; } }
        @media (max-width:520px) { .topline { align-items:flex-start; } .metrics { gap:8px; } .metric { padding:12px; } .filters { align-items:stretch; } .filters label { flex:1 1 130px; } .filter-actions { width:100%; } .filter-actions button { flex:1; } .expense-form { grid-template-columns:1fr 1fr; } .expense-form .wide { grid-column:span 2; } .panel { padding:14px; } }
        /* Modal konfirmasi keluar */
        .logout-dialog{position:fixed;inset:0;width:min(460px,calc(100vw - 28px));max-width:460px;max-height:calc(100vh - 28px);margin:auto;padding:0;border:1px solid #dce6eb;border-radius:26px;background:linear-gradient(160deg,#fffefa,#f2f7f9);color:#293945;box-shadow:0 34px 90px #1d33424d,0 3px 10px #1d334218;overflow:auto}
        .logout-dialog::backdrop{position:fixed;inset:0;background:rgba(11,22,30,.5);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}
        .logout-dialog__body{display:grid;justify-items:center;gap:8px;padding:32px 30px 28px;text-align:center}
        .logout-dialog__icon{display:grid;place-items:center;width:58px;height:58px;margin-bottom:6px;border-radius:50%;background:#e8f0f3;color:#3d637b;box-shadow:inset 0 0 0 1px #d3e2ea}
        .logout-dialog__title{margin:0;font-size:21px;font-weight:800;letter-spacing:-.01em}
        .logout-dialog__text{margin:0;color:#74818a;font-size:14px;line-height:1.6}
        .logout-dialog__actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;width:100%;margin-top:18px}
        .logout-dialog__cancel,.logout-dialog__confirm{min-height:46px;border-radius:13px;font:inherit;font-weight:750;cursor:pointer;transition:transform .15s,box-shadow .15s,background .15s}
        .logout-dialog__cancel{border:1px solid #dce6eb;background:#fff;color:#3d637b}
        .logout-dialog__cancel:hover{background:#eef5f8;color:#2f5369}
        .logout-dialog__confirm{border:0;background:linear-gradient(115deg,#b3352c,#a72e28);color:#fff;box-shadow:0 8px 20px #a72e2833}
        .logout-dialog__confirm:hover{background:linear-gradient(115deg,#992c24,#8a2520)}
        .logout-dialog__cancel:focus-visible,.logout-dialog__confirm:focus-visible{outline:3px solid #456d8866;outline-offset:2px}
        @media(max-width:420px){.logout-dialog__body{padding:26px 20px 22px}.logout-dialog__actions{grid-template-columns:1fr}.logout-dialog__title{font-size:19px}}
    </style>
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand"><img src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak"><p>Pembukuan<br><strong>Ringkasan keuangan</strong></p></div>
        <nav aria-label="Navigasi pembukuan">
            <a href="#ringkasan">Ringkasan</a><a href="#grafik">Grafik</a><a href="#transaksi">Transaksi</a><a href="#pengeluaran">Pengeluaran</a><a href="#laporan">Laporan</a>
        </nav>
        <button id="logoutButton" class="button-light logout" type="button">Keluar</button>
    </aside>
    <main>
        <header class="topline"><div class="service-heading"><img src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak" class="header-logo"><span class="service-divider" aria-hidden="true"></span><div><p class="service-kicker">Laporan · Keuangan</p><h1>Keuangan Warung</h1><p>Omzet pesanan dan biaya operasional yang dicatat</p></div></div><span id="liveState" class="live" role="status">Memuat data…</span></header>
        <p id="errorState" class="error" role="alert" hidden></p>
        <form id="periodForm" class="filters" aria-label="Filter periode laporan">
            <label>Dari tanggal<input type="date" name="dari" id="dateFrom"></label>
            <label>Sampai tanggal<input type="date" name="sampai" id="dateTo"></label>
            <label>Status transaksi<select name="status" id="statusFilter"><option value="semua">Semua status</option><option value="menunggu">Menunggu</option><option value="diterima">Diterima</option><option value="dimasak">Dimasak</option><option value="siap">Siap</option><option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option></select></label>
            <label>Metode pembayaran<select name="metode_pembayaran" id="paymentMethodFilter"><option value="">Semua metode</option><option value="belum_tercatat">Belum tercatat</option><option value="tunai">Tunai</option><option value="QRIS">QRIS</option></select></label>
            <label>Sumber pesanan<select name="sumber_pesanan" id="orderSourceFilter"><option value="">Semua sumber</option><option value="belum_tercatat">Belum tercatat</option></select></label>
            <div class="filter-actions"><button type="submit">Terapkan</button><button type="button" id="monthButton" class="button-light">Bulan ini</button><button type="button" id="todayButton" class="button-light">Hari ini</button></div>
            <p class="disclaimer">Filter tanggal, status, metode pembayaran, dan sumber pesanan mengatur tabel serta ekspor. Pesanan batal tidak masuk omzet.</p>
        </form>
        <section id="ringkasan" class="metrics" aria-label="Ringkasan keuangan">
            <article class="metric"><span>Total omzet</span><strong id="totalOmzet">Rp 0</strong><small>Pesanan batal dikecualikan</small></article>
            <article class="metric"><span>Jumlah transaksi</span><strong id="jumlahTransaksi">0</strong><small>Per pesanan yang tercatat</small></article>
            <article class="metric"><span>Total pengeluaran</span><strong id="totalPengeluaran">Rp 0</strong><small id="expensePeriod">Menurut tanggal pengeluaran</small></article>
            <article class="metric"><span>Laba bersih sementara</span><strong id="labaBersih">Rp 0</strong><small>Omzet dikurangi pengeluaran tercatat</small></article>
        </section>
        <section id="grafik" class="panel" aria-labelledby="chartTitle">
            <div class="panel-head"><div><h2 id="chartTitle">Omzet dan pengeluaran</h2><p>Rangkuman memakai rentang tanggal yang dipilih</p></div><div class="chart-legend"><span><i class="legend-dot"></i>Omzet</span><span><i class="legend-dot cost"></i>Pengeluaran</span></div></div>
            <div id="chart" class="chart" aria-label="Grafik omzet dan pengeluaran"></div>
        </section>
        <section id="transaksi" class="panel" aria-labelledby="transactionsTitle">
            <div class="panel-head"><div><h2 id="transactionsTitle">Rincian transaksi</h2><p id="journalSummary">Memuat jurnal…</p></div></div>
                <div class="table-wrap"><table><thead><tr><th>Waktu transaksi</th><th>Perubahan status</th><th>No. pesanan</th><th>Menu</th><th class="num">Jumlah</th><th class="num">Total</th><th>Status</th><th>Metode pembayaran</th><th>Sumber pesanan</th><th>Catatan batal</th></tr></thead><tbody id="journalBody"><tr><td colspan="10" class="empty">Memuat transaksi…</td></tr></tbody></table></div>
            <div class="pagination"><button id="moreJournal" class="button-light" type="button" hidden>Muat transaksi berikutnya</button></div>
        </section>
        <section id="pengeluaran" class="panel" aria-labelledby="expensesTitle">
            <div class="panel-head"><div><h2 id="expensesTitle">Pengeluaran operasional</h2><p>Catat biaya berdasarkan tanggal pengeluaran.</p></div><button id="newExpense" type="button">Tambah pengeluaran</button></div>
            <p id="expenseError" class="error" role="alert" hidden></p>
            <p id="expenseSuccess" class="success" role="status" hidden></p>
            <form id="expenseForm" class="expense-form" hidden>
                <input type="hidden" name="id">
                <label>Tanggal pengeluaran<input name="tanggal" type="date" required></label>
                <label>Nama/keterangan<input name="nama" maxlength="160" required></label>
                <label>Kategori<input name="kategori" list="expenseCategories" maxlength="80" required><datalist id="expenseCategories"></datalist></label>
                <label>Nominal (Rp)<input name="nominal" type="number" min="1" step="1" required></label>
                <label class="wide">Catatan tambahan<textarea name="catatan" rows="2" maxlength="2000"></textarea></label>
                <div class="form-actions"><button type="submit">Simpan</button><button type="button" id="cancelExpense" class="button-light">Batal</button></div>
            </form>
            <div class="expense-tools">
                <label>Cari<input id="expenseSearch" type="search" placeholder="Nama atau catatan"></label>
                <label>Filter kategori<select id="expenseCategory"><option value="">Semua kategori</option></select></label>
                <div class="totals-inline"><span>Hari ini <strong id="dailyExpenses">Rp 0</strong></span><span>Bulan ini <strong id="monthlyExpenses">Rp 0</strong></span><span>Periode filter <strong id="filteredExpenses">Rp 0</strong></span></div>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Pengeluaran</th><th>Kategori</th><th class="num">Nominal</th><th>Dicatat</th><th>Catatan</th><th>Aksi</th></tr></thead><tbody id="expenseBody"><tr><td colspan="7" class="empty">Memuat pengeluaran…</td></tr></tbody></table></div>
            <div class="pagination"><button id="moreExpenses" class="button-light" type="button" hidden>Muat pengeluaran berikutnya</button></div>
        </section>
        <section id="laporan" class="panel">
            <div class="panel-head"><div><h2>Laporan keuangan</h2><p>Unduh transaksi dan pengeluaran sebagai file CSV terpisah yang kompatibel dengan Excel.</p></div><div><a id="exportLink" href="{{ route('pembukuan.export') }}"><button type="button">Ekspor transaksi CSV</button></a> <a id="expenseExportLink" href="{{ route('pembukuan.export-expenses') }}"><button class="button-light" type="button">Ekspor pengeluaran CSV</button></a></div></div>
            <p class="disclaimer">Laba bersih sementara hanya mengurangi pengeluaran yang dicatat di aplikasi. Biaya lain yang belum dicatat belum diperhitungkan.</p>
        </section>
    </main>
</div>
    <dialog id="logoutConfirmation" class="logout-dialog" role="dialog" aria-modal="true" aria-labelledby="logoutConfirmationTitle">
        <div class="logout-dialog__body">
            <span class="logout-dialog__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></span>
            <h2 id="logoutConfirmationTitle" class="logout-dialog__title">Konfirmasi keluar</h2>
            <p class="logout-dialog__text">Yakin ingin keluar dari akun?</p>
            <div class="logout-dialog__actions">
                <button id="cancelLogout" type="button" class="logout-dialog__cancel" autofocus>Batal</button>
                <button id="confirmLogout" type="button" class="logout-dialog__confirm">Ya, Keluar</button>
            </div>
        </div>
    </dialog>
<script>
    const rupiah = new Intl.NumberFormat('id-ID');
    const money = value => 'Rp ' + rupiah.format(Number(value || 0));
    const timeFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'short', timeStyle: 'short' });
    const waktu = new Intl.DateTimeFormat('id-ID', { dateStyle: 'short', timeStyle: 'medium' });
    const shortDate = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', timeZone: 'Asia/Jakarta' });
    function journalLabel(journal) {
        const number = journal.daily_number ? `#${journal.daily_number}` : (journal.order_id != null ? `#${journal.order_id}` : '—');
        const date = journal.terjadi_pada ? shortDate.format(new Date(journal.terjadi_pada)) : null;
        return date ? `${number} · ${date}` : number;
    }
    const periodForm = document.getElementById('periodForm');
    const expenseForm = document.getElementById('expenseForm');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const expensesById = new Map();
    let journalCursor = null;
    let expenseCursor = null;

    function periodParams(includeStatus = false) {
        const params = new URLSearchParams({ dari: periodForm.elements.dari.value, sampai: periodForm.elements.sampai.value });
        if (includeStatus && periodForm.elements.status.value !== 'semua') params.set('status', periodForm.elements.status.value);
        if (includeStatus && periodForm.elements.metode_pembayaran.value) params.set('metode_pembayaran', periodForm.elements.metode_pembayaran.value);
        if (includeStatus && periodForm.elements.sumber_pesanan.value) params.set('sumber_pesanan', periodForm.elements.sumber_pesanan.value);
        return params;
    }

    function updateExportLink() {
        document.getElementById('exportLink').href = `{{ route('pembukuan.export') }}?${periodParams(true)}`;
        const expenseParams = periodParams();
        const search = document.getElementById('expenseSearch').value;
        const category = document.getElementById('expenseCategory').value;
        if (search) expenseParams.set('q', search);
        if (category) expenseParams.set('kategori', category);
        document.getElementById('expenseExportLink').href = `{{ route('pembukuan.export-expenses') }}?${expenseParams}`;
    }

    function setExpenseFeedback(message = '', type = 'success') {
        const error = document.getElementById('expenseError');
        const success = document.getElementById('expenseSuccess');
        error.hidden = type !== 'error' || !message;
        success.hidden = type !== 'success' || !message;
        error.textContent = type === 'error' ? message : '';
        success.textContent = type === 'success' ? message : '';
    }

    const pembukuanToken = localStorage.getItem('pembukuan_token');

    if (!pembukuanToken) {
        window.location.href = '{{ route('pembukuan.login') }}';
    }

    async function requestJson(url, options = {}) {
        const headers = { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf } : {}), ...(options.headers || {}) };
        if (pembukuanToken) {
            headers.Authorization = 'Bearer ' + pembukuanToken;
        }
        const response = await fetch(url, { ...options, headers });
        const data = await response.json().catch(() => ({}));
        if (response.status === 401) {
            localStorage.removeItem('pembukuan_token');
            localStorage.removeItem('pembukuan_user');
            window.location.href = '{{ route('pembukuan.login') }}';
            throw new Error('Sesi berakhir. Silakan masuk kembali.');
        }
        if (!response.ok) {
            const validation = Object.values(data.errors || {}).flat().join(' ');
            throw new Error(validation || data.message || 'Permintaan gagal.');
        }
        return data;
    }

    function renderChart(points) {
        const chart = document.getElementById('chart');
        chart.replaceChildren();
        if (!points.length) {
            const empty = document.createElement('p'); empty.className = 'empty'; empty.textContent = 'Belum ada omzet atau pengeluaran pada periode ini.'; chart.append(empty); return;
        }
        const max = Math.max(1, ...points.flatMap(point => [point.omzet, point.pengeluaran]));
        points.forEach(point => {
            const item = document.createElement('div'); item.className = 'chart-item';
            const bars = document.createElement('div'); bars.className = 'bars';
            [['sales', point.omzet], ['expense', point.pengeluaran]].forEach(([kind, amount]) => {
                const bar = document.createElement('div'); bar.className = `bar ${kind}`;
                bar.style.height = `${Math.max(amount ? 4 : 2, amount / max * 100)}%`;
                bar.title = `${kind === 'sales' ? 'Omzet' : 'Pengeluaran'} ${money(amount)}`;
                bars.append(bar);
            });
            const label = document.createElement('span'); label.className = 'chart-label'; label.textContent = point.periode;
            item.append(bars, label); chart.append(item);
        });
    }

    function paymentMethodLabel(method) {
        if (!method) return 'Belum tercatat';
        if (String(method).toLowerCase() === 'tunai') return 'Tunai';
        if (String(method).toLowerCase() === 'qris') return 'QRIS';
        return String(method);
    }

    function orderSourceLabel(source) {
        if (!source) return 'Belum tercatat';
        const labels = { lokal: 'Kasir/Offline', whatsapp: 'WhatsApp', gofood: 'GoFood', shopee: 'Shopee' };
        return labels[String(source).toLowerCase()] || 'Sumber lainnya (' + source + ')';
    }

    function populateJournalFilter(id, values, allLabel, formatLabel) {
        const select = document.getElementById(id);
        const selected = select.value;
        const options = [new Option(allLabel, ''), new Option('Belum tercatat', 'belum_tercatat')];
        values.filter(value => value && value !== 'belum_tercatat').forEach(value => options.push(new Option(formatLabel(value), value)));
        select.replaceChildren(...options);
        select.value = selected;
    }

    function renderJournal(rows, append = false) {
        const body = document.getElementById('journalBody');
        if (!append) body.replaceChildren();
        if (!rows.length && !append) {
            const row = document.createElement('tr'); const cell = document.createElement('td');
            cell.colSpan = 10; cell.className = 'empty'; cell.textContent = 'Belum ada transaksi untuk periode ini.'; row.append(cell); body.append(row); return;
        }
        rows.forEach(journal => {
            const row = document.createElement('tr');
            const values = [journal.terjadi_pada ? timeFormat.format(new Date(journal.terjadi_pada)) : '—', journal.status_updated_at ? waktu.format(new Date(journal.status_updated_at)) : '—', journalLabel(journal), journal.nama_menu, rupiah.format(journal.jumlah || 0), money(journal.status === 'dibatalkan' ? 0 : journal.total), journal.status || '—', paymentMethodLabel(journal.metode_pembayaran), orderSourceLabel(journal.sumber_pesanan), journal.status === 'dibatalkan' ? journal.alasan_pembatalan || '—' : '—'];
            values.forEach((value, index) => {
                const cell = document.createElement('td'); cell.textContent = value ?? '—';
                if ([4, 5].includes(index)) cell.className = 'num';
                if (index === 6) { const badge = document.createElement('span'); badge.className = 'status'; badge.textContent = cell.textContent; cell.replaceChildren(badge); }
                row.append(cell);
            });
            body.append(row);
        });
    }

    function renderExpenses(rows, append = false) {
        const body = document.getElementById('expenseBody');
        if (!append) { body.replaceChildren(); expensesById.clear(); }
        if (!rows.length && !append) {
            const row = document.createElement('tr'); const cell = document.createElement('td'); cell.colSpan = 7; cell.className = 'empty'; cell.textContent = 'Belum ada pengeluaran pada periode ini.'; row.append(cell); body.append(row); return;
        }
        rows.forEach(expense => {
            expensesById.set(String(expense.id), expense);
            const row = document.createElement('tr');
            const values = [expense.tanggal, expense.nama, expense.kategori, money(expense.nominal), timeFormat.format(new Date(expense.created_at)), expense.catatan || '—'];
            values.forEach((value, index) => { const cell = document.createElement('td'); cell.textContent = value; if (index === 3) cell.className = 'num'; row.append(cell); });
            const actions = document.createElement('td'); actions.className = 'actions';
            const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'button-light'; edit.textContent = 'Edit'; edit.addEventListener('click', () => editExpense(expense));
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'danger'; remove.textContent = 'Hapus'; remove.addEventListener('click', () => deleteExpense(expense));
            actions.append(edit, remove); row.append(actions); body.append(row);
        });
    }

    async function loadJournal(cursor = null, append = false) {
        const params = periodParams(true); if (cursor) params.set('cursor', cursor);
        const data = await requestJson(`{{ route('pembukuan.jurnal') }}?${params}`);
        populateJournalFilter('paymentMethodFilter', data.metode_pembayaran_options || [], 'Semua metode', paymentMethodLabel);
        populateJournalFilter('orderSourceFilter', data.sumber_pesanan_options || [], 'Semua sumber', orderSourceLabel);
        renderJournal(data.baris, append);
        journalCursor = data.next_cursor;
        document.getElementById('moreJournal').hidden = !journalCursor;
        document.getElementById('journalSummary').textContent = `${rupiah.format(data.jumlah_transaksi)} transaksi dalam periode · tabel mengikuti filter transaksi`;
    }

    async function loadExpenses(cursor = null, append = false) {
        updateExportLink();
        const params = periodParams();
        if (document.getElementById('expenseSearch').value) params.set('q', document.getElementById('expenseSearch').value);
        if (document.getElementById('expenseCategory').value) params.set('kategori', document.getElementById('expenseCategory').value);
        if (cursor) params.set('cursor', cursor);
        const data = await requestJson(`{{ route('pengeluaran.index') }}?${params}`);
        renderExpenses(data.pengeluaran, append);
        expenseCursor = data.next_cursor;
        document.getElementById('moreExpenses').hidden = !expenseCursor;
        document.getElementById('dailyExpenses').textContent = money(data.total_harian);
        document.getElementById('monthlyExpenses').textContent = money(data.total_bulanan);
        document.getElementById('filteredExpenses').textContent = money(data.total_filter);
        const category = document.getElementById('expenseCategory');
        const selected = category.value;
        category.replaceChildren(new Option('Semua kategori', ''));
        document.getElementById('expenseCategories').replaceChildren();
        data.kategori.forEach(name => { category.add(new Option(name, name)); const option = document.createElement('option'); option.value = name; document.getElementById('expenseCategories').append(option); });
        category.value = selected;
    }

    async function loadAll() {
        document.getElementById('liveState').textContent = 'Memuat data…';
        document.getElementById('errorState').hidden = true;
        updateExportLink();
        try {
            const finance = await requestJson(`{{ route('pembukuan.keuangan') }}?${periodParams()}`);
            document.getElementById('totalOmzet').textContent = money(finance.total_omzet);
            document.getElementById('jumlahTransaksi').textContent = rupiah.format(finance.jumlah_transaksi);
            document.getElementById('totalPengeluaran').textContent = money(finance.total_pengeluaran);
            document.getElementById('labaBersih').textContent = money(finance.laba_bersih);
            document.getElementById('expensePeriod').textContent = `${finance.dari} sampai ${finance.sampai}`;
            renderChart(finance.grafik);
            await Promise.all([loadJournal(), loadExpenses()]);
            document.getElementById('liveState').textContent = `Diperbarui ${new Date().toLocaleTimeString('id-ID')}`;
        } catch (error) {
            document.getElementById('liveState').textContent = 'Data belum diperbarui';
            document.getElementById('errorState').textContent = error.message;
            document.getElementById('errorState').hidden = false;
        }
    }

    function editExpense(expense) {
        setExpenseFeedback();
        expenseForm.hidden = false;
        expenseForm.elements.id.value = expense.id;
        ['tanggal', 'nama', 'kategori', 'nominal', 'catatan'].forEach(field => { expenseForm.elements[field].value = expense[field] ?? ''; });
        expenseForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    async function deleteExpense(expense) {
        if (!window.confirm(`Hapus pengeluaran “${expense.nama}” sebesar ${money(expense.nominal)}?`)) return;
        try {
            await requestJson(`{{ url('/dashboard/pengeluaran') }}/${expense.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf } });
            setExpenseFeedback(`Pengeluaran “${expense.nama}” berhasil dihapus.`);
            await loadAll();
        } catch (error) {
            setExpenseFeedback(error.message, 'error');
        }
    }

    const today = new Date();
    const isoDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    document.getElementById('dateFrom').value = isoDate(new Date(today.getFullYear(), today.getMonth(), 1));
    document.getElementById('dateTo').value = isoDate(today);
    document.getElementById('newExpense').addEventListener('click', () => {
        setExpenseFeedback();
        expenseForm.reset(); expenseForm.elements.id.value = ''; expenseForm.elements.tanggal.value = isoDate(new Date()); expenseForm.hidden = false; expenseForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    document.getElementById('cancelExpense').addEventListener('click', () => { expenseForm.hidden = true; expenseForm.reset(); setExpenseFeedback(); });
    expenseForm.addEventListener('submit', async event => {
        event.preventDefault();
        const id = expenseForm.elements.id.value;
        const payload = Object.fromEntries(new FormData(expenseForm).entries()); delete payload.id;
        payload.nominal = Number(payload.nominal);
        const submitButton = expenseForm.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = id ? 'Menyimpan perubahan…' : 'Menyimpan…';
        setExpenseFeedback();
        try {
            await requestJson(id ? `{{ url('/dashboard/pengeluaran') }}/${id}` : `{{ route('pengeluaran.store') }}`, { method: id ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(payload) });
            expenseForm.hidden = true;
            expenseForm.reset();
            setExpenseFeedback(id
                ? `Perubahan pengeluaran “${payload.nama}” berhasil disimpan.`
                : `Pengeluaran “${payload.nama}” sebesar ${money(payload.nominal)} berhasil disimpan.`);
            await loadAll();
        } catch (error) {
            setExpenseFeedback(error.message, 'error');
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Simpan';
        }
    });
    periodForm.addEventListener('submit', event => { event.preventDefault(); loadAll(); });
    document.getElementById('monthButton').addEventListener('click', () => { const date = new Date(); periodForm.elements.dari.value = isoDate(new Date(date.getFullYear(), date.getMonth(), 1)); periodForm.elements.sampai.value = isoDate(date); loadAll(); });
    document.getElementById('todayButton').addEventListener('click', () => { const date = isoDate(new Date()); periodForm.elements.dari.value = date; periodForm.elements.sampai.value = date; loadAll(); });
    ['statusFilter', 'paymentMethodFilter', 'orderSourceFilter'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => { updateExportLink(); loadJournal(); });
    });
    document.getElementById('expenseSearch').addEventListener('search', () => loadExpenses());
    document.getElementById('expenseSearch').addEventListener('change', () => loadExpenses());
    document.getElementById('expenseCategory').addEventListener('change', () => loadExpenses());
    document.getElementById('moreJournal').addEventListener('click', () => loadJournal(journalCursor, true));
    document.getElementById('moreExpenses').addEventListener('click', () => loadExpenses(expenseCursor, true));
    const logoutButton = document.getElementById('logoutButton');
    if (logoutButton) {
        logoutButton.addEventListener('click', () => document.getElementById('logoutConfirmation').showModal());
        document.getElementById('cancelLogout').addEventListener('click', () => document.getElementById('logoutConfirmation').close());
        document.getElementById('confirmLogout').addEventListener('click', async () => {
            try {
                await requestJson('{{ route('pembukuan.api.logout') }}', { method: 'POST' });
            } catch {}
            localStorage.removeItem('pembukuan_token');
            localStorage.removeItem('pembukuan_user');
            window.location.href = '{{ route('pembukuan.login') }}';
        });
    }
    loadAll();
    window.setInterval(loadAll, 30000);
</script>
</body>
</html>
