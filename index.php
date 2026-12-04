<?php
// Arahkan pengguna ke dashboard sesuai role.
require 'inc/fungsi.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

switch ($_SESSION['role']) {
    case 'admin':
        header('Location: index_admin.php');
        break;

    case 'petugas':
        header('Location: index_petugas.php');
        break;

    case 'owner':
        header('Location: index_owner.php');
        break;

    default:
        session_destroy();
        header('Location: login.php');
        break;
}
exit;
