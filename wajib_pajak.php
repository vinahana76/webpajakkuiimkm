<?php
include 'header.php';
if(isset($_GET['hapus'])){
    $id = (int)$_GET['hapus'];
    $db->query("DELETE FROM transaksi WHERE wp_id = $id");
    $db->query("DELETE FROM wajib_pajak WHERE id = $id");
    header('Location: wajib_pajak.php');
    exit;
}
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $npwp = $_POST['npwp'];
    $nama = $_POST['nama'];
    $usaha = $_POST['nama_usaha'];
    $alamat = $_POST['alamat'];

    if(!empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $s = $db->prepare("UPDATE wajib_pajak SET npwp=?, nama=?, nama_usaha=?, alamat=? WHERE id=?");
        $s->bind_param('ssssi', $npwp, $nama, $usaha, $alamat, $id);
    } else{
        $id=id_baru($db, 'wajib_pajak');
        $s = $db->prepare("INSERT INTO wajib_pajak (id, npwp, nama, nama_usaha, alamat) VALUES (?,?,?,?,?)");
        $s->bind_param('issss', $id, $npwp, $nama, $usaha, $alamat);
    } 
        $s->execute();
        header('Location: wajib_pajak.php');
        exit;
    }
    $form = isset($_GET['tambah']) || isset($_GET['edit']);
    if($form):
        $w = ['id' => '', 'npwp' => '', 'nama' => '', 'nama_usaha' => '', 'alamat' => ''];
        if(isset($_GET['edit'])){
            $w = $db->query("SELECT * FROM wajib_pajak WHERE id = ". (int)$_GET['edit'])->fetch_assoc();
        }
?>
<h1><?= $w['id'] ? 'edit' : 'tambah' ?> wajib pajak</h1>
<div class="card">
    <form method="post">
        <input type="hidden" name="id" value="<?= $w['id'] ?>">
            npwp
            <input name="npwp" maxlength="100" value="<?= e($w['npwp']) ?>" placeholder="masukkan npwp" required>
            <input name="nama" maxlength="30" value="<?= e($w['nama']) ?>" placeholder="masukkan nama wajib pajak" required>
            <input name="nama_usaha" maxlength="40" value="<?= e($w['nama_usaha']) ?>" placeholder="masukkan nama usaha" required>
            <textarea name="alamat" rows="3" placeholder="masukkan alamat" required><?= e($w['alamat']) ?></textarea>
                <button class="btn">Simpan</button>
                <a class="btn grey" href="wajib_pajak.php">Batal</a>
    </form>
    </div>
    <?php else:
    $rs = $db->query("SELECT * FROM wajib_pajak ORDER BY id");
    ?>
    <h1>data wajib pajak</h1>
    <p><a class="btn" href="?tambah=1">+ tambah wajib pajak</a></p>
    <div class="card">
        <table>
            <tr>
                <th>No</th>
                <th>npwp</th>
                <th>nama</th>
                <th>nama usaha</th>
                <th>alamat</th>
                <th>aksi</th>
    </tr>
    <?php $n = 1; while ($r = $rs->fetch_assoc()): ?>
    <tr>
        <td><?= $n++ ?></td>
         <td><?= e($r['npwp']) ?></td>
         <td><?= e($r['nama']) ?></td>
         <td><?= e($r['nama_usaha']) ?></td>
         <td><?= e($r['alamat']) ?></td>
         <td>
            <a class="btn" href="?edit=<?= $r['id'] ?>">edit</a>
            <a class="btn red" href="?hapus=<?= $r['id']?>" onlick="retrun confirm('hapus data ini beserta transaksinya?')">hapus</a>
    </td>
    </tr>
    <?php  endwhile; ?>
        </table>
        <p><small>menampilkan 1 - <?=$n -1 ?> dari <?= $n - 1 ?>data</small></p>
        <?php endif; ?>
        <?php include 'footer.php'; ?>

