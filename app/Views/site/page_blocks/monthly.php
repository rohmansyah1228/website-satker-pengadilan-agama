<?php
use App\Libraries\PageBlocks;

/** Arsip Bulanan: satu tahun, beberapa baris (mis. SERAPAN 01, SERAPAN 04) × 12 bulan. */
$total = count($b['rows']) * 12;
$done  = 0;
foreach ($b['rows'] as $r) {
    $done += count(array_filter($r['links'], static fn ($u) => $u !== ''));
}
$open  = $b['open'] ?? 'popup';
$label = $b['heading'] !== '' ? $b['heading'] : 'Arsip Terjadwal ' . $b['year'];
?>
<section class="page-block monthly-archive mb-4" aria-label="<?= esc($label . ' ' . $b['year'], 'attr') ?>">
    <header class="monthly-archive__head">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="monthly-archive__year"><?= (int) $b['year'] ?></span>
            <span class="monthly-archive__badge"><?= esc($label) ?></span>
        </div>
        <span class="monthly-archive__count"><?= $done ?> / <?= $total ?> Bulan Terpublikasi</span>
    </header>
    <?php if (($b['layout'] ?? 'cards') === 'table'): ?>
    <div class="monthly-archive__body monthly-archive__body--table">
        <div class="table-responsive">
            <table class="table align-middle mb-0 monthly-table">
                <thead>
                    <tr>
                        <th scope="col" class="text-center monthly-table__no">No.</th>
                        <th scope="col">Bulan</th>
                        <?php foreach ($b['rows'] as $r): ?><th scope="col" class="text-center"><?= esc($r['label'] !== '' ? $r['label'] : 'Dokumen') ?></th><?php endforeach ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (PageBlocks::MONTHS as $m => $name): ?>
                        <tr>
                            <td class="text-center"><?= $m ?>.</td>
                            <th scope="row" class="fw-normal"><?= $name ?></th>
                            <?php foreach ($b['rows'] as $r):
                                $u     = (string) ($r['links'][$m - 1] ?? '');
                                $title = trim($r['label'] . ' ' . $name . ' ' . $b['year']); ?>
                                <td class="text-center<?= $u !== '' ? ' text-nowrap' : '' ?>">
                                    <?php if ($u !== ''):
                                        $href = PageBlocks::href($u);
                                        $pv   = $open === 'popup' ? (PageBlocks::previewUrl($href) ?? $href) : null; ?>
                                        <a class="btn btn-sm btn-pa-primary page-link-btn" href="<?= esc(safe_href($href), 'attr') ?>"<?= $pv ? ' data-preview="' . esc($pv, 'attr') . '"' : '' ?><?= $open === 'same' ? '' : ' target="_blank" rel="noopener noreferrer"' ?> data-preview-title="<?= esc($title, 'attr') ?>" aria-label="Lihat <?= esc($title, 'attr') ?>"><i class="bi bi-eye" aria-hidden="true"></i> Lihat</a>
                                    <?php else: ?>
                                        <span class="monthly-table__wait">Menunggu publikasi</span>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <div class="monthly-archive__body">
        <?php foreach ($b['rows'] as $r): ?>
            <?php if ($r['label'] !== ''): ?><h2 class="monthly-archive__row"><?= esc($r['label']) ?></h2><?php endif ?>
            <ul class="monthly-archive__grid list-unstyled">
                <?php foreach (PageBlocks::MONTHS as $m => $name):
                    $u = (string) ($r['links'][$m - 1] ?? '');
                    $title = trim($r['label'] . ' ' . $name . ' ' . $b['year']); ?>
                    <li>
                        <?php if ($u !== ''):
                            $href = PageBlocks::href($u);
                            $pv   = $open === 'popup' ? (PageBlocks::previewUrl($href) ?? $href) : null; ?>
                            <a class="monthly-card is-done" href="<?= esc(safe_href($href), 'attr') ?>"<?= $pv ? ' data-preview="' . esc($pv, 'attr') . '"' : '' ?><?= $open === 'same' ? '' : ' target="_blank" rel="noopener noreferrer"' ?> data-preview-title="<?= esc($title, 'attr') ?>" aria-label="Lihat <?= esc($title, 'attr') ?>">
                                <span class="monthly-card__name"><?= $name ?></span>
                                <span class="monthly-card__state"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Lihat Dokumen</span>
                            </a>
                        <?php else: ?>
                            <div class="monthly-card is-empty">
                                <span class="monthly-card__name"><?= $name ?></span>
                                <span class="monthly-card__state">Menunggu Publikasi</span>
                            </div>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endforeach ?>
    </div>
    <?php endif ?>
</section>
