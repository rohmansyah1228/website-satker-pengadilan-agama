<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Isi halaman berbasis blok:
 *   text  — teks kaya (HTMLPurifier)
 *   table — tabel bebas; kolom bertipe "tautan" tampil sebagai tombol (mis. "Lihat")
 *           — tautan Google Drive/Docs dibuka sebagai pratinjau di popup
 *   image — gambar (diunggah, dikonversi WebP) + keterangan
 *   embed — menyematkan halaman lain (Google Drive, Docs, YouTube, PDF, situs lain) dalam iframe
 *   monthly — arsip bulanan satu tahun: beberapa baris (mis. SERAPAN 01, SERAPAN 04) × 12 bulan, tiap bulan satu tautan
 */
class PageBlocks
{
    public const TYPES = [
        'text'  => ['label' => 'Teks', 'icon' => 'bi-text-paragraph'],
        'table' => ['label' => 'Tabel', 'icon' => 'bi-table'],
        'image' => ['label' => 'Gambar', 'icon' => 'bi-image'],
        'embed' => ['label' => 'Sematkan Halaman / Google Drive', 'icon' => 'bi-window-stack'],
        'monthly' => ['label' => 'Arsip Bulanan', 'icon' => 'bi-calendar3'],
        'downloads' => ['label' => 'Daftar Unduhan (Formulir/Berkas)', 'icon' => 'bi-download'],
        'links'     => ['label' => 'Kartu Tautan', 'icon' => 'bi-grid-3x2-gap'],
        'simtepa' => ['label' => 'Struktur & Pegawai dari SIMTEPA', 'icon' => 'bi-diagram-3'],
    ];

    public const MAX_DOWNLOADS = 300;
    public const MAX_DOWNLOAD_TABS = 12;
    public const MAX_LINK_GROUPS   = 10;
    public const MAX_LINKS         = 80;

    /** Tab blok Daftar Unduhan (data lama tanpa tab = satu tab tanpa nama). */
    public static function downloadTabs(array $b): array
    {
        return isset($b['tabs']) && is_array($b['tabs']) ? $b['tabs'] : [['label' => '', 'items' => (array) ($b['items'] ?? [])]];
    }

    public const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    public const MAX_MONTHLY_ROWS = 20;
    /** Nama template tabel di editor (page-builder.js TABLE_TEMPLATES) — hanya untuk label editor. */
    public const TABLE_TEMPLATES = ['keuangan', 'anggaran', 'perkara', 'bulanan', 'tahunan', 'daftar'];

    public const MAX_BLOCKS = 60;
    public const MAX_COLS   = 12;
    public const MAX_ROWS   = 1000;
    public const SIZES      = ['full' => 'Penuh', 'large' => 'Besar (75%)', 'medium' => 'Sedang (50%)', 'small' => 'Kecil (33%)'];
    public const ALIGNS     = ['center' => 'Tengah', 'start' => 'Kiri', 'end' => 'Kanan'];
    /** Cara membuka tautan pada kolom tombol tabel */
    public const OPEN_MODES = ['popup' => 'Tampilkan di halaman ini', 'tab' => 'Buka di tab baru', 'same' => 'Pindah ke halaman tujuan'];

    /** Blok sebuah halaman; halaman lama (tanpa blok) dibaca sebagai satu blok teks. */
    public function decode(array $page): array
    {
        $raw = $page['blocks'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $b = json_decode($raw, true);
            if (is_array($b)) {
                return array_values(array_filter($b, static fn ($x) => is_array($x) && isset(self::TYPES[$x['type'] ?? ''])));
            }
        }
        $html = (string) ($page['content'] ?? '');

        return ! html_has_content($html) ? [] : [['type' => 'text', 'html' => $html]];
    }

