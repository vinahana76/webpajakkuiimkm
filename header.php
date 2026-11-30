  <?php
require_once 'koneksi.php';
cek();

$p = basename($_SERVER['PHP_SELF'], '.php');

$menu = [
  'index'       => 'Dashboard',
  'wajib_pajak' => 'Wajib Pajak',
  'transaksi'   => 'Transaksi Pajak',
  'pembayaran'  => 'Pembayaran',
  'laporan'     => 'Laporan',
  'admin'       => 'Kelola Pengguna'
];

// Ikon tiap menu
$ikon = [
  'index'       => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
  'wajib_pajak' => '<path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  'transaksi'   => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
  'pembayaran'  => '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20"/><path d="M6 15h4"/>',
  'laporan'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 17v-3M12 17v-6M15 17v-4"/>',
  'admin'       => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>'
];

$nama_admin = $_SESSION['admin'] ?? 'admin';
$peran = $_SESSION['peran'] ?? 'admin';
if ($peran != 'admin') unset($menu['admin']);      // petugas tidak melihat menu Kelola Admin
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PajakKu UMKM</title>
<style>
/* ===== PajakKu UMKM - tema global ===== */
:root {
  --ink: #0b1633;
  --ink2: #0f1f48;
  --biru: #2563eb;
  --biru-muda: #eaf1ff;
  --teks: #16233f;
  --abu: #6b7a99;
  --garis: #e3e9f6;
  --latar: #f2f5fb;
  --emas: #f5a524;
  --hijau: #16a36a;
  --merah: #e5484d;
}

* { box-sizing: border-box; }

body {
  margin: 0;
  font-family: "Segoe UI", system-ui, Arial, sans-serif;
  background: var(--latar);
  color: var(--teks);
  display: flex;
  min-height: 100vh;
}

/* ===== Menu samping ===== */
aside {
  width: 248px;
  flex: none;
  position: sticky;
  top: 0;
  height: 100vh;
  padding: 22px 14px;
  display: flex;
  flex-direction: column;
  background:
    radial-gradient(circle at 0% 0%, rgba(37,99,235,.35), transparent 45%),
    linear-gradient(180deg, var(--ink), var(--ink2));
  color: #cfd9ee;
}

