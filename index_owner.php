<?php
require 'inc/fungsi.php';
wajibLogin(['owner']);

$judul = 'Dashboard Owner';

$hariIni = ambilSatu("
    SELECT
        COALESCE(SUM(biaya_total), 0) AS total,
        COUNT(*) AS jumlah
    FROM tb_transaksi
    WHERE status = 'keluar'
      AND DATE(waktu_keluar) = CURDATE()
");

$keseluruhan = ambilSatu("
    SELECT
        COALESCE(SUM(biaya_total), 0) AS total,
        COUNT(*) AS jumlah
    FROM tb_transaksi
    WHERE status = 'keluar'
");

$transaksiTerbaru = ambilSemua("
    SELECT t.id_parkir, k.plat_nomor, t.waktu_keluar,
           t.durasi_jam, t.biaya_total
    FROM tb_transaksi t
    JOIN tb_kendaraan k ON k.id_kendaraan = t.id_kendaraan
    WHERE t.status = 'keluar'
    ORDER BY t.waktu_keluar DESC
    LIMIT 10
");

require 'inc/header.php';
?>

<h2>Dashboard Owner</h2>
<p>Selamat datang, <b><?= e($_SESSION['nama']) ?></b>.</p>

<div class="kisi">
    <div class="angka">
        <b><?= rupiah($hariIni['total']) ?></b>
        Pendapatan hari ini
    </div>
    <div class="angka">
        <b><?= $hariIni['jumlah'] ?></b>
        Transaksi selesai hari ini
    </div>
    <div class="angka">
        <b><?= rupiah($keseluruhan['total']) ?></b>
        Total pendapatan
    </div>
    <div class="angka">
        <b><?= $keseluruhan['jumlah'] ?></b>
        Total transaksi selesai
    </div>
</div>

<h2>10 Transaksi Terbaru</h2>
<div class="tabel-bungkus">
<table>
    <tr>
        <th>No. Parkir</th>
        <th>Plat Nomor</th>
        <th>Waktu Keluar</th>
        <th>Durasi</th>
        <th>Biaya</th>
    </tr>
    <?php foreach ($transaksiTerbaru as $t): ?>
    <tr>
        <td><?= str_pad($t['id_parkir'], 6, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($t['plat_nomor']) ?></td>
        <td><?= e($t['waktu_keluar']) ?></td>
        <td><?= $t['durasi_jam'] ?> jam</td>
        <td><?= rupiah($t['biaya_total']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$transaksiTerbaru): ?>
    <tr><td colspan="5" class="kosong">Belum ada transaksi selesai.</td></tr>
    <?php endif; ?>
</table>
</div>

<p><a class="btn" href="rekap.php">Lihat Rekap Transaksi</a></p>

<?php require 'inc/footer.php'; ?>