    /**
     * Validasi & bersihkan blok kiriman editor.
     *
     * @param array    $raw       hasil json_decode dari editor
     * @param string[] $oldImages gambar yang sudah dimiliki halaman (boleh dipakai ulang)
     * @param callable $upload    fn(string $key): ?string — simpan berkas unggahan blok, kembalikan path
     *
     * @return array{0: array, 1: string[]} [blok bersih, daftar galat]
     */
    public function sanitize(array $raw, array $oldImages, callable $upload): array
    {
        $out    = [];
        $errors = [];
        if (count($raw) > self::MAX_BLOCKS) {
            $errors[] = 'Maksimal ' . self::MAX_BLOCKS . ' blok per halaman.';
            $raw      = array_slice($raw, 0, self::MAX_BLOCKS);
        }
        $purifier = service('purifier');

        foreach (array_values($raw) as $i => $b) {
            $n    = 'Blok #' . ($i + 1);
            $type = is_array($b) && is_string($b['type'] ?? null) ? $b['type'] : '';

            try {
                switch ($type) {
                    case 'text':
                        $html = $purifier->clean((string) ($b['html'] ?? ''));
                        if (html_has_content($html)) { // blok yang hanya berisi iframe/gambar tetap disimpan
                            $out[] = ['type' => 'text', 'html' => $html];
                        }
                        break;

                    case 'table':
                        $cols = [];
                        foreach (array_slice((array) ($b['cols'] ?? []), 0, self::MAX_COLS) as $c) {
                            $kind   = in_array($c['kind'] ?? '', ['link', 'number'], true) ? $c['kind'] : 'text';
                            $col    = [
                                'label'  => $this->str($c['label'] ?? '', 120),
                                'kind'   => $kind,
                                'button' => $kind === 'link' ? ($this->str($c['button'] ?? '', 30) ?: 'Lihat') : '',
                            ];
                            if ($kind === 'link') {
                                $col['open']   = isset(self::OPEN_MODES[$c['open'] ?? '']) ? $c['open'] : 'popup';
                                $col['newtab'] = ! array_key_exists('newtab', $c) || ! empty($c['newtab']);
                            }
                            $cols[] = $col;
                        }
                        if (! $cols) {
                            break;
                        }
                        $rows = [];
                        foreach (array_slice((array) ($b['rows'] ?? []), 0, self::MAX_ROWS) as $ri => $r) {
                            $r   = array_values((array) $r);
                            $row = [];
                            foreach ($cols as $ci => $c) {
                                $v = $this->str($r[$ci] ?? '', $c['kind'] === 'link' ? 2000 : 1000);
                                if ($c['kind'] === 'link' && $v !== '' && self::cleanUrl($v) === null) {
                                    $errors[] = "{$n} (tabel), kolom “{$c['label']}”: tautan “" . mb_strimwidth($v, 0, 60, '…') . '” tidak valid. Gunakan alamat lengkap, mis. https://drive.google.com/…';
                                }
                                if ($c['kind'] === 'number' && $v !== '') {
                                    $num = self::formatNumber($v);
                                    if ($num === null) {
                                        $errors[] = "{$n} (tabel), kolom “{$c['label']}” baris " . ($ri + 1) . ': angka “' . mb_strimwidth($v, 0, 40, '…') . '” tidak valid. Periksa titik dan jumlah angka nol, mis. 26.762.500. Untuk NIP, NIK, atau nomor telepon pilih jenis kolom Teks.';
                                    } else {
                                        $v = $num;
                                    }
                                }
                                $row[] = $c['kind'] === 'link' ? (self::cleanUrl($v) ?? '') : $v;
                            }
                            if (implode('', $row) !== '') {
                                $rows[] = $row;
                            }
                        }
                        $out[] = [
                            'type'     => 'table',
                            'heading'  => $this->str($b['heading'] ?? '', 200),
                            'note'     => $this->str($b['note'] ?? '', 200),
                            // nama template asal (hanya untuk label di editor)
                            'template' => in_array($b['template'] ?? null, self::TABLE_TEMPLATES, true) ? $b['template'] : '',
                            'numbered' => ! empty($b['numbered']),
                            'cols'     => $cols,
                            'rows'     => $rows,
                        ];
                        break;

                    case 'image':
                        $key = preg_replace('/[^a-z0-9]/i', '', (string) ($b['key'] ?? ''));
                        $src = (string) ($b['src'] ?? '');
                        $failed = false;
                        try {
                            $new = $key !== '' ? $upload($key) : null;
                        } catch (RuntimeException $e) {
                            $errors[] = "{$n} (gambar): " . $e->getMessage();
                            $new      = null;
                            $failed   = true;
                        }
                        if ($new) {
                            $src = $new;
                        } elseif (! in_array($src, $oldImages, true)) {
                            $src = '';
                        }
                        if ($src === '') {
                            if (! $failed) {
                                $errors[] = "{$n} (gambar): pilih berkas gambar atau hapus blok ini.";
                            }
                            break;
                        }
                        $link  = $this->str($b['link'] ?? '', 2000);
                        $out[] = [
                            'type'    => 'image',
                            'src'     => $src,
                            'alt'     => $this->str($b['alt'] ?? '', 200),
                            'caption' => $this->str($b['caption'] ?? '', 300),
                            'link'    => $link !== '' ? (self::cleanUrl($link) ?? '') : '',
                            'size'    => isset(self::SIZES[$b['size'] ?? '']) ? $b['size'] : 'full',
                            'align'   => isset(self::ALIGNS[$b['align'] ?? '']) ? $b['align'] : 'center',
                        ];
                        break;

                    case 'embed':
                        $url = self::cleanUrl($this->str($b['url'] ?? '', 2000));
                        if ($url === null) {
                            $errors[] = "{$n} (sematan): alamat tidak valid. Gunakan alamat lengkap yang diawali https://";
                            break;
                        }
                        $out[] = [
                            'type'    => 'embed',
                            'url'     => $url,
                            'heading' => $this->str($b['heading'] ?? '', 200),
                            'height'  => max(200, min(2000, (int) ($b['height'] ?? 0) ?: 640)),
                        ];
                        break;

                    case 'simtepa':
                        $code = \App\Libraries\SimtepaStructure::codeFromUrl($this->str($b['url'] ?? '', 500));
                        if ($code === null) {
                            $errors[] = "{$n} (bagan SIMTEPA): tautan tidak dikenali. Salin tautan halaman struktur organisasi dari SIMTEPA, mis. https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/kode-satker";
                            break;
                        }
                        // latar bagan (opsional): none | custom (gambar unggahan sendiri)
                        $bg    = ($b['bg'] ?? '') === 'custom' ? 'custom' : 'none';
                        $bgSrc = '';
                        if ($bg === 'custom') {
                            $bkey = preg_replace('/[^a-z0-9]/i', '', (string) ($b['bg_key'] ?? ''));
                            try {
                                $bgSrc = ($bkey !== '' ? $upload($bkey) : null) ?? '';
                            } catch (RuntimeException $e) {
                                $errors[] = "{$n} (latar bagan): " . $e->getMessage();
                            }
                            if ($bgSrc === '' && in_array((string) ($b['bg_src'] ?? ''), $oldImages, true)) {
                                $bgSrc = (string) $b['bg_src'];
                            }
                            if ($bgSrc === '') {
                                $bg = 'none';
                            }
                        }
                        $allG   = array_keys(\App\Libraries\SimtepaStructure::GROUPS);
                        $groups = array_values(array_intersect($allG, array_filter((array) ($b['groups'] ?? []), 'is_string')));
                        $out[]  = [
                            'type'    => 'simtepa',
                            'url'     => \App\Libraries\SimtepaStructure::sourceUrl($code),
                            'code'    => $code,
                            'heading' => $this->str($b['heading'] ?? '', 200),
                            'view'    => ($b['view'] ?? '') === 'kartu' ? 'kartu' : 'bagan',
                            'groups'  => $groups ?: $allG,
                            'groups_v' => 2, // daftar kelompok versi 2 (ada PPNPN / Honorer)
                            // bagan: kotak kelompok di bawah Panitera / Sekretaris boleh disembunyikan
                            'show_fungsional' => ! array_key_exists('show_fungsional', $b) || ! empty($b['show_fungsional']),
                            'show_pelaksana'  => ! array_key_exists('show_pelaksana', $b) || ! empty($b['show_pelaksana']),
                            'bg'              => $bg,
                            'bg_src'          => $bgSrc,
                            // kartu: jabatan isian admin untuk kelompok Pejabat Fungsional / Pelaksana
                            'add_fungsional'  => \App\Libraries\SimtepaStructure::lines($b['add_fungsional'] ?? []),
                            'to_pelaksana'    => \App\Libraries\SimtepaStructure::lines($b['to_pelaksana'] ?? []),
                            'manual'          => $this->simtepaManual($b['manual'] ?? [], $n, $errors),
                        ];
                        break;

                    case 'monthly':
                        $year = (int) ($b['year'] ?? 0);
                        if ($year < 2000 || $year > 2100) {
                            $year = (int) date('Y');
                        }
                        $rows = [];
                        foreach (array_slice((array) ($b['rows'] ?? []), 0, self::MAX_MONTHLY_ROWS) as $r) {
                            $label = $this->str($r['label'] ?? '', 120);
                            $links = [];
                            $src   = array_values((array) ($r['links'] ?? []));
                            for ($m = 0; $m < 12; $m++) {
                                $v = $this->str($src[$m] ?? '', 2000);
                                if ($v !== '' && self::cleanUrl($v) === null) {
                                    $errors[] = "{$n} (arsip bulanan), " . ($label ?: 'baris') . ' ' . self::MONTHS[$m + 1] . ': tautan “' . mb_strimwidth($v, 0, 60, '…') . '” tidak valid. Gunakan alamat lengkap, mis. https://drive.google.com/…';
                                }
                                $links[] = $v !== '' ? (self::cleanUrl($v) ?? '') : '';
                            }
                            if ($label !== '' || implode('', $links) !== '') {
                                $rows[] = ['label' => $label, 'links' => $links];
                            }
                        }
                        if (! $rows) {
                            $errors[] = "{$n} (arsip bulanan): isi minimal satu baris (mis. SERAPAN 01) atau hapus blok ini.";
                            break;
                        }
                        $out[] = [
                            'type'    => 'monthly',
                            'year'    => $year,
                            'heading' => $this->str($b['heading'] ?? '', 200),
                            'open'    => isset(self::OPEN_MODES[$b['open'] ?? '']) ? $b['open'] : 'popup',
                            // kartu (bawaan) atau tabel: bulan ke bawah, satu kolom tombol "Lihat" per baris
                            'layout'  => ($b['layout'] ?? '') === 'table' ? 'table' : 'cards',
                            'rows'    => $rows,
                        ];
                        break;

                    case 'links':
                        // kartu tautan berkelompok (mis. daftar isi Laporan Perkara)
                        $groups = [];
                        $total  = 0;
                        foreach (array_slice(array_values(is_array($b['groups'] ?? null) ? $b['groups'] : []), 0, self::MAX_LINK_GROUPS) as $gi => $g) {
                            if (! is_array($g)) {
                                continue;
                            }
                            $label = $this->str($g['label'] ?? '', 80);
                            $items = [];
                            foreach (array_values(is_array($g['items'] ?? null) ? $g['items'] : []) as $k => $it) {
                                if (! is_array($it) || $total >= self::MAX_LINKS) {
                                    continue;
                                }
                                $title = $this->str($it['title'] ?? '', 150);
                                $url   = $this->str($it['url'] ?? '', 2000);
                                $note  = $this->str($it['note'] ?? '', 150);
                                if ($title === '' && $url === '') {
                                    continue;
                                }
                                $where = "{$n} (kartu tautan" . ($label !== '' ? ', ' . $label : '') . ', ' . ($title ?: 'kartu ' . ($k + 1)) . ')';
                                if ($title === '') {
                                    $errors[] = $where . ': isi judul kartu.';
                                    continue;
                                }
                                $clean = $url !== '' ? self::cleanUrl($url) : null;
                                if ($url === '' || $clean === null) {
                                    $errors[] = $where . ': ' . ($url === '' ? 'isi tautan.' : 'tautan “' . mb_strimwidth($url, 0, 60, '…') . '” tidak valid. Gunakan /bagian/halaman atau alamat lengkap https://…');
                                    continue;
                                }
                                $items[] = ['title' => $title, 'url' => $clean, 'note' => $note];
                                $total++;
                            }
                            if ($items) {
                                $groups[] = ['label' => $label, 'items' => $items];
                            }
                        }
                        if (! $total) {
                            $errors[] = "{$n} (kartu tautan): isi minimal satu kartu atau hapus blok ini.";
                            break;
                        }
                        $out[] = ['type' => 'links', 'heading' => $this->str($b['heading'] ?? '', 200), 'groups' => $groups];
                        break;

                    case 'downloads':
                        // beberapa tab (mis. Formulir PTSP | Contoh Format Gugatan | Tutorial e-Court); data lama tanpa tab = satu tab
                        $tabsIn = isset($b['tabs']) && is_array($b['tabs']) ? array_values($b['tabs']) : [['label' => '', 'items' => (array) ($b['items'] ?? [])]];
                        $tabsIn = array_slice($tabsIn, 0, self::MAX_DOWNLOAD_TABS);
                        $uuids  = [];
                        foreach ($tabsIn as $t) {
                            foreach ((array) ($t['items'] ?? []) as $it) {
                                if (is_array($it) && preg_match('/^[a-f0-9]{32}$/', (string) ($it['file'] ?? ''))) {
                                    $uuids[] = (string) $it['file'];
                                }
                            }
                        }
                        $known = $uuids ? array_flip(array_column(db_connect()->table('files')->select('uuid')->whereIn('uuid', array_values(array_unique($uuids)))->get()->getResultArray(), 'uuid')) : [];
                        $tabs  = [];
                        $total = 0;
                        foreach ($tabsIn as $ti => $t) {
                            $label = $this->str(is_array($t) ? ($t['label'] ?? '') : '', 80);
                            $items = [];
                            foreach (array_values((array) (is_array($t) ? ($t['items'] ?? []) : [])) as $k => $it) {
                                if (! is_array($it) || $total >= self::MAX_DOWNLOADS) {
                                    continue;
                                }
                                $name = $this->str($it['name'] ?? '', 200);
                                $note = $this->str($it['note'] ?? '', 300);
                                $file = (string) ($it['file'] ?? '');
                                $file = isset($known[$file]) ? $file : '';
                                $url  = $file === '' ? $this->str($it['url'] ?? '', 2000) : '';
                                $where = "{$n} (daftar unduhan" . ($label !== '' ? ', tab ' . $label : '') . ')';
                                if ($url !== '' && self::cleanUrl($url) === null) {
                                    $errors[] = $where . ', ' . ($name ?: 'baris ' . ($k + 1)) . ': tautan “' . mb_strimwidth($url, 0, 60, '…') . '” tidak valid. Gunakan alamat lengkap, mis. https://drive.google.com/…';
                                    $url = '';
                                }
                                if ($name === '' && $file === '' && $url === '') {
                                    continue;
                                }
                                if ($name === '') {
                                    $errors[] = $where . ', baris ' . ($k + 1) . ': isi nama berkas.';
                                    continue;
                                }
                                $items[] = ['name' => $name, 'note' => $note, 'file' => $file, 'url' => $url !== '' ? (self::cleanUrl($url) ?? '') : ''];
                                $total++;
                            }
                            if (! $items && $label === '') {
                                continue;
                            }
                            if (count($tabsIn) > 1 && $label === '') {
                                $label = 'Tab ' . ($ti + 1);
                            }
                            $tabs[] = ['label' => $label, 'items' => $items];
                        }
                        if (! $total) {
                            $errors[] = "{$n} (daftar unduhan): isi minimal satu berkas atau hapus blok ini.";
                            break;
                        }
                        $out[] = [
                            'type'    => 'downloads',
                            'heading' => $this->str($b['heading'] ?? '', 200),
                            'search'  => ! empty($b['search']),
                            'tabs'    => $tabs,
                        ];
                        break;
                }
            } catch (\Throwable $e) {
                // isian blok rusak/tidak wajar (mis. larik di tempat teks): tolak dengan pesan, jangan error 500
                log_message('warning', 'Blok halaman tidak terbaca: ' . $e->getMessage());
                $errors[] = "{$n}: isi blok tidak terbaca. Hapus blok ini lalu buat ulang.";
            }
        }

        return [$out, array_values(array_unique($errors))];
    }

