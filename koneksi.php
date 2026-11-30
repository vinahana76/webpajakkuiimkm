
<?php
ob_start();
session_start();

// Koneksi database: server, username, password, nama database
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = mysqli_connect("localhost", "root", "", "pajakku");
mysqli_set_charset($db, "utf8mb4");

// Fungsi bantu (dipakai oleh halaman lain, jangan dihapus)
$BULAN = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
function rp($n){ return 'Rp '.number_format((float)$n,0,',','.'); }
function e($s){ return htmlspecialchars($s ?? ''); }
function cek(){ if(!isset($_SESSION['admin'])){ header('Location: login.php'); exit; } }
function sudah_bayar($s){ return strtolower(trim($s)) == 'sudah bayar'; }
function teks_status($s){ return ucwords(strtolower(trim($s))); }
function id_baru($db, $tabel){
  $r = $db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM `$tabel`")->fetch_assoc();
  return (int)$r['n'];
}