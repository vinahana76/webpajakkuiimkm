<?php
include 'header.php';
date_default_timezone_set('Asia/Jakarta');

$th = date('Y');

/* ---------- fungsi bantu ---------- */
function ringkas($n) {            // 1250000 -> "1,3 jt"
  $n = (float)$n;
  if ($n >= 1000000000) return rtrim(rtrim(number_format($n/1000000000, 1, ',', '.'), '0'), ',') . ' M';
  if ($n >= 1000000)    return rtrim(rtrim(number_format($n/1000000, 1, ',', '.'), '0'), ',') . ' jt';
  if ($n >= 1000)       return rtrim(rtrim(number_format($n/1000, 1, ',', '.'), '0'), ',') . ' rb';
  return number_format($n, 0, ',', '.');
}

/* ---------- data dari database ---------- */
$jml = (int)$db->query("SELECT COUNT(*) c FROM wajib_pajak")->fetch_assoc()['c'];

$t = $db->query("
  SELECT COALESCE(SUM(omzet),0) o, COALESCE(SUM(pajak),0) p, COUNT(*) n
  FROM transaksi WHERE tahun = $th
")->fetch_assoc();

$l = $db->query("
  SELECT COALESCE(SUM(pajak),0) p, COUNT(*) n
  FROM transaksi WHERE tahun = $th AND LOWER(status) = 'sudah bayar'
")->fetch_assoc();

$tot_omzet = (float)$t['o'];
$tot_pajak = (float)$t['p'];
$n_trx     = (int)$t['n'];
$n_lunas   = (int)$l['n'];
$n_belum   = $n_trx - $n_lunas;
$p_lunas   = (float)$l['p'];
$p_belum   = $tot_pajak - $p_lunas;
$persen    = $tot_pajak > 0 ? (int)round($p_lunas / $tot_pajak * 100) : 0;
$persen_n  = $n_trx > 0 ? round($n_lunas / $n_trx * 100) : 0;

// per bulan (untuk grafik)
$om = array_fill(1, 12, 0);
$pj = array_fill(1, 12, 0);
$q = $db->query("SELECT bulan, SUM(omzet) o, SUM(pajak) p FROM transaksi WHERE tahun = $th GROUP BY bulan");
while ($r = $q->fetch_assoc()) {
  $b = (int)$r['bulan'];
  if ($b >= 1 && $b <= 12) { $om[$b] = (float)$r['o']; $pj[$b] = (float)$r['p']; }
}
$maks = max(max($om), 1);
$maks_p = max(max($pj), 1);
$pangkat = pow(10, floor(log10($maks)));
$maks = ceil($maks / $pangkat) * $pangkat;          // pembulatan "rapi" untuk sumbu

// transaksi terbaru
$terbaru = $db->query("
  SELECT t.*, w.nama, w.nama_usaha
  FROM transaksi t JOIN wajib_pajak w ON w.id = t.wp_id
  ORDER BY t.id DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// wajib pajak dengan omzet terbesar
$teratas = $db->query("
  SELECT w.nama, w.nama_usaha, SUM(t.omzet) o, SUM(t.pajak) p
  FROM transaksi t JOIN wajib_pajak w ON w.id = t.wp_id
  WHERE t.tahun = $th
  GROUP BY w.id, w.nama, w.nama_usaha
  ORDER BY o DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
$omzet_top = $teratas ? max(1, (float)$teratas[0]['o']) : 1;

/* ---------- sapaan ---------- */
$jam = (int)date('G');
if     ($jam < 11) $sapa = 'Selamat pagi';
elseif ($jam < 15) $sapa = 'Selamat siang';
elseif ($jam < 18) $sapa = 'Selamat sore';
else               $sapa = 'Selamat malam';
$hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$tanggal = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $BULAN[(int)date('n')] . ' ' . date('Y');

$keliling = 2 * M_PI * 52;                           // keliling lingkaran progres
$isi_ring = $keliling * $persen / 100;
?>

<style>
  .judul-hal { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:6px; margin-bottom:18px; }
  .judul-hal h1 { margin:0; }
  .judul-hal span { color:var(--abu); font-size:14px; }

  /* ===== Banner utama ===== */
  .hero {
    position: relative; overflow: hidden;
    display: flex; align-items: center; justify-content: space-between; gap: 24px;
    padding: 30px 34px; border-radius: 22px; color: #fff; margin-bottom: 20px;
    background:
      radial-gradient(circle at 85% 20%, rgba(96,165,250,.55), transparent 42%),
      radial-gradient(circle at 10% 110%, rgba(124,92,255,.45), transparent 45%),
      linear-gradient(120deg, #0b1633, #12306e 60%, #1d4ed8);
    box-shadow: 0 18px 40px rgba(15,31,72,.25);
  }
  .hero::after {
    content:""; position:absolute; inset:0; pointer-events:none;
    background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
    background-size: 40px 40px;
    -webkit-mask-image: linear-gradient(90deg, transparent, #000 70%);
            mask-image: linear-gradient(90deg, transparent, #000 70%);
  }
  .hero > * { position: relative; z-index: 1; }
  .hero .kiri-h { flex: 1; min-width: 0; }
  .hero .chip { display:inline-block; font-size:12px; font-weight:600; padding:5px 12px; border-radius:99px; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.2); margin-bottom:14px; }
  .hero h2 { font-size: 30px; margin: 0 0 6px; letter-spacing: -.5px; }
  .hero .tgl { opacity: .8; font-size: 14px; margin-bottom: 22px; }
  .hero .uang { font-size: 15px; opacity: .9; margin-bottom: 10px; }
  .hero .uang b { font-size: 20px; color: #ffd479; }
  .bar-lunas { height: 10px; border-radius: 99px; background: rgba(255,255,255,.18); max-width: 460px; overflow: hidden; }
  .bar-lunas i { display:block; height:100%; border-radius:99px; background: linear-gradient(90deg, #34d399, #ffd479); transition: width 1s; }
  .hero .ket { font-size: 12.5px; opacity: .75; margin-top: 8px; }

  .ring { position: relative; width: 150px; height: 150px; flex: none; }
  .ring svg { transform: rotate(-90deg); width: 150px; height: 150px; }
  .ring circle { fill: none; stroke-width: 11; }
  .ring .alas { stroke: rgba(255,255,255,.16); }
  .ring .isi { stroke: url(#grad); stroke-linecap: round; }
  .ring .tengah { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
  .ring .tengah b { font-size: 34px; letter-spacing: -1px; }
  .ring .tengah span { font-size: 11.5px; opacity: .8; letter-spacing: .6px; text-transform: uppercase; }

  /* ===== Kartu angka ===== */
  .kpi { display:grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
  .k {
    background:#fff; border:1px solid var(--garis); border-radius:18px; padding:18px 18px 16px;
    box-shadow: 0 4px 18px rgba(15,31,72,.05); display:flex; gap:14px; align-items:center;
    transition: transform .2s, box-shadow .2s;
  }
  .k:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(15,31,72,.10); }
  .k .ic { width:50px; height:50px; border-radius:15px; flex:none; display:flex; align-items:center; justify-content:center; }
  .k .ic svg { width:24px; height:24px; }
  .k small { display:block; color:var(--abu); font-size:12.5px; margin-bottom:3px; }
  .k b { display:block; font-size:19px; letter-spacing:-.4px; white-space:nowrap; }
  .k em { display:block; font-style:normal; font-size:12px; color:#8a97b3; margin-top:2px; }
  .ic.a { background:#e8f0ff; color:#2563eb; }
  .ic.b { background:#dcf7ee; color:#0d8a5c; }
  .ic.c { background:#fff1d6; color:#c47a00; }
  .ic.d { background:#ffe5e6; color:#d23a40; }

  /* ===== Panel ===== */
  .grid2 { display:grid; grid-template-columns: 2fr 1fr; gap:16px; margin-bottom:16px; }
  .grid3 { display:grid; grid-template-columns: 1.4fr 1fr; gap:16px; }
  .panel { background:#fff; border:1px solid var(--garis); border-radius:18px; padding:22px; box-shadow:0 4px 18px rgba(15,31,72,.05); min-width:0; }
  .panel h3 { margin:0 0 4px; font-size:16px; }
  .panel .sub { color:var(--abu); font-size:12.5px; margin-bottom:18px; }
  .kosong { text-align:center; color:#9aa5c0; padding:34px 10px; font-size:14px; }

  /* grafik batang */
  .chart { display:flex; gap:10px; }
  .sumbu { display:flex; flex-direction:column; justify-content:space-between; text-align:right; font-size:11px; color:#9aa5c0; height:220px; padding-bottom:0; width:42px; }
  .sumbu span { transform: translateY(-6px); }
  .sumbu span:last-child { transform: translateY(0); }
  .kanan-c { flex:1; min-width:0; }
  .area {
    height:220px; position:relative;
    background: repeating-linear-gradient(to top, transparent 0, transparent calc(25% - 1px), #e9eef9 calc(25% - 1px), #e9eef9 25%);
    border-bottom: 1px solid #d6deee;
  }
  .batang { position:absolute; inset:0; display:flex; align-items:flex-end; gap:6px; padding:0 4px; }
  .kol { flex:1; height:100%; display:flex; align-items:flex-end; justify-content:center; gap:3px; position:relative; cursor:default; }
  .kol i { display:block; width:38%; max-width:16px; min-height:3px; border-radius:6px 6px 0 0; transform-origin:bottom; animation: tumbuh .9s cubic-bezier(.2,.9,.2,1) both; }
  .kol i.o { background: linear-gradient(180deg, #60a5fa, #2563eb); }
  .kol i.p { background: linear-gradient(180deg, #fcd34d, #f59e0b); animation-delay:.08s; }
  @keyframes tumbuh { from { transform: scaleY(0); } to { transform: scaleY(1); } }
  .kol:hover { background: rgba(37,99,235,.06); border-radius:8px; }
  .kol:hover::after {
    content: attr(data-tip); white-space: pre; position:absolute; bottom: calc(100% + 6px); left:50%; transform:translateX(-50%);
    background:#0f1f48; color:#fff; font-size:12px; line-height:1.5; padding:8px 12px; border-radius:10px; z-index:5; box-shadow:0 10px 24px rgba(0,0,0,.25);
  }
  .bulan { display:flex; gap:6px; padding:8px 4px 0; }
  .bulan div { flex:1; text-align:center; font-size:11.5px; color:#8a97b3; }
  .legenda { display:flex; gap:16px; font-size:12.5px; color:var(--abu); margin-top:14px; }
  .legenda i { display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:6px; }

  /* donat status */
  .donat-w { display:flex; flex-direction:column; align-items:center; }
  .donat { position:relative; width:170px; height:170px; border-radius:50%; margin:6px 0 18px; }
  .donat::after { content:""; position:absolute; inset:24px; background:#fff; border-radius:50%; }
  .donat .isi { position:absolute; inset:0; z-index:1; display:flex; flex-direction:column; align-items:center; justify-content:center; }
  .donat .isi b { font-size:28px; letter-spacing:-.5px; }
  .donat .isi span { font-size:11.5px; color:var(--abu); }
  .ket-donat { width:100%; }
  .ket-donat div { display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-radius:12px; background:#f6f8fd; margin-bottom:8px; font-size:13.5px; }
  .ket-donat div span { display:flex; align-items:center; gap:8px; }
  .ket-donat i { width:10px; height:10px; border-radius:50%; display:inline-block; }
  .ket-donat b { font-size:13px; }
  .ket-donat small { display:block; color:#8a97b3; font-size:11.5px; text-align:right; font-weight:400; }

  /* daftar */
  .item { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--garis); }
  .item:last-child { border-bottom:0; padding-bottom:0; }
  .item .av { width:40px; height:40px; border-radius:12px; flex:none; display:flex; align-items:center; justify-content:center; font-weight:700; color:#1d4ed8; background:#e8f0ff; text-transform:uppercase; }
  .item .info { flex:1; min-width:0; }
  .item .info b { display:block; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .item .info small { color:#8a97b3; font-size:12.5px; }
  .item .nilai { text-align:right; font-size:14px; font-weight:700; }
  .item .nilai small { display:block; margin-top:3px; font-weight:400; }
  .peringkat { width:26px; height:26px; border-radius:8px; flex:none; background:#f0f4fc; color:#51608a; font-size:12px; font-weight:700; display:flex; align-items:center; justify-content:center; }
  .peringkat.satu { background:#fff1d6; color:#c47a00; }
  .minibar { height:7px; border-radius:99px; background:#edf1fa; margin-top:7px; overflow:hidden; }
  .minibar i { display:block; height:100%; border-radius:99px; background:linear-gradient(90deg,#3b82f6,#22a6f2); }

  @media (max-width: 1100px) { .kpi { grid-template-columns: repeat(2, 1fr); } .grid2, .grid3 { grid-template-columns: 1fr; } }
  @media (max-width: 640px) {
    .hero { flex-direction:column; align-items:flex-start; padding:24px 22px; }
    .hero h2 { font-size:24px; }
    .kpi { grid-template-columns: 1fr; }
    .sumbu { width:34px; }
  }
</style>

<div class="judul-hal">
  <h1>Dashboard</h1>
  <span>Ringkasan tahun <?= $th ?></span>
</div>

<!-- ============ BANNER ============ -->
<div class="hero">
  <div class="kiri-h">
    <span class="chip">Sistem Monitoring Pajak UMKM</span>
    <h2><?= $sapa ?>, <?= e($_SESSION['admin'] ?? 'admin') ?> 👋</h2>
    <div class="tgl"><?= $tanggal ?></div>

    <div class="uang"><b><?= rp($p_lunas) ?></b> dari <?= rp($tot_pajak) ?> pajak sudah dilunasi</div>
    <div class="bar-lunas"><i style="width:<?= $persen ?>%"></i></div>
    <div class="ket"><?= $n_lunas ?> dari <?= $n_trx ?> transaksi sudah dibayar<?= $n_belum > 0 ? ' · ' . $n_belum . ' masih menunggu' : '' ?></div>
  </div>

  <div class="ring">
    <svg viewBox="0 0 120 120">
      <defs>
        <linearGradient id="grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#ffd479"/></linearGradient>
      </defs>
      <circle class="alas" cx="60" cy="60" r="52"/>
      <circle class="isi" cx="60" cy="60" r="52" stroke-dasharray="<?= round($isi_ring, 1) ?> <?= round($keliling, 1) ?>"/>
    </svg>
    <div class="tengah"><b><?= $persen ?>%</b><span>Terlunasi</span></div>
  </div>
</div>

<!-- ============ KARTU ANGKA ============ -->
<div class="kpi">
  <div class="k">
    <div class="ic a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
    <div><small>Wajib Pajak</small><b><?= $jml ?></b><em>usaha terdaftar</em></div>
  </div>
  <div class="k">
    <div class="ic b"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg></div>
    <div><small>Total Omzet</small><b><?= rp($tot_omzet) ?></b><em>tahun <?= $th ?></em></div>
  </div>
  <div class="k">
    <div class="ic c"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 15l6-6"/><circle cx="9.5" cy="9.5" r=".6"/><circle cx="14.5" cy="14.5" r=".6"/></svg></div>
    <div><small>Total Pajak</small><b><?= rp($tot_pajak) ?></b><em>PPh Final 0,5%</em></div>
  </div>
  <div class="k">
    <div class="ic d"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
    <div><small>Belum Bayar</small><b><?= $n_belum ?> transaksi</b><em><?= rp($p_belum) ?> belum disetor</em></div>
  </div>
</div>

<!-- ============ GRAFIK + DONAT ============ -->
<div class="grid2">
  <div class="panel">
    <h3>Omzet &amp; Pajak per Bulan</h3>
    <div class="sub">Arahkan mouse ke batang untuk melihat angka lengkapnya</div>

    <div class="chart">
      <div class="sumbu">
        <?php for ($i = 4; $i >= 0; $i--): ?><span><?= ringkas($maks * $i / 4) ?></span><?php endfor; ?>
      </div>
      <div class="kanan-c">
        <div class="area">
          <div class="batang">
            <?php for ($i = 1; $i <= 12; $i++): ?>
              <div class="kol" data-tip="<?= $BULAN[$i] ?> <?= $th ?>
Omzet : <?= rp($om[$i]) ?>
Pajak  : <?= rp($pj[$i]) ?>">
                <i class="o" style="height:<?= round($om[$i] / $maks * 100, 1) ?>%"></i>
                <i class="p" style="height:<?= round($pj[$i] / $maks_p * 100, 1) ?>%"></i>
              </div>
            <?php endfor; ?>
          </div>
        </div>
        <div class="bulan">
          <?php for ($i = 1; $i <= 12; $i++): ?><div><?= substr($BULAN[$i], 0, 3) ?></div><?php endfor; ?>
        </div>
      </div>
    </div>

    <div class="legenda">
      <span><i style="background:#2563eb"></i>Omzet</span>
      <span><i style="background:#f59e0b"></i>Pajak (skala sendiri)</span>
    </div>
  </div>

  <div class="panel">
    <h3>Status Pembayaran</h3>
    <div class="sub">Perbandingan transaksi tahun <?= $th ?></div>

    <?php if ($n_trx > 0): ?>
    <div class="donat-w">
      <div class="donat" style="background: conic-gradient(#16a36a 0 <?= $persen_n ?>%, #f5a524 <?= $persen_n ?>% 100%);">
        <div class="isi"><b><?= $n_trx ?></b><span>transaksi</span></div>
      </div>
      <div class="ket-donat">
        <div><span><i style="background:#16a36a"></i>Sudah Bayar</span><b><?= $n_lunas ?><small><?= rp($p_lunas) ?></small></b></div>
        <div><span><i style="background:#f5a524"></i>Belum Bayar</span><b><?= $n_belum ?><small><?= rp($p_belum) ?></small></b></div>
      </div>
    </div>
    <?php else: ?>
      <div class="kosong">Belum ada transaksi di tahun <?= $th ?>.</div>
    <?php endif; ?>
  </div>
</div>

<!-- ============ TRANSAKSI TERBARU + TERATAS ============ -->
<div class="grid3">
  <div class="panel">
    <h3>Transaksi Terbaru</h3>
    <div class="sub">5 transaksi yang terakhir dicatat</div>

    <?php if ($terbaru): foreach ($terbaru as $r): $ok = sudah_bayar($r['status']); ?>
      <div class="item">
        <div class="av"><?= e(substr($r['nama'], 0, 1)) ?></div>
        <div class="info">
          <b><?= e($r['nama']) ?></b>
          <small><?= e($r['nama_usaha']) ?> · <?= $BULAN[(int)$r['bulan']] ?? $r['bulan'] ?> <?= $r['tahun'] ?></small>
        </div>
        <div class="nilai">
          <?= rp($r['pajak']) ?>
          <small><span class="bdg <?= $ok ? 'ok' : 'no' ?>"><?= teks_status($r['status']) ?: 'Belum Bayar' ?></span></small>
        </div>
      </div>
    <?php endforeach; else: ?>
      <div class="kosong">Belum ada transaksi.</div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h3>Omzet Terbesar</h3>
    <div class="sub">Wajib pajak teratas tahun <?= $th ?></div>

    <?php if ($teratas): foreach ($teratas as $i => $r): ?>
      <div class="item">
        <div class="peringkat <?= $i == 0 ? 'satu' : '' ?>"><?= $i + 1 ?></div>
        <div class="info">
          <b><?= e($r['nama']) ?></b>
          <small><?= e($r['nama_usaha']) ?></small>
          <div class="minibar"><i style="width:<?= round($r['o'] / $omzet_top * 100) ?>%"></i></div>
        </div>
        <div class="nilai"><?= ringkas($r['o']) ?><small>omzet</small></div>
      </div>
    <?php endforeach; else: ?>
      <div class="kosong">Belum ada data.</div>
    <?php endif; ?>
  </div>
</div>

<?php include 'footer.php'; ?>