    /** Teks gabungan untuk kolom `content` (pencarian, ringkasan, pemeriksaan SINOVA). */
    public function searchText(array $blocks): string
    {
        $parts = [];
        foreach ($blocks as $b) {
            if ($b['type'] === 'text') {
                $parts[] = $b['html'];
            } elseif ($b['type'] === 'table') {
                $lines = [];
                if ($b['heading'] !== '') {
                    $lines[] = '<h2>' . esc($b['heading']) . '</h2>';
                }
                foreach ($b['rows'] as $r) {
                    $cells = [];
                    foreach ($b['cols'] as $ci => $c) {
                        if ($c['kind'] !== 'link' && ($r[$ci] ?? '') !== '') {
                            $cells[] = esc($r[$ci]);
                        }
                    }
                    if ($cells) {
                        $lines[] = '<p>' . implode(' — ', $cells) . '</p>';
                    }
                }
                $parts[] = implode("\n", $lines);
            } elseif ($b['type'] === 'image' && ($b['caption'] !== '' || $b['alt'] !== '')) {
                $parts[] = '<p>' . esc($b['caption'] ?: $b['alt']) . '</p>';
            } elseif ($b['type'] === 'embed' && $b['heading'] !== '') {
                $parts[] = '<h2>' . esc($b['heading']) . '</h2>';
            } elseif ($b['type'] === 'simtepa') {
                // nama pejabat ikut terindeks pencarian (bila data bagan sudah pernah diambil)
                $d       = (new \App\Libraries\SimtepaStructure())->read((string) ($b['code'] ?? ''));
                $parts[] = '<h2>' . esc($b['heading'] ?: 'Struktur Organisasi') . '</h2>'
                    . ($d ? '<p>' . esc(implode(', ', array_filter(array_column($d['people'], 'name')))) . '</p>' : '');
            } elseif ($b['type'] === 'links') {
                $lines = [];
                foreach (self::linkGroups($b) as $g) {
                    if ($g['label'] !== '') {
                        $lines[] = '<h3>' . esc($g['label']) . '</h3>';
                    }
                    foreach ($g['items'] as $it) {
                        $lines[] = '<p>' . esc($it['title']) . ($it['note'] !== '' ? ' — ' . esc($it['note']) : '') . '</p>';
                    }
                }
                $head = is_scalar($b['heading'] ?? null) ? (string) $b['heading'] : '';
                if ($head !== '') {
                    array_unshift($lines, '<h2>' . esc($head) . '</h2>');
                }
                $parts[] = implode("\n", $lines);
            } elseif ($b['type'] === 'downloads') {
                $lines = $b['heading'] !== '' ? ['<h2>' . esc($b['heading']) . '</h2>'] : [];
                foreach (self::downloadTabs($b) as $t) {
                    if ($t['label'] !== '') {
                        $lines[] = '<h3>' . esc($t['label']) . '</h3>';
                    }
                    foreach ($t['items'] as $it) {
                        $lines[] = '<p>' . esc($it['name']) . ($it['note'] !== '' ? ' — ' . esc($it['note']) : '') . '</p>';
                    }
                }
                $parts[] = implode("\n", $lines);
            } elseif ($b['type'] === 'monthly') {
                $lines = ['<h2>' . esc(($b['heading'] ?: 'Arsip') . ' ' . $b['year']) . '</h2>'];
                foreach ($b['rows'] as $r) {
                    $done = [];
                    foreach ($r['links'] as $i => $u) {
                        if ($u !== '') {
                            $done[] = self::MONTHS[$i + 1] . ' ' . $b['year'];
                        }
                    }
                    $lines[] = '<p>' . esc($r['label']) . ($done ? ' — ' . esc(implode(', ', $done)) : '') . '</p>';
                }
                $parts[] = implode("\n", $lines);
            }
        }

        return implode("\n", $parts);
    }

