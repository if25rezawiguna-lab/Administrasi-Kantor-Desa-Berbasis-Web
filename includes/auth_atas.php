<?php $logo = logo_url(); ?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> - Desa <?= e(DESA_NAMA) ?></title><link rel="icon" href="<?= $logo ?>">
<link href="https://fonts.googleapis.com/css2?family=Newsreader:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head><body>
<div class="auth"><section class="auth-hero"><div>
<?php if ($logo): ?><img src="<?= $logo ?>" alt="Logo desa"><?php endif; ?>
<h1>Layanan surat desa, tertib dan terpercaya.</h1>
<p>Pemerintah Desa <?= e(DESA_NAMA) ?>, Kecamatan <?= e(DESA_KECAMATAN) ?>, <?= e(DESA_KABUPATEN) ?>. Ajukan surat keterangan dari rumah, pantau prosesnya, lalu ambil surat yang sudah disahkan.</p></div>
<?= str_replace('class="alur"', 'class="alur terang"', Pengajuan::alur('menunggu_persetujuan')) ?></section>
<section class="auth-form"><div>
