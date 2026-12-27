<?php
$u = Auth::user();
$cur = basename($_SERVER['SCRIPT_NAME']);
$M = [
 'dashboard.php' => ['Dashboard', 'grid-1x2'], 'pengajuan.php' => ['Pengajuan Surat', 'file-earmark-plus'], 'surat.php' => ['Surat', 'envelope-paper'],
 'profil.php' => ['Profil', 'person-circle'], 'penduduk.php' => ['Penduduk', 'people'], 'keluarga.php' => ['Keluarga', 'house-heart'],
 'jenis_surat.php' => ['Jenis Surat', 'journal-text'], 'verifikasi.php' => ['Verifikasi', 'clipboard-check'], 'persetujuan.php' => ['Persetujuan', 'patch-check'],
 'laporan.php' => ['Laporan', 'bar-chart-line'], 'aktivitas.php' => ['Aktivitas', 'clock-history'], 'pengaturan.php' => ['Pengaturan', 'gear'], 'akun.php' => ['Kelola Akun', 'person-gear'],
];
$urut = [
 'masyarakat' => ['dashboard.php', 'pengajuan.php', 'surat.php', 'profil.php'],
 'admin' => ['dashboard.php', 'penduduk.php', 'keluarga.php', 'jenis_surat.php', 'verifikasi.php', 'surat.php', 'laporan.php', 'aktivitas.php', 'akun.php', 'pengaturan.php', 'profil.php'],
 'kades' => ['dashboard.php', 'persetujuan.php', 'surat.php', 'laporan.php', 'profil.php'],
][$u['role']];
$peran = ['masyarakat' => 'Masyarakat', 'admin' => 'Petugas Desa', 'kades' => 'Kepala Desa'][$u['role']];
$logo = logo_url();
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul ?? 'Administrasi Desa') ?> - Desa <?= e(DESA_NAMA) ?></title>
<link rel="icon" href="<?= $logo ?>">
<link href="https://fonts.googleapis.com/css2?family=Newsreader:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head><body>
<div class="shell">
<aside class="sidebar no-print">
 <div class="brand"><?php if ($logo): ?><img src="<?= $logo ?>" alt="Logo desa"><?php endif; ?><div><small>Pemerintah Desa</small><b><?= e(DESA_NAMA) ?></b></div></div>
 <nav class="menu"><?php foreach ($urut as $f): ?><a class="<?= $cur === $f ? 'active' : '' ?>" href="<?= url('pages/' . $f) ?>"><i class="bi bi-<?= $M[$f][1] ?>"></i><?= $M[$f][0] ?></a><?php endforeach; ?></nav>
 <div class="userbox"><div class="nm"><?= e($u['nama']) ?></div><div class="rl"><?= $peran ?></div><a class="btn-keluar" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-left me-1"></i>Keluar</a></div>
</aside>
<div class="isi">
<div class="topbar no-print"><button id="btnMenu" aria-label="Buka menu"><i class="bi bi-list"></i></button><span class="serif fs-5">Desa <?= e(DESA_NAMA) ?></span></div>
<main class="konten">
<?php if ($f = flash()): ?><div class="alert alert-<?= $f[1] ?> no-print"><?= e($f[0]) ?></div><?php endif; ?>
<div class="no-print"><h1 class="judul"><?= e($judul ?? '') ?></h1><div class="judul-garis"></div></div>