.merek { display: flex; align-items: center; gap: 12px; padding: 4px 10px 26px; }
.merek .logo {
  width: 42px; height: 42px; border-radius: 13px;
  background: linear-gradient(135deg, #3b82f6, #22a6f2);
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 8px 18px rgba(37,99,235,.45);
}
.merek b { display: block; color: #fff; font-size: 17px; letter-spacing: .2px; }
.merek small { display: block; font-size: 11px; color: #8da2d6; letter-spacing: 1.6px; text-transform: uppercase; margin-top: 1px; }

aside nav { display: flex; flex-direction: column; gap: 4px; }
.label-menu { font-size: 11px; letter-spacing: 1.4px; text-transform: uppercase; color: #6f84b8; padding: 6px 12px 8px; }

aside nav a {
  position: relative;
  display: flex; align-items: center; gap: 12px;
  padding: 11px 14px;
  color: #b9c6e6; text-decoration: none; font-size: 14.5px;
  border-radius: 12px;
  transition: background .2s, color .2s, transform .15s;
}
aside nav a svg { width: 19px; height: 19px; flex: none; opacity: .85; }
aside nav a:hover { background: rgba(255,255,255,.07); color: #fff; transform: translateX(2px); }
aside nav a.on {
  background: linear-gradient(90deg, rgba(59,130,246,.30), rgba(59,130,246,.08));
  color: #fff; font-weight: 600;
}
aside nav a.on::before {
  content: ""; position: absolute; left: -14px; top: 9px; bottom: 9px; width: 4px;
  border-radius: 0 4px 4px 0; background: #60a5fa; box-shadow: 0 0 14px #60a5fa;
}
aside nav a.on svg { opacity: 1; color: #93c5fd; }

.akun {
  margin-top: auto;
  display: flex; align-items: center; gap: 11px;
  padding: 12px; border-radius: 14px;
  background: rgba(255,255,255,.07);
  border: 1px solid rgba(255,255,255,.08);
}
.akun .avatar {
  width: 38px; height: 38px; border-radius: 50%; flex: none;
  background: linear-gradient(135deg, #f5a524, #f97316);
  color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center;
  text-transform: uppercase;
}
.akun div { min-width: 0; flex: 1; }
.akun b { display: block; color: #fff; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.akun small { color: #8da2d6; font-size: 11.5px; }
.akun a { color: #9fb2de; line-height: 0; padding: 8px; border-radius: 10px; transition: background .2s, color .2s; }
.akun a:hover { background: rgba(229,72,77,.25); color: #ffb4b6; }
.akun a svg { width: 19px; height: 19px; }

/* ===== Konten ===== */
main { flex: 1; min-width: 0; padding: 22px 30px 40px; }

.top {
  display: flex; align-items: center; justify-content: space-between;
  font-size: 13px; color: var(--abu); margin-bottom: 18px;
}
.top b { color: var(--teks); }

h1 { font-size: 24px; letter-spacing: -.3px; margin: 4px 0 18px; }

.card {
  background: #fff;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 18px;
  border: 1px solid var(--garis);
  box-shadow: 0 4px 18px rgba(15,31,72,.05);
}

/* ===== Tabel ===== */
table { width: 100%; border-collapse: collapse; font-size: 14px; }
th, td { padding: 12px 10px; border-bottom: 1px solid var(--garis); text-align: left; }
th { background: #f6f8fd; font-size: 12.5px; text-transform: uppercase; letter-spacing: .5px; color: var(--abu); }
tr:last-child td { border-bottom: 0; }
tbody tr:hover td, table tr:hover td { background: #fafcff; }

/* ===== Form ===== */
input, select, textarea {
  width: 100%; padding: 11px 12px; margin: 5px 0 14px;
  border: 1.5px solid #d6deee; border-radius: 10px; background: #f8faff;
  font: inherit; color: var(--teks); outline: none;
  transition: border-color .2s, box-shadow .2s, background .2s;
}
input:focus, select:focus, textarea:focus { border-color: var(--biru); background: #fff; box-shadow: 0 0 0 4px rgba(37,99,235,.13); }

/* ===== Tombol ===== */
.btn {
  display: inline-block; padding: 8px 16px; border: 0; border-radius: 10px;
  color: #fff; background: linear-gradient(135deg, #2563eb, #3b82f6);
  text-decoration: none; font-size: 13px; font-weight: 600; cursor: pointer;
  box-shadow: 0 5px 12px rgba(37,99,235,.28);
  transition: transform .15s, box-shadow .2s;
}
.btn:hover { transform: translateY(-1px); box-shadow: 0 8px 16px rgba(37,99,235,.35); }
.red  { background: linear-gradient(135deg, #e5484d, #f06a6e); box-shadow: 0 5px 12px rgba(229,72,77,.28); }
.grey { background: #e6ebf6; color: #44506b; box-shadow: none; }

/* ===== Label status ===== */
.bdg { padding: 4px 11px; border-radius: 99px; color: #fff; font-size: 12px; font-weight: 600; white-space: nowrap; }
.ok { background: var(--hijau); }
.no { background: var(--emas); }

.row { display: flex; gap: 12px; align-items: end; }
.row > div { flex: 1; }
.err { color: var(--merah); font-size: 13px; }

/* (dipakai halaman lama, tetap dibiarkan supaya tidak error) */
.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
.stat { color: #fff; border-radius: 12px; padding: 14px; }
.stat b { font-size: 22px; display: block; margin-top: 6px; }
.s1 { background: #2563eb; } .s2 { background: #16a36a; } .s3 { background: #f5a524; } .s4 { background: #e5484d; }

/* ===== HP / layar kecil ===== */
@media (max-width: 900px) {
  body { flex-direction: column; }
  aside { width: 100%; height: auto; position: static; padding: 12px; }
  .merek { padding: 0 6px 10px; }
  aside nav { flex-direction: row; overflow-x: auto; gap: 6px; padding-bottom: 6px; }
  aside nav a { white-space: nowrap; padding: 9px 12px; }
  aside nav a.on::before { display: none; }
  .label-menu { display: none; }
  .akun { margin-top: 10px; }
  main { padding: 16px; }
  .row { flex-direction: column; align-items: stretch; }
}

/* ===== Saat dicetak ===== */
@media print {
  aside, .top, .noprint { display: none; }
  body { background: #fff; }
  main { padding: 0; }
  .card { box-shadow: none; border: 0; }
}

</style>
</head>
<body>

<aside>
  <div class="merek">
    <div class="logo">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>
      </svg>
    </div>
    <div><b>PajakKu</b><small>UMKM</small></div>
  </div>

  <nav>
    <div class="label-menu">Menu</div>
    <?php foreach ($menu as $f => $l): ?>
      <a href="<?= $f ?>.php" class="<?= $p == $f ? 'on' : '' ?>">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $ikon[$f] ?></svg>
        <?= $l ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="akun">
    <div class="avatar"><?= e(substr($nama_admin, 0, 1)) ?></div>
    <div><b><?= e($nama_admin) ?></b><small><?= $peran == 'admin' ? 'Administrator' : 'Petugas' ?></small></div>
    <a href="logout.php" title="Logout">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
    </a>
  </div>
</aside>

<main>
  <div class="top"><span>PajakKu UMKM &nbsp;/&nbsp; <b><?= $menu[$p] ?? '' ?></b></span><span>Sistem Monitoring Pajak UMKM</span></div>sssss