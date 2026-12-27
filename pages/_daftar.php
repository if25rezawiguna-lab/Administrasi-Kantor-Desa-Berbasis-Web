<?php
// Tabel daftar pengajuan bersama untuk halaman verifikasi dan persetujuan
$rows = (new Pengajuan)->daftar($filter);
?>
<div class="card"><table class="table table-hover mb-0"><thead><tr><th>Tanggal</th><th>Pemohon</th><th>Jenis surat</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= tgl($r['created_at']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['jenis']) ?></td><td><?= Pengajuan::badge($r['status']) ?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-success" href="pengajuan_detail.php?id=<?= $r['id'] ?>">Buka</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu tindakan.</td></tr><?php endif; ?></tbody></table></div>
