<?php
/**
 * Halaman bagan struktur organisasi tersendiri: lebar penuh, dengan tombol unduh gambar & cetak.
 *
 * @var array $page
 * @var array $b blok simtepa (tampilan bagan)
 */
$siteName = setting('site_name', 'Pengadilan Agama');
$back     = site_url($page['section'] . '/' . $page['slug']);
?>
<!DOCTYPE html>
<html lang="id"<?= site_font_px() !== 16 ? ' style="--base-font-size:' . site_font_px() . 'px"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(($b['heading'] ?: 'Bagan Struktur Organisasi') . ' — ' . $siteName) ?></title>
    <meta name="description" content="<?= esc('Bagan struktur organisasi ' . $siteName . ' beserta nama, foto, dan pangkat pejabat.') ?>">
    <meta name="theme-color" content="#056e4f">
    <link rel="canonical" href="<?= esc(current_url()) ?>">
    <?= favicon_tags() ?>
    <link rel="stylesheet" href="<?= asset('assets/vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
</head>
<body class="org-page">
    <header class="org-page__bar">
        <a href="<?= esc($back, 'attr') ?>" class="btn btn-sm btn-light"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali<span class="org-page__back-txt"> ke <?= esc($page['title']) ?></span></a>
        <h1 class="h6 fw-bold mb-0 text-white text-truncate"><?= esc($b['heading'] ?: 'Bagan Struktur Organisasi') ?> · <?= esc($siteName) ?></h1>
    </header>
    <main class="org-page__main">
        <?= view('site/page_blocks/simtepa', ['b' => $b, 'page' => $page, 'full' => true]) ?>
    </main>
    <script src="<?= asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
    <script src="<?= asset('assets/vendor/html-to-image/html-to-image.js') ?>" defer></script>
    <script src="<?= asset('assets/js/site.js') ?>" defer></script>
</body>
</html>
