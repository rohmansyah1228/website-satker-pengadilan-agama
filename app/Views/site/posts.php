<?= $this->extend('layouts/site') ?>
<?= $this->section('content') ?>
<?php
/** Berita & Publikasi, dengan Arsip Berita (tahun/bulan/cari/tampilan daftar) bila diaktifkan di Pengaturan → Tampilan. */
$base = $category ? 'berita/kategori/' . $category : 'berita';
// alamat dengan pilihan arsip yang sedang dipakai (+ perubahan)
$url = static function (string $path, array $set = []) use ($year, $month, $q, $list): string {
    $p = array_filter(array_merge(['tahun' => $year ?: null, 'bulan' => $month ?: null, 'cari' => $q !== '' ? $q : null, 'tampilan' => $list ? 'daftar' : null], $set),
        static fn ($v) => $v !== null && $v !== '' && $v !== 0);

    return site_url($path) . ($p ? '?' . http_build_query($p) : '');
};
$archived = news_archiving();
$period   = trim(($month ? bulan_id($month) . ' ' : '') . ($year ?: ''));
?>
<div class="container-lg py-5">
    <h1 class="font-display h2 fw-bold text-pa-primary mb-2"><?= esc($title) ?></h1>
    <p class="text-secondary mb-4">Publikasi informasi pelayanan masyarakat, inovasi satuan kerja, serta opini aparatur mengenai reformasi birokrasi peradilan.</p>
    <nav class="mb-3" aria-label="Kategori berita">
        <ul class="nav nav-pills gap-2 small">
            <li class="nav-item"><a class="nav-link<?= $category ? ' bg-white text-pa-primary' : ' bg-pa-primary text-white' ?>" href="<?= $url('berita') ?>"<?= $category ? '' : ' aria-current="page"' ?>>Semua</a></li>
            <?php foreach ($categories as $k => $v): ?>
                <li class="nav-item"><a class="nav-link<?= $category === $k ? ' bg-pa-primary text-white' : ' bg-white text-pa-primary' ?>" href="<?= $url('berita/kategori/' . $k) ?>"<?= $category === $k ? ' aria-current="page"' : '' ?>><?= esc($v) ?></a></li>
            <?php endforeach ?>
        </ul>
    </nav>

    <?php if ($archive): ?>
        <form method="get" action="<?= site_url($base) ?>" class="row g-2 align-items-end mb-3 bg-white rounded-3 shadow-sm p-3 mx-0" role="search" aria-label="Arsip berita">
            <div class="col-6 col-md-2">
                <label for="arTahun" class="form-label small mb-1">Tahun</label>
                <select id="arTahun" name="tahun" class="form-select form-select-sm">
                    <option value="">Semua tahun</option>
                    <?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="arBulan" class="form-label small mb-1">Bulan</label>
                <select id="arBulan" name="bulan" class="form-select form-select-sm">
                    <option value="">Semua bulan</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= $i === $month ? ' selected' : '' ?>><?= bulan_id($i) ?></option><?php endfor ?>
                </select>
            </div>
            <div class="col-12 col-md">
                <label for="arCari" class="form-label small mb-1">Cari judul</label>
                <input type="search" id="arCari" name="cari" value="<?= esc($q, 'attr') ?>" class="form-control form-control-sm" placeholder="mis. sidang keliling" maxlength="100">
            </div>
            <?php if ($list): ?><input type="hidden" name="tampilan" value="daftar"><?php endif ?>
            <div class="col-auto"><button class="btn btn-sm btn-pa-primary"><i class="bi bi-search" aria-hidden="true"></i> Tampilkan</button></div>
            <?php if ($inArchive): ?><div class="col-auto"><a href="<?= site_url($base) ?>" class="btn btn-sm btn-outline-secondary">Atur ulang</a></div><?php endif ?>
            <div class="col-12 col-lg-auto ms-lg-auto">
                <span class="small text-secondary d-block mb-1">Tampilan</span>
                <div class="btn-group btn-group-sm" role="group" aria-label="Bentuk tampilan">
                    <a href="<?= $url($base, ['tampilan' => null]) ?>" class="btn <?= $list ? 'btn-outline-secondary' : 'btn-pa-primary' ?>"<?= $list ? '' : ' aria-current="true"' ?>><i class="bi bi-grid-3x2-gap" aria-hidden="true"></i> Kartu</a>
                    <a href="<?= $url($base, ['tampilan' => 'daftar']) ?>" class="btn <?= $list ? 'btn-pa-primary' : 'btn-outline-secondary' ?>"<?= $list ? ' aria-current="true"' : '' ?>><i class="bi bi-list-ul" aria-hidden="true"></i> Daftar</a>
                </div>
            </div>
        </form>
        <?php if ($inArchive): ?>
            <p class="small text-secondary mb-3" role="status"><?= number_format($total, 0, ',', '.') ?> publikasi<?= $period !== '' ? ' pada ' . esc($period) : '' ?><?= $q !== '' ? ' dengan kata "' . esc($q) . '"' : '' ?>.</p>
        <?php endif ?>
    <?php endif ?>

    <div class="row g-4">
        <div class="<?= $popular ? 'col-lg-8 col-xl-9' : 'col-12' ?>">
            <?php if (! $posts): ?>
                <div class="bg-white p-5 rounded-3 text-center text-secondary"><?= $inArchive ? 'Tidak ada publikasi yang cocok. Coba pilih tahun/bulan lain atau kata lain.' : 'Belum ada publikasi pada kategori ini.' ?></div>
            <?php elseif ($list): ?>
                <div class="table-responsive bg-white rounded-3 shadow-sm">
                    <table class="table table-hover align-middle mb-0">
                        <caption class="visually-hidden">Daftar publikasi<?= $period !== '' ? ' ' . esc($period) : '' ?></caption>
                        <thead class="table-success"><tr><th scope="col">Judul</th><th scope="col" class="d-none d-md-table-cell">Kategori</th><th scope="col">Tanggal</th><?php if (show_views()): ?><th scope="col" class="text-end d-none d-sm-table-cell">Dilihat</th><?php endif ?></tr></thead>
                        <tbody>
                        <?php foreach ($posts as $p): ?>
                            <tr>
                                <td><a href="<?= site_url('berita/' . esc($p['slug'], 'url')) ?>" class="fw-semibold text-dark"><?= esc(judul_berita($p['title'])) ?></a>
                                    <?php if ($archived && ! empty($p['is_archived'])): ?> <span class="badge text-bg-light border">Arsip</span><?php endif ?></td>
                                <td class="small d-none d-md-table-cell"><a href="<?= $url('berita/kategori/' . $p['category']) ?>" class="text-reset"><?= esc($categories[$p['category']] ?? '') ?></a></td>
                                <td class="small text-nowrap"><?= tanggal_id(substr((string) $p['published_at'], 0, 10)) ?></td>
                                <?php if (show_views()): ?><td class="small text-end d-none d-sm-table-cell"><?= number_format((int) $p['views'], 0, ',', '.') ?></td><?php endif ?>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <h2 class="visually-hidden">Daftar publikasi<?= $period !== '' ? ' ' . esc($period) : '' ?></h2>
                <div class="row g-4 row-cols-1 row-cols-md-2 <?= $popular ? 'row-cols-xl-3' : 'row-cols-lg-3' ?>">
                    <?php foreach ($posts as $p): ?><div class="col"><?= view('partials/post_card', ['p' => $p, 'cats' => $categories]) ?></div><?php endforeach ?>
                </div>
            <?php endif ?>
            <?php if ($posts): ?><div class="mt-4"><?= $pager ?></div><?php endif ?>
            <?php $arsipCat = $category ?: 'berita'; if (! $inArchive && $posts && news_archiving() && isset(\App\Controllers\Archive::PAGES[$arsipCat])): ?>
                <p class="mt-2 mb-0"><a href="<?= site_url('arsip/' . $arsipCat) ?>" class="fw-semibold text-pa-primary text-decoration-none"><i class="bi bi-archive me-1" aria-hidden="true"></i><?= esc(\App\Controllers\Archive::PAGES[$arsipCat]) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a></p>
            <?php endif ?>
        </div>
        <?php if ($popular): ?>
            <aside class="col-lg-4 col-xl-3" aria-labelledby="populerJudul">
                <div class="bg-white rounded-3 shadow-sm p-3 border-top border-4 border-pa-primary">
                    <h2 id="populerJudul" class="h6 fw-bold text-pa-primary mb-3"><i class="bi bi-fire me-1" aria-hidden="true"></i>Berita Terpopuler</h2>
                    <ol class="list-unstyled mb-0">
                        <?php foreach ($popular as $i => $p): ?>
                            <li class="d-flex gap-2 py-2<?= $i ? ' border-top' : '' ?>">
                                <span class="fw-bold text-pa-primary" aria-hidden="true"><?= $i + 1 ?>.</span>
                                <div><a href="<?= site_url('berita/' . esc($p['slug'], 'url')) ?>" class="small fw-semibold text-dark d-block"><?= esc(judul_berita($p['title'])) ?></a>
                                    <small class="text-secondary"><?= views_label($p['views']) ?></small></div>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </div>
            </aside>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
