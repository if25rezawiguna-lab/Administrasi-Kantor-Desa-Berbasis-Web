<?php
// Koreksi dan hapus pengajuan surat (khusus admin)
require '../config/App.php';
$u = Auth::wajib(['admin']);
$db = Database::getInstance();
$m = new Pengajuan; $sm = new Surat;
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $m->detail($id);
if (!$p) { http_response_code(404); die('Pengajuan tidak ditemukan.'); }
$surat = $sm->bySurat($id);
$fields = JenisSurat::fields($p['isian']);
$nilai = json_decode($p['data_isian'] ?? '', true) ?: [];
$pem = Pengajuan::bersihPemohon($p);
$kep = $p['keperluan'];
$nomor = $surat['nomor_surat'] ?? '';
$tanggal = $surat['tanggal_terbit'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $berkas = (new Dokumen)->daftar($id);
        $m->hapus($id); // dokumen, persetujuan, surat, riwayat ikut terhapus (ON DELETE CASCADE)
        foreach ($berkas as $b) {
            $path = UPLOAD_DIR . basename($b['file_name']);
            if (is_file($path)) unlink($path);
        }
        Log::catat('Hapus pengajuan #' . $id);
        flash('Pengajuan #' . $id . ' dihapus.');
        redirect('pages/dashboard.php');
    }
    $pem = Pengajuan::bersihPemohon(is_array($_POST['pem'] ?? null) ? $_POST['pem'] : []);
    $kep = trim($_POST['keperluan'] ?? '');
    $errors = Pengajuan::cekPemohon($pem);
    if ($kep === '' || panjang($kep) > 255) $errors[] = 'Keperluan wajib diisi (maks. 255 karakter).';
    foreach ($fields as $f) {
        $raw = $_POST['isian'][$f['key']] ?? '';
        $r = JenisSurat::proses($f, is_string($raw) ? $raw : '');
        if ($r['err']) $errors[] = $r['err'];
        $nilai[$f['key']] = $r['err'] ? $raw : $r['val'];
    }
    if ($surat) {
        $nomor = trim($_POST['nomor_surat'] ?? '');
        $tanggal = $_POST['tanggal_terbit'] ?? '';
        if ($nomor === '' || panjang($nomor) > 60) $errors[] = 'Nomor surat wajib diisi (maks. 60 karakter).';
        if (!DateTime::createFromFormat('!Y-m-d', $tanggal)) $errors[] = 'Tanggal terbit tidak valid.';
        if ($db->val("SELECT COUNT(*) FROM surat WHERE nomor_surat=? AND pengajuan_id<>?", [$nomor, $id])) $errors[] = 'Nomor surat sudah dipakai.';
    }
    if (!$errors) {
        $pid = $db->val("SELECT id FROM penduduk WHERE nik=?", [$pem['nik']]);
        $db->exec("UPDATE pengajuan_surat SET penduduk_id=?,keperluan=?,pemohon_nama=?,pemohon_nik=?,data_pemohon=?,data_isian=? WHERE id=?",
            [$pid, $kep, $pem['nama'], $pem['nik'], json_encode($pem, JSON_UNESCAPED_UNICODE), json_encode($nilai, JSON_UNESCAPED_UNICODE), $id]);
        if ($surat) $db->exec("UPDATE surat SET nomor_surat=?,tanggal_terbit=? WHERE pengajuan_id=?", [$nomor, $tanggal, $id]);
        $m->riwayat($id, $p['status'], 'Data dikoreksi petugas', $u['id']);
        Log::catat('Ubah pengajuan #' . $id);
        flash('Perubahan disimpan.');
        redirect('pages/pengajuan_detail.php?id=' . $id);
    }
}

$judul = 'Ubah Pengajuan #' . $id;
require '../includes/header.php';
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
$label = ['nama' => 'Nama lengkap', 'nik' => 'NIK', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir',
    'alamat' => 'Alamat', 'rt' => 'RT', 'rw' => 'RW', 'pekerjaan' => 'Pekerjaan'];
$opsi = ['jenis_kelamin' => ['Jenis kelamin', ['L' => 'Laki-laki', 'P' => 'Perempuan']],
    'agama' => ['Agama', array_combine(Pengajuan::AGAMA, Pengajuan::AGAMA)],
    'status_kawin' => ['Status perkawinan', array_combine(Pengajuan::KAWIN, Pengajuan::KAWIN)]];
?>
<form method="post" class="card p-3 mb-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="row g-3">
<?php foreach ($label as $k => $l): ?><div class="col-md-4"><label class="form-label"><?= $l ?></label><input type="<?= $k === 'tanggal_lahir' ? 'date' : 'text' ?>" name="pem[<?= $k ?>]" class="form-control" value="<?= e($pem[$k]) ?>"></div><?php endforeach; ?>
<?php foreach ($opsi as $k => [$l, $pil]): ?><div class="col-md-4"><label class="form-label"><?= $l ?></label><select name="pem[<?= $k ?>]" class="form-select"><option value="">Pilih</option><?php foreach ($pil as $val => $txt): ?><option value="<?= e($val) ?>" <?= $pem[$k] === $val ? 'selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?></select></div><?php endforeach; ?>
<div class="col-12"><label class="form-label">Keperluan</label><input name="keperluan" maxlength="255" class="form-control" value="<?= e($kep) ?>"></div>
<?php foreach ($fields as $f): ?><div class="col-md-6"><label class="form-label"><?= e($f['label']) ?></label><input type="<?= $f['tipe'] === 'date' ? 'date' : 'text' ?>" name="isian[<?= e($f['key']) ?>]" class="form-control" value="<?= e($nilai[$f['key']] ?? '') ?>"></div><?php endforeach; ?>
<?php if ($surat): ?><div class="col-md-6"><label class="form-label">Nomor surat</label><input name="nomor_surat" maxlength="60" class="form-control" value="<?= e($nomor) ?>"></div>
<div class="col-md-6"><label class="form-label">Tanggal terbit</label><input type="date" name="tanggal_terbit" class="form-control" value="<?= e($tanggal) ?>"></div><?php endif; ?></div>
<div class="mt-3"><button class="btn btn-desa">Simpan perubahan</button> <a class="btn btn-light" href="pengajuan_detail.php?id=<?= $id ?>">Batal</a></div></form>
<form method="post" data-konfirmasi="Hapus pengajuan ini beserta dokumen dan suratnya? Tidak bisa dikembalikan."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="hapus"><button class="btn btn-outline-danger">Hapus pengajuan</button></form>
<?php require '../includes/footer.php';
