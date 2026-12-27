<?php
require 'config/App.php';
if (Auth::user()) redirect('pages/dashboard.php');
$errors = []; $v = ['nik' => '', 'tanggal_lahir' => '', 'username' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = ['nik' => trim($_POST['nik'] ?? ''), 'tanggal_lahir' => trim($_POST['tanggal_lahir'] ?? ''), 'username' => trim($_POST['username'] ?? '')];
    $errors = Auth::daftar($v['nik'], $v['tanggal_lahir'], $v['username'], $_POST['password'] ?? '', $_POST['ulang'] ?? '');
    if (!$errors) { flash('Pendaftaran berhasil. Silakan masuk dengan username dan password Anda.'); redirect('login.php'); }
}
$judul = 'Daftar Akun'; require 'includes/auth_atas.php'; ?>
<h2 class="serif mb-1" style="color:var(--merah-tua);font-weight:600">Daftar akun warga</h2>
<p class="text-muted small">Data Anda harus sudah terdaftar sebagai penduduk. NIK dan tanggal lahir dipakai untuk mencocokkan.</p>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">NIK</label><input name="nik" maxlength="16" inputmode="numeric" class="form-control" value="<?= e($v['nik']) ?>" required autofocus></div>
<div class="mb-3"><label class="form-label">Tanggal lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= e($v['tanggal_lahir']) ?>" required></div>
<div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" value="<?= e($v['username']) ?>" required></div>
<div class="row g-2 mb-3"><div class="col"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
<div class="col"><label class="form-label">Ulangi password</label><input type="password" name="ulang" class="form-control" required></div></div>
<button class="btn btn-desa w-100">Buat akun</button></form>
<p class="mt-3 mb-0">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div></section></div></body></html>
