<?= $this->extend('layouts/site') ?>
<?= $this->section('content') ?>
<div class="container-lg py-5">
<?php
$cat      = $post['category'];
$catName  = $categories[$cat] ?? $cat;
$archive  = setting('news_archive', '1') === '1';
$py       = (int) substr((string) $post['published_at'], 0, 4);
$pm       = (int) substr((string) $post['published_at'], 5, 2);
// halaman Arsip kategori ini (Arsip Berita / Pengumuman / Artikel) bila fitur Arsipkan dipakai
$arsipPage = news_archiving() && isset(\App\Controllers\Archive::PAGES[$cat]);
$arsipUrl = static fn (array $q) => site_url('berita/kategori/' . $cat) . '?' . http_build_query($q + ['tampilan' => 'daftar']);
?>
    <a href="<?= site_url('berita/kategori/' . $cat) ?>" class="btn btn-outline-success mb-4"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke <?= esc($catName) ?></a>
    <div class="row g-4">
        <div class="col-lg-8">
            <article class="bg-white p-4 p-md-5 rounded-3 shadow-sm">
                <a href="<?= site_url('berita/kategori/' . $cat) ?>" class="badge bg-pa-primary mb-2 text-decoration-none" title="Semua <?= esc($catName, 'attr') ?>"><?= esc($catName) ?></a>
                <?php if (! empty($preview)): ?>
                    <div class="alert alert-warning small">Pratinjau: berita ini berstatus <strong><?= $post['status'] === 'published' ? 'terjadwal (terbit ' . esc(tanggal_id($post['published_at'])) . ')' : 'draft' ?></strong> dan belum tampil untuk publik.</div>
                <?php endif ?>
                <h1 class="font-display h2 fw-bold text-pa-primary"><?= esc(judul_berita($post['title'])) ?></h1>
                <?php if (in_array($cat, ['artikel', 'opini'], true) && $post['author']): ?>
                    <p class="post-byline mb-3">Oleh: <strong><?= esc($post['author']) ?></strong><?php if (! empty($post['author_title'])): ?><span class="d-block d-sm-inline text-secondary"><span class="d-none d-sm-inline"> — </span><?= esc($post['author_title']) ?></span><?php endif ?></p>
                <?php endif ?>
                <p class="text-secondary small border-bottom pb-3 mb-4">
                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= tanggal_id($post['published_at'], true) ?>
                    <?= $post['author'] && ! in_array($cat, ['artikel', 'opini'], true) ? ' | <i class="bi bi-person me-1" aria-hidden="true"></i>' . esc($post['author']) : '' ?>
                    <?= show_views() ? ' | <i class="bi bi-eye me-1" aria-hidden="true"></i>' . views_label($post['views']) : '' ?>
                </p>
                <?php if ($post['image']): ?>
                    <img src="<?= media_url($post['image']) ?>" alt="<?= esc($post['image_alt'] ?: $post['title'], 'attr') ?>" class="img-fluid rounded mb-4 w-100" style="max-height: 420px; object-fit: cover;" fetchpriority="high">
                <?php endif ?>
                <?php if (! empty($post['is_archived']) && news_archiving()): ?>
                    <p class="small text-secondary border rounded-2 px-3 py-2 mb-4"><i class="bi bi-archive me-1" aria-hidden="true"></i>Publikasi ini sudah diarsipkan<?= $arsipPage ? ' — <a href="' . site_url('arsip/' . $cat) . '">lihat ' . esc(mb_strtolower(\App\Controllers\Archive::PAGES[$cat])) . '</a>' : '' ?>.</p>
                <?php endif ?>
                <div class="prose"><?= $post['content'] ?></div>
                <?php if (! empty($prev) || ! empty($next)): ?>
                    <nav class="row g-2 mt-4 pt-3 border-top small" aria-label="<?= esc($catName, 'attr') ?> lainnya">
                        <div class="col-sm-6"><?php if ($prev): ?><a href="<?= site_url('berita/' . esc($prev['slug'], 'url')) ?>" class="d-block text-decoration-none" rel="prev">
                            <span class="text-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Sebelumnya</span><span class="d-block fw-semibold text-dark"><?= esc(judul_berita($prev['title'])) ?></span></a><?php endif ?></div>
                        <div class="col-sm-6 text-sm-end"><?php if ($next): ?><a href="<?= site_url('berita/' . esc($next['slug'], 'url')) ?>" class="d-block text-decoration-none" rel="next">
                            <span class="text-secondary">Berikutnya <i class="bi bi-arrow-right" aria-hidden="true"></i></span><span class="d-block fw-semibold text-dark"><?= esc(judul_berita($next['title'])) ?></span></a><?php endif ?></div>
                    </nav>
                <?php endif ?>
            </article>
        </div>
        <aside class="col-lg-4" aria-labelledby="relatedTitle">
            <div class="bg-white p-4 rounded-3 shadow-sm">
                <h2 id="relatedTitle" class="font-display h6 fw-bold text-pa-primary border-bottom pb-2">Publikasi Terkait</h2>
                <?php foreach ($related as $r): ?>
                    <a href="<?= site_url('berita/' . esc($r['slug'], 'url')) ?>" class="d-block py-2 border-bottom text-decoration-none">
                        <span class="fw-semibold text-dark d-block"><?= esc(judul_berita($r['title'])) ?></span>
                        <small class="text-secondary"><?= tanggal_id($r['published_at']) ?></small>
                    </a>
                <?php endforeach ?>
                <?php if (! $related): ?><p class="text-secondary small mb-0">Belum ada publikasi terkait.</p><?php endif ?>
            </div>
            <?php if ($archive && $py > 2000): ?>
                <nav class="bg-white p-4 rounded-3 shadow-sm mt-4" aria-labelledby="arsipJudul">
                    <h2 id="arsipJudul" class="font-display h6 fw-bold text-pa-primary border-bottom pb-2"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Telusuri</h2>
                    <ul class="list-unstyled mb-0 small">
                        <li class="py-1"><a href="<?= $arsipUrl(['tahun' => $py, 'bulan' => $pm]) ?>" class="text-decoration-none"><?= esc($catName) ?> <?= bulan_id($pm) ?> <?= $py ?></a></li>
                        <li class="py-1"><a href="<?= $arsipUrl(['tahun' => $py]) ?>" class="text-decoration-none"><?= esc($catName) ?> tahun <?= $py ?></a></li>
                        <li class="py-1"><a href="<?= $arsipUrl([]) ?>" class="text-decoration-none">Semua <?= esc(mb_strtolower($catName)) ?></a></li>
                        <li class="py-1"><a href="<?= site_url('berita') . '?' . http_build_query(['tahun' => $py, 'bulan' => $pm, 'tampilan' => 'daftar']) ?>" class="text-decoration-none">Semua publikasi <?= bulan_id($pm) ?> <?= $py ?></a></li>
                        <?php if ($arsipPage): ?><li class="py-1"><a href="<?= site_url('arsip/' . $cat) ?>" class="text-decoration-none"><i class="bi bi-archive me-1" aria-hidden="true"></i><?= esc(\App\Controllers\Archive::PAGES[$cat]) ?></a></li><?php endif ?>
                    </ul>
                </nav>
            <?php endif ?>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>
