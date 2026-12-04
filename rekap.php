<?php
require 'inc/fungsi.php';
wajibLogin(['owner']);

$dari = $_GET['dari'] ?? date('Y-m-d');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$cek = fn($t) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false;

if (!$cek($dari) || !$cek($sampai)) {
    $dari = $sampai = date('Y-m-d');
}

if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$awal = $dari . ' 00:00:00';
$akhir = $sampai . ' 23:59:59';

$total = ambilSatu(
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(biaya_total), 0) AS pendapatan
    FROM tb_transaksi
    WHERE status = 'keluar' AND waktu_keluar BETWEEN ? AND ?",
    'ss',
    [$awal, $akhir]
);

$daftar = ambilSemua(
    "SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan, a.nama_area,
    t.waktu_masuk, t.waktu_keluar, t.durasi_jam, t.biaya_total
    FROM tb_transaksi t
    JOIN tb_kendaraan k ON k.id_kendaraan = t.id_kendaraan
    JOIN tb_area_parkir a ON a.id_area = t.id_area
    WHERE t.status = 'keluar' AND t.waktu_keluar BETWEEN ? AND ?
    ORDER BY t.waktu_keluar DESC LIMIT 500",
    'ss',
    [$awal, $akhir]
);

$judul = 'Rekap Laporan Transaksi Parkir Gacoan';
require 'inc/header.php';
?>

<form method="get" class="kotak tidak-dicetak">
    <div class="baris">
        <div>
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">
        </div>

        <div>
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        </div>
    </div>

    <p>
        <button class="btn" type="submit">Tampilkan</button>
        <button class="btn abu" type="button" onclick="window.print()">Cetak Rekap</button>
        <a class="btn" href="export.php?dari=<?= e($dari) ?>&amp;sampai=<?= e($sampai) ?>">Export Excel (CSV)</a>
    </p>
</form>

<h1 class="judul-laporan">Rekap Laporan Transaksi Parkir Gacoan</h1>
<h2>Periode <?= e($dari) ?> s/d <?= e($sampai) ?></h2>

<div class="tabel-bungkus">
    <table>
        <tr>
            <th>No</th>
            <th>Plat</th>
            <th>Jenis</th>
            <th>Area</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Durasi</th>
            <th>Biaya</th>
        </tr>

        <?php foreach ($daftar as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($r['plat_nomor']) ?></td>
            <td><?= e($r['jenis_kendaraan']) ?></td>
            <td><?= e($r['nama_area']) ?></td>
            <td><?= e($r['waktu_masuk']) ?></td>
            <td><?= e($r['waktu_keluar']) ?></td>
            <td><?= $r['durasi_jam'] ?> jam</td>
            <td><?= rupiah($r['biaya_total']) ?></td>
        </tr>
        <?php endforeach; ?>

        <?php if (!$daftar): ?>
        <tr>
            <td colspan="8" class="kosong">Tidak ada transaksi pada periode ini.</td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<?php if ($total['jumlah'] > 500): ?>
    <p>Tabel hanya menampilkan 500 transaksi terbaru. Total di bawah tetap menghitung semua transaksi.</p>
<?php endif; ?>

<div class="kisi ringkasan-bawah">
    <div class="angka">
        <b><?= $total['jumlah'] ?></b>
        Transaksi selesai
    </div>

    <div class="angka">
        <b><?= rupiah($total['pendapatan']) ?></b>
        Total pendapatan
    </div>
</div>

<style>
    /* Di layar sudah ada judul halaman dari header.php; versi ini khusus untuk cetak */
    .judul-laporan {
        display: none;
        font-size: 28px;
        font-weight: 800;
        text-align: center;
        margin: 8px 0 4px;
    }
    .ringkasan-bawah { margin-top: 24px; }

    /* Margin 0 membuat header/footer bawaan browser (tanggal, judul kecil) tidak tercetak */
    @page { margin: 0; }
    @media print {
        body { padding: 15mm; }
        .judul-laporan { display: block; }
        .ringkasan-bawah { break-inside: avoid; page-break-inside: avoid; }
    }
</style>

<?php require 'inc/footer.php'; ?>
