<?php
// Header + menu. Menu berbeda untuk tiap level pengguna.
$role       = $_SESSION['role'];
$halaman    = basename($_SERVER['PHP_SELF']);
$daftarMenu = [
    'admin'   => ['index_admin.php' => 'Dashboard', 'user.php' => 'User', 'tarif.php' => 'Tarif',
                  'area.php' => 'Area Parkir', 'kendaraan.php' => 'Kendaraan', 'log.php' => 'Log Aktivitas'],
    'petugas' => ['index_petugas.php' => 'Dashboard', 'transaksi.php' => 'Transaksi'],
    'owner'   => ['index_owner.php' => 'Dashboard', 'rekap.php' => 'Rekap Transaksi'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?>Parkir Mie Gacoan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="atas">
    <div class="merek"><span class="logo">P</span>Parkir Mie Gacoan</div>
    <nav>
        <?php foreach ($daftarMenu[$role] as $file => $nama): ?>
            <a href="<?= $file ?>" class="<?= $halaman === $file ? 'aktif' : '' ?>"><?= e($nama) ?></a>
        <?php endforeach; ?>
        <a href="logout.php" class="keluar">Logout (<?= e($_SESSION['username']) ?>)</a>
    </nav>
</header>
<main>
    <h1><?= e($judul) ?></h1>
    <?php tampilPesan(); ?>
