<?php
require '../config/App.php'; Auth::wajib(['admin']);
$judul = 'Log Aktivitas Pengguna (200 terakhir)';
require '../includes/header.php'; ?>
<div class="card"><table class="table table-sm mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>IP</th></tr></thead><tbody>
<?php foreach ((new Laporan)->aktivitas() as $a): ?><tr><td><?= e($a['created_at']) ?></td><td><?= e($a['username'] ?? '-') ?></td><td><?= e($a['aktivitas']) ?></td><td><?= e($a['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php require '../includes/footer.php';
