<?php
/**
 * Blok "Bagan Struktur dari SIMTEPA": bagan organisasi yang disusun otomatis dari SIMTEPA Mahkamah Agung.
 *
 * @var array $b ['code','url','heading']
 */
use App\Libraries\SimtepaStructure;

$full   = ! empty($full);    // halaman bagan tersendiri (/bagian/halaman/bagan)
$res    = (new SimtepaStructure())->load((string) $b['code']);
$bgUrl  = ($b['bg'] ?? '') === 'custom' && ! empty($b['bg_src']) && is_file(FCPATH . ltrim($b['bg_src'], '/')) ? media_url($b['bg_src']) : '';
$chartUrl = ! $full && ! empty($page['section']) ? site_url($page['section'] . '/' . $page['slug'] . '/bagan') . (! empty($blockIndex) ? '?b=' . (int) $blockIndex : '') : '';
$data   = $res['data'];
$uid    = 'org' . substr(md5($b['code'] . ($b['heading'] ?? '') . ($b['view'] ?? '')), 0, 6) . (int) ($blockIndex ?? 0);
$people = $data['people'] ?? [];

/** Alamat foto: salinan lokal, atau foto asli dari Badilag bila belum tersalin. */
$photo = static function (array $p): string {
    if (! empty($p['photo']) && is_file(FCPATH . $p['photo'])) {
        return base_url($p['photo']) . '?v=' . substr((string) filemtime(FCPATH . $p['photo']), -6);
    }

    return (string) ($p['photo_url'] ?? '');
};
$initials = static function (string $name): string {
    $name  = preg_replace('/,.*$/', '', $name) ?? $name;
    $name  = (string) preg_replace('/[^\p{L}\s]+/u', ' ', (string) preg_replace('/^(dr|drs|hj?|ir)\.?\s+/i', '', $name));
    $words = array_values(array_filter(preg_split('/\s+/', trim($name)) ?: []));

    return mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
};
$person = static function (string $id, string $role, string $size = '') use ($people, $photo, $initials): string {
    $p = $people[$id] ?? null;
    if (! $p) {
        return '';
    }
    $src = $photo($p);
    $img = $src !== ''
        ? '<img src="' . esc($src, 'attr') . '" alt="" loading="lazy" decoding="async" class="org-person__img" data-ini="' . esc($initials($p['name']), 'attr') . '">'
        : '<span class="org-person__img org-person__ini" aria-hidden="true">' . esc($initials($p['name'])) . '</span>';

    return '<button type="button" class="org-person' . ($size ? ' org-person--' . $size : '') . '" data-org-id="' . esc($id, 'attr') . '" data-org-role="' . esc($role, 'attr') . '" aria-haspopup="dialog">'
        . $img . '<span class="org-person__txt"><span class="org-person__name">' . esc($p['name']) . '</span>'
        . ($p['pangkat'] !== '' ? '<span class="org-person__rank">' . esc(str_replace(['(', ')'], ['/ ', ''], $p['pangkat'])) . '</span>' : '')
        . '</span></button>';
};
$card = static function (array $n, string $mod = '', string $size = '') use ($person): string {
    $html = '<div class="org-card' . ($mod ? ' org-card--' . $mod : '') . '"><div class="org-card__title">' . esc($n['label']) . '</div><div class="org-card__body">';
    foreach ($n['persons'] as $id) {
        $html .= $person($id, $n['label'], $size);
    }

    return $html . '</div></div>';
};
$groupBox = static function (array $n) use ($person): string {
    $total = array_sum(array_map(static fn ($g) => count($g['persons']), $n['groups']));
    $html  = '<div class="org-group"><div class="org-card__title">' . esc($n['label']) . ' <span class="org-count">' . $total . '</span></div><div class="org-group__body">';
    foreach ($n['groups'] as $g) {
        $html .= '<div class="org-group__col">' . ($g['label'] !== '' ? '<div class="org-group__label">' . esc($g['label']) . ' <span class="org-count">' . count($g['persons']) . '</span></div>' : '');
        foreach ($g['persons'] as $id) {
            $html .= $person($id, $g['label'] ?: $n['label'], 'sm');
        }
        $html .= '</div>';
    }

    return $html . '</div></div>';
};

