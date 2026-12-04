<?php
require 'inc/fungsi.php';
wajibLogin(['petugas']);

$id = (int)($_GET['id'] ?? 0);

$s = ambilSatu("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area, tf.tarif_per_jam, u.nama_lengkap AS petugas
                FROM tb_transaksi t
                JOIN tb_kendaraan k   ON k.id_kendaraan = t.id_kendaraan
                JOIN tb_area_parkir a ON a.id_area = t.id_area
                JOIN tb_tarif tf      ON tf.id_tarif = t.id_tarif
                JOIN tb_user u        ON u.id_user = t.id_user
                WHERE t.id_parkir = ?", 'i', [$id]);

if (!$s) {
    setPesan('gagal', 'Struk tidak ditemukan.');
    header('Location: transaksi.php');
    exit;
}

$judul = 'Struk Parkir Gacoan';
require 'inc/header.php';
?>
<style>
    .struk .judul-struk {
        font-size: 28px;
        font-weight: 800;
        text-align: center;
        letter-spacing: 1px;
        margin: 4px 0 2px;
    }
    .struk .sub-judul {
        font-size: 16px;
        font-weight: 600;
        text-align: center;
        margin: 0 0 6px;
    }
</style>

<div class="struk">
    <h2 class="judul-struk">PARKIR GACOAN</h2>
    <p class="sub-judul">Struk Parkir</p>
    <p class="tengah">No. <?= str_pad($s['id_parkir'], 6, '0', STR_PAD_LEFT) ?></p>
    <hr>
    <table>
        <tr><td>Plat Nomor</td><td><?= e($s['plat_nomor']) ?></td></tr>
        <tr><td>Jenis</td><td><?= e(ucfirst($s['jenis_kendaraan'])) ?></td></tr>
        <tr><td>Area</td><td><?= e($s['nama_area']) ?></td></tr>
        <tr><td>Masuk</td><td><?= e($s['waktu_masuk']) ?></td></tr>
        <tr><td>Keluar</td><td><?= $s['waktu_keluar'] ? e($s['waktu_keluar']) : '-' ?></td></tr>
        <tr><td>Durasi</td><td><?= $s['durasi_jam'] ? $s['durasi_jam'] . ' jam' : '-' ?></td></tr>
        <tr><td>Tarif / jam</td><td><?= rupiah($s['tarif_per_jam']) ?></td></tr>
    </table>
    <hr>
    <table>
        <tr class="total"><td>TOTAL</td><td><?= $s['status'] === 'keluar' ? rupiah($s['biaya_total']) : 'Belum keluar' ?></td></tr>
    </table>
    <hr>
    <p class="tengah">Petugas: <?= e($s['petugas']) ?><br>Terima kasih</p>
</div>

<p class="tidak-dicetak" style="text-align:center">
    <button class="btn hijau" onclick="window.print()">Cetak Struk</button>
    <a class="btn abu" href="transaksi.php">Kembali</a>
</p>
<?php require 'inc/footer.php'; ?>
