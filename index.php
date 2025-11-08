<?php
// File: index.php
session_start();

// Cek apakah pengguna sudah login
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    // Jika sudah login, arahkan ke dashboard
    header("location: dashboard.php");
    exit;
} else {
    // Jika belum login, arahkan ke halaman login
    header("location: login.php");
    exit;
}
?>