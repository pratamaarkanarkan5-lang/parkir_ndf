<?php
require 'inc/fungsi.php';
wajibLogin(['admin']);

// Hanya 200 log terbaru supaya halaman tetap cepat
$daftar = ambilSemua("SELECT l.waktu, l.aktivitas, u.username, u.role
                      FROM tb_log_aktivitas l
                      LEFT JOIN tb_user u ON u.id_user = l.id_user
                      ORDER BY l.id_log DESC LIMIT 200");

$judul = 'Log Aktivitas';
require 'inc/header.php';
?>
<p>Menampilkan 200 aktivitas terbaru.</p>
<div class="tabel-bungkus">
<table>
    <tr><th>Waktu</th><th>User</th><th>Role</th><th>Aktivitas</th></tr>
    <?php foreach ($daftar as $l): ?>
    <tr>
        <td><?= e($l['waktu']) ?></td>
        <td><?= e($l['username'] ?? '(user dihapus)') ?></td>
        <td><?= e($l['role'] ?? '-') ?></td>
        <td><?= e($l['aktivitas']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="4" class="kosong">Belum ada aktivitas.</td></tr><?php endif; ?>
</table>
</div>
<?php require 'inc/footer.php'; ?>
