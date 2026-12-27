<?php
require '../config/App.php';
$u = Auth::wajib(['masyarakat']);
$m = new Pengajuan; $js = new JenisSurat; $dok = new Dokumen; $db = Database::getInstance();
$me = $u['penduduk_id'] ? (new Penduduk)->cari_id($u['penduduk_id']) : null;
$pilihan = ['Kosongkan (orang lain)' => []];
if ($me) {
    $pilihan = ['Data saya - ' . $me['nama'] => Pengajuan::bersihPemohon($me)] + $pilihan;
    if ($me['keluarga_id']) foreach ($db->rows("SELECT * FROM penduduk WHERE keluarga_id=? AND id<>? ORDER BY id", [$me['keluarga_id'], $me['id']]) as $a)
        $pilihan['Keluarga - ' . $a['nama']] = Pengajuan::bersihPemohon($a);
}
$awal = $me ? Pengajuan::bersihPemohon($me) : Pengajuan::bersihPemohon([]);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pem = Pengajuan::bersihPemohon(is_array($_POST['pem'] ?? null) ? $_POST['pem'] : []);
    $jenis = $js->cari_id((int)($_POST['jenis_surat_id'] ?? 0));
    $kep = trim((string)($_POST['keperluan'] ?? ''));
    if (!$jenis) $errors[] = 'Pilih jenis surat.';
    if ($kep === '' || panjang($kep) > 255) $errors[] = 'Keperluan wajib diisi (maks. 255 karakter).';
    $errors = array_merge($errors, Pengajuan::cekPemohon($pem));
    $isian = [];
    if ($jenis) foreach (JenisSurat::fields($jenis['isian']) as $f) {
        $raw = $_POST['isian'][$f['key']] ?? ''; $r = JenisSurat::proses($f, is_string($raw) ? $raw : '');
        if ($r['err']) $errors[] = $r['err']; else $isian[$f['key']] = $r['val'];
    }
    foreach (['KTP' => 'ktp', 'Kartu Keluarga' => 'kk', 'Dokumen pendukung' => 'lain'] as $label => $k) {
        $f = $_FILES[$k] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if ($k === 'lain' && $f['error'] === UPLOAD_ERR_NO_FILE) continue;
        if ($e = Dokumen::cek($f, $label)) $errors[] = $e;
    }
    if (!$errors) {
        $id = $m->buat($u['id'], $pem, $jenis['id'], $kep, $isian); $gagal = [];
        foreach (['KTP' => 'ktp', 'Kartu Keluarga' => 'kk', 'Dokumen pendukung' => 'lain'] as $label => $k) {
            if (($_FILES[$k]['error'] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
            $r = $dok->unggah($id, $label, $_FILES[$k]); if ($r !== true) $gagal[] = $r;
        }
        $gagal ? flash('Pengajuan terkirim, tetapi ada berkas bermasalah: ' . implode(' ', $gagal), 'warning') : flash('Pengajuan terkirim. Petugas desa akan memeriksanya.');
        redirect('pages/pengajuan_detail.php?id=' . $id);
    }
    $awal = $pem;
}
$pv = fn($k) => e($awal[$k] ?? '');
$old = fn($k) => e(is_string($x = $_POST['isian'][$k] ?? '') ? $x : '');
$judul = 'Pengajuan Surat';
require '../includes/header.php';
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<div class="row g-4"><div class="col-xl-8">
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="card p-4 mb-3"><h3 class="bagian"><i>1</i>Pilih jenis surat</h3><div class="row g-2">
<?php foreach ($js->semua('nama') as $j): ?><div class="col-md-6"><label class="pilih"><input type="radio" class="visually-hidden" name="jenis_surat_id" value="<?= $j['id'] ?>" <?= ($_POST['jenis_surat_id'] ?? '') == $j['id'] ? 'checked' : '' ?> required><b><?= e($j['nama']) ?></b><small>Syarat: <?= e($j['persyaratan']) ?></small></label></div><?php endforeach; ?></div></div>

<div class="card p-4 mb-3"><h3 class="bagian"><i>2</i>Data yang tertulis di surat</h3>
<div class="mb-3"><label class="form-label">Isi otomatis dari</label><select id="isiOtomatis" class="form-select"><?php foreach ($pilihan as $l => $d): ?><option data-isi="<?= e(json_encode($d)) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
<div class="form-text">Anda bisa mengubah isian di bawah ini, termasuk untuk orang lain. Petugas akan mencocokkannya dengan KTP dan KK yang Anda unggah.</div></div>
<div class="row g-3">
<div class="col-md-8"><label class="form-label">Nama lengkap</label><input name="pem[nama]" class="form-control" value="<?= $pv('nama') ?>" required></div>
<div class="col-md-4"><label class="form-label">NIK</label><input name="pem[nik]" maxlength="16" inputmode="numeric" class="form-control" value="<?= $pv('nik') ?>" required></div>
<div class="col-md-4"><label class="form-label">Tempat lahir</label><input name="pem[tempat_lahir]" class="form-control" value="<?= $pv('tempat_lahir') ?>" required></div>
<div class="col-md-4"><label class="form-label">Tanggal lahir</label><input type="date" name="pem[tanggal_lahir]" class="form-control" value="<?= $pv('tanggal_lahir') ?>" required></div>
<div class="col-md-4"><label class="form-label">Jenis kelamin</label><select name="pem[jenis_kelamin]" class="form-select" required><option value="">Pilih</option><option value="L" <?= $pv('jenis_kelamin') === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $pv('jenis_kelamin') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
<div class="col-md-6"><label class="form-label">Alamat</label><input name="pem[alamat]" class="form-control" value="<?= $pv('alamat') ?>" required></div>
<div class="col-md-3"><label class="form-label">RT</label><input name="pem[rt]" maxlength="3" class="form-control" value="<?= $pv('rt') ?>"></div>
<div class="col-md-3"><label class="form-label">RW</label><input name="pem[rw]" maxlength="3" class="form-control" value="<?= $pv('rw') ?>"></div>
<div class="col-md-4"><label class="form-label">Agama</label><select name="pem[agama]" class="form-select"><option value="">Pilih</option><?php foreach (Pengajuan::AGAMA as $a): ?><option <?= $pv('agama') === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Status perkawinan</label><select name="pem[status_kawin]" class="form-select"><option value="">Pilih</option><?php foreach (Pengajuan::KAWIN as $a): ?><option <?= $pv('status_kawin') === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Pekerjaan</label><input name="pem[pekerjaan]" class="form-control" value="<?= $pv('pekerjaan') ?>" required></div></div></div>

<div class="card p-4 mb-3"><h3 class="bagian"><i>3</i>Keperluan dan isian surat</h3>
<div class="mb-3"><label class="form-label">Keperluan</label><input name="keperluan" maxlength="255" class="form-control" value="<?= e(is_string($_POST['keperluan'] ?? '') ? ($_POST['keperluan'] ?? '') : '') ?>" placeholder="Contoh: persyaratan pengajuan kredit usaha" required></div>
<?php foreach ($js->semua() as $j): $fl = JenisSurat::fields($j['isian']); if (!$fl) continue; ?>
<div class="isian row g-3" data-jenis="<?= $j['id'] ?>" hidden><div class="col-12 text-muted small">Isian khusus untuk <?= e($j['nama']) ?></div>
<?php foreach ($fl as $f): ?><div class="col-md-<?= $f['tipe'] === 'textarea' ? 12 : 6 ?>"><label class="form-label"><?= e($f['label']) ?></label>
<?php $n = 'isian[' . e($f['key']) . ']'; if ($f['tipe'] === 'textarea'): ?><textarea name="<?= $n ?>" rows="3" maxlength="255" class="form-control" disabled><?= $old($f['key']) ?></textarea>
<?php elseif ($f['tipe'] === 'uang'): ?><div class="input-group"><span class="input-group-text">Rp</span><input name="<?= $n ?>" inputmode="numeric" class="form-control" value="<?= $old($f['key']) ?>" disabled></div>
<?php else: ?><input name="<?= $n ?>" type="<?= $f['tipe'] === 'date' ? 'date' : 'text' ?>" <?= $f['tipe'] === 'number' ? 'inputmode="numeric"' : '' ?> maxlength="255" class="form-control" value="<?= $old($f['key']) ?>" disabled><?php endif; ?></div><?php endforeach; ?></div>
<?php endforeach; ?></div>

<div class="card p-4 mb-3"><h3 class="bagian"><i>4</i>Dokumen persyaratan</h3><div class="row g-3">
<div class="col-md-6"><label class="form-label">KTP</label><input type="file" name="ktp" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required></div>
<div class="col-md-6"><label class="form-label">Kartu Keluarga</label><input type="file" name="kk" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required></div>
<div class="col-12"><label class="form-label">Dokumen pendukung (opsional)</label><input type="file" name="lain" class="form-control" accept=".pdf,.jpg,.jpeg,.png"><div class="form-text">PDF, JPG, atau PNG. Maksimal 2 MB per berkas.</div></div></div></div>
<div class="alert alert-light border"><i class="bi bi-shield-check me-1"></i>Surat baru terbit setelah pengajuan diperiksa petugas desa dan disetujui kepala desa.</div>
<button class="btn btn-desa btn-lg">Kirim pengajuan</button></form></div>
<div class="col-xl-4"><div class="card"><div class="card-header">Riwayat pengajuan saya</div><ul class="list-group list-group-flush">
<?php foreach ($m->daftar([], $u['id']) as $r): ?><li class="list-group-item"><div class="d-flex justify-content-between"><b><?= e($r['jenis']) ?></b><?= Pengajuan::badge($r['status']) ?></div><div class="small text-muted"><?= e($r['nama']) ?> &middot; <?= tgl($r['created_at']) ?></div><a class="small" href="pengajuan_detail.php?id=<?= $r['id'] ?>">Detail</a></li>
<?php endforeach; ?></ul></div></div></div>
<?php require '../includes/footer.php';
