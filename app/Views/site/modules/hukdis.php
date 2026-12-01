<?php $secs = $sections ?? [['key' => 'hukdis', 'label' => '', 'rows' => $rows]]; ?>
<?php foreach ($secs as $sec): ?>
<?php if (count($secs) > 1): ?><h2 class="h5 fw-bold text-dark mt-4"><?= esc($sec['label']) ?></h2><?php endif ?>
<?= view('site/modules/_complaints_table', ['rows' => $sec['rows'], 'who' => ['pengaduan' => 'Inisial Pelapor', 'hukdis' => 'Inisial Terhukum'][$sec['key']] ?? 'Inisial']) ?>
<?php endforeach ?>
