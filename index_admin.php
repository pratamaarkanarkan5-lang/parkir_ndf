<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

$judul = 'Dashboard Admin';

$jmlUser = ambilSatu("SELECT COUNT(*) AS n FROM tb_user")['n'];
$jmlKendaraan = ambilSatu("SELECT COUNT(*) AS n FROM tb_kendaraan")['n'];
$jmlParkir = ambilSatu("SELECT COUNT(*) AS n FROM tb_transaksi WHERE status = 'masuk'")['n'];
$areaList = ambilSemua("SELECT * FROM tb_area_parkir ORDER BY nama_area");

require 'inc/header.php';
?>

<h2>Dashboard Admin</h2>
<p>Selamat datang, <b><?= e($_SESSION['nama']) ?></b>.</p>

<div class="kisi">
    <div class="angka"><b><?= $jmlUser ?></b>User terdaftar</div>
    <div class="angka"><b><?= $jmlKendaraan ?></b>Kendaraan terdaftar</div>
    <div class="angka"><b><?= $jmlParkir ?></b>Sedang parkir</div>
</div>

<h2>Kapasitas Area Parkir</h2>
<div class="tabel-bungkus">
<table>
    <tr>
        <th>Area</th>
        <th>Kapasitas</th>
        <th>Terisi</th>
        <th>Sisa</th>
    </tr>
    <?php foreach ($areaList as $a): ?>
    <tr>
        <td><?= e($a['nama_area']) ?></td>
        <td><?= $a['kapasitas'] ?></td>
        <td><?= $a['terisi'] ?></td>
        <td><?= $a['kapasitas'] - $a['terisi'] ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$areaList): ?>
    <tr><td colspan="4" class="kosong">Belum ada data area parkir.</td></tr>
    <?php endif; ?>
</table>
</div>

<?php require 'inc/footer.php'; ?>
