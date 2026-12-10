<?php $sliders = $data['sliders'] ?? []; if (! $sliders) return; $cid = 'hero-carousel'; ?>
<!-- Hero Slider Ekonomis (maks. 5 slide — Bab III huruf C) -->
<?php $sec = (int) ($b['settings']['interval'] ?? 5); $sec = in_array($sec, [0, 3, 4, 5, 6, 7, 8, 10, 12, 15, 20, 30], true) ? $sec : 5; ?>
<?php
/*
 * Tampilan gambar per slide (lihat HomeBlocks::data → 'mode'):
 *  - latar: foto sebagai latar, judul & tombol di atasnya (laptop). Di HP: gambar utuh, judul di panel bawah.
 *  - utuh : poster/infografis/spanduk bertulisan → gambar tidak dipotong (latar buram dari gambar yang sama),
 *           judul hanya untuk pembaca layar di laptop; di HP judul tetap tampil di panel bawah.
 */
?>
<section id="<?= $cid ?>" class="carousel slide"<?= $sec > 0 ? ' data-bs-ride="carousel" data-bs-interval="' . ($sec * 1000) . '"' : ' data-bs-interval="false"' ?> aria-roledescription="carousel" aria-label="Informasi utama">
    <?php if (count($sliders) > 1): ?>
    <div class="carousel-indicators">
        <?php foreach ($sliders as $i => $s): ?>
            <button type="button" data-bs-target="#<?= $cid ?>" data-bs-slide-to="<?= $i ?>"<?= $i === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="Slide <?= $i + 1 ?>"></button>
        <?php endforeach ?>
    </div>
    <?php endif ?>
    <div class="carousel-inner">
        <?php foreach ($sliders as $i => $s):
            $mode  = in_array($s['mode'] ?? '', ['utuh', 'samping'], true) ? $s['mode'] : 'latar';
            $img   = $s['image'] ? media_url($s['image']) : '';
            $side  = $img && $mode === 'samping'; // latar hijau, tulisan kiri, gambar kanan
            $mimg  = ! empty($s['image_mobile']) && ! empty($s['mratio']) ? media_url($s['image_mobile']) : ''; // berkas HP hilang → pakai gambar utama
            $mr    = ! empty($s['mratio']) ? max(0.6, min(3.0, (float) $s['mratio'])) : null; // kotak gambar HP mengikuti gambar khusus HP
            $style = $mr ? ' style="--hero-m-ratio: ' . $mr . '"' : '';
            $alt   = $s['image_alt'] ?: $s['title'];
            ?>
            <div class="carousel-item<?= $i === 0 ? ' active' : '' ?><?= $side ? ' has-side' : ($img ? ' has-img hero-' . $mode : '') ?>"<?= $side ? '' : $style ?>>
                <?php if ($img && ! $side): ?>
                    <div class="hero-media">
                        <img src="<?= esc($mimg ?: $img, 'attr') ?>" alt="" aria-hidden="true" class="hero-blur no-zoom" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                        <picture>
                            <?php if ($mimg): ?><source media="(max-width: 767.98px)" srcset="<?= esc($mimg, 'attr') ?>"><?php endif ?>
                            <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($alt, 'attr') ?>" class="hero-img"
                                 <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async" width="1600" height="<?= $s['ratio'] ? (int) round(1600 / $s['ratio']) : 700 ?>">
                        </picture>
                    </div>
                <?php endif ?>
                <div class="container-lg py-5 d-flex flex-column justify-content-center text-white hero-content">
                    <?php if ($side): ?><div class="row align-items-center g-4 g-lg-5 hero-side-row"><div class="col-md-7 hero-side-text"><?php endif ?>
                    <div class="hero-text">
                        <?php if ($s['badge']): ?><span class="badge bg-pa-secondary text-dark fw-bold align-self-start mb-3 px-3 py-2 text-wrap text-start hero-badge"><?= esc($s['badge']) ?></span><?php endif ?>
                        <?php if ($i === 0): ?>
                            <h1 class="font-display display-5 fw-bold hero-title"><?= esc($s['title']) ?></h1>
                        <?php else: ?>
                            <h2 class="font-display display-5 fw-bold hero-title"><?= esc($s['title']) ?></h2>
                        <?php endif ?>
                        <?php if ($s['subtitle']): ?><p class="mt-3 fs-5 text-white hero-sub" style="max-width: 42rem;"><?= esc($s['subtitle']) ?></p><?php endif ?>
                    </div>
                    <?php
                    $btns = [];
                    foreach ([['button_text', 'button_url', 'btn-pa-secondary'], ['button2_text', 'button2_url', 'btn-outline-light']] as [$tk, $uk, $cls]) {
                        $u = link_url($s[$uk]);
                        if ($s[$tk] && $u !== '#') {
                            $btns[] = '<a href="' . esc(safe_href($u), 'attr') . '" class="btn ' . $cls . ' btn-lg px-4"' . (is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc($s[$tk]) . ($tk === 'button_text' ? ' <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>' : '') . '</a>';
                        }
                    }
                    ?>
                    <?php if ($btns): ?><div class="mt-4 d-flex flex-wrap gap-3 hero-buttons"><?= implode('', $btns) ?></div><?php endif ?>
                    <?php if ($side): ?>
                        </div>
                        <div class="col-md-5 text-center hero-side-media">
                            <picture>
                                <?php if ($mimg): ?><source media="(max-width: 767.98px)" srcset="<?= esc($mimg, 'attr') ?>"><?php endif ?>
                                <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($alt, 'attr') ?>" class="hero-side-img" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                            </picture>
                        </div>
                    </div>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <?php if (count($sliders) > 1): ?>
    <button class="carousel-control-prev" type="button" data-bs-target="#<?= $cid ?>" data-bs-slide="prev" style="z-index: 11;"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Slide Sebelumnya</span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#<?= $cid ?>" data-bs-slide="next" style="z-index: 11;"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Slide Berikutnya</span></button>
    <?php endif ?>
</section>
