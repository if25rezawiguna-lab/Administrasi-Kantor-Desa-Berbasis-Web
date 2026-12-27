<?php
require '../config/App.php';
$u = Auth::wajib();
$judul = $u['role'] === 'masyarakat' ? 'Surat Saya' : 'Surat yang Diterbitkan';
$rows = (new Surat)->daftar($u['role'] === 'masyarakat' ? $u['id'] : null);
require '../includes/header.php'; ?>
<div class="card"><table class="table table-hover mb-0"><thead><tr><th>No. surat</th><th>Tanggal</th><th>Pemohon</th><th>Jenis</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nomor_surat']) ?></td><td><?= tgl($r['tanggal_terbit']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['jenis']) ?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-success" href="surat_cetak.php?id=<?= $r['pid'] ?>">Lihat dan cetak</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada surat yang terbit.</td></tr><?php endif; ?></tbody></table></div>
<?php require '../includes/footer.php';
