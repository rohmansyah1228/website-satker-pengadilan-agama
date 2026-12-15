<?php $rows = $data['rows'] ?? []; $embed = $data['embed'] ?? null; ?>
<?php if (! $rows && $embed): ?>
    <?php // jadwal kosong → sematan dari halaman Jadwal Sidang (judul sematan tidak diulang, blok sudah berjudul) ?>
    <div<?= $nested ? '' : ' class="bg-white rounded-3 shadow-sm p-3"' ?>>
        <?= view('site/page_blocks/embed', ['b' => ['heading' => ''] + $embed]) ?>
        <?php if (! $nested): ?><a href="<?= site_url('layanan-hukum/jadwal-sidang') ?>" class="btn btn-sm btn-pa-primary">Jadwal lengkap</a><?php endif ?>
    </div>
<?php else: ?>
<div class="<?= $nested ? '' : 'bg-white rounded-3 shadow-sm p-3' ?>">
    <?php // tabel dibatasi tingginya & bisa digulir (judul kolom tetap di atas) agar beranda tidak terlalu panjang;
          // bila isinya panjang, bergulir otomatis pelan — berhenti saat disentuh/diarahkan kursor, dan ada tombol Jeda ?>
    <div class="table-responsive hearing-scroll" tabindex="0" aria-label="Jadwal sidang hari ini (bisa digulir)"<?= count($rows) > 6 ? ' data-autoscroll' : '' ?>>
    <table class="table table-sm table-hover align-middle mb-0 small">
        <caption class="visually-hidden">Agenda persidangan <?= tanggal_id(date('Y-m-d'), true) ?></caption>
        <thead class="table-success"><tr><th scope="col">Jam</th><th scope="col">Nomor Perkara</th><th scope="col">Agenda</th><th scope="col">Ruang</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?><tr><td><?= esc($r['hearing_time'] ?? '') ?></td><td><?= esc($r['case_number']) ?></td><td><?= esc($r['agenda']) ?></td><td><?= esc($r['room']) ?></td></tr><?php endforeach ?>
        <?php if (! $rows): ?><tr><td colspan="4" class="text-center text-secondary">Tidak ada jadwal persidangan hari ini.</td></tr><?php endif ?>
        </tbody>
    </table>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap mt-2 mb-2">
        <p class="small text-secondary mb-0 me-auto">Agenda persidangan <?= tanggal_id(date('Y-m-d'), true) ?><?= $rows ? ' · ' . count($rows) . ' sidang' . (count($rows) > 6 ? '<span class="hearing-scroll-hint"> — gulir tabel untuk melihat semua</span>' : '') : '' ?></p>
        <?php if (count($rows) > 6): ?><button type="button" class="btn btn-sm btn-outline-secondary hearing-scroll-toggle" aria-pressed="false" hidden><i class="bi bi-pause-fill" aria-hidden="true"></i> <span>Jeda</span></button><?php endif ?>
    </div>
    <?php if (! $nested): ?><a href="<?= site_url('layanan-hukum/jadwal-sidang') ?>" class="btn btn-sm btn-pa-primary">Jadwal lengkap</a><?php endif ?>
</div>
<?php endif ?>