    /** Gambar yang dipakai blok (untuk menghapus berkas yang tidak terpakai). */
    public function images(array $blocks): array
    {
        return array_values(array_filter(array_map(static fn ($b) => $b['type'] === 'image' ? $b['src'] : ($b['type'] === 'simtepa' ? ($b['bg_src'] ?? null) : null), $blocks)));
    }

    // ------------------------------------------------------------------ URL

    /**
     * Kelompok kartu tautan yang aman ditampilkan, dari data tersimpan apa pun bentuknya:
     * [['label' => string, 'items' => [['title','url','note'], …]], …] — kartu tanpa judul/tautan sah dibuang.
     */
    public static function linkGroups(array $b): array
    {
        $s   = static fn ($v) => is_scalar($v) ? trim((string) $v) : '';
        $out = [];
        foreach (is_array($b['groups'] ?? null) ? $b['groups'] : [] as $g) {
            if (! is_array($g)) {
                continue;
            }
            $items = [];
            foreach (is_array($g['items'] ?? null) ? $g['items'] : [] as $it) {
                if (! is_array($it)) {
                    continue;
                }
                $title = $s($it['title'] ?? '');
                $url   = self::cleanUrl($s($it['url'] ?? '')) ?? '';
                if ($title !== '' && $url !== '') {
                    $items[] = ['title' => $title, 'url' => $url, 'note' => $s($it['note'] ?? '')];
                }
            }
            if ($items) {
                $out[] = ['label' => $s($g['label'] ?? ''), 'items' => $items];
            }
        }

        return $out;
    }

