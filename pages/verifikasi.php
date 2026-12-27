<?php
require '../config/App.php'; Auth::wajib(['admin']);
$judul = 'Verifikasi dan Penerbitan'; $filter = ['menunggu_verifikasi', 'disetujui'];
require '../includes/header.php'; require '_daftar.php'; require '../includes/footer.php';