/** Kotak kelompok di bagan: "Fungsional & Pelaksana" atau "Kelompok Jabatan Fungsional" (PP & JS) dapat disembunyikan. */
$showGroup = static function (array $n) use ($b): bool {
    return preg_match('/pelaksana/i', $n['label']) ? ($b['show_pelaksana'] ?? true) : ($b['show_fungsional'] ?? true);
};

/**
 * Kotak "Fungsional & Pelaksana" di bagan: satu (seperti SIMTEPA) | dua kotak (Pejabat Fungsional + Pelaksana / Staf)
 * | dikelompokkan per jabatan. Mengembalikan daftar kotak (node) untuk ditampilkan.
 */
$splitGroup = static function (array $n) use ($b, $people): array {
    $mode = $b['pelaksana_split'] ?? 'satu';
    if ($mode === 'satu' || ! preg_match('/pelaksana/i', $n['label'])) {
        return [$n];
    }
    $ids = [];
    foreach ($n['groups'] as $g) {
        $ids = array_merge($ids, $g['persons']);
    }
    $ids = array_values(array_unique($ids));
    $jab = static fn ($id) => ($people[$id]['jabatan'] ?? '') !== '' ? $people[$id]['jabatan'] : 'Lainnya';
    if ($mode === 'jabatan') {
        $by = [];
        foreach ($ids as $id) {
            $by[$jab($id)][] = $id;
        }
        if (isset($by['Lainnya'])) { // tanpa jabatan → paling akhir
            $by += ['Lainnya' => $by['Lainnya']];
            $tmp = $by['Lainnya'];
            unset($by['Lainnya']);
            $by['Lainnya'] = $tmp;
        }
        $groups = [];
        foreach ($by as $label => $list) {
            $groups[] = ['label' => $label, 'persons' => $list];
        }

        return [['label' => $n['label'], 'persons' => [], 'groups' => $groups, 'children' => []]];
    }
    $f = $p = [];
    foreach ($ids as $id) {
        $grp = isset($people[$id]) ? \App\Libraries\SimtepaStructure::groupOf($people[$id], $b['add_fungsional'] ?? [], $b['to_pelaksana'] ?? []) : 'pelaksana';
        if ($grp === 'fungsional') {
            $f[] = $id;
        } else {
            $p[] = $id;
        }
    }
    $out = [];
    foreach (['Pejabat Fungsional' => $f, 'Pelaksana / Staf' => $p] as $label => $list) {
        if ($list) {
            $out[] = ['label' => $label, 'persons' => [], 'groups' => [['label' => '', 'persons' => $list]], 'children' => []];
        }
    }

    return $out ?: [$n];
};

