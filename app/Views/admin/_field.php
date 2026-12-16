<?php
/**
 * Render satu field form.
 * @var string $name @var array $f [label, type, rules, ...opsi] @var mixed $value @var array $errors @var array $lookups
 */
[$label, $type] = $f;
$rules    = $f[2] ?? '';
$required = str_contains($rules, 'required') && ! str_contains($rules, 'permit_empty');
$err      = $errors[$name] ?? null;
$id       = 'f_' . $name;
$invalid  = $err ? ' is-invalid' : '';
if (($f['help_dynamic'] ?? '') === 'lhkpn') {
    $f['help'] = ($f['help'] ?? '') . ' Nilai otomatis saat ini: ' . \App\Libraries\LhkpnOrder::legend() . '.';
}
$desc     = trim(($f['help'] ?? '') !== '' ? $id . '_help' : '');
$aria     = ($desc ? ' aria-describedby="' . $desc . ($err ? ' ' . $id . '_err' : '') . '"' : ($err ? ' aria-describedby="' . $id . '_err"' : '')) . ($err ? ' aria-invalid="true"' : '');
$disabled = ! empty($lockedField) ? ' readonly' : '';
$value    = $value ?? '';
// nama input (mis. settings[limit]) bila berbeda dari id/kunci galat. Catatan: view() CI4 menyimpan variabel antar-panggilan,
// jadi pemanggil yang memakai inputName WAJIB mengirim 'inputName' => null untuk field biasa.
$inputName = $inputName ?? $name;
$showWhen  = ! empty($f['show_when']) ? ' data-show-when="' . esc($f['show_when'], 'attr') . '"' : '';
?>
<div class="mb-3"<?= $showWhen ?>>
    <?php if ($type === 'checkbox'): ?>
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input<?= $invalid ?>" role="switch" id="<?= $id ?>" name="<?= $inputName ?>" value="1"<?= $value ? ' checked' : '' ?><?= $aria ?>>
            <label class="form-check-label fw-semibold" for="<?= $id ?>"><?= esc($label) ?></label>
        </div>
    <?php else: ?>
        <label for="<?= $id ?>" class="form-label fw-semibold"><?= esc($label) ?><?= $required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '' ?></label>
        <?php switch ($type):
            case 'textarea': ?>
                <textarea id="<?= $id ?>" name="<?= $inputName ?>" rows="<?= (int) ($f['rows'] ?? 4) ?>" class="form-control<?= $invalid ?>"<?= $required ? ' required' : '' ?><?= $aria ?>><?= esc((string) $value) ?></textarea>
            <?php break; case 'richtext':
                $html = (string) $value;
                if (trim($html) !== '' && ! preg_match('/<(p|ol|ul|li|br|div|h\d|table|strong|em|a)\b/i', $html)) {
                    // teks lama (satu per baris) → HTML agar rapi di editor
                    $lines = array_values(array_filter(array_map(static fn ($l) => trim(preg_replace('/^\s*(\d+[.)]|[-•*])\s+/u', '', $l)), preg_split('/\R/', $html)), 'strlen'));
                    $html  = ($f['plainAs'] ?? '') === 'ol'
                        ? '<ol>' . implode('', array_map(static fn ($l) => '<li>' . esc($l) . '</li>', $lines)) . '</ol>'
                        : implode('', array_map(static fn ($l) => '<p>' . esc($l) . '</p>', $lines));
                } ?>
                <textarea id="<?= $id ?>" name="<?= $inputName ?>" rows="12" class="form-control<?= $invalid ?>" data-richtext<?= ! empty($f['height']) ? ' data-richtext-height="' . (int) $f['height'] . '"' : '' ?><?= $aria ?>><?= esc($html) ?></textarea>
            <?php break; case 'combo':
                // Dropdown + "Lainnya (ketik sendiri)": nilai tersimpan = teks pilihan / ketikan
                $opts    = ($f['combo_source'] ?? '') === 'lhkpn' ? \App\Libraries\LhkpnOrder::names() : ($f['options'] ?? []);
                $val     = (string) $value;
                $match   = '';
                foreach ($opts as $o) {
                    if (mb_strtolower($o) === mb_strtolower(trim($val))) {
                        $match = $o;
                    }
                }
                $isOther = $val !== '' && $match === ''; ?>
                <select id="<?= $id ?>" name="<?= $inputName ?>__pilih" class="form-select<?= $invalid ?>" data-combo="<?= $id ?>_lain"<?= $required ? ' required' : '' ?><?= $aria ?>>
                    <option value="">— Pilih <?= esc(mb_strtolower($label)) ?> —</option>
                    <?php foreach ($opts as $o): ?><option value="<?= esc($o, 'attr') ?>"<?= $match === $o ? ' selected' : '' ?>><?= esc($o) ?></option><?php endforeach ?>
                    <option value="__lain"<?= $isOther ? ' selected' : '' ?>>Lainnya (ketik sendiri)…</option>
                </select>
                <input type="text" id="<?= $id ?>_lain" name="<?= $inputName ?>" value="<?= esc($isOther ? $val : '', 'attr') ?>" class="form-control mt-2<?= $invalid ?>" placeholder="Tulis <?= esc(mb_strtolower($label), 'attr') ?>" aria-label="<?= esc($label, 'attr') ?> lainnya" maxlength="150"<?= $isOther ? '' : ' hidden' ?>>
                <?php if (! empty($f['combo_hint'])): ?><div class="form-text"><?= $f['combo_hint'] ?></div><?php endif ?>
            <?php break; case 'select':
                $opts = $f['options'] ?? ($lookups[$name] ?? []); ?>
                <select id="<?= $id ?>" name="<?= $inputName ?>" class="form-select<?= $invalid ?>"<?= $required ? ' required' : '' ?><?= $aria ?><?= $disabled ? ' disabled' : '' ?>>
                    <?php if (! isset($opts[''])): ?><option value="">— Pilih —</option><?php endif ?>
                    <?php foreach ($opts as $k => $v): ?><option value="<?= esc((string) $k, 'attr') ?>"<?= (string) $value === (string) $k ? ' selected' : '' ?>><?= esc($v) ?></option><?php endforeach ?>
                </select>
            <?php break; case 'image': ?>
                <?php if ($value): ?>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="<?= media_url($value) ?>" alt="Gambar saat ini" style="max-height: 90px; max-width: 220px" class="rounded border">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="<?= $inputName ?>__remove" value="1" id="<?= $id ?>_rm"><label class="form-check-label small" for="<?= $id ?>_rm">Hapus gambar</label></div>
                    </div>
                <?php endif ?>
                <input type="file" id="<?= $id ?>" name="<?= $inputName ?>" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control<?= $invalid ?>"<?= $aria ?>>
                <div class="form-text">JPG/PNG/WebP (maks. 8 MB, dikompres ke WebP) atau GIF bergerak (maks. <?= \App\Libraries\Uploader::MAX_GIF_MB ?> MB, disimpan apa adanya).</div>
            <?php break; case 'pdf': ?>
                <?php if ($value && ($url = file_url((int) $value))): ?>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i> <?= esc(service('uploader')->find((int) $value)['original_name'] ?? 'PDF') ?></a>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="<?= $inputName ?>__remove" value="1" id="<?= $id ?>_rm"><label class="form-check-label small" for="<?= $id ?>_rm">Hapus berkas</label></div>
                    </div>
                <?php endif ?>
                <input type="file" id="<?= $id ?>" name="<?= $inputName ?>" accept="application/pdf,.pdf" class="form-control<?= $invalid ?>"<?= $aria ?>>
                <div class="form-text">PDF, maks. 20 MB.<?= $value ? ' Unggah berkas baru untuk mengganti.' : '' ?></div>
            <?php break; case 'number': ?>
                <input type="number" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc(! empty($f['blank_zero']) && (string) $value === '0' ? '' : (string) $value, 'attr') ?>"<?= ! empty($f['placeholder']) ? ' placeholder="' . esc($f['placeholder'], 'attr') . '"' : '' ?> step="<?= str_contains($rules, 'decimal') ? '0.1' : '1' ?>" class="form-control<?= $invalid ?>" inputmode="<?= str_contains($rules, 'decimal') ? 'decimal' : 'numeric' ?>"<?= $required ? ' required' : '' ?><?= $aria ?>>
            <?php break; case 'year': ?>
                <input type="number" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" min="2000" max="2099" class="form-control<?= $invalid ?>" inputmode="numeric" style="max-width: 10rem"<?= $required ? ' required' : '' ?><?= $aria ?>>
            <?php break; case 'date': ?>
                <input type="date" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control<?= $invalid ?>" style="max-width: 14rem"<?= $required ? ' required' : '' ?><?= $aria ?>>
            <?php break; case 'datetime': ?>
                <input type="datetime-local" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc($value ? date('Y-m-d\TH:i', strtotime((string) $value)) : '', 'attr') ?>" class="form-control<?= $invalid ?>" style="max-width: 16rem"<?= $required ? ' required' : '' ?><?= $aria ?>>
            <?php break; case 'time': ?>
                <input type="time" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control<?= $invalid ?>" style="max-width: 10rem"<?= $aria ?>>
            <?php break; case 'icon': $iv = preg_replace('/[^a-z0-9-]/', '', (string) $value); ?>
                <div class="input-group icon-field" style="max-width: 30rem">
                    <span class="input-group-text icon-field-preview" aria-hidden="true"><i class="bi <?= esc($iv ?: 'bi-question-square', 'attr') ?>"></i></span>
                    <input type="text" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control font-monospace<?= $invalid ?>" data-icon-input spellcheck="false" autocomplete="off" placeholder="mis. bi-search"<?= $required ? ' required' : '' ?><?= $aria ?>>
                    <button type="button" class="btn btn-pa-primary" data-icon-pick="<?= $id ?>"><i class="bi bi-grid-3x3-gap me-1" aria-hidden="true"></i>Pilih ikon</button>
                </div>
            <?php break; case 'url': ?>
                <input type="text" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control<?= $invalid ?>" inputmode="url" spellcheck="false" placeholder="https://… atau /halaman/internal"<?= $required ? ' required' : '' ?><?= $aria ?>>
            <?php break; case 'email': ?>
                <input type="email" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control<?= $invalid ?>" autocomplete="off" spellcheck="false"<?= $aria ?>>
            <?php break; default:
                $dl = [];
                if (($f['datalist'] ?? '') === 'shortcut_groups') { // saran nama kelompok pintasan yang sudah ada
                    try {
                        $dl = array_filter(array_column(db_connect()->table('shortcuts')->select('grp')->distinct()->where('grp IS NOT NULL')->orderBy('grp')->get()->getResultArray(), 'grp'));
                    } catch (\Throwable $e) {
                        $dl = [];
                    }
                    $dl = array_values(array_unique(array_merge($dl, ['Zona Integritas', 'Aplikasi Pendukung'])));
                } elseif (is_array($f['datalist'] ?? null) && count($f['datalist']) === 2) { // saran dari isian sebelumnya: [tabel, kolom]
                    [$dlT, $dlC] = $f['datalist'];
                    try {
                        if (! db_connect()->fieldExists($dlC, $dlT)) {
                            throw new \RuntimeException('kolom belum ada'); // pembaruan database belum dijalankan
                        }
                        $dl = array_values(array_filter(array_column(db_connect()->table($dlT)->select($dlC)->distinct()->where("{$dlC} IS NOT NULL")
                            ->where("{$dlC} !=", '')->orderBy($dlC)->get(200)->getResultArray(), $dlC)));
                    } catch (\Throwable $e) {
                        $dl = [];
                    }
                } ?>
                <input type="text" id="<?= $id ?>" name="<?= $inputName ?>" value="<?= esc((string) $value, 'attr') ?>" class="form-control<?= ! empty($f['large']) ? ' form-control-lg' : '' ?><?= $invalid ?>"<?= $required ? ' required' : '' ?><?= $aria ?><?= $disabled ?><?= ! empty($f['slugSource']) ? ' data-slug-source' : '' ?><?= $dl ? ' list="' . $id . '_list" autocomplete="off"' : '' ?>>
                <?php if ($dl): ?><datalist id="<?= $id ?>_list"><?php foreach ($dl as $o): ?><option value="<?= esc($o, 'attr') ?>"><?php endforeach ?></datalist><?php endif ?>
        <?php endswitch ?>
    <?php endif ?>
    <?php if (! empty($f['help'])): ?><div id="<?= $id ?>_help" class="form-text"><?= esc($f['help']) ?></div><?php endif ?>
    <?php if ($err): ?><div id="<?= $id ?>_err" class="invalid-feedback d-block"><?= esc($err) ?></div><?php endif ?>
</div>
