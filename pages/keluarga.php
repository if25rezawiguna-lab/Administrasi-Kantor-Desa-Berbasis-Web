<?php
require '../config/App.php';
Auth::wajib(['admin']);
$m = new Keluarga; $aksi = $_GET['aksi'] ?? 'daftar'; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') { $m->hapus((int)$_POST['id']); Log::catat('Hapus keluarga #' . (int)$_POST['id']); flash('Data keluarga dihapus. Anggota tetap tersimpan tanpa KK.'); redirect('pages/keluarga.php'); }
    $d = array_map('trim', $_POST); $errors = $m->validasi($d);
    if (!$errors) { $m->simpan($d); flash('Data keluarga disimpan.'); redirect('pages/keluarga.php'); }
    $aksi = 'form'; $data = $d;
}
$judul = 'Data Keluarga (Kartu Keluarga)';
require '../includes/header.php';
if ($aksi === 'form'):
    $data = $data ?? ($m->cari_id((int)($_GET['id'] ?? 0)) ?: array_fill_keys(['id','no_kk','kepala_keluarga','alamat','rt','rw'], ''));
    $f = fn($k) => e($data[$k] ?? '');
    foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>'; ?>
<form method="post" class="card p-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f('id') ?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label">No. KK</label><input name="no_kk" maxlength="16" class="form-control" value="<?= $f('no_kk') ?>" required></div>
<div class="col-md-6"><label class="form-label">Kepala keluarga</label><input name="kepala_keluarga" class="form-control" value="<?= $f('kepala_keluarga') ?>" required></div>
<div class="col-md-8"><label class="form-label">Alamat</label><input name="alamat" class="form-control" value="<?= $f('alamat') ?>" required></div>
<div class="col-md-2"><label class="form-label">RT</label><input name="rt" class="form-control" value="<?= $f('rt') ?>"></div>
<div class="col-md-2"><label class="form-label">RW</label><input name="rw" class="form-control" value="<?= $f('rw') ?>"></div></div>
<div class="mt-3"><button class="btn btn-desa">Simpan keluarga</button> <a class="btn btn-light" href="keluarga.php">Batal</a></div></form>
<?php elseif ($aksi === 'anggota'): $k = $m->cari_id((int)$_GET['id']); ?>
<p>No. KK <b><?= e($k['no_kk']) ?></b> &middot; Kepala keluarga: <b><?= e($k['kepala_keluarga']) ?></b></p>
<div class="card"><table class="table mb-0"><thead><tr><th>NIK</th><th>Nama</th><th>Hubungan</th><th>Tgl lahir</th></tr></thead><tbody>
<?php foreach ($m->anggota($k['id']) as $a): ?><tr><td><?= e($a['nik']) ?></td><td><?= e($a['nama']) ?></td><td><?= e($a['hubungan']) ?></td><td><?= tgl($a['tanggal_lahir']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<a class="btn btn-light mt-3" href="keluarga.php">Kembali</a>
<?php else: ?>
<a class="btn btn-desa mb-3" href="keluarga.php?aksi=form">Tambah keluarga</a>
<div class="card"><table class="table table-hover mb-0"><thead><tr><th>No. KK</th><th>Kepala keluarga</th><th>Alamat</th><th>Anggota</th><th></th></tr></thead><tbody>
<?php foreach ($m->daftar() as $r): ?><tr><td><?= e($r['no_kk']) ?></td><td><?= e($r['kepala_keluarga']) ?></td><td><?= e($r['alamat']) ?></td><td><?= $r['jml'] ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="keluarga.php?aksi=anggota&id=<?= $r['id'] ?>">Anggota</a> <a class="btn btn-sm btn-outline-secondary" href="keluarga.php?aksi=form&id=<?= $r['id'] ?>">Ubah</a>
<form method="post" class="d-inline" data-konfirmasi="Hapus KK ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; require '../includes/footer.php';
