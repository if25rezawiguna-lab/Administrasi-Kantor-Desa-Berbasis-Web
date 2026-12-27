<?php
require '../config/App.php';
$u = Auth::wajib();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['baru'] ?? '') !== ($_POST['ulang'] ?? '')) flash('Konfirmasi password tidak sama.', 'danger');
    else { $r = Auth::ubahPassword($u['id'], $_POST['lama'] ?? '', $_POST['baru'] ?? ''); $r === true ? flash('Password diubah.') : flash($r, 'danger'); }
    redirect('pages/profil.php');
}
$pd = $u['penduduk_id'] ? (new Penduduk)->cari_id($u['penduduk_id']) : null;
$judul = 'Profil';
require '../includes/header.php'; ?>
<div class="row g-4"><div class="col-md-6"><div class="card p-3"><h6>Data akun</h6><dl class="row mb-0">
<dt class="col-4">Nama</dt><dd class="col-8"><?= e($u['nama']) ?></dd><dt class="col-4">Username</dt><dd class="col-8"><?= e($u['username']) ?></dd><dt class="col-4">Peran</dt><dd class="col-8"><?= e($u['role']) ?></dd>
<?php if ($pd): ?><dt class="col-4">NIK</dt><dd class="col-8"><?= e($pd['nik']) ?></dd><dt class="col-4">Alamat</dt><dd class="col-8"><?= e($pd['alamat']) ?></dd><?php endif; ?></dl></div></div>
<div class="col-md-6"><div class="card p-3"><h6>Ubah password</h6><form method="post"><?= csrf_field() ?>
<input type="password" name="lama" class="form-control mb-2" placeholder="Password lama" required>
<input type="password" name="baru" class="form-control mb-2" placeholder="Password baru (min. 6 karakter)" required>
<input type="password" name="ulang" class="form-control mb-2" placeholder="Ulangi password baru" required><button class="btn btn-desa">Simpan password</button></form></div></div></div>
<?php require '../includes/footer.php';
