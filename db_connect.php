<?php
// File: db_connect.php

// KONFIGURASI DATABASE
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'db_voti'); // PASTIKAN NAMA INI BENAR

// Membuat koneksi
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Cek koneksi
if($conn === false){
    die("ERROR: Gagal terhubung ke database. " . mysqli_connect_error());
}
?>