    /**
     * Keterangan otomatis kartu tautan: bila tautan menuju halaman website ini yang berisi Arsip Bulanan,
     * kembalikan bulan terbaru yang sudah ada dokumennya, mis. "Terbaru: November 2026". Selain itu ''.
     */
    public static function latestMonthly(string $url): string
    {
        static $memo = [];
        $path = $url;
        if (! str_starts_with($url, '/')) {
            $base = parse_url(base_url(), PHP_URL_HOST);
            $p    = parse_url($url);
            if (! $p || strcasecmp((string) ($p['host'] ?? ''), (string) $base) !== 0) {
                return '';
            }
            $path = (string) ($p['path'] ?? '');
            // website di subfolder (mis. https://contoh.go.id/web/): buang awalan folder dari jalur
            $basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');
            if ($basePath !== '' && str_starts_with($path, $basePath . '/')) {
                $path = substr($path, strlen($basePath));
            }
        }
        $seg = array_values(array_filter(explode('/', trim(rawurldecode(strtok($path, '?#')), '/')), 'strlen'));
        if (count($seg) !== 2) {
            return '';
        }
        $key = $seg[0] . '/' . $seg[1];
        if (array_key_exists($key, $memo)) {
            return $memo[$key];
        }
        $memo[$key] = '';
        try {
            $page = db_connect()->table('pages')->select('blocks')->where(['section' => $seg[0], 'slug' => $seg[1], 'status' => 'published'])->get()->getRowArray();
            $best = null;
            foreach ($page ? (new self())->decode($page) : [] as $b) {
                if (($b['type'] ?? '') !== 'monthly') {
                    continue;
                }
                foreach ((array) ($b['rows'] ?? []) as $r) {
                    foreach ((array) ($r['links'] ?? []) as $i => $u) {
                        $v = (int) $b['year'] * 100 + $i + 1;
                        if ($u !== '' && ($best === null || $v > $best)) {
                            $best = $v;
                        }
                    }
                }
            }
            if ($best !== null) {
                $bulan      = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $memo[$key] = 'Terbaru: ' . $bulan[$best % 100 - 1] . ' ' . intdiv($best, 100);
            }
        } catch (\Throwable) {
        }

        return $memo[$key];
    }

