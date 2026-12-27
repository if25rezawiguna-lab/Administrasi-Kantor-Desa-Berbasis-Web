<?php
require '../config/App.php';
$u = Auth::wajib();
$m = new Pengajuan; $dok = new Dokumen;
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $m->detail($id);
if (!$p || ($u['role'] === 'masyarakat' && $p['user_id'] != $u['id'])) { http_response_code(404); die('Pengajuan tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $cat = trim($_POST['catatan'] ?? ''); $s = $p['status'];
    if ($u['role'] === 'masyarakat' && $aksi === 'kirim_ulang' && $s === 'perlu_perbaikan') {
        $ok = true;
        foreach (['KTP' => 'ktp', 'Kartu Keluarga' => 'kk', 'Dokumen pendukung' => 'lain'] as $l => $k) {
            if (($_FILES[$k]['error'] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
            $r = $dok->unggah($id, $l, $_FILES[$k]); if ($r !== true) { flash($r, 'danger'); $ok = false; }
        }
        if ($ok) { $m->ubahStatus($id, 'menunggu_verifikasi', 'Berkas diperbaiki dan dikirim ulang', $u['id']); flash('Pengajuan dikirim ulang.'); }
    } elseif ($u['role'] === 'admin' && $s === 'menunggu_verifikasi' && $aksi === 'valid') {
        $m->ubahStatus($id, 'menunggu_persetujuan', $cat ?: 'Data dan dokumen lengkap', $u['id']); flash('Pengajuan diteruskan ke kepala desa.');
    } elseif ($u['role'] === 'admin' && $s === 'menunggu_verifikasi' && $aksi === 'perbaikan') {
        if ($cat === '') flash('Catatan perbaikan wajib diisi.', 'danger');
        else { $m->ubahStatus($id, 'perlu_perbaikan', $cat, $u['id']); flash('Pengajuan dikembalikan ke pemohon.'); }
    } elseif ($u['role'] === 'kades' && $s === 'menunggu_persetujuan' && in_array($aksi, ['setuju', 'tolak'])) {
        $per = new Persetujuan; $er = $per->validasi(['keputusan' => $aksi, 'catatan' => $cat]);
        if ($er) flash($er[0], 'danger'); else { $per->putuskan($id, $u['id'], $aksi, $cat); flash('Keputusan tercatat.'); }
    } elseif ($u['role'] === 'admin' && $s === 'disetujui' && $aksi === 'terbitkan') {
        $no = (new Surat)->terbitkan($id, $u['id']); flash('Surat diterbitkan dengan nomor ' . $no);
        redirect('pages/surat_cetak.php?id=' . $id);
    } else flash('Aksi tidak diizinkan pada status ini.', 'danger');
    redirect('pages/pengajuan_detail.php?id=' . $id);
}
$judul = 'Detail Pengajuan #' . $id;
require '../includes/header.php';
$s = $p['status'];
$nilai = json_decode($p['data_isian'] ?? '', true) ?: [];
?>
<div class="card p-4 mb-4"><div class="d-flex justify-content-between align-items-start mb-3"><div><h3 class="serif mb-0"><?= e($p['jenis']) ?></h3><div class="text-muted small">Diajukan <?= tgl($p['created_at']) ?> oleh <?= e($p['pengaju']) ?></div></div><?= Pengajuan::badge($s) ?></div><?= Pengajuan::alur($s) ?>
<?php if ($p['catatan']): ?><div class="alert alert-light border mt-3 mb-0"><b>Catatan terakhir:</b> <?= e($p['catatan']) ?></div><?php endif; ?></div>
<?php if ($u['role'] === 'admin'): ?><a class="btn btn-outline-secondary mb-3 no-print" href="pengajuan_edit.php?id=<?= $id ?>">Ubah / hapus pengajuan</a><?php endif; ?>
<div class="row g-4"><div class="col-lg-7">
<div class="card p-3 mb-3"><h5 class="serif">Data yang tertulis di surat</h5><dl class="row mb-0">
<dt class="col-4">Nama</dt><dd class="col-8"><?= e($p['nama']) ?></dd><dt class="col-4">NIK</dt><dd class="col-8"><?= e($p['nik']) ?></dd>
<dt class="col-4">Tempat/Tgl lahir</dt><dd class="col-8"><?= e($p['tempat_lahir']) ?>, <?= tgl($p['tanggal_lahir']) ?></dd>
<dt class="col-4">Jenis kelamin</dt><dd class="col-8"><?= $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd>
<dt class="col-4">Alamat</dt><dd class="col-8"><?= e($p['alamat']) ?> RT <?= e($p['rt']) ?>/RW <?= e($p['rw']) ?></dd>
<dt class="col-4">Agama / Status</dt><dd class="col-8"><?= e($p['agama'] ?: '-') ?> / <?= e($p['status_kawin'] ?: '-') ?></dd>
<dt class="col-4">Pekerjaan</dt><dd class="col-8"><?= e($p['pekerjaan']) ?></dd>
<dt class="col-4">Keperluan</dt><dd class="col-8"><?= e($p['keperluan']) ?></dd>
<?php foreach (JenisSurat::fields($p['isian']) as $f): if (!isset($nilai[$f['key']])) continue; ?><dt class="col-4"><?= e($f['label']) ?></dt><dd class="col-8"><?= e(JenisSurat::tampil($f, $nilai[$f['key']])) ?></dd><?php endforeach; ?></dl></div>
<div class="card p-3 mb-3"><h5 class="serif">Dokumen persyaratan</h5><ul class="mb-0">
<?php foreach ($dok->daftar($id) as $d): ?><li><?= e($d['nama_dokumen']) ?> - <a href="dokumen_unduh.php?id=<?= $d['id'] ?>" target="_blank"><?= e($d['original_name']) ?></a></li><?php endforeach; ?></ul></div>
<?php if ($u['role'] === 'masyarakat' && $s === 'perlu_perbaikan'): ?>
<div class="card p-3 mb-3"><h5 class="serif">Perbaiki berkas</h5><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="kirim_ulang">
<div class="mb-2"><label class="form-label">KTP baru</label><input type="file" name="ktp" class="form-control" accept=".pdf,.jpg,.jpeg,.png"></div>
<div class="mb-2"><label class="form-label">Kartu Keluarga baru</label><input type="file" name="kk" class="form-control" accept=".pdf,.jpg,.jpeg,.png"></div>
<div class="mb-2"><label class="form-label">Dokumen pendukung</label><input type="file" name="lain" class="form-control" accept=".pdf,.jpg,.jpeg,.png"></div>
<button class="btn btn-desa">Kirim ulang</button></form></div>
<?php endif; ?>
<?php if ($u['role'] === 'admin' && $s === 'menunggu_verifikasi'): ?>
<div class="card p-3 mb-3"><h5 class="serif">Verifikasi petugas</h5><p class="small text-muted">Cocokkan data di atas dengan KTP dan Kartu Keluarga yang diunggah.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<textarea name="catatan" class="form-control mb-2" rows="2" placeholder="Catatan (wajib bila meminta perbaikan)"></textarea>
<button name="aksi" value="valid" class="btn btn-desa">Data sesuai, teruskan ke kepala desa</button> <button name="aksi" value="perbaikan" class="btn btn-outline-danger">Minta perbaikan</button></form></div>
<?php elseif ($u['role'] === 'kades' && $s === 'menunggu_persetujuan'): ?>
<div class="card p-3 mb-3"><h5 class="serif">Keputusan kepala desa</h5><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
<textarea name="catatan" class="form-control mb-2" rows="2" placeholder="Keterangan (wajib bila menolak)"></textarea>
<button name="aksi" value="setuju" class="btn btn-desa">Setujui</button> <button name="aksi" value="tolak" class="btn btn-outline-danger">Tolak</button></form></div>
<?php elseif ($u['role'] === 'admin' && $s === 'disetujui'): ?>
<form method="post" class="mb-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button name="aksi" value="terbitkan" class="btn btn-desa">Terbitkan surat</button></form>
<?php elseif ($s === 'terbit'): ?><a class="btn btn-desa mb-3" href="surat_cetak.php?id=<?= $id ?>"><i class="bi bi-printer me-1"></i>Lihat dan cetak surat</a><?php endif; ?>
</div><div class="col-lg-5"><div class="card p-3"><h5 class="serif">Riwayat status</h5><ul class="list-unstyled mb-0">
<?php foreach ($m->daftarRiwayat($id) as $r): ?><li class="mb-3 ps-3" style="border-left:3px solid var(--emas)"><?= Pengajuan::badge($r['status']) ?> <div class="small text-muted"><?= tgl($r['created_at']) . ' ' . date('H:i', strtotime($r['created_at'])) ?> &middot; <?= e($r['pelaku']) ?></div>
<?php if ($r['catatan']): ?><div class="small"><?= e($r['catatan']) ?></div><?php endif; ?></li><?php endforeach; ?></ul></div></div></div>
<?php require '../includes/footer.php';
