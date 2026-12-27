<?php
require '../config/App.php';
$u = Auth::wajib(['admin']);
$m = new Penduduk; $kel = new Keluarga;
$aksi = $_GET['aksi'] ?? 'daftar';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int)$_POST['id'];
        if ($m->pakaiAkun($id)) flash('Penduduk tidak dapat dihapus karena terhubung dengan akun atau pengajuan.', 'danger');
        else { $m->hapus($id); Log::catat('Hapus penduduk #' . $id); flash('Data penduduk dihapus.'); }
        redirect('pages/penduduk.php');
    }
    $d = array_map('trim', $_POST);
    $errors = $m->validasi($d);
    if (!$errors) { $m->simpan($d); flash('Data penduduk disimpan.'); redirect('pages/penduduk.php'); }
    $aksi = 'form'; $data = $d;
}
$judul = 'Data Penduduk';
require '../includes/header.php';
if ($aksi === 'form'):
    $data = $data ?? ($m->cari_id((int)($_GET['id'] ?? 0)) ?: array_fill_keys(['id','nik','nama','tempat_lahir','tanggal_lahir','jenis_kelamin','alamat','rt','rw','agama','status_kawin','pekerjaan','keluarga_id','hubungan'], ''));
    $f = fn($k) => e($data[$k] ?? '');
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card p-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f('id') ?>">
<div class="row g-3">
<div class="col-md-4"><label class="form-label">NIK</label><input name="nik" maxlength="16" class="form-control" value="<?= $f('nik') ?>" required></div>
<div class="col-md-8"><label class="form-label">Nama lengkap</label><input name="nama" class="form-control" value="<?= $f('nama') ?>" required></div>
<div class="col-md-4"><label class="form-label">Tempat lahir</label><input name="tempat_lahir" class="form-control" value="<?= $f('tempat_lahir') ?>"></div>
<div class="col-md-4"><label class="form-label">Tanggal lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= $f('tanggal_lahir') ?>" required></div>
<div class="col-md-4"><label class="form-label">Jenis kelamin</label><select name="jenis_kelamin" class="form-select"><option value="L" <?= $f('jenis_kelamin') === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $f('jenis_kelamin') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
<div class="col-md-6"><label class="form-label">Alamat</label><input name="alamat" class="form-control" value="<?= $f('alamat') ?>" required></div>
<div class="col-md-3"><label class="form-label">RT</label><input name="rt" maxlength="3" class="form-control" value="<?= $f('rt') ?>"></div>
<div class="col-md-3"><label class="form-label">RW</label><input name="rw" maxlength="3" class="form-control" value="<?= $f('rw') ?>"></div>
<div class="col-md-4"><label class="form-label">Agama</label><input name="agama" class="form-control" value="<?= $f('agama') ?>"></div>
<div class="col-md-4"><label class="form-label">Status kawin</label><input name="status_kawin" class="form-control" value="<?= $f('status_kawin') ?>"></div>
<div class="col-md-4"><label class="form-label">Pekerjaan</label><input name="pekerjaan" class="form-control" value="<?= $f('pekerjaan') ?>"></div>
<div class="col-md-6"><label class="form-label">Kartu keluarga</label><select name="keluarga_id" class="form-select"><option value="">- Tanpa KK -</option>
<?php foreach ($kel->semua() as $k): ?><option value="<?= $k['id'] ?>" <?= $f('keluarga_id') == $k['id'] ? 'selected' : '' ?>><?= e($k['no_kk'] . ' - ' . $k['kepala_keluarga']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label">Hubungan dalam keluarga</label><input name="hubungan" class="form-control" value="<?= $f('hubungan') ?>"></div>
</div>
<div class="mt-3"><button class="btn btn-desa">Simpan data</button> <a class="btn btn-light" href="penduduk.php">Batal</a></div></form>
<?php else:
    $rows = Algoritma::linearSearch($m->daftar(), trim($_GET['q'] ?? ''), ['nik', 'nama', 'alamat', 'no_kk']);
    $urut = in_array($_GET['urut'] ?? '', ['nama', 'nik', 'tanggal_lahir', 'id']) ? $_GET['urut'] : 'id';
    $rows = Algoritma::bubbleSort($rows, $urut, ($_GET['arah'] ?? 'asc') === 'asc');
?>
<form class="row g-2 mb-3" method="get">
<div class="col-md-4"><input name="q" class="form-control" placeholder="Cari NIK, nama, alamat, atau No. KK" value="<?= e($_GET['q'] ?? '') ?>"></div>
<div class="col-md-2"><select name="urut" class="form-select"><?php foreach (['id' => 'Terbaru', 'nama' => 'Nama', 'nik' => 'NIK', 'tanggal_lahir' => 'Tanggal lahir'] as $k => $l): ?><option value="<?= $k ?>" <?= $urut === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><select name="arah" class="form-select"><option value="asc">A-Z</option><option value="desc" <?= ($_GET['arah'] ?? '') === 'desc' ? 'selected' : '' ?>>Z-A</option></select></div>
<div class="col-md-4"><button class="btn btn-desa">Cari</button> <a class="btn btn-outline-success" href="penduduk.php?aksi=form">Tambah penduduk</a></div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
<thead><tr><th>NIK</th><th>Nama</th><th>L/P</th><th>Tgl lahir</th><th>No. KK</th><th>Alamat</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nik']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['jenis_kelamin']) ?></td><td><?= tgl($r['tanggal_lahir']) ?></td><td><?= e($r['no_kk'] ?? '-') ?></td><td><?= e($r['alamat']) ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="penduduk.php?aksi=form&id=<?= $r['id'] ?>">Ubah</a>
<form method="post" class="d-inline" data-konfirmasi="Hapus data <?= e($r['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data yang cocok. Ubah kata kunci atau tambah penduduk baru.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php endif; require '../includes/footer.php';