    /** Hanya http(s) atau jalur lokal "/…". "www.contoh.go.id" dilengkapi https://. */
    /**
     * Rapikan isi kolom "Angka / Rupiah" menjadi format Indonesia (titik ribuan, koma desimal).
     * Diterima: 32676000 · 32.676.000 · 32.676.000,- · 31.044.500, · 1,500,000 (Excel Inggris) · Nihil · Rp 32.676.000,00 · -1.500 · (1.500) · 12,5
     * Ditolak (null) agar salah ketik ketahuan: 26.762.5000 · 1.23.456 · 1,234,567 · teks lain;
     * juga nomor yang bukan jumlah: 082177253337 (berawalan 0) dan NIP/NIK (deret > 15 angka).
     * "-" atau "—" sendirian dibiarkan (tanda kosong).
     */
    public static function formatNumber(string $v): ?string
    {
        $s = trim(str_replace("\u{00A0}", ' ', $v));
        if ($s === '-' || $s === '—' || $s === '–') {
            return '—';
        }
        // kata yang lazim di laporan keuangan pengadilan: dibiarkan sebagai kata (bukan salah ketik)
        if (preg_match('/^(nihil|nil|kosong|tidak ada)$/i', $s)) {
            return mb_convert_case(mb_strtolower($s), MB_CASE_TITLE);
        }
        $neg = false;
        if (preg_match('/^\((.*)\)$/u', $s, $m)) {
            $neg = true;
            $s   = trim($m[1]);
        }
        if (str_starts_with($s, '-') || str_starts_with($s, '−')) {
            $neg = true;
            $s   = ltrim(mb_substr($s, 1));
        }
        $s = preg_replace('/^rp\.?\s*/i', '', $s);
        $s = preg_replace('/\s+/', '', $s);
        $s = preg_replace('/(,-+|,—|\.-+|,)$/u', '', $s);
        // format Excel berbahasa Inggris dengan ≥ 2 pemisah ribuan (tidak ambigu): 1,500,000 · 12,345,678.50
        if (preg_match('/^\d{1,3}(?:,\d{3}){2,}(?:\.\d{1,4})?$/', $s)) {
            $s = strtr($s, [',' => '.', '.' => ',']);
        }
        if (! preg_match('/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,4}))?$/', $s, $m)) {
            return null;
        }
        // bukan jumlah uang: nomor berawalan 0 (telepon 0821…) atau deret angka panjang (NIP 18 digit, NIK)
        if (preg_match('/^0\d/', $m[1]) || (strlen($m[1]) > 15 && ! str_contains($m[1], '.'))) {
            return null;
        }
        // ambigu: "1,500" bisa 1,5 (Indonesia) atau 1500 (Excel Inggris) — biar admin yang memastikan
        if (strlen($m[2] ?? '') === 3 && ! str_contains($m[1], '.')) {
            return null;
        }
        $int = ltrim(str_replace('.', '', $m[1]), '0');
        $int = $int === '' ? '0' : $int;
        $dec = rtrim($m[2] ?? '', '0');
        $out = strrev(implode('.', str_split(strrev($int), 3))) . ($dec !== '' ? ',' . $dec : '');

        return ($neg && ($int !== '0' || $dec !== '') ? '-' : '') . $out;
    }

