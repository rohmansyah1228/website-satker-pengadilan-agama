<?php
/** Tombol Arsipkan / Keluarkan dari arsip di daftar Berita & Publikasi. @var array $row @var string|null $back */
$on = ! empty($row['is_archived']);
if ($back) {
    // disematkan di dalam formulir lain (mis. Ubah Halaman): tanpa <form> bersarang, cukup penanda
    if ($on) {
        echo '<span class="badge text-bg-light border me-1">Arsip</span>';
    }

    return;
}
?>
<form action="<?= admin_url('data/berita/' . (int) $row['id'] . '/arsip') ?>" method="post" class="d-inline">
    <?= csrf_field() ?>
    <button class="btn btn-sm <?= $on ? 'btn-secondary' : 'btn-outline-secondary' ?>" title="<?= $on ? 'Keluarkan dari arsip (tampil lagi di Beranda & daftar utama)' : 'Arsipkan (sembunyikan dari Beranda & daftar utama)' ?>">
        <i class="bi <?= $on ? 'bi-archive-fill' : 'bi-archive' ?>" aria-hidden="true"></i> <?= $on ? 'Diarsipkan' : 'Arsipkan' ?>
    </button>
</form>
