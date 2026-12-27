<?php
require '../config/App.php';
$u = Auth::wajib();
$judul = 'Dashboard';
$db = Database::getInstance(); $lap = new Laporan; $pm = new Pengajuan;
require '../includes/header.php';
if ($u['role'] === 'masyarakat'):
    $mine = $pm->daftar([], $u['id']);
    $diproses = count(array_filter($mine, fn($m) => in_array($m['status'], ['menunggu_verifikasi', 'menunggu_persetujuan', 'disetujui'])));
?>
<div class="card p-4 mb-4 d-md-flex flex-md-row align-items-md-center justify-content-between" style="border-left:5px solid var(--merah)">
<div><h2 class="serif mb-1" style="color:var(--merah-tua)">Halo, <?= e(explode(' ', $u['nama'])[0]) ?></h2>
<div class="text-muted">Anda memiliki <?= count($mine) ?> pengajuan, <?= $diproses ?> di antaranya sedang diproses. Surat terbit setelah diperiksa petugas dan disahkan kepala desa.</div></div>
<a class="btn btn-desa mt-3 mt-md-0" href="pengajuan.php"><i class="bi bi-plus-lg me-1"></i>Ajukan surat baru</a></div>
<h5 class="serif mb-3">Pengajuan terbaru</h5>
<div class="row g-3"><?php foreach (array_slice($mine, 0, 4) as $r): ?>
<div class="col-lg-6"><div class="card p-3 h-100"><div class="d-flex justify-content-between mb-1"><b><?= e($r['jenis']) ?></b><?= Pengajuan::badge($r['status']) ?></div>
<div class="small text-muted mb-3">untuk <?= e($r['nama']) ?> &middot; <?= tgl($r['created_at']) ?></div><?= Pengajuan::alur($r['status']) ?>
<a class="small mt-3" href="pengajuan_detail.php?id=<?= $r['id'] ?>">Lihat detail</a></div></div>
<?php endforeach; if (!$mine): ?><div class="col-12"><div class="card p-4 text-center text-muted">Belum ada pengajuan. Mulai dengan memilih jenis surat yang Anda perlukan.</div></div><?php endif; ?></div>
<?php else:
    $r = $lap->ringkas();
    $tunggu = $u['role'] === 'admin' ? ['menunggu_verifikasi', 'disetujui'] : ['menunggu_persetujuan'];
    $antri = array_slice($pm->daftar($tunggu), 0, 6);
    $kartu = $u['role'] === 'admin'
        ? ['Penduduk' => $r['penduduk'], 'Keluarga' => $r['keluarga'], 'Perlu tindakan' => count($pm->daftar($tunggu)), 'Surat terbit' => $r['terbit']]
        : ['Menunggu persetujuan' => count($antri), 'Total pengajuan' => $r['pengajuan'], 'Surat terbit' => $r['terbit'], 'Penduduk' => $r['penduduk']];
?>
<div class="row g-3 mb-4"><?php foreach ($kartu as $l => $n): ?><div class="col-6 col-lg-3"><div class="stat"><div class="n"><?= $n ?></div><div class="l"><?= e($l) ?></div></div></div><?php endforeach; ?></div>
<div class="row g-3"><div class="col-lg-7"><div class="card"><div class="card-header">Perlu tindakan Anda</div><table class="table mb-0"><tbody>
<?php foreach ($antri as $a): ?><tr><td><b><?= e($a['nama']) ?></b><div class="small text-muted"><?= e($a['jenis']) ?> &middot; <?= tgl($a['created_at']) ?></div></td><td><?= Pengajuan::badge($a['status']) ?></td><td class="text-end"><a href="pengajuan_detail.php?id=<?= $a['id'] ?>">Buka</a></td></tr>
<?php endforeach; if (!$antri): ?><tr><td class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="col-lg-5"><div class="card p-3"><h6 class="serif fs-5">Pengajuan menurut status</h6><canvas id="grafik" height="180"></canvas></div></div></div>
<?php $ps = $lap->perStatus(); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('grafik'),{type:'bar',data:{labels:<?= json_encode(array_map(fn($x) => Pengajuan::STATUS[$x['status']][0], $ps)) ?>,datasets:[{data:<?= json_encode(array_map(fn($x) => (int)$x['jml'], $ps)) ?>,backgroundColor:'#8e1b2e',borderRadius:4}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script>
<?php endif; require '../includes/footer.php';
