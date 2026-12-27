<?php
require '../config/App.php';
$u = Auth::wajib();
$id = (int)($_GET['id'] ?? 0);
$pm = new Pengajuan; $sm = new Surat;
$p = $pm->detail($id); $s = $p ? $sm->bySurat($id) : null;
if (!$p || !$s || ($u['role'] === 'masyarakat' && $p['user_id'] != $u['id'])) { http_response_code(404); die('Surat tidak ditemukan.'); }
$judul = 'Surat ' . $s['nomor_surat'];
require '../includes/header.php'; ?>
<div class="no-print mb-3"><button class="btn btn-desa" onclick="window.print()">Cetak atau simpan PDF</button>
<span class="text-muted small ms-2">Di jendela cetak, pilih printer "Save as PDF" untuk menyimpan sebagai PDF.</span></div>
<div class="bg-white p-5 mx-auto shadow-sm" style="max-width:800px;font-family:'Times New Roman',serif;font-size:14pt;line-height:1.5">
<div class="kop"><?php if ($lg = logo_url()): ?><img src="<?= $lg ?>" alt="Logo"><?php endif; ?><div class="teks">
<div class="fw-bold">PEMERINTAH KABUPATEN/KOTA <?= strtoupper(e(DESA_KABUPATEN)) ?></div>
<div class="fw-bold">KECAMATAN <?= strtoupper(e(DESA_KECAMATAN)) ?></div>
<div class="fw-bold" style="font-size:20pt">DESA <?= strtoupper(e(DESA_NAMA)) ?></div>
<div style="font-size:11pt"><?= e(DESA_ALAMAT) ?></div></div><div style="width:92px"></div></div>
<div class="text-center mb-4"><div class="fw-bold text-decoration-underline"><?= strtoupper(e($p['jenis'])) ?></div><div>Nomor: <?= e($s['nomor_surat']) ?></div></div>
<div style="white-space:pre-wrap"><?= $sm->isi($p) ?></div>
<div class="mt-5 ms-auto" style="width:250px"><div><?= e(DESA_NAMA) ?>, <?= tgl($s['tanggal_terbit']) ?></div><div>Kepala Desa,</div><div style="height:80px"></div><div class="fw-bold text-decoration-underline"><?= e(KADES_NAMA) ?></div></div></div>
<?php require '../includes/footer.php';
