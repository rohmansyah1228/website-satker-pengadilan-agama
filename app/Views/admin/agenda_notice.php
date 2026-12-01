<?php
/** Status pemasangan Agenda Kegiatan di website (tampil di atas daftar agenda). */
$db   = db_connect();
$page = $db->table('pages')->where('module', 'agenda')->orderBy('id')->get(1)->getRowArray();
$menu = $page ? $db->table('menus')->where('type', 'page')->where('page_id', $page['id'])->get(1)->getRowArray() : null;
$live = $page && $page['status'] === 'published' && $menu && (int) $menu['is_active'] === 1;
?>
<div class="card mb-3 border-<?= $live ? 'success' : 'warning' ?>"><div class="card-body py-3">
    <?php if (! $page): ?>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="me-auto"><strong>Agenda belum tampil di website.</strong>
                <div class="small text-secondary">Klik tombol ini untuk membuat halaman <em>Agenda Kegiatan</em> di menu Profil Pengadilan. Isi agenda bisa ditambahkan sebelum atau sesudahnya.</div></div>
            <form method="post" action="<?= admin_url('data/agenda/pasang') ?>"><?= csrf_field() ?><button class="btn btn-pa-primary"><i class="bi bi-plus-circle" aria-hidden="true"></i> Pasang di website</button></form>
        </div>
    <?php else: ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="me-auto">
                <?php if ($live): ?><strong class="text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> Tampil di website</strong>
                <?php elseif ($page['status'] !== 'published'): ?><strong>Halaman Agenda masih draft.</strong>
                <?php else: ?><strong>Halaman Agenda ada, tetapi belum ada di menu website.</strong><?php endif ?>
                <div class="small text-secondary">Bentuk tampilan (tabel / kartu), kolom yang tampil, dan urutan diatur di halaman ini → Ubah Halaman. Agenda terdekat juga bisa ditaruh di Beranda: Tampilan Beranda → tambah <em>Agenda Kegiatan</em>.</div>
            </div>
            <a href="<?= site_url($page['section'] . '/' . $page['slug']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat halaman</a>
            <?php if (can(config('SiteStructure')->sections[$page['section']]['roles'] ?? [])): ?>
                <a href="<?= admin_url('halaman/' . $page['id']) ?>#data-modul" class="btn btn-sm btn-outline-secondary"><i class="bi bi-sliders" aria-hidden="true"></i> Atur tampilan</a>
            <?php endif ?>
            <?php if (! $live): ?>
                <form method="post" action="<?= admin_url('data/agenda/pasang') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-pa-primary"><i class="bi bi-eye" aria-hidden="true"></i> Tampilkan di website</button></form>
            <?php endif ?>
        </div>
    <?php endif ?>
</div></div>
