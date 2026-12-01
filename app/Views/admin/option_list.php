<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $res = $resources[$listKey]; $list = admin_url('data/' . $listKey); ?>
<nav aria-label="breadcrumb"><ol class="breadcrumb mb-1"><li class="breadcrumb-item"><a href="<?= $list ?>"><?= esc($res['title']) ?></a></li><li class="breadcrumb-item active" aria-current="page"><?= esc(ucfirst($def['noun'])) ?></li></ol></nav>
<h1 class="h3 font-display fw-bold text-pa-primary mb-1"><i class="bi <?= esc($def['icon'], 'attr') ?> me-1" aria-hidden="true"></i><?= esc($title) ?></h1>
<p class="text-secondary mb-3"><?= esc($def['intro']) ?></p>

<form method="post" action="<?= admin_url($def['path']) ?>">
    <?= csrf_field() ?>
    <div class="card mb-3"><div class="card-body">
        <div class="table-responsive"><table class="table align-middle mb-2">
            <thead><tr><th scope="col" style="width:6.5rem">Urutan</th><th scope="col">Nama <?= esc($def['noun']) ?></th><th scope="col" style="width:8rem">Jumlah <?= esc($def['unit']) ?></th><th scope="col" style="width:3.5rem"><span class="visually-hidden">Hapus</span></th></tr></thead>
            <tbody id="optRows">
            <?php foreach ($items as $k => $label): $n = (int) ($counts[$k] ?? 0); $locked = in_array($k, $def['locked'], true); ?>
                <tr>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-opt-up title="Naikkan"><i class="bi bi-arrow-up" aria-hidden="true"></i><span class="visually-hidden">Naikkan</span></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-opt-down title="Turunkan"><i class="bi bi-arrow-down" aria-hidden="true"></i><span class="visually-hidden">Turunkan</span></button>
                    </td>
                    <td><input type="hidden" name="key[]" value="<?= esc($k, 'attr') ?>">
                        <input type="text" name="label[]" class="form-control" value="<?= esc($label, 'attr') ?>" maxlength="80" required aria-label="Nama <?= esc($def['noun'], 'attr') ?>">
                        <?php if ($locked): ?><div class="form-text"><i class="bi bi-shield-check" aria-hidden="true"></i> Bawaan (wajib SK) — hanya dapat diganti namanya.</div><?php endif ?></td>
                    <td class="small"><?= $n ? '<a href="' . $list . '?' . esc($def['col'], 'url') . '=' . rawurlencode($k) . '">' . $n . ' ' . esc($def['unit']) . '</a>' : '<span class="text-secondary">kosong</span>' ?></td>
                    <td><?php if ($n || $locked): ?>
                        <button type="button" class="btn btn-sm btn-link text-secondary" disabled title="<?= $locked ? 'Bawaan, tidak dapat dihapus' : 'Masih dipakai — pindahkan dulu datanya' ?>"><i class="bi bi-lock" aria-hidden="true"></i><span class="visually-hidden">Tidak dapat dihapus</span></button>
                    <?php else: ?>
                        <button type="button" class="btn btn-sm btn-link text-danger" data-opt-del title="Hapus"><i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">Hapus <?= esc($def['noun']) ?></span></button>
                    <?php endif ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="optAdd"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah <?= esc($def['noun']) ?></button>
        <div class="form-text mt-2">
            Mengganti nama tidak memindahkan data — datanya tetap di <?= esc($def['noun']) ?> tersebut dengan nama baru.
            <?= esc(ucfirst($def['noun'])) ?> yang masih dipakai (ikon gembok) tidak dapat dihapus; pindahkan dulu datanya.
            <?= esc($def['note']) ?>
        </div>
    </div></div>
    <div class="d-flex gap-2">
        <button class="btn btn-pa-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
        <a href="<?= $list ?>" class="btn btn-outline-secondary">Kembali</a>
    </div>
</form>
<template id="optTpl"><tr>
    <td class="text-nowrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-opt-up title="Naikkan"><i class="bi bi-arrow-up" aria-hidden="true"></i><span class="visually-hidden">Naikkan</span></button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-opt-down title="Turunkan"><i class="bi bi-arrow-down" aria-hidden="true"></i><span class="visually-hidden">Turunkan</span></button>
    </td>
    <td><input type="hidden" name="key[]" value=""><input type="text" name="label[]" class="form-control" maxlength="80" required aria-label="Nama <?= esc($def['noun'], 'attr') ?>" placeholder="<?= esc($def['placeholder'], 'attr') ?>"></td>
    <td class="small"><span class="text-secondary">baru</span></td>
    <td><button type="button" class="btn btn-sm btn-link text-danger" data-opt-del title="Hapus"><i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">Hapus</span></button></td>
</tr></template>
<script src="<?= asset('assets/js/option-list.js') ?>" defer></script>
<?= $this->endSection() ?>
