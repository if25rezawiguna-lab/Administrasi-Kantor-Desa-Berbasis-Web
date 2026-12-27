<?php
require '../config/App.php';
Auth::wajib(['admin']);
$m = new JenisSurat; $aksi = $_GET['aksi'] ?? 'daftar'; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int)$_POST['id'];
        if ($m->dipakai($id)) flash('Jenis surat sudah dipakai pengajuan, tidak dapat dihapus.', 'danger');
        else { $m->hapus($id); flash('Jenis surat dihapus.'); }
        redirect('pages/jenis_surat.php');
    }
    $d = array_map('trim', $_POST); $errors = $m->validasi($d);
    $uploaded = null;
    if (!empty($_FILES['template_docx']['name'])) {
        $f = $_FILES['template_docx'];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 8 * 1024 * 1024) $errors[] = 'Upload gagal atau ukuran file melebihi 8 MB.';
        elseif (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'docx') $errors[] = 'Template harus berupa file Word .docx.';
        else {
            $dir = dirname(__DIR__) . '/uploads/template_surat/';
            if (!is_dir($dir)) mkdir($dir, 0750, true);
            $uploaded = bin2hex(random_bytes(16)) . '.docx';
            if (!move_uploaded_file($f['tmp_name'], $dir . $uploaded)) { $errors[] = 'File template tidak dapat disimpan.'; $uploaded = null; }
            else $d['template_file'] = $uploaded;
        }
    }
    if (!$errors) { $m->simpan($d); flash('Jenis surat dan format Word berhasil disimpan.'); redirect('pages/jenis_surat.php'); }
    $aksi = 'form'; $data = $d;
}
$judul = 'Jenis Surat';
require '../includes/header.php';
if ($aksi === 'form'):
    $data = $data ?? ($m->cari_id((int)($_GET['id'] ?? 0)) ?: array_fill_keys(['id','kode','nama','persyaratan','isian','isi_template','template_file'], ''));
    $f = fn($k) => e($data[$k] ?? '');
    foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>'; ?>
<form method="post" enctype="multipart/form-data" class="card p-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f('id') ?>"><div class="row g-3">
<div class="col-md-3"><label class="form-label">Kode</label><input name="kode" maxlength="10" class="form-control" value="<?= $f('kode') ?>" required></div>
<div class="col-md-9"><label class="form-label">Nama surat</label><input name="nama" class="form-control" value="<?= $f('nama') ?>" required></div>
<div class="col-12"><label class="form-label">Persyaratan</label><input name="persyaratan" class="form-control" value="<?= $f('persyaratan') ?>"></div>
<div class="col-12"><label class="form-label">Isian tambahan untuk warga</label><textarea name="isian" rows="4" class="form-control font-monospace" placeholder="nama_usaha|Nama usaha|text"><?= $f('isian') ?></textarea>
<div class="form-text">Satu baris satu isian, formatnya <b>kunci|Label|tipe</b>. Tipe: text, textarea, number, uang, date. Kunci huruf kecil (boleh garis bawah), lalu tulis {{kunci}} di isi surat untuk memunculkan jawabannya.</div></div>
<div class="col-12"><label class="form-label">Format surat Word (.docx)</label><input type="file" name="template_docx" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="form-control"><div class="form-text">Upload format resmi. Gunakan penanda seperti {{nama}}, {{nik}}, {{alamat}}, {{tanggal_surat}} di dokumen Word. Maksimal 8 MB. Kosongkan jika tidak ingin mengganti file yang sudah ada.</div><?php if (!empty($data['template_file'])): ?><div class="form-text text-success">Template tersimpan: <?= e($data['template_file']) ?></div><?php endif; ?></div>
<div class="col-12"><label class="form-label">Isi surat (cadangan tampilan lama)</label><textarea name="isi_template" rows="10" class="form-control font-monospace" required><?= $f('isi_template') ?></textarea>
<div class="form-text">Penanda yang bisa dipakai: {{nama}} {{nik}} {{ttl}} {{jk}} {{alamat}} {{pekerjaan}} {{agama}} {{keperluan}}</div></div></div>
<div class="mt-3"><button class="btn btn-desa">Simpan jenis surat</button> <a class="btn btn-light" href="jenis_surat.php">Batal</a></div></form>
<?php else: ?>
<a class="btn btn-desa mb-3" href="jenis_surat.php?aksi=form">Tambah jenis surat</a>
<div class="card"><table class="table table-hover mb-0"><thead><tr><th>Kode</th><th>Nama</th><th>Persyaratan</th><th></th></tr></thead><tbody>
<?php foreach ($m->semua('kode') as $r): ?><tr><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['persyaratan']) ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="jenis_surat.php?aksi=form&id=<?= $r['id'] ?>">Ubah</a>
<form method="post" class="d-inline" data-konfirmasi="Hapus jenis surat ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; require '../includes/footer.php';
