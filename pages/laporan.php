<?php
require '../config/App.php';
Auth::wajib(['admin', 'kades']);
$lap = new Laporan;
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');
$rekap = $lap->rekap($dari, $sampai);
if (isset($_GET['csv'])) {
    Log::catat('Unduh laporan CSV');
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan_pengajuan_' . $dari . '_' . $sampai . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['ID', 'Tanggal', 'Pemohon', 'Jenis surat', 'Status']);
    foreach ($rekap as $r) fputcsv($o, [$r['id'], $r['created_at'], $r['nama'], $r['jenis'], Pengajuan::STATUS[$r['status']][0]]);
    exit;
}
$judul = 'Laporan Administrasi Desa';
$r = $lap->ringkas();
require '../includes/header.php'; ?>
<form class="row g-2 mb-3 no-print" method="get"><div class="col-auto"><input type="date" name="dari" value="<?= e($dari) ?>" class="form-control"></div>
<div class="col-auto"><input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control"></div>
<div class="col-auto"><button class="btn btn-desa">Tampilkan</button> <button name="csv" value="1" class="btn btn-outline-success">Unduh CSV</button> <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Cetak</button></div></form>
<div class="row g-3 mb-3"><?php foreach (['Penduduk' => $r['penduduk'], 'Keluarga' => $r['keluarga'], 'Pengajuan' => $r['pengajuan'], 'Surat terbit' => $r['terbit']] as $l => $n): ?>
<div class="col-6 col-md-3"><div class="stat"><div class="n"><?= $n ?></div><div class="l"><?= $l ?></div></div></div><?php endforeach; ?></div>
<div class="row g-3 mb-3">
<div class="col-md-4"><div class="card p-3"><h6>Penduduk menurut jenis kelamin</h6><?php foreach ($lap->perGender() as $g): ?><div><?= $g['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>: <b><?= $g['jml'] ?></b></div><?php endforeach; ?></div></div>
<div class="col-md-4"><div class="card p-3"><h6>Pengajuan menurut jenis surat</h6><?php foreach ($lap->perJenis() as $g): ?><div><?= e($g['nama']) ?>: <b><?= $g['jml'] ?></b></div><?php endforeach; ?></div></div>
<div class="col-md-4"><div class="card p-3"><h6>Pengajuan menurut status</h6><?php foreach ($lap->perStatus() as $g): ?><div><?= Pengajuan::STATUS[$g['status']][0] ?>: <b><?= $g['jml'] ?></b></div><?php endforeach; ?></div></div></div>
<div class="card"><div class="card-header">Rekap pengajuan <?= tgl($dari) ?> sampai <?= tgl($sampai) ?></div><table class="table mb-0"><thead><tr><th>Tanggal</th><th>Pemohon</th><th>Jenis surat</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rekap as $x): ?><tr><td><?= tgl($x['created_at']) ?></td><td><?= e($x['nama']) ?></td><td><?= e($x['jenis']) ?></td><td><?= Pengajuan::STATUS[$x['status']][0] ?></td></tr>
<?php endforeach; if (!$rekap): ?><tr><td colspan="4" class="text-center text-muted py-3">Tidak ada pengajuan pada rentang tanggal ini.</td></tr><?php endif; ?></tbody></table></div>
<?php require '../includes/footer.php';
