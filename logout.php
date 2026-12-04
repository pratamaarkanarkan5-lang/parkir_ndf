<?php
require 'inc/fungsi.php';

if (isset($_SESSION['id_user'])) {
    catatLog('Logout dari aplikasi');
}
session_destroy();
header('Location: login.php');
exit;
