<?php
require_once 'koneksi.php';
cek();

// Hanya admin yang boleh membuka halaman ini
if (($_SESSION['peran'] ?? 'admin') != 'admin') {
  header('Location: index.php');
  exit;
}

include 'header.php';

$pesan = '';
$galat = '';
$saya  = $_SESSION['admin'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

  /* ---------- TAMBAH ---------- */
  if (isset($_POST['tambah'])) {
    $u     = trim($_POST['username']);
    $p     = $_POST['password'];
    $p2    = $_POST['password2'];
    $peran = $_POST['peran'] == 'admin' ? 'admin' : 'petugas';

    $s = $db->prepare("SELECT COUNT(*) c FROM admin WHERE username = ?");
    $s->bind_param('s', $u);
    $s->execute();
    $ada = (int)$s->get_result()->fetch_assoc()['c'];

    if ($u == '' || $p == '')      $galat = 'Username dan password wajib diisi.';
    elseif (strlen($p) < 6)        $galat = 'Password minimal 6 karakter.';
    elseif ($p !== $p2)            $galat = 'Ulangi password tidak sama.';
    elseif ($ada > 0)              $galat = 'Username "' . e($u) . '" sudah dipakai.';
    else {
      $id   = id_baru($db, 'admin');
      $hash = password_hash($p, PASSWORD_DEFAULT);
      $stat = 'aktif';
      $s = $db->prepare("INSERT INTO admin (id, username, password, peran, status) VALUES (?, ?, ?, ?, ?)");
      $s->bind_param('issss', $id, $u, $hash, $peran, $stat);
      $s->execute();
      $pesan = 'Akun "' . e($u) . '" (' . $peran . ') berhasil ditambahkan.';
    }
  }

  /* ---------- SETUJUI ---------- */
  if (isset($_POST['setuju'])) {
    $id   = (int)$_POST['id'];
    $stat = 'aktif';
    $s = $db->prepare("UPDATE admin SET status = ? WHERE id = ?");
    $s->bind_param('si', $stat, $id);
    $s->execute();
    $pesan = 'Akun disetujui. Pengguna sudah bisa login.';
  }

  /* ---------- GANTI PASSWORD ---------- */
  if (isset($_POST['ganti'])) {
    $id = (int)$_POST['id'];
    $p  = $_POST['password'];

    if (strlen($p) < 6) $galat = 'Password baru minimal 6 karakter.';
    else {
      $hash = password_hash($p, PASSWORD_DEFAULT);
      $s = $db->prepare("UPDATE admin SET password = ? WHERE id = ?");
      $s->bind_param('si', $hash, $id);
      $s->execute();
      $pesan = 'Password berhasil diganti.';
    }
  }

  /* ---------- HAPUS / TOLAK ---------- */
  if (isset($_POST['hapus'])) {
    $id = (int)$_POST['id'];

    $s = $db->prepare("SELECT username, peran FROM admin WHERE id = ?");
    $s->bind_param('i', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $jml_admin = (int)$db->query("SELECT COUNT(*) c FROM admin WHERE peran = 'admin' OR peran IS NULL")->fetch_assoc()['c'];

    if (!$r)                                          $galat = 'Data tidak ditemukan.';
    elseif ($r['username'] == $saya)                  $galat = 'Akun yang sedang dipakai tidak bisa dihapus.';
    elseif (($r['peran'] ?? 'admin') == 'admin' && $jml_admin <= 1) $galat = 'Minimal harus ada satu admin.';
    else {
      $s = $db->prepare("DELETE FROM admin WHERE id = ?");
      $s->bind_param('i', $id);
      $s->execute();
      $pesan = 'Akun "' . e($r['username']) . '" dihapus.';
    }
  }
}

$daftar = $db->query("SELECT * FROM admin ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$menunggu = 0;
foreach ($daftar as $a) if (($a['status'] ?? 'aktif') == 'menunggu') $menunggu++;
?>

<style>
  .ok-box  { background:#e7f7ee; color:#17794a; border:1px solid #b6e6cc; padding:11px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
  .err-box { background:#fdecec; color:#c0282d; border:1px solid #f6c3c5; padding:11px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
  .info-box{ background:#fff4dc; color:#9a6200; border:1px solid #f5d796; padding:11px 14px; border-radius:10px; font-size:14px; margin-bottom:16px; }
  .dua { display:grid; grid-template-columns: 1.4fr 1fr; gap:18px; align-items:start; }
  .dua h3 { margin:0 0 14px; font-size:16px; }
  .aksi { display:flex; gap:6px; flex-wrap:wrap; }
  .aksi form { margin:0; display:flex; gap:6px; }
  .aksi input { margin:0; padding:7px 10px; width:130px; font-size:13px; }
  .aksi .btn { padding:7px 12px; }
  .tag { font-size:11px; padding:2px 9px; border-radius:99px; font-weight:600; margin-left:6px; }
  .t-saya { background:#e8f0ff; color:#1d4ed8; }
  .t-admin { background:#ede9fe; color:#6d28d9; }
  .t-petugas { background:#e0f2fe; color:#0369a1; }
  .t-menunggu { background:#fff1d6; color:#c47a00; }
  label { font-size:13px; font-weight:600; color:#44506b; }
  @media (max-width: 1000px) { .dua { grid-template-columns: 1fr; } }
</style>

<h1>Kelola Pengguna</h1>

<?php if ($pesan): ?><div class="ok-box"><?= $pesan ?></div><?php endif; ?>
<?php if ($galat): ?><div class="err-box"><?= $galat ?></div><?php endif; ?>
<?php if ($menunggu > 0): ?><div class="info-box"><?= $menunggu ?> akun menunggu persetujuan. Klik <b>Setujui</b> agar bisa login.</div><?php endif; ?>

<div class="dua">

  <div class="card">
    <h3>Daftar Pengguna</h3>
    <table>
      <tr><th style="width:44px">No</th><th>Username</th><th>Aksi</th></tr>
      <?php foreach ($daftar as $i => $a):
        $pr = $a['peran'] ?? 'admin';
        $st = $a['status'] ?? 'aktif';
      ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td>
            <?= e($a['username']) ?>
            <span class="tag t-<?= e($pr) ?>"><?= e($pr) ?></span>
            <?php if ($st == 'menunggu'): ?><span class="tag t-menunggu">menunggu</span><?php endif; ?>
            <?php if ($a['username'] == $saya): ?><span class="tag t-saya">Anda</span><?php endif; ?>
          </td>
          <td>
            <div class="aksi">
              <?php if ($st == 'menunggu'): ?>
                <form method="post">
                  <input type="hidden" name="id" value="<?= $a['id'] ?>">
                  <button class="btn" name="setuju">Setujui</button>
                </form>
              <?php endif; ?>
              <form method="post">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <input type="password" name="password" placeholder="Password baru" required>
                <button class="btn grey" name="ganti">Ganti</button>
              </form>
              <?php if ($a['username'] != $saya): ?>
                <form method="post" onsubmit="return confirm('Hapus akun ini?')">
                  <input type="hidden" name="id" value="<?= $a['id'] ?>">
                  <button class="btn red" name="hapus"><?= $st == 'menunggu' ? 'Tolak' : 'Hapus' ?></button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card">
    <h3>Tambah Pengguna</h3>
    <form method="post" autocomplete="off">
      <label>Username</label>
      <input type="text" name="username" required>

      <label>Peran</label>
      <select name="peran">
        <option value="petugas">Petugas (tanpa menu Kelola Pengguna)</option>
        <option value="admin">Admin (akses penuh)</option>
      </select>

      <label>Password (minimal 6 karakter)</label>
      <input type="password" name="password" required>

      <label>Ulangi Password</label>
      <input type="password" name="password2" required>

      <button class="btn" name="tambah">Simpan</button>
    </form>
  </div>

</div>

<?php include 'footer.php'; ?>