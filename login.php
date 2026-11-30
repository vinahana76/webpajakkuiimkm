<?php
require_once 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');
$err = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $u = $_POST['username'];
  $p = $_POST['password'];

  $s = $db->prepare("SELECT * FROM admin WHERE username=?");
  $s->bind_param('s', $u);
  $s->execute();
  $r = $s->get_result()->fetch_assoc();

  $ok = false;
  if ($r) {
    $st = (string)$r['password'];
    if (password_verify($p, $st)) $ok = true;                    // terenkripsi
    elseif (hash_equals($st, $p)) $ok = true;                    // password biasa
    elseif (hash_equals(strtolower($st), md5($p))) $ok = true;   // md5
  }

  if ($ok && ($r['status'] ?? 'aktif') != 'aktif') {
    $err = 'Akun Anda belum disetujui admin. Silakan tunggu.';
  } elseif ($ok) {
    $_SESSION['admin'] = $u;
    $_SESSION['peran'] = $r['peran'] ?? 'admin';
    header('Location: index.php');
    exit;
  } else {
    $err = 'Username atau password salah';
  }
}

// Sapaan sesuai jam
$jam = (int)date('G');
if     ($jam < 11) $sapa = 'Selamat pagi';
elseif ($jam < 15) $sapa = 'Selamat siang';
elseif ($jam < 18) $sapa = 'Selamat sore';
else               $sapa = 'Selamat malam';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login - PajakKu UMKM</title>
<style>
  :root {
    --biru: #1976f2;
    --biru-tua: #0a1a3d;
    --teks: #16233f;
    --abu: #6b7a99;
    --garis: #d9e0f0;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; }
  body {
    font-family: "Segoe UI", system-ui, Arial, sans-serif;
    color: var(--teks);
    background: #fff;
    display: flex;
    min-height: 100vh;
  }

  /* ================= PANEL KIRI ================= */
  .kiri {
    flex: 1.15;
    position: relative;
    overflow: hidden;
    color: #fff;
    background: var(--biru-tua);
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 60px 64px;
  }
  /* gradasi bergerak */
  .kiri::before {
    content: "";
    position: absolute; inset: -30%;
    background:
      radial-gradient(circle at 20% 25%, rgba(25,118,242,.75), transparent 45%),
      radial-gradient(circle at 80% 30%, rgba(34,166,242,.45), transparent 42%),
      radial-gradient(circle at 55% 85%, rgba(122,92,255,.40), transparent 45%);
    animation: gerak 16s ease-in-out infinite alternate;
  }
  /* pola kotak halus */
  .kiri::after {
    content: "";
    position: absolute; inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
    background-size: 44px 44px;
    -webkit-mask-image: radial-gradient(circle at 50% 50%, #000 30%, transparent 78%);
            mask-image: radial-gradient(circle at 50% 50%, #000 30%, transparent 78%);
  }
  @keyframes gerak {
    from { transform: translate(-3%, -2%) rotate(0deg) scale(1); }
    to   { transform: translate(3%, 3%) rotate(8deg) scale(1.1); }
  }
  .kiri > * { position: relative; z-index: 2; }

  .merek { display: flex; align-items: center; gap: 12px; margin-bottom: 44px; }
  .merek .logo {
    width: 46px; height: 46px; border-radius: 14px;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.25);
    display: flex; align-items: center; justify-content: center;
    backdrop-filter: blur(6px);
  }
  .merek b { font-size: 20px; letter-spacing: .3px; }

  .kiri h1 {
    font-size: 44px; line-height: 1.12; font-weight: 800; letter-spacing: -.5px;
    margin-bottom: 16px;
  }
  .kiri h1 em {
    font-style: normal;
    background: linear-gradient(90deg, #7cc4ff, #ffd479);
    -webkit-background-clip: text; background-clip: text; color: transparent;
  }
  .kiri .lead { font-size: 16px; line-height: 1.6; opacity: .85; max-width: 440px; margin-bottom: 40px; }

  /* kartu pratinjau mengambang */
  .pratinjau { position: relative; height: 250px; max-width: 520px; }
  .kaca {
    position: absolute;
    background: rgba(255,255,255,.10);
    border: 1px solid rgba(255,255,255,.22);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 18px;
    box-shadow: 0 18px 40px rgba(0,0,0,.25);
  }
  .grafik { left: 0; top: 10px; width: 300px; padding: 18px 20px 14px; animation: apung 6s ease-in-out infinite; }
  .grafik small { font-size: 12px; opacity: .8; }
  .grafik .angka { font-size: 24px; font-weight: 800; margin: 2px 0 14px; }
  .batang { display: flex; align-items: flex-end; gap: 9px; height: 84px; }
  .batang i {
    flex: 1; border-radius: 6px 6px 2px 2px;
    background: linear-gradient(180deg, #7cc4ff, #1976f2);
    transform-origin: bottom; transform: scaleY(0);
    animation: tumbuh 1.1s cubic-bezier(.2,.9,.2,1) forwards;
  }
  .batang i:nth-child(1) { height: 38%; animation-delay: .3s; }
  .batang i:nth-child(2) { height: 62%; animation-delay: .4s; }
  .batang i:nth-child(3) { height: 48%; animation-delay: .5s; }
  .batang i:nth-child(4) { height: 82%; animation-delay: .6s; }
  .batang i:nth-child(5) { height: 58%; animation-delay: .7s; }
  .batang i:nth-child(6) { height: 100%; animation-delay: .8s; background: linear-gradient(180deg, #ffd479, #f5a623); }
  @keyframes tumbuh { to { transform: scaleY(1); } }

  .lunas { right: 10px; top: 0; padding: 14px 18px; display: flex; align-items: center; gap: 12px; animation: apung 7s ease-in-out -2s infinite; }
  .lunas .centang {
    width: 36px; height: 36px; border-radius: 50%;
    background: #22a06b; display: flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 16px rgba(34,160,107,.5);
  }
  .lunas b { display: block; font-size: 14px; }
  .lunas span { font-size: 12px; opacity: .8; }

  .tarif { right: 40px; bottom: 6px; padding: 14px 20px; text-align: center; animation: apung 8s ease-in-out -4s infinite; }
  .tarif b { font-size: 30px; font-weight: 800; background: linear-gradient(90deg,#ffd479,#fff); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .tarif span { display: block; font-size: 12px; opacity: .85; margin-top: 2px; }

  @keyframes apung { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }

  /* ================= PANEL KANAN ================= */
  .kanan {
    flex: 1;
    min-width: 440px;
    display: flex; align-items: center; justify-content: center;
    padding: 40px;
    background:
      radial-gradient(circle at 100% 0%, rgba(25,118,242,.07), transparent 40%),
      #fff;
  }
  .form { width: 100%; max-width: 380px; animation: masuk .8s ease both; }
  @keyframes masuk { from { opacity: 0; transform: translateX(28px); } to { opacity: 1; transform: none; } }

  .lencana {
    display: inline-flex; align-items: center; gap: 8px;
    background: #eaf2ff; color: #1558b0; font-size: 12px; font-weight: 700;
    padding: 6px 12px; border-radius: 99px; margin-bottom: 18px;
  }
  .lencana::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #1976f2; box-shadow: 0 0 0 4px rgba(25,118,242,.2); }

  .form h2 { font-size: 30px; font-weight: 800; letter-spacing: -.4px; margin-bottom: 6px; }
  .form .salam { color: var(--abu); font-size: 15px; margin-bottom: 28px; }

  .info {
    background: #e7f7ee; color: #17794a; border: 1px solid #b6e6cc;
    padding: 11px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 18px;
  }
  .galat {
    background: #fdecec; color: #c0282d; border: 1px solid #f6c3c5;
    padding: 11px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 18px;
    animation: getar .45s;
  }
  @keyframes getar { 0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-8px)} 40%,80%{transform:translateX(8px)} }

  /* kolom dengan label melayang */
  .kolom { position: relative; margin-bottom: 18px; }
  .kolom svg.ikon {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    width: 20px; height: 20px; color: #93a0bd; pointer-events: none; transition: color .2s;
  }
  .kolom input {
    width: 100%; height: 56px;
    padding: 22px 48px 6px 48px;
    font-size: 15px; font-family: inherit; color: var(--teks);
    border: 1.5px solid var(--garis); border-radius: 14px; background: #f6f8fd; outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
  }
  .kolom label {
    position: absolute; left: 48px; top: 50%; transform: translateY(-50%);
    font-size: 15px; color: #8693b0; pointer-events: none;
    transition: all .18s ease;
  }
  .kolom input:focus,
  .kolom input:not(:placeholder-shown) { background: #fff; }
  .kolom input:focus { border-color: var(--biru); box-shadow: 0 0 0 4px rgba(25,118,242,.14); }
  .kolom input:focus + label,
  .kolom input:not(:placeholder-shown) + label {
    top: 15px; transform: none; font-size: 11px; font-weight: 700; color: var(--biru); letter-spacing: .3px;
  }
  .kolom:focus-within svg.ikon { color: var(--biru); }

  .mata {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    background: none; border: 0; cursor: pointer; padding: 8px; color: #93a0bd; line-height: 0; border-radius: 8px;
  }
  .mata:hover { color: var(--biru); background: #eaf2ff; }
  .mata svg { width: 20px; height: 20px; }

  .tombol {
    position: relative; overflow: hidden;
    width: 100%; height: 56px; border: 0; border-radius: 14px; cursor: pointer;
    font-family: inherit; font-size: 16px; font-weight: 700; letter-spacing: .5px; color: #fff;
    background: linear-gradient(90deg, #1565d8, #1976f2 55%, #22a6f2);
    box-shadow: 0 12px 26px rgba(25,118,242,.38);
    display: flex; align-items: center; justify-content: center; gap: 10px;
    margin-top: 6px;
    transition: transform .15s, box-shadow .2s, opacity .2s;
  }
  .tombol::after {            /* kilau yang lewat saat disorot */
    content: ""; position: absolute; top: 0; left: -80%; width: 50%; height: 100%;
    background: linear-gradient(100deg, transparent, rgba(255,255,255,.45), transparent);
    transform: skewX(-20deg); transition: left .6s;
  }
  .tombol:hover { transform: translateY(-2px); box-shadow: 0 16px 32px rgba(25,118,242,.48); }
  .tombol:hover::after { left: 130%; }
  .tombol:active { transform: translateY(0); }
  .tombol svg { width: 20px; height: 20px; transition: transform .2s; }
  .tombol:hover svg { transform: translateX(4px); }
  .tombol.loading { opacity: .8; pointer-events: none; }

  .kaki { text-align: center; font-size: 12px; color: #9aa5c0; margin-top: 30px; }

  /* ================= HP / LAYAR KECIL ================= */
  @media (max-width: 900px) {
    body { flex-direction: column; }
    .kiri { flex: none; padding: 30px 26px 34px; }
    .kiri h1 { font-size: 26px; margin-bottom: 8px; }
    .kiri .lead, .pratinjau { display: none; }
    .merek { margin-bottom: 22px; }
    .kanan { min-width: 0; padding: 28px 22px 36px; align-items: flex-start; }
    .form h2 { font-size: 26px; }
  }
</style>
</head>
<body>

<!-- ============ PANEL KIRI ============ -->
<div class="kiri">
  <div class="merek">
    <div class="logo">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>
      </svg>
    </div>
    <b>PajakKu UMKM</b>
  </div>

  <h1>Kelola pajak UMKM<br>jadi <em>lebih mudah</em>.</h1>
  <p class="lead">Catat omzet, hitung pajak otomatis, pantau pembayaran, dan cetak laporan rekap dalam satu sistem.</p>

  <div class="pratinjau">
    <div class="kaca grafik">
      <small>Rekapitulasi pajak per bulan</small>
      <div class="angka">Rp 125.000</div>
      <div class="batang"><i></i><i></i><i></i><i></i><i></i><i></i></div>
    </div>

    <div class="kaca lunas">
      <div class="centang">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
      </div>
      <div><b>Sudah Bayar</b><span>Status pembayaran</span></div>
    </div>

    <div class="kaca tarif">
      <b>0,5%</b>
      <span>Tarif PPh Final UMKM</span>
    </div>
  </div>
</div>

<!-- ============ PANEL KANAN ============ -->
<div class="kanan">
  <div class="form">
    <div class="lencana">Sistem Monitoring Pajak UMKM</div>
    <h2><?= $sapa ?> 👋</h2>
    <p class="salam">Silakan login untuk melanjutkan.</p>

    <?php if (isset($_GET['logout'])): ?>
      <div class="info">Anda telah logout. Terima kasih telah menggunakan PajakKu UMKM.</div>
    <?php endif; ?>

    <?php if (isset($_GET['daftar'])): ?>
      <div class="info">Pendaftaran berhasil. Akun Anda aktif setelah disetujui admin.</div>
    <?php endif; ?>

    <?php if ($err): ?>
      <div class="galat"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="post" id="formLogin" autocomplete="off">
      <div class="kolom">
        <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        <input type="text" id="username" name="username" placeholder=" " required autofocus>
        <label for="username">Username</label>
      </div>

      <div class="kolom">
        <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        <input type="password" id="password" name="password" placeholder=" " required>
        <label for="password">Password</label>
        <button type="button" class="mata" id="lihat" aria-label="Tampilkan password">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
      </div>

      <button class="tombol" id="tombol">
        <span id="teksTombol">Masuk</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
    </form>

    <p style="text-align:center;font-size:14px;color:#6b7a99;margin-top:18px">Belum punya akun? <a href="daftar.php" style="color:#2563eb;font-weight:600;text-decoration:none">Daftar sebagai petugas</a></p>

    <div class="kaki">© <?= date('Y') ?> PajakKu UMKM · Sistem Monitoring Pajak UMKM</div>
  </div>
</div>

<script>
  // Tampilkan / sembunyikan password
  var pw = document.getElementById('password');
  document.getElementById('lihat').addEventListener('click', function () {
    pw.type = (pw.type === 'password') ? 'text' : 'password';
  });

  // Efek tombol saat diklik
  document.getElementById('formLogin').addEventListener('submit', function () {
    var t = document.getElementById('tombol');
    t.classList.add('loading');
    document.getElementById('teksTombol').textContent = 'Memproses...';
  });
</script>

</body>
</html>