// ---- susunan: Ketua (+Wakil, Hakim), lalu unit di bawahnya (Panitera, Sekretaris, ...)
$root = $data['tree'][0] ?? null;
$wakil = $hakim = null;
$units = [];
if ($root) {
    foreach ($root['children'] as $c) {
        if (! $wakil && preg_match('/^wakil\b/i', $c['label'])) {
            $wakil = $c;
        } elseif (! $hakim && preg_match('/^hakim\b/i', $c['label'])) {
            $hakim = $c;
        } else {
            $units[] = $c;
        }
    }
    if ($wakil) {
        $units = array_merge($wakil['children'], $units);
    }
}
$units = array_values(array_filter($units, static fn ($u) => ! $u['groups'] || $showGroup($u)));
$hakimL = $hakimR = [];
if ($hakim) {
    $half   = (int) ceil(count($hakim['persons']) / 2);
    $hakimL = ['label' => $hakim['label'], 'persons' => array_slice($hakim['persons'], 0, $half)];
    $hakimR = ['label' => $hakim['label'], 'persons' => array_slice($hakim['persons'], $half)];
}
$detail = [];
foreach ($people as $id => $p) {
    $detail[$id] = ['n' => $p['name'], 'j' => $p['jabatan'] !== '' ? $p['jabatan'] : ($p['role'] ?? ''), 'p' => $p['pangkat'], 't' => $p['tmt'], 'a' => $p['agama_jk'], 'f' => $photo($p), 'h' => $p['history'] ?? []];
}
?>
<div class="page-block org-block mb-4<?= $full ? ' org-block--full' : '' ?>" id="<?= $uid ?>">
    <?php if (($b['heading'] ?? '') !== ''): ?><h2 class="h5 fw-bold text-pa-primary mb-3"><?= esc($b['heading']) ?></h2><?php endif ?>
    <?php $isCards = ($b['view'] ?? 'bagan') === 'kartu'; ?>
    <?php if (! $data): ?>
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i> <?= $isCards ? 'Data pejabat dan pegawai' : 'Bagan struktur organisasi' ?> sedang tidak dapat dimuat dari SIMTEPA. Silakan coba beberapa saat lagi atau
            <a href="<?= esc($b['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-pa-primary fw-semibold">lihat di SIMTEPA</a>.
            <?php if (admin_user() && $res['error'] !== ''): ?><div class="text-danger mt-1">Keterangan untuk admin: <?= esc($res['error']) ?></div><?php endif ?>
        </div>
    <?php elseif ($isCards): ?>
        <?php
        $byGroup = [];
        foreach ($people as $id => $p) {
            $byGroup[\App\Libraries\SimtepaStructure::groupOf($p, $b['add_fungsional'] ?? [], $b['to_pelaksana'] ?? [])][] = $id; // dihitung ulang: aturan kelompok bisa berubah tanpa menunggu pembaruan data
        }
        $pos = array_flip(array_map('strval', array_keys($people))); // urutan di bagan SIMTEPA
        foreach ($byGroup as &$ids) {
            usort($ids, static fn ($x, $y) => [($people[$x]['ord'] ?? 0) ?: PHP_INT_MAX, $pos[(string) $x]] <=> [($people[$y]['ord'] ?? 0) ?: PHP_INT_MAX, $pos[(string) $y]]);
        }
        unset($ids);
        // kartu tambahan manual (mis. jabatan kosong) di urutan akhir kelompoknya
        $manual = [];
        $groups = \App\Libraries\SimtepaStructure::GROUPS;
        $own    = [];  // kelompok buatan sendiri, tampil setelah kelompok bawaan (urut kemunculan)
        foreach ($b['manual'] ?? [] as $mi => $m) {
            $gk = $m['group'];
            if ($gk === 'lain' && ($m['group_label'] ?? '') !== '') {
                $gk = 'lain:' . mb_strtolower($m['group_label']);
                $own[$gk] ??= $m['group_label'];
            }
            $byGroup[$gk][]    = 'm' . $mi;
            $manual['m' . $mi] = $m;
        }
        $chosen = $b['groups'] ?? array_keys($groups);
        if (($b['groups_v'] ?? 1) < 2) {
            $chosen[] = 'ppnpn'; // blok yang disimpan sebelum ada kelompok PPNPN: kelompok baru ikut tampil
        }
        $showKeys = array_merge($chosen, array_keys($own));
        $groups  += $own;
        $shown    = 0;
        ?>
        <?php foreach ($groups as $gk => $gl): ?>
            <?php if (! in_array($gk, $showKeys, true) || empty($byGroup[$gk])) continue; $shown++; $secId = $uid . '-' . substr(md5($gk), 0, 8); ?>
            <section class="emp-sec mb-4" aria-labelledby="<?= $secId ?>">
                <h2 class="h5 fw-bold text-dark mb-3" id="<?= $secId ?>"><?= esc($gl) ?></h2>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
                    <?php foreach ($byGroup[$gk] as $id): ?>
                        <?php if (isset($manual[$id])): $m = $manual[$id]; ?>
                            <div class="col">
                                <div class="emp-card emp-card--manual h-100<?= $m['nama'] === '' ? ' emp-card--vacant' : '' ?>">
                                    <span class="emp-card__img org-person__img org-person__ini" aria-hidden="true"><?= $m['nama'] === '' ? '<i class="bi bi-person"></i>' : esc($initials($m['nama'])) ?></span>
                                    <h3 class="emp-card__name"><?= $m['nama'] === '' ? '<span class="text-secondary fst-italic">Kosong</span>' : esc($m['nama']) ?></h3>
                                    <div class="emp-card__job"><?= esc($m['jabatan']) ?></div>
                                    <?php if ($m['pangkat'] !== ''): ?><div class="emp-card__meta"><?= esc($m['pangkat']) ?></div><?php endif ?>
                                </div>
                            </div>
                        <?php continue; endif; $p = $people[$id]; $src = $photo($p); ?>
                        <div class="col">
                            <div class="emp-card h-100">
                                <?php if ($src !== ''): ?>
                                    <img src="<?= esc($src, 'attr') ?>" alt="Foto <?= esc($p['name'], 'attr') ?>" class="emp-card__img org-person__img" loading="lazy" decoding="async" data-ini="<?= esc($initials($p['name']), 'attr') ?>">
                                <?php else: ?>
                                    <span class="emp-card__img org-person__img org-person__ini" aria-hidden="true"><?= esc($initials($p['name'])) ?></span>
                                <?php endif ?>
                                <h3 class="emp-card__name"><?= esc($p['name']) ?></h3>
                                <?php $jab = $p['jabatan'] !== '' ? $p['jabatan'] : (preg_match('/^(fungsional\s*&\s*pelaksana|kelompok jabatan fungsional|\d+\s*-\s*\d+)$/i', (string) ($p['role'] ?? '')) ? '' : (string) ($p['role'] ?? '')); ?>
                                <?php if ($jab !== ''): ?><div class="emp-card__job"><?= esc($jab) ?></div><?php endif ?>
                                <?php if ($p['pangkat'] !== ''): ?><div class="emp-card__meta"><?= esc(str_replace(['(', ')'], ['/ ', ''], $p['pangkat'])) ?></div><?php endif ?>
                                <?php if ($p['tmt'] !== ''): ?><div class="emp-card__meta">TMT: <?= esc($p['tmt']) ?></div><?php endif ?>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-4 mt-auto emp-card__btn" data-org-id="<?= esc($id, 'attr') ?>" data-org-role="<?= esc($jab, 'attr') ?>" aria-haspopup="dialog" aria-label="Detil profil <?= esc($p['name'], 'attr') ?>">Detil</button>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endforeach ?>
        <?php if (! $shown): ?><p class="text-secondary small">Belum ada data pegawai pada kelompok yang dipilih.</p><?php endif ?>
        <p class="small text-secondary mt-2 mb-0">
            Sumber: <a href="<?= esc($b['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-pa-primary">SIMTEPA Mahkamah Agung</a>, diperbarui <?= esc(\App\Libraries\SimtepaMirror::tanggal((int) $data['fetched_at'])) ?>
        </p>
        <script type="application/json" data-org-data><?= json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php elseif (! $root): ?>
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i> Bagan struktur organisasi belum dapat diambil dari SIMTEPA. Silakan coba beberapa saat lagi atau
            <a href="<?= esc($b['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-pa-primary fw-semibold">lihat di SIMTEPA</a>.
        </div>
    <?php else: ?>
        <div class="org-tools d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="small fw-semibold text-secondary text-uppercase">Tampilan:</span>
            <div class="btn-group btn-group-sm" role="group" aria-label="Ukuran bagan">
                <button type="button" class="btn btn-outline-success active" data-org-zoom="0" aria-pressed="true" title="Sesuaikan dengan lebar layar">Pas</button>
                <?php foreach ([100, 75, 50] as $z): ?><button type="button" class="btn btn-outline-success" data-org-zoom="<?= $z ?>" aria-pressed="false"><?= $z ?>%</button><?php endforeach ?>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-org-full><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> Layar penuh</button>
            <?php if ($chartUrl !== ''): ?>
                <a href="<?= esc($chartUrl, 'attr') ?>" class="btn btn-sm btn-pa-primary ms-sm-auto"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Buka halaman bagan &amp; unduh</a>
            <?php endif ?>
            <?php if ($full): ?>
                <span class="ms-sm-auto d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-pa-primary" data-org-download><i class="bi bi-download" aria-hidden="true"></i> Unduh gambar (PNG)</button>
                    <button type="button" class="btn btn-sm btn-outline-success" data-org-print><i class="bi bi-printer" aria-hidden="true"></i> Cetak / Simpan PDF</button>
                </span>
            <?php endif ?>
        </div>
        <p class="org-hint small mb-3"><i class="bi bi-hand-index me-1" aria-hidden="true"></i>Klik foto atau nama pejabat/pegawai untuk melihat detail profil.</p>
        <div class="org-scroll<?= $bgUrl !== '' ? ' org-scroll--bg' : '' ?>" tabindex="0" aria-label="Bagan struktur organisasi (geser ke samping bila tidak muat)"<?= $bgUrl !== '' ? ' style="--org-bg: url(\'' . esc($bgUrl, 'attr') . '\')"' : '' ?>>
            <div class="org-chart">
                <?php if ($full): ?>
                    <div class="org-poster-title">
                        <div class="org-poster-title__a">Struktur Organisasi</div>
                        <div class="org-poster-title__b"><?= esc(setting('site_name')) ?></div>
                    </div>
                <?php endif ?>
                <?php if ($root): ?>
                    <div class="org-top<?= $hakim ? ' has-hakim' : '' ?>">
                        <?php if ($hakimL && $hakimL['persons']): ?><div class="org-side org-side--l"><?= $card($hakimL, 'side', 'sm') ?></div><?php endif ?>
                        <div class="org-lead">
                            <?= $card($root, 'lead', 'lg') ?>
                            <?php if ($wakil): ?><?= $card($wakil, 'lead', 'lg') ?><?php endif ?>
                        </div>
                        <?php if ($hakimR && $hakimR['persons']): ?><div class="org-side org-side--r"><?= $card($hakimR, 'side', 'sm') ?></div><?php endif ?>
                    </div>
                    <?php if ($units): ?>
                        <div class="org-units" style="--org-n: <?= count($units) ?>">
                            <?php foreach ($units as $u): ?>
                                <div class="org-unit">
                                    <?php if ($u['groups']): ?>
                                        <?php if ($showGroup($u)): ?><div class="org-grp-row"><?php foreach ($splitGroup($u) as $sg): ?><?= $groupBox($sg) ?><?php endforeach ?></div><?php endif ?>
                                    <?php else: ?>
                                        <?= $card($u, 'unit') ?>
                                        <?php $subs = array_filter($u['children'], static fn ($c) => ! $c['groups']); $grps = array_filter($u['children'], static fn ($c) => $c['groups'] && $showGroup($c)); ?>
                                        <?php if ($subs): ?>
                                            <div class="org-subs">
                                                <?php foreach ($subs as $s): ?><div class="org-sub"><?= $card($s, 'sub', 'sm') ?></div><?php endforeach ?>
                                            </div>
                                        <?php endif ?>
                                        <?php foreach ($grps as $g): ?><div class="org-grp org-grp-row"><?php foreach ($splitGroup($g) as $sg): ?><?= $groupBox($sg) ?><?php endforeach ?></div><?php endforeach ?>
                                    <?php endif ?>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </div>
        <p class="small text-secondary mt-2 mb-0">
            Sumber: <a href="<?= esc($b['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-pa-primary">SIMTEPA Mahkamah Agung</a>, diperbarui <?= esc(\App\Libraries\SimtepaMirror::tanggal((int) $data['fetched_at'])) ?><?= ($data['legal'] ?? '') !== '' ? ' · Dasar hukum: ' . esc($data['legal']) : '' ?>
        </p>
        <script type="application/json" data-org-data><?= json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif ?>
</div>
