<?php
require 'inc/fungsi.php';
wajibLogin();   // semua level boleh

$judul = 'Dashboard';
$role  = $_SESSION['role'];

// Data area parkir (ditampilkan untuk semua level)
$areaList = ambilSemua("SELECT * FROM tb_area_parkir ORDER BY nama_area");

require 'inc/header.php';
?>
<p>Selamat datang, <b><?= e($_SESSION['nama']) ?></b> (<?= e($role) ?>).</p>

<div class="kisi">
<?php if ($role === 'admin'):
    $jmlUser      = ambilSatu("SELECT COUNT(*) AS n FROM tb_user")['n'];
    $jmlKendaraan = ambilSatu("SELECT COUNT(*) AS n FROM tb_kendaraan")['n'];
    $jmlParkir    = ambilSatu("SELECT COUNT(*) AS n FROM tb_transaksi WHERE status = 'masuk'")['n']; ?>
    <div class="angka"><b><?= $jmlUser ?></b>User terdaftar</div>
    <div class="angka"><b><?= $jmlKendaraan ?></b>Kendaraan terdaftar</div>
    <div class="angka"><b><?= $jmlParkir ?></b>Sedang parkir</div>
<?php elseif ($role === 'petugas'):
    $jmlParkir = ambilSatu("SELECT COUNT(*) AS n FROM tb_transaksi WHERE status = 'masuk'")['n'];
    $jmlHariIni = ambilSatu("SELECT COUNT(*) AS n FROM tb_transaksi WHERE DATE(waktu_masuk) = CURDATE()")['n']; ?>
    <div class="angka"><b><?= $jmlParkir ?></b>Sedang parkir</div>
    <div class="angka"><b><?= $jmlHariIni ?></b>Kendaraan masuk hari ini</div>
<?php else:
    $hariIni = ambilSatu("SELECT COALESCE(SUM(biaya_total), 0) AS total, COUNT(*) AS n
                          FROM tb_transaksi WHERE status = 'keluar' AND DATE(waktu_keluar) = CURDATE()"); ?>
    <div class="angka"><b><?= rupiah($hariIni['total']) ?></b>Pendapatan hari ini</div>
    <div class="angka"><b><?= $hariIni['n'] ?></b>Transaksi selesai hari ini</div>
<?php endif; ?>
</div>

<h2>Kapasitas Area Parkir</h2>
<div class="tabel-bungkus">
<table>
    <tr><th>Area</th><th>Kapasitas</th><th>Terisi</th><th>Sisa</th></tr>
    <?php foreach ($areaList as $a): ?>
    <tr>
        <td><?= e($a['nama_area']) ?></td>
        <td><?= $a['kapasitas'] ?></td>
        <td><?= $a['terisi'] ?></td>
        <td><?= $a['kapasitas'] - $a['terisi'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require 'inc/footer.php'; ?>
