<?php
require_once 'koneksi.php';
$galat = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $u  = trim($_POST['username']);
  $p  = $_POST['password'];
  $p2 = $_POST['password2'];

  $s = $db->prepare("SELECT COUNT(*) c FROM admin WHERE username = ?");
  $s->bind_param('s', $u);
  $s->execute();
  $ada = (int)$s->get_result()->fetch_assoc()['c'];

  if ($u == '' || $p == '')   $galat = 'Username dan password wajib diisi.';
  elseif (strlen($p) < 6)     $galat = 'Password minimal 6 karakter.';
  elseif ($p !== $p2)         $galat = 'Ulangi password tidak sama.';
  elseif ($ada > 0)           $galat = 'Username sudah dipakai, pilih yang lain.';
  else {
    $id    = id_baru($db, 'admin');
    $hash  = password_hash($p, PASSWORD_DEFAULT);
    $peran = 'petugas';
    $stat  = 'menunggu';
    $s = $db->prepare("INSERT INTO admin (id, username, password, peran, status) VALUES (?, ?, ?, ?, ?)");
    $s->bind_param('issss', $id, $u, $hash, $peran, $stat);
    $s->execute();
    header('Location: login.php?daftar=1');
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Daftar - PajakKu UMKM</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
    font-family: "Segoe UI", Arial, sans-serif; color: #16233f;
    background:
      radial-gradient(circle at 15% 10%, rgba(59,130,246,.45), transparent 40%),
      radial-gradient(circle at 90% 90%, rgba(124,92,255,.35), transparent 45%),
      linear-gradient(135deg, #0b1633, #12306e 60%, #1d4ed8);
  }
  .kartu { width: 100%; max-width: 420px; background: #fff; border-radius: 22px; padding: 38px 34px; box-shadow: 0 25px 70px rgba(0,0,0,.4); }
  .lencana { display: inline-block; font-size: 12px; font-weight: 600; color: #1d4ed8; background: #e8f0ff; padding: 5px 12px; border-radius: 99px; margin-bottom: 14px; }
  h1 { font-size: 26px; letter-spacing: -.4px; margin-bottom: 6px; }
  .sub { font-size: 14px; color: #6b7a99; margin-bottom: 22px; line-height: 1.5; }
  .galat { background: #fdecec; color: #c0282d; border: 1px solid #f6c3c5; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 16px; }
  label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #33415f; }
  input { width: 100%; padding: 13px 14px; margin-bottom: 16px; font-size: 15px; border: 1.5px solid #d6deee; border-radius: 12px; background: #f6f8fd; outline: none; transition: border-color .2s, box-shadow .2s; }
  input:focus { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 4px rgba(37,99,235,.15); }
  button { width: 100%; padding: 14px; border: 0; border-radius: 12px; cursor: pointer; font-size: 15px; font-weight: 700; color: #fff; background: linear-gradient(90deg, #1565d8, #22a6f2); box-shadow: 0 8px 20px rgba(25,118,242,.35); }
  .bawah { text-align: center; font-size: 14px; color: #6b7a99; margin-top: 18px; }
  .bawah a { color: #2563eb; font-weight: 600; text-decoration: none; }
  .catatan { font-size: 12.5px; color: #8a97b3; background: #f6f8fd; padding: 10px 12px; border-radius: 10px; margin-bottom: 18px; line-height: 1.5; }
</style>
</head>
<body>
<div class="kartu">
  <span class="lencana">Pendaftaran Petugas</span>
  <h1>Buat Akun</h1>
  <p class="sub">Daftar sebagai petugas PajakKu UMKM.</p>

  <?php if ($galat): ?><div class="galat"><?= e($galat) ?></div><?php endif; ?>

  <form method="post" autocomplete="off">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autofocus>

    <label for="password">Password (minimal 6 karakter)</label>
    <input type="password" id="password" name="password" required>

    <label for="password2">Ulangi Password</label>
    <input type="password" id="password2" name="password2" required>

    <div class="catatan">Akun baru perlu disetujui admin sebelum bisa dipakai login.</div>
    <button>Daftar</button>
  </form>

  <div class="bawah">Sudah punya akun? <a href="login.php">Login</a></div>
</div>
</body>
</html>