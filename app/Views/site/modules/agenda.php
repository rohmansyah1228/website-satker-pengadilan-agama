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
    <p class="text-secondary">Belum ada agenda pada <?= esc(strtolower($month ? 'bulan ' . $period : $period)) ?>.</p>
<?php else: ?>
    <?php // tampilan tabel: di layar HP tetap berupa kartu agar tidak perlu digeser ke samping ?>
    <ul class="list-unstyled agenda-cards mb-0<?= $opt['tampilan'] === 'kartu' ? '' : ' d-sm-none' ?>">
        <?php foreach ($rows as $r): $s = $state($r); $u = trim((string) $r['link']) !== '' ? link_url($r['link']) : ''; ?>
            <li class="d-flex gap-3 p-3 mb-3 bg-white rounded-3 shadow-sm border-start border-4 <?= $s === 'past' ? 'border-light' : 'border-pa-primary' ?>">
                <div class="text-center flex-shrink-0 agenda-date" aria-hidden="true">
                    <div class="fs-3 fw-bold text-pa-primary lh-1"><?= (int) substr($r['date'], 8, 2) ?></div>
                    <div class="small text-uppercase text-secondary"><?= esc(mb_substr(bulan_id((int) substr($r['date'], 5, 2)), 0, 3)) ?></div>
                    <div class="small text-secondary"><?= substr($r['date'], 0, 4) ?></div>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="small text-secondary mb-1"><?= esc(Agenda::dateLabel($r)) ?><?php if (isset($cols['jam']) && trim((string) $r['time']) !== ''): ?> · <i class="bi bi-clock" aria-hidden="true"></i> <?= esc($r['time']) ?><?php endif ?><?= $badge($s) ?></div>
                    <h3 class="h6 fw-bold mb-1"><?php if ($u !== '' && isset($cols['tautan'])): ?><a href="<?= esc(safe_href($u), 'attr') ?>"<?= is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="text-dark"><?= esc($r['title']) ?></a><?php else: ?><?= esc($r['title']) ?><?php endif ?></h3>
                    <?php foreach (['tempat' => 'bi-geo-alt', 'hadir' => 'bi-people', 'penyelenggara' => 'bi-building'] as $c => $ic): if (! isset($cols[$c]) || trim((string) $r[Agenda::COLS[$c][0]]) === '') continue; ?>
                        <div class="small"><i class="bi <?= $ic ?> text-pa-primary me-1" aria-hidden="true"></i><span class="visually-hidden"><?= Agenda::COLS[$c][1] ?>: </span><?= esc($r[Agenda::COLS[$c][0]]) ?></div>
                    <?php endforeach ?>
                    <?php if (isset($cols['keterangan']) && trim((string) $r['notes']) !== ''): ?><div class="small text-secondary mt-1"><?= nl2br(esc($r['notes'])) ?></div><?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
    <?php if ($opt['tampilan'] === 'tabel'): ?>
    <div class="table-responsive d-none d-sm-block">
        <table class="table table-bordered align-middle">
            <caption class="visually-hidden">Agenda kegiatan <?= esc($period) ?></caption>
            <thead class="table-success"><tr>
                <th scope="col" class="text-center" style="width:3rem">No</th><th scope="col">Tanggal</th>
                <?php if (isset($cols['jam'])): ?><th scope="col">Jam</th><?php endif ?>
                <th scope="col">Kegiatan</th>
                <?php foreach ($cols as $code => [, $label]): if ($code === 'jam') continue; ?><th scope="col"><?= esc($label) ?></th><?php endforeach ?>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): $s = $state($r); ?>
                <tr<?= $s === 'today' ? ' class="table-warning"' : '' ?>>
                    <td class="text-center"><?= $i + 1 ?></td>
                    <td><span class="text-nowrap"><?= esc(Agenda::dateLabel($r)) ?></span><?= $s !== 'past' ? '<br>' . str_replace('ms-1', 'mt-1', $badge($s)) : '' ?></td>
                    <?php if (isset($cols['jam'])): ?><td><?= $cell($r, 'jam') ?></td><?php endif ?>
                    <td><?= esc($r['title']) ?></td>
                    <?php foreach ($cols as $code => $c): if ($code === 'jam') continue; ?><td><?= $cell($r, $code) ?></td><?php endforeach ?>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
<?php endif ?>
