<?php
// Kelola akun pengguna (khusus admin): tambah, ubah, reset password, hapus
require '../config/App.php';
$u = Auth::wajib(['admin']);
$db = Database::getInstance();
$aksi = $_GET['aksi'] ?? 'daftar';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $dipakai = $db->val("SELECT COUNT(*) FROM pengajuan_surat WHERE user_id=?", [$id])
                 + $db->val("SELECT COUNT(*) FROM persetujuan WHERE kades_id=?", [$id])
                 + $db->val("SELECT COUNT(*) FROM surat WHERE diterbitkan_oleh=?", [$id]);
        if ($id == $u['id']) flash('Akun yang sedang dipakai tidak dapat dihapus.', 'danger');
        elseif ($dipakai) flash('Akun sudah punya riwayat pengajuan atau surat. Nonaktifkan saja lewat tombol Ubah.', 'danger');
        else { $db->exec("DELETE FROM users WHERE id=?", [$id]); Log::catat('Hapus akun #' . $id); flash('Akun dihapus.'); }
        redirect('pages/akun.php');
    }
    $d = [
        'id' => $id,
        'username' => trim($_POST['username'] ?? ''),
        'nama' => trim($_POST['nama'] ?? ''),
        'role' => $_POST['role'] ?? '',
        'penduduk_id' => $_POST['penduduk_id'] ?? '',
        'aktif' => isset($_POST['aktif']) ? 1 : 0,
    ];
    $pass = $_POST['password'] ?? '';
    // admin tidak boleh mengunci dirinya sendiri
    if ($id == $u['id']) { $d['role'] = 'admin'; $d['aktif'] = 1; }

    if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $d['username'])) $errors[] = 'Username 4-30 karakter: huruf, angka, atau garis bawah.';
    if ($d['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if (!in_array($d['role'], ['masyarakat', 'admin', 'kades'])) $errors[] = 'Peran tidak valid.';
    if (!$id && $pass === '') $errors[] = 'Password wajib diisi untuk akun baru.';
    if ($pass !== '' && strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($db->val("SELECT COUNT(*) FROM users WHERE username=? AND id<>?", [$d['username'], $id])) $errors[] = 'Username sudah dipakai.';
    if ($d['penduduk_id'] !== '' && $db->val("SELECT COUNT(*) FROM users WHERE penduduk_id=? AND id<>?", [$d['penduduk_id'], $id])) $errors[] = 'Penduduk ini sudah punya akun.';

    if (!$errors) {
        $v = [$d['username'], $d['nama'], $d['role'], $d['penduduk_id'] !== '' ? $d['penduduk_id'] : null, $d['aktif']];
        if ($id) {
            $db->exec("UPDATE users SET username=?,nama=?,role=?,penduduk_id=?,aktif=? WHERE id=?", array_merge($v, [$id]));
            if ($pass !== '') $db->exec("UPDATE users SET password=? WHERE id=?", [password_hash($pass, PASSWORD_DEFAULT), $id]);
            if ($id == $u['id']) { $_SESSION['user']['username'] = $d['username']; $_SESSION['user']['nama'] = $d['nama']; }
        } else {
            $db->exec("INSERT INTO users (username,nama,role,penduduk_id,aktif,password) VALUES (?,?,?,?,?,?)", array_merge($v, [password_hash($pass, PASSWORD_DEFAULT)]));
        }
        Log::catat('Simpan akun ' . $d['username']);
        flash('Akun disimpan.');
        redirect('pages/akun.php');
    }
    $aksi = 'form'; $data = $d;
}

$judul = 'Kelola Akun';
require '../includes/header.php';
if ($aksi === 'form'):
    $data = $data ?? ($db->row("SELECT * FROM users WHERE id=?", [(int)($_GET['id'] ?? 0)])
        ?: ['id' => '', 'username' => '', 'nama' => '', 'role' => 'masyarakat', 'penduduk_id' => '', 'aktif' => 1]);
    $f = fn($k) => e($data[$k] ?? '');
    foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>'; ?>
<form method="post" class="card p-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f('id') ?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label">Username</label><input name="username" class="form-control" value="<?= $f('username') ?>" required></div>
<div class="col-md-6"><label class="form-label">Nama</label><input name="nama" class="form-control" value="<?= $f('nama') ?>" required></div>
<div class="col-md-6"><label class="form-label">Peran</label><select name="role" class="form-select"><?php foreach (['masyarakat' => 'Masyarakat', 'admin' => 'Petugas Desa', 'kades' => 'Kepala Desa'] as $k => $l): ?><option value="<?= $k ?>" <?= $f('role') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label">Data penduduk (untuk warga)</label><select name="penduduk_id" class="form-select"><option value="">- Tidak terhubung -</option>
<?php foreach ((new Penduduk)->semua('nama') as $p): ?><option value="<?= $p['id'] ?>" <?= $f('penduduk_id') == $p['id'] ? 'selected' : '' ?>><?= e($p['nik'] . ' - ' . $p['nama']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label">Password<?= $f('id') ? ' baru (kosongkan bila tidak diganti)' : '' ?></label><input type="password" name="password" class="form-control" autocomplete="new-password"></div>
<div class="col-md-6 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="aktif" id="aktif" <?= $data['aktif'] ? 'checked' : '' ?>><label class="form-check-label" for="aktif">Akun aktif</label></div></div></div>
<div class="mt-3"><button class="btn btn-desa">Simpan akun</button> <a class="btn btn-light" href="akun.php">Batal</a></div></form>
<?php else: ?>
<a class="btn btn-desa mb-3" href="akun.php?aksi=form">Tambah akun</a>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($db->rows("SELECT * FROM users ORDER BY id") as $r): ?><tr><td><?= e($r['username']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['role']) ?></td><td><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="akun.php?aksi=form&id=<?= $r['id'] ?>">Ubah</a>
<?php if ($r['id'] != $u['id']): ?><form method="post" class="d-inline" data-konfirmasi="Hapus akun <?= e($r['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; require '../includes/footer.php';
