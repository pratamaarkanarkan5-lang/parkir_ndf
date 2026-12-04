<?php
$host     = 'localhost';
$user     = 'root';
$password = '';
$database = 'parkir_ndf';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi = new mysqli($host, $user, $password, $database);
$koneksi->set_charset('utf8mb4');
