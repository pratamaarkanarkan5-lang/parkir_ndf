<?php
require 'inc/fungsi.php';
wajibLogin(['owner']);

// Rentang tanggal (aturannya sama dengan rekap.php)
$dari   = $_GET['dari']   ?? date('Y-m-d');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$cek = fn($t) => is_string($t) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false;
if (!$cek($dari) || !$cek($sampai)) {
    $dari = $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

// Semua transaksi pada periode (tanpa batas 500 baris)
$daftar = ambilSemua("SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan, a.nama_area,
                             t.waktu_masuk, t.waktu_keluar, t.durasi_jam, t.biaya_total
                      FROM tb_transaksi t
                      JOIN tb_kendaraan k   ON k.id_kendaraan = t.id_kendaraan
                      JOIN tb_area_parkir a ON a.id_area = t.id_area
                      WHERE t.status = 'keluar' AND t.waktu_keluar BETWEEN ? AND ?
                      ORDER BY t.waktu_keluar DESC", 'ss', [$dari . ' 00:00:00', $sampai . ' 23:59:59']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rekap_' . $dari . '_sd_' . $sampai . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM supaya Excel membaca UTF-8

// Pemisah titik koma, sesuai pengaturan Excel berbahasa Indonesia
$tulis = fn(array $baris) => fputcsv($out, $baris, ';', '"', '');

// Cegah teks dibaca Excel sebagai rumus
$aman = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;

$tulis(['No', 'No. Parkir', 'Plat Nomor', 'Jenis', 'Area', 'Waktu Masuk', 'Waktu Keluar', 'Durasi (jam)', 'Biaya (Rp)']);

$total = 0;
foreach ($daftar as $i => $r) {
    $total += $r['biaya_total'];
    $tulis([
        $i + 1,
        str_pad($r['id_parkir'], 6, '0', STR_PAD_LEFT),
        $aman($r['plat_nomor']),
        $aman($r['jenis_kendaraan']),
        $aman($r['nama_area']),
        $r['waktu_masuk'],
        $r['waktu_keluar'],
        $r['durasi_jam'],
        (int)$r['biaya_total'],   // angka polos supaya bisa dijumlahkan di Excel
    ]);
}

$tulis(['', '', '', '', '', '', '', 'TOTAL', (int)$total]);
fclose($out);
exit;
