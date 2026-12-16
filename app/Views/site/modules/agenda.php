<?php
/** Agenda Kegiatan. @var array $rows @var array $years @var int $year @var int $month @var array $opt */
use App\Libraries\Agenda;

$cols  = array_intersect_key(Agenda::COLS, array_flip($opt['kolom']));
$today = date('Y-m-d');
$state = static function (array $r) use ($today): string {
    $end = ! empty($r['date_end']) && $r['date_end'] > $r['date'] ? $r['date_end'] : $r['date'];
    if ($r['date'] <= $today && $end >= $today) {
        return 'today';
    }

    return $r['date'] > $today ? 'soon' : 'past';
};
$badge = static fn (string $s): string => $s === 'today' ? '<span class="badge bg-pa-secondary text-dark ms-1">Hari ini</span>'
    : ($s === 'soon' ? '<span class="badge bg-pa-primary ms-1">Akan datang</span>' : '');
$cell = static function (array $r, string $code): string {
    $v = trim((string) ($r[Agenda::COLS[$code][0]] ?? ''));
    if ($v === '') {
        return '<span class="text-secondary">-</span>';
    }
    if ($code === 'tautan') {
        $u = link_url($v);

        return '<a href="' . esc(safe_href($u), 'attr') . '"' . (is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '') . ' class="text-nowrap">Lihat<span class="visually-hidden"> dokumentasi ' . esc($r['title']) . '</span> <i class="bi bi-box-arrow-up-right small" aria-hidden="true"></i></a>';
    }

    return $code === 'keterangan' ? nl2br(esc($v)) : esc($v);
};
$period = ($month ? bulan_id($month) . ' ' : 'Tahun ') . $year;
?>
<form method="get" class="row g-2 align-items-end mb-3" aria-label="Pilih periode agenda">
    <div class="col-6 col-sm-auto">
        <label for="agTahun" class="form-label small mb-1">Tahun</label>
        <select id="agTahun" name="tahun" class="form-select form-select-sm">
            <?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option><?php endforeach ?>
        </select>
    </div>
    <div class="col-6 col-sm-auto">
        <label for="agBulan" class="form-label small mb-1">Bulan</label>
        <select id="agBulan" name="bulan" class="form-select form-select-sm">
            <option value="">Semua bulan</option>
            <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= $i === $month ? ' selected' : '' ?>><?= bulan_id($i) ?></option><?php endfor ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-pa-primary">Tampilkan</button></div>
</form>
<h2 class="h5 fw-bold text-dark mb-3">Agenda Kegiatan <?= esc($period) ?></h2>

<?php if (! $rows): ?>
    <div class="agenda-empty text-center text-secondary py-5 rounded-3">
        <i class="bi bi-calendar-x fs-1 d-block mb-2" aria-hidden="true"></i>
        Belum ada agenda pada <?= esc(strtolower($month ? 'bulan ' . $period : $period)) ?>.
    </div>
