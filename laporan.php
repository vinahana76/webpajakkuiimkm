<?php
include 'header.php';
$b=(int)($_GET['bulan']??date('n'));
$s=$db->prepare("SELECT w.nama,w.nama_usaha,t.omzet,t.pajak FROM transaksi t JOIN wajib_pajak w ON w.id=t.wp_id WHERE t.bulan=? ORDER BY w.nama");
$s->bind_param('i',$b);$s->execute();
$s->bind_param('i',$b);
$s->execute();
$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);
$to=array_sum(array_column($rows,'omzet'));
$tp=array_sum(array_column($rows,'pajak'));
?>
<h1>Laporan rekap pajak</h1>
<form class="row noprint" method="get">
    <div>bulan<select name="bulan">
    <?php for($i=1;$i<=12;$i++): ?>
        <option value="<?=$i?>" <?=$b==$i?'selected':''?>><?=$BULAN[$i]?></option>
        <?php endfor; ?>
    </select>
</div>
<div>
    <button class="btn" style="margin-bottom:12px">Tampilkan</button> 
    <a class="btn" style="margin-bottom:12px" href="#" onclick="window.print()">Cetak PDF</a>
</div>
</form>
<div class="card">
    <b>Periode: <?=$BULAN[$b].' '.date('Y')?></b>
    <table>
        <tr>
            <th>No</th>
            <th>Nama Wajib Pajak</th>
            <th>Nama Usaha</th>
            <th>Omzet</th>
            <th>Pajak</th>
        </tr>
<?php foreach($rows as $i=>$r): ?>
    <tr>
        <td><?=$i+1?></td><td><?=e($r['nama'])?></td>
        <td><?=e($r['nama_usaha'])?></td>
        <td><?=rp($r['omzet'])?></td>
        <td><?=rp($r['pajak'])?></td>
    </tr>
    <?php endforeach; if(!$rows) echo '<tr><td colspan="5">Tidak ada data.</td></tr>'; ?>
<tr>
    <th colspan="3">Total</th>
<th><?=rp($to)?></th>
<th><?=rp($tp)?></th>
</tr>
</table>
</div>
<?php include 'footer.php'; ?>