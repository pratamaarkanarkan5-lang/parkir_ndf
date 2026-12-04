<?php

session_start();
require_once __DIR__ . '/koneksi.php';

// Menampilkan teks dengan aman di HTML (mencegah XSS)
function e($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Mengubah angka menjadi format rupiah, contoh: 5000 -> Rp 5.000
function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Menjalankan query dengan prepared statement (aman dari SQL Injection)
// $tipe : s = string, i = integer, d = desimal. Contoh 'si'
// $data : array berisi nilai untuk tanda tanya (?) pada query
function jalankan($sql, $tipe = '', $data = [])
{
    global $koneksi;
    $stmt = $koneksi->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$data);
    }
    $stmt->execute();
    return $stmt;
}

// Mengambil SEMUA baris hasil query dalam bentuk array
function ambilSemua($sql, $tipe = '', $data = [])
{
    $stmt = jalankan($sql, $tipe, $data);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Mengambil SATU baris saja (null kalau tidak ada)
function ambilSatu($sql, $tipe = '', $data = [])
{
    $hasil = ambilSemua($sql, $tipe, $data);
    return $hasil[0] ?? null;
}

// Cek apakah sudah login dan role-nya boleh membuka halaman ini
// Contoh: wajibLogin(['admin']);  -> hanya admin
function wajibLogin($roleBoleh = [])
{
    if (!isset($_SESSION['id_user'])) {
        header('Location: login.php');
        exit;
    }
    if (!empty($roleBoleh) && !in_array($_SESSION['role'], $roleBoleh)) {
        http_response_code(403);
        echo 'Akses ditolak. Halaman ini bukan untuk level akun Anda. <a href="dashboard.php">Kembali</a>';
        exit;
    }
}

// Mencatat aktivitas user ke tabel tb_log_aktivitas
function catatLog($aktivitas)
{
    $idUser = $_SESSION['id_user'] ?? null;
    jalankan(
        "INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES (?, ?)",
        'is',
        [$idUser, $aktivitas]
    );
}

// Pesan singkat (sukses / gagal) yang tampil sekali setelah pindah halaman
function setPesan($jenis, $teks)
{
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];
}

function tampilPesan()
{
    if (isset($_SESSION['pesan'])) {
        $p = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        echo '<div class="pesan ' . e($p['jenis']) . '">' . e($p['teks']) . '</div>';
    }
}

// Menghitung lama parkir dalam jam.
// Dibulatkan ke atas, minimal 1 jam. Contoh: 61 menit -> 2 jam
function hitungJam($menit)
{
    $jam = (int)ceil($menit / 60);
    return max($jam, 1);
}

// Menghitung biaya parkir = jumlah jam x tarif per jam
function hitungBiaya($jam, $tarifPerJam)
{
    return $jam * $tarifPerJam;
}
