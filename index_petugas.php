<?php
require 'inc/fungsi.php';
wajibLogin(['petugas']);

$judul = 'Dashboard Petugas';

$jmlParkir = ambilSatu(
    "SELECT COUNT(*) AS n FROM tb_transaksi WHERE status = 'masuk'"
)['n'];

$jmlHariIni = ambilSatu(
    "SELECT COUNT(*) AS n FROM tb_transaksi WHERE DATE(waktu_masuk) = CURDATE()"
)['n'];

$sedangParkir = ambilSemua("
    SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan,
           a.nama_area, t.waktu_masuk
    FROM tb_transaksi t
    JOIN tb_kendaraan k ON k.id_kendaraan = t.id_kendaraan
    JOIN tb_area_parkir a ON a.id_area = t.id_area
    WHERE t.status = 'masuk'
    ORDER BY t.waktu_masuk ASC
    LIMIT 100
");

require 'inc/header.php';
?>

<h2>Dashboard Petugas</h2>
<p>Selamat datang, <b><?= e($_SESSION['nama']) ?></b>.</p>

<div class="kisi">
    <div class="angka"><b><?= $jmlParkir ?></b>Kendaraan sedang parkir</div>
    <div class="angka"><b><?= $jmlHariIni ?></b>Kendaraan masuk hari ini</div>
</div>

<h2>Daftar Kendaraan Sedang Parkir</h2>
<div class="tabel-bungkus">
<table>
    <tr>
        <th>No</th>
        <th>Plat Nomor</th>
        <th>Jenis Kendaraan</th>
        <th>Area Parkir</th>
        <th>Waktu Masuk</th>
    </tr>
    <?php foreach ($sedangParkir as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['plat_nomor']) ?></td>
        <td><?= e(ucfirst($p['jenis_kendaraan'])) ?></td>
        <td><?= e($p['nama_area']) ?></td>
        <td><?= e($p['waktu_masuk']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$sedangParkir): ?>
    <tr><td colspan="5" class="kosong">Belum ada kendaraan yang sedang parkir.</td></tr>
    <?php endif; ?>
</table>
</div>

<p><a class="btn" href="transaksi.php">Buka Transaksi Parkir</a></p>

<?php require 'inc/footer.php'; ?>
