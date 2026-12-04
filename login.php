<?php
require 'inc/fungsi.php';

// Jika sudah login, arahkan ke halaman sesuai role.
if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $level    = $_POST['level'] ?? '';

    if ($username === '' || $password === '' || $level === '') {
        $error = 'Username, password, dan level wajib diisi.';
    } else {
        // Cari akun aktif yang username dan level-nya cocok
        $user = ambilSatu(
            "SELECT * FROM tb_user WHERE username = ? AND role = ? AND status_aktif = 1",
            'ss',
            [$username, $level]
        );

        if ($user && $password === $user['password']) {
            session_regenerate_id(true);

            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            catatLog('Login ke aplikasi');

            header('Location: index.php');
            exit;
        }

        $error = 'Username, password, atau level salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Aplikasi Parkir</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-halaman">
    <form method="post" class="login-kotak">
        <h1>Login Pengguna</h1>

        <?php if ($error): ?>
            <div class="pesan gagal"><?= e($error) ?></div>
        <?php endif; ?>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" autofocus required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <label for="level">Level</label>
        <select id="level" name="level" required>
            <option value="">-- Pilih Level --</option>
            <option value="admin">Admin</option>
            <option value="petugas">Petugas</option>
            <option value="owner">Owner</option>
        </select>

        <button class="btn" type="submit">Login</button>
    </form>
</div>
</body>
</html>