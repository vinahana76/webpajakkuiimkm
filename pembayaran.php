<?php 
include 'header.php';
if(isset($_GET['toggle'])){
 $id=(int)$_GET['toggle'];
 $db->query("UPDATE transaksi SET status=IF(LOWER(status)='sudah bayar','belum bayar','sudah bayar') WHERE id=$id");
 header('Location: pembayaran.php');
 exit;
 }
$rs=$db->query("SELECT t.*,w.nama,w.nama_usaha FROM transaksi t JOIN wajib_pajak w ON w.id=t.wp_id ORDER BY t.tahun,t.bulan,t.id"); 
?>
<h1>Pembayaran Pajak</h1>
<div class="card">
<table>
<tr>
<th>No</th>
<th>Wajib Pajak</th>
<th>Periode</th>
<th>Pajak</th>
<th>Status</th>
<th>Aksi</th>
</tr>
<?php $n=1;while($r=$rs->fetch_assoc()): $ok=sudah_bayar($r['status']); ?>
<tr>
<td>
<?=$n++?></td><td><?=e($r['nama'])?> - <?=e($r['nama_usaha'])?></td>
<td><?=($BULAN[(int)$r['bulan']]??$r['bulan']).' '.$r['tahun']?></td>
<td><?=rp($r['pajak'])?></td>
<td><span class="bdg <?=$ok?'ok':'no'?>"><?=teks_status($r['status'])?>
</span>
</td>
<td>
<a class="btn <?=$ok?'grey':''?>" href="?toggle=<?=$r['id']?>"><?=$ok?'Batalkan':'Tandai Lunas'?></a>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
<?php include 'footer.php'; ?>