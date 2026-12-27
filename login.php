<?php
require 'config/App.php';
if (Auth::user()) redirect('pages/dashboard.php');
$err = ''; $ok = flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = Auth::login(trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
    if ($r === true) redirect('pages/dashboard.php');
    $err = $r;
}
$judul = 'Masuk'; require 'includes/auth_atas.php'; ?>
<h2 class="serif mb-1" style="color:var(--merah-tua);font-weight:600">Selamat datang</h2>
<p class="text-muted">Masuk untuk mengajukan atau mengelola surat.</p>
<?php if ($ok): ?><div class="alert alert-success py-2"><?= e($ok[0]) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control form-control-lg" required autofocus></div>
<div class="mb-4"><label class="form-label">Password</label><input type="password" name="password" class="form-control form-control-lg" required></div>
<button class="btn btn-desa btn-lg w-100">Masuk</button></form>
<p class="mt-3 mb-1">Warga belum punya akun? <a href="register.php">Daftar di sini</a></p>
<p class="small text-muted mb-0">Akun demo: admin, warga, warga2, kades. Password: password</p>
</div></section></div></body></html>
