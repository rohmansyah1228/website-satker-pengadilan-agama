<?php
use App\Libraries\PageBlocks;

/**
 * Kartu Tautan: daftar isi berbentuk kartu, dikelompokkan (mis. Laporan Perkara → Perkara | Keuangan Perkara).
 * Keterangan kosong pada tautan ke halaman berisi Arsip Bulanan diisi otomatis ("Terbaru: November 2026").
 * @var array $b ['heading','groups'=>[['label','items'=>[['title','url','note']]]]]
 */
$groups  = PageBlocks::linkGroups($b);
$heading = is_scalar($b['heading'] ?? null) ? trim((string) $b['heading']) : '';
if (! $groups) {
    return;
}
?>
<div class="link-cards">
    <?php if ($heading !== ''): ?><h2 class="h5 font-display fw-bold text-pa-primary mb-3"><?= esc($heading) ?></h2><?php endif ?>
    <?php foreach ($groups as $g): ?>
    <?php if ($g['label'] !== ''): ?><h3 class="link-cards__group"><?= esc($g['label']) ?></h3><?php endif ?>
    <ul class="link-cards__grid list-unstyled">
        <?php foreach ($g['items'] as $it):
            $internal = str_starts_with($it['url'], '/');
            $href     = $internal ? site_url(ltrim($it['url'], '/')) : safe_href($it['url']);
            $note     = $it['note'] !== '' ? $it['note'] : PageBlocks::latestMonthly($it['url']);
            $ext      = ! $internal && parse_url($it['url'], PHP_URL_HOST) !== parse_url(base_url(), PHP_URL_HOST);
        ?>
        <li>
            <a class="link-card" href="<?= esc($href, 'attr') ?>"<?= $ext ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <i class="bi <?= $ext ? 'bi-box-arrow-up-right' : 'bi-folder2-open' ?> link-card__ico" aria-hidden="true"></i>
                <span class="link-card__body">
                    <span class="link-card__title"><?= esc($it['title']) ?><?php if ($ext): ?><span class="visually-hidden"> (membuka tab baru)</span><?php endif ?></span>
                    <?php if ($note !== ''): ?><span class="link-card__note"><?= esc($note) ?></span><?php endif ?>
                </span>
                <i class="bi bi-chevron-right link-card__go" aria-hidden="true"></i>
            </a>
        </li>
        <?php endforeach ?>
    </ul>
    <?php endforeach ?>
</div>
