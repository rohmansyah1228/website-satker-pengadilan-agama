<?php
/** Kotak Beranda: agenda mendatang (atau terakhir). @var array $data */
use App\Libraries\Agenda;

$items = $data['items'] ?? [];
$today = date('Y-m-d');
?>
<div class="<?= $nested ? '' : 'bg-white rounded-3 shadow-sm p-3' ?>">
    <?php if (! $items): ?>
        <p class="text-secondary small py-3 mb-0">Belum ada agenda mendatang.</p>
    <?php else: ?>
        <?php if (empty($data['upcoming'])): ?><p class="small text-secondary mb-2">Agenda terakhir:</p><?php endif ?>
        <ul class="list-unstyled mb-0">
            <?php foreach ($items as $r):
                $end = ! empty($r['date_end']) && $r['date_end'] > $r['date'] ? $r['date_end'] : $r['date'];
                $now = $r['date'] <= $today && $end >= $today;
                $u   = trim((string) $r['link']) !== '' ? link_url($r['link']) : ''; ?>
                <li class="d-flex gap-3 py-2 border-bottom">
                    <div class="text-center flex-shrink-0 rounded-2 px-2 py-1 <?= $now ? 'bg-pa-secondary text-dark' : 'bg-pa-primary text-white' ?>" style="min-width:3.2rem" aria-hidden="true">
                        <div class="fw-bold fs-5 lh-1"><?= (int) substr($r['date'], 8, 2) ?></div>
                        <div class="small text-uppercase"><?= esc(mb_substr(bulan_id((int) substr($r['date'], 5, 2)), 0, 3)) ?></div>
                    </div>
                    <div class="min-w-0">
                        <span class="visually-hidden"><?= esc(Agenda::dateLabel($r)) ?>: </span>
                        <?php if ($u !== ''): ?><a href="<?= esc(safe_href($u), 'attr') ?>"<?= is_external($u) ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="fw-semibold text-dark d-block"><?= esc($r['title']) ?></a>
                        <?php else: ?><span class="fw-semibold d-block"><?= esc($r['title']) ?></span><?php endif ?>
                        <small class="text-secondary">
                            <?php if ($now): ?><span class="badge bg-pa-secondary text-dark me-1">Hari ini</span><?php endif ?>
                            <?php if ($end !== $r['date']): ?><?= esc(Agenda::dateLabel($r)) ?><?php endif ?>
                            <?php if (trim((string) $r['time']) !== ''): ?><?= $end !== $r['date'] ? ' · ' : '' ?><i class="bi bi-clock" aria-hidden="true"></i> <?= esc($r['time']) ?><?php endif ?>
                            <?php if (trim((string) $r['place']) !== ''): ?> · <i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc($r['place']) ?><?php endif ?>
                        </small>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</div>
