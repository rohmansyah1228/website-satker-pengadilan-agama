<?php $html = (string) ($b['settings']['content'] ?? ''); if (! html_has_content($html)) return; ?>
<div class="prose<?= $onDark ? ' text-white' : '' ?><?= $nested ? '' : ' mx-auto' ?>" style="<?= $nested ? '' : 'max-width: 52rem;' ?>"><?= $html /* dibersihkan HTMLPurifier saat disimpan */ ?></div>
