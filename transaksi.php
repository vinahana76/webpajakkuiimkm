<?php
 include 'header.php';
if(isset($_GET['hapus'])){
    $db->query("DELETE FROM transaksi WHERE id=".(int)$_GET['hapus']);
    header('Location: transaksi.php');
    exit;}
$ed=isset($_GET['edit'])?
$db->query("SELECT * FROM transaksi WHERE id=".(int)$_GET['edit'])->fetch_assoc():null;
if($_SERVER['REQUEST_METHOD']=='POST'){
 $wp=(int)$_POST['wp_id'];
 $b=(int)$_POST['bulan'];
 $om=(float)$_POST['omzet'];
 $tarif=0.005;$pj=round($om*$tarif);
 $pkp=$om;$th=(int)date('Y');
 if(!empty($_POST['id'])){
  $id=(int)$_POST['id'];
  $s = $db->prepare("UPDATE transaksi SET wp_id=?,bulan=?,omzet=?,pajak=?, WHERE id=?");
  $s->bind_param('iidddi',$wp,$b,$om,$pj,$pkp,$id);
 }else{
  $id=id_baru($db,'transaksi');
  $st='belum bayar';
  $s = $db->prepare("INSERT INTO transaksi(id, wp_id, bulan, tahun, omzet, tarif, pajak, status) VALUES(?,?,?,?,?,?,?,?)");
  $s->bind_param('iiiiddds',$id,$wp,$b,$th,$om,$tarif,$pj,$st);
 }
 $s->execute();
 header('Location: transaksi.php');
 exit;}
$wps=$db->query("SELECT id,nama FROM wajib_pajak ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$rs=$db->query("SELECT t.*,w.nama FROM transaksi t JOIN wajib_pajak w ON w.id=t.wp_id ORDER BY t.tahun,t.bulan,t.id"); ?>
<h1>Transaksi Pajak</h1>
<div class="card">
<form method="post" class="row">
<input type="hidden" name="id" value="<?=$ed['id']??''?>">
<div>Wajib Pajak<select name="wp_id" required>
<option value="">Pilih Wajib Pajak</option>
<?php foreach($wps as $w): ?>
    <option value="<?=$w['id']?>" <?=($ed['wp_id']??0)==$w['id']?'selected':''?>><?=e($w['nama'])?></option>
    <?php endforeach; ?>
</select>
</div>
<div>Bulan<select name="bulan"><?php for($i=1;$i<=12;$i++): ?>
    <option value="<?=$i?>" <?=($ed['bulan']??date('n'))==$i?'selected':''?>><?=$BULAN[$i]?></option>
    <?php endfor; ?>
</select>
</div>
<div>Omzet<input type="number" name="omzet" min="0" value="<?=isset($ed['omzet'])?(float)$ed['omzet']:''?>" 
placeholder="Contoh: 10000000" required></div>
<div>
    <button class="btn" style="margin-bottom:12px"><?=$ed?'Update':'Hitung & Simpan'?>
</button>
</div>
</form>
<small>Tarif PPh Final UMKM 0,5% dari omzet</small></div>
<div class="card">
<table>
<tr>
<th>No</th>
<th>Wajib Pajak</th>
<th>Bulan</th>
<th>Omzet</th>
<th>Tarif</th>
<th>Pajak</th>
<th>Status</th>
<th>Aksi</th>
</tr>
<?php $n=1;while($r=$rs->fetch_assoc()): $ok=sudah_bayar($r['status']); ?>
<tr>
<td><?=$n++?></td>
<td><?=e($r['nama'])?></td>
<td><?=$BULAN[(int)$r['bulan']]??$r['bulan']?></td>
<td><?=rp($r['omzet'])?></td>
<td><?=round($r['tarif']*100,2)?>%</td>
<td><?=rp($r['pajak'])?></td>
<td>
<span class="bdg <?=$ok?'ok':'no'?>"><?=teks_status($r['status'])?></span>
</td>
<td>
<a class="btn" href="?edit=<?=$r['id']?>">Edit</a>
<a class="btn red" href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus transaksi?')">Hapus</a>
</td>
</tr><?php endwhile; ?>
</table>
</div>
<?php include 'footer.php'; ?>