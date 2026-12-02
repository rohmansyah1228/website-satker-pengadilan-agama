<?= $this->extend('layouts/site') ?>
<?= $this->section('content') ?>
<?php
/** Halaman Arsip (lihat App\Controllers\Archive). */
$base = $category ? 'arsip/' . $category : 'arsip';
$url  = static function (string $path, array $set = []) use ($year, $month, $q): string {
    $p = array_filter(array_merge(['tahun' => $year ?: null, 'bulan' => $month ?: null, 'cari' => $q !== '' ? $q : null], $set),
        static fn ($v) => $v !== null && $v !== '' && $v !== 0);

    return site_url($path) . ($p ? '?' . http_build_query($p) : '');
};
$period   = trim(($month ? bulan_id($month) . ' ' : '') . ($year ?: ''));
$allCount = array_sum(array_map('intval', $catCount));
// kelompokkan per bulan
$groups = [];
foreach ($posts as $p) {
    $k = substr($p['published_at'], 0, 7);
    $groups[$k][] = $p;
}
?>
<div class="container-lg py-5 archive-page">
    <nav aria-label="breadcrumb" class="small mb-2"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= site_url('berita') ?>">Berita &amp; Publikasi</a></li>
        <li class="breadcrumb-item<?= $category ? '' : ' active' ?>"<?= $category ? '' : ' aria-current="page"' ?>><?= $category ? '<a href="' . site_url('arsip') . '">Arsip</a>' : 'Arsip' ?></li>
        <?php if ($category): ?><li class="breadcrumb-item active" aria-current="page"><?= esc($categories[$category]) ?></li><?php endif ?>
    </ol></nav>
    <h1 class="font-display h2 fw-bold text-pa-primary mb-1"><i class="bi bi-archive me-2" aria-hidden="true"></i><?= esc($title) ?></h1>
    <p class="text-secondary mb-4">Publikasi yang telah diarsipkan, disusun per tahun dan bulan. Tetap dapat ditemukan melalui
        <a href="<?= site_url('cari') ?>">pencarian situs</a>.</p>

    <div class="row g-4">
        <aside class="col-lg-3 order-lg-1" aria-label="Telusuri arsip">
            <form method="get" action="<?= site_url($base) ?>" role="search" class="mb-3">
                <label for="arsipCari" class="form-label small fw-semibold mb-1">Cari di arsip</label>
                <div class="input-group input-group-sm">
                    <input type="search" id="arsipCari" name="cari" value="<?= esc($q, 'attr') ?>" class="form-control" placeholder="Judul…" maxlength="100">
                    <?php if ($year): ?><input type="hidden" name="tahun" value="<?= $year ?>"><?php endif ?>
                    <?php if ($month): ?><input type="hidden" name="bulan" value="<?= $month ?>"><?php endif ?>
                    <button class="btn btn-pa-primary" aria-label="Cari"><i class="bi bi-search" aria-hidden="true"></i></button>
                </div>
            </form>

            <?php // HP/tablet: pilihan ringkas (panel kategori & tahun yang panjang hanya di laptop) ?>
            <form method="get" class="bg-white rounded-3 shadow-sm p-3 d-lg-none archive-mobile-filter" data-archive-filter>
                <div class="row g-2">
                    <div class="col-12">
                        <label for="arsipKat" class="form-label small mb-1">Kategori</label>
                        <select id="arsipKat" class="form-select form-select-sm" data-archive-cat>
                            <option value="<?= site_url('arsip') ?>">Semua (<?= number_format($allCount, 0, ',', '.') ?>)</option>
                            <?php foreach ($categories as $k => $v): if (empty($catCount[$k])) { continue; } ?>
                                <option value="<?= site_url('arsip/' . $k) ?>"<?= $category === $k ? ' selected' : '' ?>><?= esc($v) ?> (<?= (int) $catCount[$k] ?>)</option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="arsipTahun" class="form-label small mb-1">Tahun</label>
                        <select id="arsipTahun" name="tahun" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <?php foreach ($tree as $y => $t): ?><option value="<?= $y ?>"<?= $year === $y ? ' selected' : '' ?>><?= $y ?> (<?= $t['n'] ?>)</option><?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="arsipBulan" class="form-label small mb-1">Bulan</label>
                        <select id="arsipBulan" name="bulan" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= $month === $i ? ' selected' : '' ?>><?= bulan_id($i) ?></option><?php endfor ?>
                        </select>
                    </div>
                    <?php if ($q !== ''): ?><input type="hidden" name="cari" value="<?= esc($q, 'attr') ?>"><?php endif ?>
                    <div class="col-12"><button class="btn btn-sm btn-pa-primary w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Tampilkan</button></div>
                </div>
            </form>

            <div class="bg-white rounded-3 shadow-sm p-3 mb-3 d-none d-lg-block">
                <h2 class="h6 fw-bold text-pa-primary mb-2">Kategori</h2>
                <ul class="list-unstyled small mb-0 archive-cats">
                    <li><a href="<?= $url('arsip', ['tahun' => null, 'bulan' => null]) ?>" class="d-flex justify-content-between<?= $category ? '' : ' fw-bold' ?>"<?= $category ? '' : ' aria-current="page"' ?>><span>Semua</span><span class="badge rounded-pill text-bg-light border"><?= number_format($allCount, 0, ',', '.') ?></span></a></li>
                    <?php foreach ($categories as $k => $v): if (empty($catCount[$k])) { continue; } ?>
                        <li><a href="<?= $url('arsip/' . $k, ['tahun' => null, 'bulan' => null]) ?>" class="d-flex justify-content-between<?= $category === $k ? ' fw-bold' : '' ?>"<?= $category === $k ? ' aria-current="page"' : '' ?>><span><?= esc($v) ?></span><span class="badge rounded-pill text-bg-light border"><?= number_format((int) $catCount[$k], 0, ',', '.') ?></span></a></li>
                    <?php endforeach ?>
                </ul>
            </div>

            <?php if ($tree): ?>
            <div class="bg-white rounded-3 shadow-sm p-3 d-none d-lg-block">
                <h2 class="h6 fw-bold text-pa-primary mb-2">Tahun &amp; Bulan</h2>
                <ul class="list-unstyled small mb-0 archive-tree">
                    <?php foreach ($tree as $y => $t): $open = $year ? $year === $y : $y === array_key_first($tree); ?>
                        <li>
                            <details<?= $open ? ' open' : '' ?>>
                                <summary class="d-flex justify-content-between align-items-center<?= $year === $y && ! $month ? ' fw-bold' : '' ?>">
                                    <a href="<?= $url($base, ['tahun' => $y, 'bulan' => null]) ?>"<?= $year === $y && ! $month ? ' aria-current="page"' : '' ?>><?= $y ?></a>
                                    <span class="badge rounded-pill text-bg-light border"><?= number_format($t['n'], 0, ',', '.') ?></span>
                                </summary>
                                <ul class="list-unstyled ms-3 mt-1">
                                    <?php foreach ($t['months'] as $m => $n): $cur = $year === $y && $month === $m; ?>
                                        <li><a href="<?= $url($base, ['tahun' => $y, 'bulan' => $m]) ?>" class="d-flex justify-content-between<?= $cur ? ' fw-bold' : '' ?>"<?= $cur ? ' aria-current="page"' : '' ?>><span><?= bulan_id($m) ?></span><span class="text-secondary"><?= $n ?></span></a></li>
                                    <?php endforeach ?>
                                </ul>
                            </details>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
            <?php endif ?>
        </aside>

        <section class="col-lg-9 order-lg-2" aria-label="Daftar arsip">
            <p class="small text-secondary mb-3" role="status"><?= number_format($total, 0, ',', '.') ?> publikasi diarsipkan<?= $period !== '' ? ' pada ' . esc($period) : '' ?><?= $q !== '' ? ' dengan kata "' . esc($q) . '"' : '' ?>.
                <?php if ($year || $q !== ''): ?><a href="<?= site_url($base) ?>" class="ms-1">Tampilkan semua</a><?php endif ?></p>
            <?php if (! $posts): ?>
                <div class="bg-white rounded-3 shadow-sm p-4 text-secondary">
                    <?= $q !== '' || $year ? 'Tidak ada arsip yang cocok.' : 'Belum ada publikasi yang diarsipkan.' ?>
                    <a href="<?= site_url('berita') ?>">Lihat Berita &amp; Publikasi terbaru</a>.
                </div>
            <?php endif ?>
            <?php foreach ($groups as $ym => $items): ?>
                <div class="bg-white rounded-3 shadow-sm mb-3 overflow-hidden">
                    <h2 class="h6 fw-bold m-0 px-3 py-2 archive-month"><?= bulan_id((int) substr($ym, 5, 2)) . ' ' . substr($ym, 0, 4) ?></h2>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($items as $p): ?>
                            <li class="list-group-item d-flex gap-3 align-items-start">
                                <span class="archive-date text-center flex-shrink-0" aria-hidden="true"><b><?= date('d', strtotime($p['published_at'])) ?></b><small><?= mb_substr(bulan_id((int) date('n', strtotime($p['published_at']))), 0, 3) ?></small></span>
                                <div class="flex-grow-1 min-w-0">
                                    <a href="<?= site_url('berita/' . esc($p['slug'], 'url')) ?>" class="fw-semibold text-reset archive-title"><?= esc($p['title']) ?></a>
                                    <div class="small text-secondary mt-1">
                                        <span class="visually-hidden"><?= tanggal_id($p['published_at']) ?> · </span>
                                        <?php if (! $category): ?><a href="<?= site_url('arsip/' . $p['category']) ?>" class="text-secondary"><?= esc($categories[$p['category']] ?? '') ?></a><?php endif ?>
                                        <?php if (show_views()): ?><?= ! $category ? ' · ' : '' ?><i class="bi bi-eye" aria-hidden="true"></i> <?= views_label($p['views']) ?><?php endif ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
            <div class="mt-3"><?= $pager ?></div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
