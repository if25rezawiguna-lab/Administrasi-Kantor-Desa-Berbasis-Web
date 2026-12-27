<?php
require '../config/App.php'; Auth::wajib(['kades']);
$judul = 'Persetujuan Kepala Desa'; $filter = ['menunggu_persetujuan'];
require '../includes/header.php'; require '_daftar.php'; require '../includes/footer.php';
