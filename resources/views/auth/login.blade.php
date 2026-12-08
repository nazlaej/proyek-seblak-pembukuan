<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#edf4f8">
    <title>Masuk · Pembukuan · Warung Seblak Ngakak</title>
    <style>
        :root{color-scheme:light;--ink:#293945;--muted:#74818a;--line:#dce6eb;--paper:#fffefa;--blue:#507c99;--blue-dark:#345c78;--champagne:#c5a16e}
        *{box-sizing:border-box}body{min-height:100vh;margin:0;padding:20px;background:radial-gradient(ellipse at 8% 5%,#dae9f2 0,transparent 36%),radial-gradient(ellipse at 90% 90%,#f0e6d4 0,transparent 30%),#f4f7f8;color:var(--ink);font:15px/1.5 Inter,ui-sans-serif,system-ui,sans-serif}
        .page{display:flex;min-height:calc(100vh - 40px);max-width:1200px;margin:auto;flex-direction:column;gap:24px}
        .topbar{display:flex;align-items:center;gap:18px;padding:14px 20px;border:1px solid #ffffffd1;border-radius:20px;background:#ffffffb8;box-shadow:0 8px 28px #334c5c0b;backdrop-filter:blur(14px)}
        .logo{width:clamp(135px,17vw,180px);height:auto}.divider{height:42px;border-left:1px solid var(--line)}.service-kicker,.eyebrow{margin:0;color:#69879a;font-size:10px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}.service-name{margin:1px 0 0;font-size:17px;font-weight:850;letter-spacing:-.02em}.service-description{margin:0;color:var(--muted);font-size:12px}
        .card{display:grid;min-height:0;flex:1;grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);overflow:hidden;border:1px solid #fff;border-radius:30px;background:#fffefaed;box-shadow:0 28px 80px #334d5e14;backdrop-filter:blur(14px)}
        .visual{position:relative;display:flex;min-height:510px;flex-direction:column;justify-content:center;overflow:hidden;padding:clamp(30px,5vw,60px);background:linear-gradient(145deg,#e5eef4,#edf3f5 58%,#f5eee1)}
        .visual:before,.visual:after{position:absolute;border:1px solid #7696a51e;border-radius:50%;content:""}.visual:before{right:-110px;top:-135px;width:390px;height:390px}.visual:after{bottom:-190px;left:-75px;width:430px;height:430px}
        .visual h1{position:relative;z-index:1;max-width:480px;margin:22px 0 0;color:#2e485a;font-size:clamp(31px,4vw,46px);font-weight:900;letter-spacing:-.045em;line-height:1.07}.visual p{position:relative;z-index:1;max-width:400px;margin:12px 0 0;color:#687e8b;line-height:1.7}
        .chart-illustration{position:relative;z-index:1;width:min(100%,360px);margin:34px auto 0;filter:drop-shadow(0 14px 18px #46637518)}
        .form-panel{display:flex;align-items:center;justify-content:center;padding:clamp(26px,5vw,60px)}.form-inner{width:100%;max-width:390px}.form-inner h2{margin:7px 0 0;font-size:28px;font-weight:900;letter-spacing:-.04em}.form-intro{margin:7px 0 0;color:var(--muted);font-size:13px;line-height:1.7}
        form{display:grid;gap:18px;margin-top:28px}label{display:grid;gap:7px;color:#455b68;font-size:13px;font-weight:750}input{width:100%;min-height:48px;padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff;color:var(--ink);font:inherit;outline:none;transition:border-color .18s,box-shadow .18s}input:focus{border-color:#7899ae;box-shadow:0 0 0 4px #abc6d526}.password-wrap{position:relative}.password-wrap input{padding-right:104px}.toggle{position:absolute;top:5px;right:5px;min-height:38px;padding:8px 11px;border:0;border-radius:9px;background:#edf3f5;color:#527286;font-size:11px;font-weight:800;cursor:pointer}.toggle:hover{background:#e3edf2}
        .error{padding:11px 13px;border:1px solid #f1d3d0;border-radius:11px;background:#fff2f0;color:#9e3d38;font-size:13px}
        .submit{min-height:50px;padding:12px 16px;border:0;border-radius:12px;background:linear-gradient(105deg,#456d88,#5f89a1);box-shadow:0 8px 18px #416a851f;color:#fff;font:inherit;font-weight:800;cursor:pointer;transition:transform .18s,filter .18s}.submit:hover{filter:brightness(1.06);transform:translateY(-1px)}.submit:disabled{cursor:wait;opacity:.65;transform:none}
        .footnote{margin:25px 0 0;padding-top:16px;border-top:1px solid #e8edf0;color:#89949a;font-size:11px;line-height:1.65}
        @media(max-width:760px){body{padding:12px}.page{min-height:calc(100vh - 24px);gap:14px}.topbar{padding:11px 14px}.logo{width:130px}.card{grid-template-columns:minmax(0,1fr)}.visual{min-height:0;padding:25px 24px 14px}.visual h1{margin-top:13px;font-size:32px}.visual p{margin-top:8px}.chart-illustration{width:190px;margin:5px auto -15px}.form-panel{padding:25px 24px 30px}}
        @media(max-width:420px){body{padding:9px}.topbar{gap:12px}.divider,.service-description{display:none}.logo{width:115px}.visual{padding:22px 19px 14px}.visual h1{font-size:28px}.form-panel{padding:23px 19px 27px}.form-inner h2{font-size:25px}}
    </style>
</head>
<body>
<div class="page">
    <header class="topbar">
        <img src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak" class="logo">
        <span class="divider" aria-hidden="true"></span>
        <div><p class="service-kicker">Laporan · Keuangan</p><p class="service-name">Pembukuan</p><p class="service-description">Informasi usaha dalam satu tampilan.</p></div>
    </header>
    <main class="card">
        <section class="visual" aria-labelledby="welcomeTitle">
            <p class="eyebrow">UANG MASUK, UANG KELUAR, SEMUA KETAHUAN!</p>
            <h1 id="welcomeTitle">Jualan boleh bikin ngakak, keuangan jangan sampai berantakan!</h1>
            <p>Pantau omzet, catat pengeluaran, dan lihat keuntungan usaha dalam satu tempat. Biar urusan keuangan tetap jelas, meskipun dapur lagi ramai pesanan!</p>
            <svg viewBox="0 0 360 220" class="chart-illustration" role="img" aria-label="Ilustrasi grafik laporan keuangan">
                <rect x="24" y="20" width="312" height="184" rx="22" fill="#fffefa" stroke="#dbe6eb" stroke-width="3"/>
                <path d="M62 158h238M62 120h238M62 82h238" stroke="#e9eef0" stroke-width="2" stroke-dasharray="5 7"/>
                <rect x="82" y="121" width="34" height="37" rx="8" fill="#91b4c7"/><rect x="143" y="96" width="34" height="62" rx="8" fill="#6f99b0"/><rect x="204" y="71" width="34" height="87" rx="8" fill="#c8aa7a"/>
                <path d="m78 105 62-27 51 8 74-45" fill="none" stroke="#426e89" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="78" cy="105" r="6" fill="#fff" stroke="#426e89" stroke-width="4"/><circle cx="140" cy="78" r="6" fill="#fff" stroke="#426e89" stroke-width="4"/><circle cx="191" cy="86" r="6" fill="#fff" stroke="#426e89" stroke-width="4"/><circle cx="265" cy="41" r="6" fill="#fff" stroke="#426e89" stroke-width="4"/>
                <path d="m255 43 10-3-2 11" fill="none" stroke="#426e89" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="302" cy="42" r="16" fill="#f3ead7"/><path d="M302 32v20m-8-11h16" stroke="#b18c56" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </section>
        <section class="form-panel" aria-label="Form masuk Pembukuan">
            <div class="form-inner">
                <p class="eyebrow">Selamat datang kembali</p>
                <h2>Masuk ke Pembukuan</h2>
                <p class="form-intro">Gunakan akun Pembukuan atau Pemilik untuk membuka ringkasan usaha.</p>
                <form id="loginForm">
                    <label>Email<input required type="email" name="email" value="{{ old('email') }}" autocomplete="username"></label>
                    <label>Kata sandi<span class="password-wrap"><input id="password" required type="password" name="password" autocomplete="current-password"><button id="togglePassword" class="toggle" type="button" aria-pressed="false">Tampilkan</button></span></label>
                    <p id="loginMessage" role="alert" class="error" hidden></p>
                    <button id="loginButton" class="submit" type="submit">Masuk ke Pembukuan</button>
                </form>
                <p class="footnote">Akses laporan hanya untuk akun Pembukuan dan Pemilik yang terdaftar.</p>
            </div>
        </section>
    </main>
</div>
<script>
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('togglePassword');
    passwordToggle.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        passwordToggle.textContent = isVisible ? 'Tampilkan' : 'Sembunyikan';
        passwordToggle.setAttribute('aria-pressed', String(!isVisible));
    });
    document.getElementById('loginForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = document.getElementById('loginButton');
        const loginMessage = document.getElementById('loginMessage');
        button.disabled = true;
        button.textContent = 'Memeriksa…';
        loginMessage.hidden = true;
        loginMessage.textContent = '';
        try {
            const response = await fetch('{{ route('pembukuan.api.login') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    email: document.querySelector('input[name="email"]').value,
                    password: document.getElementById('password').value,
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Login gagal.');
            }
            localStorage.setItem('pembukuan_token', data.access_token);
            localStorage.setItem('pembukuan_user', JSON.stringify(data.user));
            window.location.href = '{{ route('pembukuan.dashboard') }}';
        } catch (error) {
            loginMessage.textContent = error.message;
            loginMessage.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = 'Masuk ke Pembukuan';
        }
    });
</script>
</body>
</html>
