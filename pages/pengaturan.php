<?php
require '../config/App.php';
Auth::wajib(['admin']);
$dir = __DIR__ . '/../assets/images/';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'reset') {
        foreach (['png', 'jpg'] as $x) @unlink($dir . 'logo.' . $x);
        Log::catat('Mengembalikan logo bawaan'); flash('Logo bawaan dipulihkan.');
    } else {
        $f = $_FILES['logo'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        $info = ($f['error'] === UPLOAD_ERR_OK) ? @getimagesize($f['tmp_name']) : false;
        if ($f['error'] === UPLOAD_ERR_NO_FILE) flash('Pilih berkas logo terlebih dahulu.', 'danger');
        elseif ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1048576) flash('Logo gagal diunggah atau melebihi 1 MB.', 'danger');
        elseif (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG])) flash('Logo harus berupa gambar PNG atau JPG yang valid.', 'danger');
        else {
            $x = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
            foreach (['png', 'jpg'] as $y) @unlink($dir . 'logo.' . $y);
            move_uploaded_file($f['tmp_name'], $dir . 'logo.' . $x);
            Log::catat('Mengganti logo desa'); flash('Logo berhasil diganti. Logo baru tampil di aplikasi dan kop surat.');
        }
    }
    redirect('pages/pengaturan.php');
}
$judul = 'Pengaturan Logo Desa';
require '../includes/header.php'; ?>
<div class="row g-4"><div class="col-md-5"><div class="card p-4 text-center"><img src="<?= logo_url() ?>" alt="Logo saat ini" style="max-width:180px;max-height:180px;object-fit:contain" class="mx-auto mb-3"><div class="text-muted small">Logo yang sedang dipakai</div></div></div>
<div class="col-md-7"><div class="card p-4"><h5 class="serif">Ganti dengan logo atau foto desa</h5>
<p class="text-muted small">Logo tampil di menu, halaman masuk, dan kop surat. Gunakan PNG dengan latar transparan agar rapi. Format PNG atau JPG, maksimal 1 MB, sebaiknya persegi.</p>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="file" name="logo" class="form-control mb-3" accept=".png,.jpg,.jpeg" required><button class="btn btn-desa">Simpan logo</button></form>
<form method="post" class="mt-3" data-konfirmasi="Kembalikan ke logo bawaan?"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><button class="btn btn-outline-secondary btn-sm">Kembalikan logo bawaan</button></form></div></div></div>
<?php require '../includes/footer.php';