    public static function cleanUrl(string $u): ?string
    {
        $u = trim($u);
        if ($u === '') {
            return null;
        }
        if ($u[0] === '/' && ! str_starts_with($u, '//')) {
            return preg_match('#^/[^\s<>"\\\\]*$#', $u) ? $u : null;
        }
        if (! preg_match('#^[a-z][a-z0-9+.-]*:#i', $u)) {
            $u = 'https://' . $u;
        }
        $p = parse_url($u);
        if (! $p || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])
            || ! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$|^localhost$|^[0-9.]+$/i', $p['host']) || preg_match('/[\s<>"]/', $u)) {
            return null;
        }

        return $u;
    }

    /** Tautan "/halaman" diketik admin → lengkapi dengan alamat situs (berlaku juga bila website di subfolder). */
    public static function href(string $u): string
    {
        if ($u !== '' && $u[0] === '/' && ! str_starts_with($u, '//')) {
            $basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');

            return ($basePath !== '' && str_starts_with($u, $basePath . '/')) ? $u : site_url(ltrim($u, '/'));
        }

        return safe_href(content_expand_urls($u));
    }

    public static function isInternal(string $u): bool
    {
        if ($u !== '' && $u[0] === '/') {
            return true;
        }
        $host = parse_url($u, PHP_URL_HOST);
        $self = parse_url(base_url(), PHP_URL_HOST);

        return $host && $self && strcasecmp($host, $self) === 0;
    }

    /**
     * Alamat yang dapat ditampilkan di dalam popup/iframe untuk layanan yang dikenal
     * (Google Drive/Docs/Sheets/Slides/Form, YouTube, PDF). Null bila tidak dikenali.
     */
    public static function previewUrl(string $u): ?string
    {
        $p = parse_url($u);
        if (! $p) {
            return null;
        }
        $host = strtolower($p['host'] ?? '');
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);

        if ($host === 'drive.google.com') {
            if (preg_match('#/file/d/([\w-]+)#', $path, $m)) {
                return "https://drive.google.com/file/d/{$m[1]}/preview";
            }
            if (preg_match('#/folders/([\w-]+)#', $path, $m)) {
                return "https://drive.google.com/embeddedfolderview?id={$m[1]}#list";
            }
            if (! empty($q['id']) && preg_match('/^[\w-]+$/', $q['id'])) {
                return "https://drive.google.com/file/d/{$q['id']}/preview";
            }

            return null;
        }
        if ($host === 'docs.google.com') {
            if (preg_match('#^/forms/(?:u/\d+/)?d/(e/)?([\w-]+)#', $path, $m)) {
                return 'https://docs.google.com/forms/d/' . $m[1] . $m[2] . '/viewform?embedded=true';
            }
            if (preg_match('#^/(document|spreadsheets|presentation)/(?:u/\d+/)?d/(e/)?([\w-]+)#', $path, $m)) {
                if ($m[2] === 'e/') { // "Publikasikan ke web"
                    return "https://docs.google.com/{$m[1]}/d/e/{$m[3]}/" . ($m[1] === 'presentation' ? 'embed' : 'pubhtml?widget=true');
                }

                return "https://docs.google.com/{$m[1]}/d/{$m[3]}/preview";
            }

            return null;
        }
        if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
            $id = $host === 'youtu.be' ? ltrim($path, '/') : ($q['v'] ?? (preg_match('#^/(?:embed|shorts|live)/([\w-]+)#', $path, $m) ? $m[1] : ''));

            return preg_match('/^[\w-]{6,20}$/', (string) $id) ? "https://www.youtube-nocookie.com/embed/{$id}" : null;
        }
        if (str_ends_with(strtolower($path), '.pdf') || (self::isInternal($u) && str_contains($path, '/berkas/'))) {
            return $u;
        }

        return null;
    }

    /** ID video YouTube dari berbagai bentuk tautan (watch, youtu.be, shorts, live, embed). */
    public static function youtubeId(string $u): ?string
    {
        $p = parse_url(trim($u));
        if (! $p) {
            return null;
        }
        $host = strtolower($p['host'] ?? '');
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);
        if (! in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true)) {
            return null;
        }
        $id = $host === 'youtu.be' ? ltrim($path, '/') : ($q['v'] ?? (preg_match('#^/(?:embed|shorts|live)/([\w-]+)#', $path, $m) ? $m[1] : ''));

        return preg_match('/^[\w-]{6,20}$/', (string) $id) ? $id : null;
    }

    /** Gambar sampul video: unggahan sendiri, atau sampul otomatis YouTube. */
    public static function videoThumb(array $v): string
    {
        if (! empty($v['image'])) {
            return media_url($v['image']);
        }
        $id = self::youtubeId((string) ($v['url'] ?? ''));

        return $id ? "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" : '';
    }

    /** Alamat untuk iframe blok sematan. */
    public static function embedUrl(string $u): string
    {
        if (preg_match('#^https?://(www\.)?google\.[a-z.]+/maps/embed#i', $u)) {
            return $u;
        }

        return self::previewUrl($u) ?? $u;
    }

    /** Kartu tambahan manual (mis. jabatan kosong): kelompok, jabatan, nama (dikosongkan = jabatan kosong), pangkat. */
    private function simtepaManual($rows, string $n = '', array &$errors = []): array
    {
        $out = [];
        $std = [];
        foreach (\App\Libraries\SimtepaStructure::GROUPS as $k => $l) {
            $std[mb_strtolower($l)] = $k;
        }
        foreach (array_slice(is_array($rows) ? array_values($rows) : [], 0, 50) as $ri => $r) {
            if (! is_array($r)) {
                continue;
            }
            $jab = $this->str($r['jabatan'] ?? '', 120);
            if ($jab === '') {
                continue;
            }
            $g     = is_string($r['group'] ?? null) && isset(\App\Libraries\SimtepaStructure::GROUPS[$r['group']]) ? $r['group'] : 'pelaksana';
            $label = '';
            if (($r['group'] ?? '') === 'lain') { // kelompok buatan sendiri, mis. "Fungsional Tertentu"
                $label = $this->str($r['group_label'] ?? '', 80);
                if ($label === '') {
                    $errors[] = "{$n} (tambahan manual), baris " . ($ri + 1) . " “{$jab}”: isi nama kelompok, atau pilih salah satu kelompok yang ada.";
                    continue;
                }
                $g = 'lain';
                // nama sama dengan kelompok bawaan (mis. "Hakim") → digabung ke kelompok itu, bukan bagian ganda
                $std2 = $std[mb_strtolower($label)] ?? null;
                if ($std2 !== null) {
                    [$g, $label] = [$std2, ''];
                }
            }
            $out[] = ['group' => $g, 'group_label' => $label, 'jabatan' => $jab, 'nama' => $this->str($r['nama'] ?? '', 150), 'pangkat' => $this->str($r['pangkat'] ?? '', 80)];
        }

        return $out;
    }

    private function str($v, int $max): string
    {
        if (! is_scalar($v)) {
            return '';
        }
        $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $v) ?? '');

        return mb_substr($v, 0, $max);
    }
}