<?php else: ?>
    <?php
    // kolom pilihan yang seluruhnya kosong pada periode ini tidak ditampilkan (mis. Dokumentasi yang belum diisi)
    $cols = array_filter($cols, static function ($c) use ($rows) {
        foreach ($rows as $r) {
            if (trim((string) ($r[$c[0]] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    });
    $nSoon  = count(array_filter($rows, static fn ($r) => $state($r) !== 'past'));
    $nToday = count(array_filter($rows, static fn ($r) => $state($r) === 'today'));
    $monthKey = static fn (array $r): string => substr((string) $r['date'], 0, 7);
    $monthLbl = static fn (string $ym): string => bulan_id((int) substr($ym, 5, 2)) . ' ' . substr($ym, 0, 4);
    $group  = ! $month && count(array_unique(array_map($monthKey, $rows))) > 1; // "Semua bulan" → dikelompokkan per bulan
    $cal = static function (array $r, string $s): string {
        return '<div class="agenda-cal' . ($s === 'today' ? ' is-today' : ($s === 'past' ? ' is-past' : '')) . '" aria-hidden="true">'
            . '<span class="agenda-cal__m">' . esc(mb_substr(bulan_id((int) substr($r['date'], 5, 2)), 0, 3)) . '</span>'
            . '<span class="agenda-cal__d">' . (int) substr($r['date'], 8, 2) . '</span>'
            . '<span class="agenda-cal__y">' . substr($r['date'], 0, 4) . '</span></div>';
    };
    $multi = static fn (array $r): bool => ! empty($r['date_end']) && $r['date_end'] > $r['date'];
    ?>
    <p class="agenda-summary small text-secondary mb-3">
        <span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= count($rows) ?> agenda</span>
        <?php if ($nToday): ?><span class="badge rounded-pill bg-pa-secondary text-dark"><?= $nToday ?> hari ini</span><?php endif ?>
        <?php if ($nSoon - $nToday > 0): ?><span class="badge rounded-pill bg-pa-primary"><?= $nSoon - $nToday ?> akan datang</span><?php endif ?>
    </p>

    <?php // tampilan kartu (dan tampilan HP untuk mode tabel) ?>
    <div class="agenda-cards<?= $opt['tampilan'] === 'kartu' ? '' : ' d-sm-none' ?>">
        <?php $prev = null; foreach ($rows as $r):
            $s = $state($r); $u = trim((string) $r['link']) !== '' ? link_url($r['link']) : ''; $mk = $monthKey($r);
            if ($group && $mk !== $prev): ?>
                <?php if ($prev !== null): ?></ul><?php endif ?>
                <h3 class="agenda-month-head"><?= esc($monthLbl($mk)) ?></h3>
                <ul class="list-unstyled mb-0">
            <?php elseif ($prev === null): ?>
                <ul class="list-unstyled mb-0">
            <?php endif; $prev = $mk; ?>
            <li data-agenda="<?= (int) $r['id'] ?>" class="agenda-card agenda-card--<?= $s ?>">
                <?= $cal($r, $s) ?>
                <div class="flex-grow-1 min-w-0">
                    <div class="agenda-card__when">
                        <span class="visually-hidden">Tanggal: </span><?= esc(Agenda::dateLabel($r)) ?>
                        <?php if (isset($cols['jam']) && trim((string) $r['time']) !== ''): ?><span class="text-nowrap"><i class="bi bi-clock ms-2 me-1" aria-hidden="true"></i><?= esc($r['time']) ?></span><?php endif ?>
                        <?= $badge($s) ?>
                    </div>
                    <<?= $group ? 'h4' : 'h3' ?> class="agenda-card__title"><?= esc(judul_berita($r['title'])) ?></<?= $group ? 'h4' : 'h3' ?>>
                    <?php foreach (['tempat' => 'bi-geo-alt', 'hadir' => 'bi-people', 'penyelenggara' => 'bi-building'] as $c => $ic): if (! isset($cols[$c]) || trim((string) $r[Agenda::COLS[$c][0]]) === '') continue; ?>
                        <div class="agenda-card__meta"><i class="bi <?= $ic ?>" aria-hidden="true"></i><span><span class="visually-hidden"><?= Agenda::COLS[$c][1] ?>: </span><?= esc($r[Agenda::COLS[$c][0]]) ?></span></div>
                    <?php endforeach ?>
                    <?php if (isset($cols['keterangan']) && trim((string) $r['notes']) !== ''): ?><div class="agenda-card__notes"><?= nl2br(esc($r['notes'])) ?></div><?php endif ?>
                    <?php if ($u !== '' && isset($cols['tautan'])): ?>
                        <a href="<?= esc(safe_href($u), 'attr') ?>"<?= is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="btn btn-sm btn-outline-pa-primary mt-2"><i class="bi bi-images me-1" aria-hidden="true"></i>Dokumentasi<span class="visually-hidden"> <?= esc($r['title']) ?></span></a>
                    <?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
        </ul>
    </div>

    <?php if ($opt['tampilan'] === 'tabel'): ?>
    <div class="agenda-table-wrap d-none d-sm-block">
        <table class="table align-middle mb-0 agenda-table">
            <caption class="visually-hidden">Agenda kegiatan <?= esc($period) ?></caption>
            <thead><tr>
                <th scope="col" class="agenda-table__date">Tanggal</th>
                <th scope="col">Kegiatan</th>
                <?php foreach ($cols as $code => [, $label]): if ($code === 'jam') continue; ?><th scope="col"<?= $code === 'tautan' ? ' class="text-center" style="width:7.5rem"' : '' ?>><?= esc($label) ?></th><?php endforeach ?>
            </tr></thead>
            <tbody>
            <?php $prev = null; $span = 2 + count(array_diff_key($cols, ['jam' => 1]));
            foreach ($rows as $r): $s = $state($r); $mk = $monthKey($r); ?>
                <?php if ($group && $mk !== $prev): ?>
                    <tr class="agenda-table__month"><th scope="colgroup" colspan="<?= $span ?>"><?= esc($monthLbl($mk)) ?></th></tr>
                <?php endif; $prev = $mk; ?>
                <tr data-agenda="<?= (int) $r['id'] ?>" class="agenda-row agenda-row--<?= $s ?>">
                    <td class="agenda-table__date">
                        <div class="d-flex align-items-center gap-2">
                            <?= $cal($r, $s) ?>
                            <div class="small lh-sm">
                                <span class="visually-hidden"><?= esc(Agenda::dateLabel($r)) ?></span>
                                <?php if ($multi($r)): ?><span class="d-block text-secondary" aria-hidden="true">s.d. <?= esc(tanggal_id($r['date_end'])) ?></span><?php endif ?>
                                <?php if (isset($cols['jam']) && trim((string) $r['time']) !== ''): ?><span class="d-block text-nowrap fw-semibold"><i class="bi bi-clock me-1 text-pa-primary" aria-hidden="true"></i><span class="visually-hidden">Jam </span><?= esc($r['time']) ?></span><?php endif ?>
                                <?= $s !== 'past' ? str_replace('ms-1', 'mt-1 d-inline-block', $badge($s)) : '' ?>
                            </div>
                        </div>
                    </td>
                    <td class="agenda-table__title"><?= esc(judul_berita($r['title'])) ?></td>
                    <?php foreach ($cols as $code => $c): if ($code === 'jam') continue; ?>
                        <?php if ($code === 'tautan'): $u = trim((string) $r['link']) !== '' ? link_url($r['link']) : ''; ?>
                            <td class="text-center"><?php if ($u !== ''): ?><a href="<?= esc(safe_href($u), 'attr') ?>"<?= is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="btn btn-sm btn-outline-pa-primary text-nowrap"><i class="bi bi-images me-1" aria-hidden="true"></i>Lihat<span class="visually-hidden"> dokumentasi <?= esc($r['title']) ?></span></a><?php else: ?><span class="text-secondary" aria-label="tidak ada">—</span><?php endif ?></td>
                        <?php else: ?>
                            <td class="agenda-table__meta"><?= $cell($r, $code) ?></td>
                        <?php endif ?>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
<?php endif ?>
