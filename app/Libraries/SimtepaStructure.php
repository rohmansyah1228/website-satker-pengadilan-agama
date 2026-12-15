<?php

namespace App\Libraries;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;

/**
 * Bagan struktur organisasi otomatis dari SIMTEPA Mahkamah Agung.
 *
 * Sumber: https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/{kode satker}
 * - susunan jabatan & nama diambil dari halaman struktur;
 * - pangkat, TMT, riwayat pendidikan & pekerjaan dari halaman profil (profil_ketua, profil_hakim, ...);
 * - foto disalin ke public/uploads/simtepa/ (dikonversi ulang, maks. 300 px).
 * Data disimpan di writable/simtepa/struktur-{kode}.json dan diperbarui di latar belakang tiap REFRESH detik.
 * Bila SIMTEPA tidak dapat diakses, data terakhir tetap ditampilkan.
 */
class SimtepaStructure
{
    private const REFRESH = 21600; // 6 jam

    private const RETRY = 1800;    // jeda mencoba lagi setelah gagal

    /** Halaman profil SIMTEPA (urut: pegawai yang tercantum di dua halaman masuk ke yang lebih dulu).
     *  profil_fungsional & profil_ppnpn sudah ada di menu SIMTEPA; bila belum aktif (404) dilewati. */
    private const PROFILE_PAGES = ['profil_ketua', 'profil_wakil', 'profil_hakim', 'profil_kepaniteraan', 'profil_kesekretariatan', 'profil_fungsional', 'profil_pelaksana', 'profil_ppnpn'];

    private const PHOTO_DIR = 'uploads/simtepa';

    /** Kelompok pegawai untuk tampilan kartu (urut tampil). */
    public const GROUPS = [
        'ketua'           => 'Ketua',
        'wakil'           => 'Wakil Ketua',
        'hakim'           => 'Hakim',
        'kepaniteraan'    => 'Pejabat Kepaniteraan',
        'kesekretariatan' => 'Pejabat Kesekretariatan',
        'fungsional'      => 'Pejabat Fungsional',
        'pelaksana'       => 'Pelaksana / Staf',
        'ppnpn'           => 'PPNPN / Honorer',
    ];

    /** @var callable|null pengganti pengambil HTTP untuk pengujian: fn(string $url): array{0:string,1:string,2:array} */
    public static $fetcher = null;

    private string $dir;

    /** Batas waktu (microtime) seluruh pengambilan; null = tanpa batas total. */
    private ?float $deadline = null;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? WRITEPATH . 'simtepa';
    }

    /** Kode satker dari tautan struktur SIMTEPA (32 karakter heksadesimal), atau null. */
    public static function codeFromUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if (! preg_match('#^https?://simtepa\.mahkamahagung\.go\.id/share/(?:struktur_organisasi|profil_[a-z]+/(?:html|json))/([a-f0-9]{32})/?(?:[?\#].*)?$#i', $url, $m)) {
            return null;
        }

        return strtolower($m[1]);
    }

    public static function sourceUrl(string $code): string
    {
        return 'https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/' . $code;
    }

    /**
     * Data bagan untuk ditampilkan. Bila belum ada, diambil saat itu juga (tanpa foto; foto menyusul di latar
     * belakang). Bila sudah lebih dari REFRESH detik, diperbarui di latar belakang.
     *
     * @return array{data:array|null,error:string}
     */
    public function load(string $code): array
    {
        $data  = $this->read($code);
        $state = $this->state($code);
        $now   = time();
        if ($data === null) {
            if ($now - (int) ($state['failed_at'] ?? 0) < 300) {
                return ['data' => null, 'error' => (string) ($state['error'] ?? '')];
            }
            try {
                @set_time_limit(60);
                $this->deadline = microtime(true) + 20; // pengunjung pertama tidak menunggu lebih dari ±20 detik
                $data = $this->refresh($code, false);
            } catch (\Throwable $e) {
                return ['data' => null, 'error' => $e->getMessage()];
            } finally {
                $this->deadline = null;
            }
            $this->later($code); // foto
        } elseif (($now - (int) ($data['fetched_at'] ?? 0) >= self::REFRESH || empty($data['tree'])) && $now - (int) ($state['failed_at'] ?? 0) >= self::RETRY) {
            // data lama, atau bagan belum/tidak terambil (data pegawai saja): ambil ulang di latar belakang
            $this->later($code);
        } elseif ($this->missingPhotos($data) && $now - (int) ($state['photos_at'] ?? 0) >= 3600) {
            // foto yang belum tersalin dicoba lagi paling sering sejam sekali (foto yang hilang di Badilag tidak dicoba terus)
            $this->saveState($code, ['photos_at' => $now]);
            $this->later($code, false);
        }

        return ['data' => $data, 'error' => empty($data['tree']) ? (string) ($state['error'] ?? '') : ''];
    }

    /** Ambil ulang dari SIMTEPA dan simpan. $photos: sekaligus salin foto. */
    public function refresh(string $code, bool $photos = true): array
    {
        $lock = $this->dir . '/struktur-' . $code . '.lock';
        $this->ensureDir();
        $fh = @fopen($lock, 'c');
        if (! $fh || ! flock($fh, LOCK_EX | LOCK_NB)) {
            $cur = $this->read($code);
            if ($cur) {
                return $cur;
            }
            throw new RuntimeException('Bagan sedang diambil oleh proses lain, coba sesaat lagi.');
        }
        try {
            $data = $this->build($code);
            $treeErr = (string) ($data['tree_error'] ?? '');
            unset($data['tree_error']);
            if (empty($data['tree'])) {
                // halaman bagan gagal diambil tetapi data pegawai berhasil: bagan terakhir yang baik tetap dipakai
                $old = $this->read($code);
                if (! empty($old['tree'])) {
                    $data['tree']    = $old['tree'];
                    $data['legal']   = $data['legal'] ?: ($old['legal'] ?? '');
                    $data['tree_at'] = (int) ($old['tree_at'] ?? $old['fetched_at'] ?? 0);
                    foreach ($old['people'] ?? [] as $id => $p) {
                        $data['people'][$id] ??= $p; // orang di bagan lama yang tidak ada di data profil
                    }
                }
            } else {
                $data['tree_at'] = $data['fetched_at'];
            }
            if ($photos) {
                $this->copyPhotos($data);
            }
            $this->write($this->path($code), (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if ($treeErr !== '') {
                // dicoba lagi setelah RETRY; data pegawai tetap diperbarui
                $this->saveState($code, ['failed_at' => time(), 'error' => mb_substr('Bagan: ' . $treeErr, 0, 300)]);
                log_message('warning', 'Bagan SIMTEPA (halaman struktur) gagal diambil (' . $code . '): ' . $treeErr);
            } else {
                $this->saveState($code, ['failed_at' => 0, 'error' => '']);
            }
            cache()->delete('simtepa_struktur_' . $code);

            return $data;
        } catch (\Throwable $e) {
            $this->saveState($code, ['failed_at' => time(), 'error' => mb_substr($e->getMessage(), 0, 300)]);
            log_message('warning', 'Bagan SIMTEPA gagal diambil (' . $code . '): ' . $e->getMessage());

            throw $e;
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /** Susun data dari halaman struktur + halaman profil. */
    public function build(string $code): array
    {
        // bagan (halaman struktur); bila gagal, kartu pegawai tetap bisa disusun dari data profil
        $parsed   = ['legal' => '', 'tree' => null, 'people' => []];
        $treeErr  = '';
        try {
            [$html] = $this->fetch(self::sourceUrl($code), 3145728, 30); // halaman bagan lebih berat: beri waktu lebih lama
            $parsed = $this->parseStructure($html);
            if (! $parsed['tree']) {
                $treeErr = 'susunan halaman struktur SIMTEPA tidak dikenali';
            }
        } catch (\Throwable $e) {
            $treeErr = $e->getMessage();
        }

        $profiles = [];
        $ord      = 0;
        foreach (self::PROFILE_PAGES as $p) {
            try {
                // data JSON SIMTEPA lebih dulu (lebih rapi), halaman HTML sebagai cadangan
                $list = [];
                try {
                    [$js] = $this->fetch('https://simtepa.mahkamahagung.go.id/share/' . $p . '/json/' . $code);
                    $list = $this->parseProfilesJson($js);
                } catch (\Throwable) {
                }
                if (! $list) {
                    [$ph] = $this->fetch('https://simtepa.mahkamahagung.go.id/share/' . $p . '/html/' . $code);
                    $list = $this->parseProfiles($ph);
                }
                foreach ($list as $pid => $pr) {
                    $profiles[$pid] ??= $pr + ['src' => substr($p, 7), 'ord' => ++$ord];
                }
            } catch (\Throwable $e) {
                log_message('info', 'Profil SIMTEPA ' . $p . ' tidak terambil: ' . $e->getMessage());
            }
        }

        // lengkapi data orang dari halaman profil (cocokkan nomor foto/pegawai, lalu nama)
        $byName = [];
        foreach ($profiles as $pid => $pr) {
            $byName[self::normName($pr['name'])] = $pid;
        }
        $people = [];
        $used   = [];
        foreach ($parsed['people'] as $id => $p) {
            $pid = isset($profiles[$id]) ? $id : (isset($profiles[$p['photo_id']]) ? $p['photo_id'] : ($byName[self::normName($p['name'])] ?? null));
            if ($pid !== null) {
                $pr         = $profiles[$pid];
                $used[$pid] = true;
                $p          = array_merge($p, array_filter($pr, static fn ($v) => $v !== '' && $v !== [] && $v !== null));
                $p['name']  = $parsed['people'][$id]['name'] ?: $pr['name'];
                if ($p['photo_url'] === '' && ! empty($pr['photo_url'])) {
                    $p['photo_url'] = $pr['photo_url'];
                }
            }
            $p['group'] = self::groupOf($p);
            $people[$id] = $p;
        }
        // pegawai yang hanya ada di halaman profil (belum masuk bagan)
        foreach ($profiles as $pid => $pr) {
            if (! isset($used[$pid]) && ! isset($people[$pid])) {
                $p           = ['id' => (string) $pid, 'photo_id' => ctype_digit((string) $pid) ? (string) $pid : '', 'photo' => '', 'role' => ''] + $pr;
                $p['group']  = self::groupOf($p);
                $people[$pid] = $p;
            }
        }

        if (! $people) {
            throw new RuntimeException('Data SIMTEPA tidak dapat diambil' . ($treeErr !== '' ? ': ' . $treeErr : ' (kode satker salah?).'));
        }

        return [
            'code'       => $code,
            'fetched_at' => time(),
            'legal'      => $parsed['legal'],
            'tree'       => $parsed['tree'],
            'people'     => $people,
            'tree_error' => $treeErr,
        ];
    }

    /**
     * Uraikan halaman struktur_organisasi SIMTEPA.
     *
     * @return array{legal:string,tree:array|null,people:array<string,array>}
     */
    public function parseStructure(string $html): array
    {
        $xp     = $this->dom($html);
        $people = [];
        $legal  = '';
        foreach ($xp->query('//*[contains(concat(" ", normalize-space(@class), " "), " legend-sub ")]') as $n) {
            $legal = self::clean($n->textContent);
            break;
        }

        $roots = $xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " tree ")]/ul/li');
        $tree  = [];
        foreach ($roots as $li) {
            if ($node = $this->node($li, $xp, $people)) {
                $tree[] = $node;
            }
        }

        return ['legal' => $legal, 'tree' => $tree ?: null, 'people' => $people];
    }

    /**
     * Data profil dari /share/profil_xxx/json/{kode}. Tanggal & tempat lahir sengaja tidak diambil (data pribadi).
     *
     * @return array<string,array>
     */
    public function parseProfilesJson(string $json): array
    {
        $rows = json_decode(trim($json), true);
        if (! is_array($rows) || ($rows && ! array_is_list($rows))) {
            return [];
        }
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $out   = [];
        foreach ($rows as $r) {
            if (! is_array($r) || trim((string) ($r['nama_gelar'] ?? '')) === '') {
                continue;
            }
            $str   = static fn ($k, $max = 200) => mb_substr(self::clean((string) ($r[$k] ?? '')), 0, $max);
            $foto  = (string) ($r['FotoFormal'] ?? '') ?: (string) ($r['FotoPegawai'] ?? '');
            $foto  = preg_match('/^\d+\.(jpe?g|png|gif|webp)$/i', $foto) ? $foto : '';
            $id    = preg_match('/^(\d+)\./', $foto, $m) ? $m[1] : (preg_match('/^(\d+)\./', (string) ($r['FotoPegawai'] ?? ''), $m) ? $m[1] : 'n:' . self::normName($str('nama_gelar')));
            $tmt   = $str('tmt_jabatan_terakhir', 20);
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $tmt, $d) && (int) $d[2] >= 1 && (int) $d[2] <= 12) {
                $tmt = sprintf('%02d %s %s', (int) $d[3], $bulan[(int) $d[2]], $d[1]);
            }
            $gol     = $str('golongan', 20);
            $pangkat = trim($str('pangkat_ruang', 80) . ($gol !== '' ? ' (' . $gol . ')' : ''));
            $history = [];
            foreach (['riwayat_pendidikan' => 'Riwayat Pendidikan', 'riwayat_pekerjaan' => 'Riwayat Pekerjaan'] as $k => $title) {
                $html = (string) ($r[$k] ?? '');
                if ($html === '') {
                    continue;
                }
                preg_match_all('#<li[^>]*>(.*?)</li>#is', $html, $mm);
                $plain = static fn ($x) => mb_substr(self::clean(strip_tags((string) preg_replace('#<(script|style)\b.*?</\1>#is', '', $x))), 0, 300);
                $items = array_values(array_filter(array_map($plain, $mm[1] ?: [$html])));
                if ($items) {
                    $history[$title] = array_slice($items, 0, 40);
                }
            }
            $out[$id] = [
                'photo_url' => $foto !== '' ? 'https://img.badilag.net/cache/foto_formal/300/' . $foto : '',
                'name'      => $str('nama_gelar'),
                'jabatan'   => $str('jabatan'),
                'pangkat'   => $pangkat,
                'tmt'       => $tmt,
                'agama_jk'  => trim($str('agama', 40) . (($jk = $str('jenis_kelamin', 20)) !== '' ? ' | ' . $jk : ''), ' |'),
                'history'   => $history,
            ];
        }

        return $out;
    }

    /** @return array<string,array> profil per nomor pegawai (dari nama berkas foto) */
    public function parseProfiles(string $html): array
    {
        $xp  = $this->dom($html);
        $out = [];
        foreach ($xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " card ")][.//h3]') as $card) {
            /** @var DOMElement $card */
            $img  = $xp->query('.//img[contains(@src, "foto_formal")]', $card)->item(0);
            $h3   = $xp->query('.//h3', $card)->item(0);
            $name = $h3 ? self::clean($h3->textContent) : '';
            if ($name === '') {
                continue;
            }
            $id = $img instanceof DOMElement && preg_match('#/(\d+)\.[a-z]+(?:\?|$)#i', $img->getAttribute('src'), $m) ? $m[1] : 'n:' . self::normName($name);

            $jab = '';
            if ($h6 = $xp->query('.//h3/following-sibling::h6[1]', $card)->item(0)) {
                $jab = self::clean($h6->textContent);
                $jab = preg_replace('/,\s*(Pengadilan|Mahkamah)\b.*$/iu', '', $jab) ?? $jab; // buang nama satker
            }
            $pangkat = ($b = $xp->query('.//*[contains(concat(" ", normalize-space(@class), " "), " badge ")]', $card)->item(0)) ? self::clean($b->textContent) : '';

            $facts = [];
            foreach ($xp->query('.//p[contains(@class, "text-uppercase")]', $card) as $lab) {
                $val = $xp->query('following-sibling::p[1]', $lab)->item(0);
                if ($val) {
                    $facts[self::clean($lab->textContent)] = self::clean($val->textContent);
                }
            }
            $history = [];
            foreach ($xp->query('.//h6', $card) as $h) {
                $title = self::clean($h->textContent);
                if (! preg_match('/^riwayat/i', $title)) {
                    continue;
                }
                $items = [];
                foreach ($xp->query('following-sibling::div[1]//li', $h) as $li) {
                    $t = self::clean($li->textContent);
                    if ($t !== '') {
                        $items[] = mb_substr($t, 0, 300);
                    }
                }
                if ($items) {
                    $history[mb_substr($title, 0, 80)] = array_slice($items, 0, 40);
                }
            }

            $tmt = '';
            $agama = '';
            foreach ($facts as $k => $v) {
                if (stripos($k, 'TMT') !== false) {
                    $tmt = $v;
                } elseif (stripos($k, 'Agama') !== false) {
                    $agama = $v;
                }
            }
            $out[$id] = [
                'photo_url' => $img instanceof DOMElement && self::photoAllowed(trim($img->getAttribute('src'))) ? trim($img->getAttribute('src')) : '',
                'name'     => mb_substr($name, 0, 200),
                'jabatan'  => mb_substr($jab, 0, 200),
                'pangkat'  => mb_substr($pangkat, 0, 100),
                'tmt'      => mb_substr($tmt, 0, 60),
                'agama_jk' => mb_substr($agama, 0, 80),
                'history'  => $history,
            ];
        }

        return $out;
    }

    /** Salin foto yang belum ada (atau berubah sumbernya) ke public/uploads/simtepa/. */
    public function copyPhotos(array &$data, int $limit = 200): void
    {
        $dir = FCPATH . self::PHOTO_DIR;
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
            @file_put_contents($dir . '/index.html', '');
        }
        $n = 0;
        foreach ($data['people'] as $id => &$p) {
            if (empty($p['photo_url']) || $n >= $limit) {
                continue;
            }
            $file = self::PHOTO_DIR . '/' . preg_replace('/[^0-9a-z_-]/i', '', (string) ($p['photo_id'] ?: $id)) . '-' . substr(md5($p['photo_url']), 0, 8) . '.jpg';
            if (is_file(FCPATH . $file)) {
                $p['photo'] = $file;
                continue;
            }
            $n++;
            try {
                [$bin] = $this->fetch($p['photo_url'], 2 * 1048576);
                if ($this->saveJpeg($bin, FCPATH . $file)) {
                    // foto lama orang yang sama dibuang
                    foreach (glob(FCPATH . self::PHOTO_DIR . '/' . preg_replace('/[^0-9a-z_-]/i', '', (string) ($p['photo_id'] ?: $id)) . '-*.jpg') ?: [] as $old) {
                        if ($old !== FCPATH . $file) {
                            @unlink($old);
                        }
                    }
                    $p['photo'] = $file;
                }
            } catch (\Throwable) {
                // tetap memakai alamat foto asli
            }
        }
        unset($p);
    }

    // ------------------------------------------------------------------

    private function node(DOMElement $li, DOMXPath $xp, array &$people): ?array
    {
        $style = strtolower($li->getAttribute('style'));
        $cls   = ' ' . strtolower($li->getAttribute('class')) . ' ';
        if (str_contains(str_replace(' ', '', $style), 'visibility:hidden') || preg_match('/ (hidden-[\w-]+|spacer-line|dashed-spacer|[\w-]*spacer[\w-]*) /', $cls)) {
            return null;
        }
        $a = null;
        foreach ($li->childNodes as $c) {
            if ($c instanceof DOMElement && strtolower($c->nodeName) === 'a') {
                $a = $c;
                break;
            }
        }
        $label   = '';
        $persons = [];
        $groups  = [];
        if ($a) {
            foreach ($a->childNodes as $c) {
                if ($c instanceof DOMElement && strtolower($c->nodeName) === 'span') {
                    $label = self::clean($c->textContent);
                    break;
                }
            }
            $gl = $xp->query('.//*[contains(concat(" ", normalize-space(@class), " "), " group-label ")]', $a);
            if ($gl->length) {
                foreach ($gl as $g) {
                    /** @var DOMElement $g */
                    $glabel = '';
                    foreach ($g->childNodes as $c) {
                        if (! ($c instanceof DOMElement && str_contains((string) $c->getAttribute('class'), 'count'))) {
                            $glabel .= $c->textContent;
                        }
                    }
                    $box = $g->nextSibling;
                    while ($box && ! $box instanceof DOMElement) {
                        $box = $box->nextSibling;
                    }
                    $ids = $box ? $this->persons($box, $xp, $people, preg_match('/^\s*\d+\s*-\s*\d+\s*$/', self::clean($glabel)) ? $label : (self::clean($glabel) ?: $label)) : [];
                    if ($ids) {
                        $groups[] = ['label' => mb_substr(self::clean($glabel), 0, 120), 'persons' => $ids];
                    }
                }
                $groups = self::mergeRanges($groups);
            } else {
                $persons = $this->persons($a, $xp, $people, $label);
            }
        }

        $children = [];
        foreach ($xp->query('.//li', $li) as $sub) {
            /** @var DOMElement $sub */
            // hanya li yang induk li-nya adalah $li (anak langsung, boleh terbungkus div/ul)
            $p = $sub->parentNode;
            while ($p && ! ($p instanceof DOMElement && strtolower($p->nodeName) === 'li')) {
                $p = $p->parentNode;
            }
            if ($p === $li && ($n = $this->node($sub, $xp, $people))) {
                $children[] = $n;
            }
        }
        if ($label === '' && ! $persons && ! $groups && ! $children) {
            return null;
        }

        return ['label' => mb_substr($label, 0, 160), 'persons' => $persons, 'groups' => $groups, 'children' => $children];
    }

    /** @return list<string> nomor pegawai, sekaligus mengisi $people */
    private function persons(DOMElement $scope, DOMXPath $xp, array &$people, string $role = ''): array
    {
        $ids = [];
        foreach ($xp->query('.//font[contains(concat(" ", normalize-space(@class), " "), " detail ")] | .//*[@data-id_pegawai]', $scope) as $f) {
            /** @var DOMElement $f */
            $id = preg_replace('/\D/', '', $f->getAttribute('data-id_pegawai'));
            $img = $xp->query('.//img', $f)->item(0);
            $photo = $img instanceof DOMElement ? trim($img->getAttribute('src')) : '';
            $photoId = $photo !== '' && preg_match('#/(\d+)\.[a-z]+(?:\?|$)#i', $photo, $m) ? $m[1] : '';
            $id = $id !== '' ? $id : $photoId;
            if ($id === '') {
                continue;
            }
            $text = self::clean($f->textContent);
            if (! isset($people[$id])) {
                $people[$id] = ['id' => $id, 'name' => '', 'photo_id' => $photoId, 'photo_url' => '', 'photo' => '', 'jabatan' => '', 'pangkat' => '', 'tmt' => '', 'agama_jk' => '', 'history' => [], 'role' => mb_substr($role, 0, 160), 'src' => '', 'ord' => 0];
            }
            if ($text !== '' && $people[$id]['name'] === '') {
                $people[$id]['name'] = mb_substr($text, 0, 200);
            }
            if ($photo !== '' && $people[$id]['photo_url'] === '' && self::photoAllowed($photo)) {
                $people[$id]['photo_url'] = $photo;
                $people[$id]['photo_id']  = $photoId;
            }
            if (! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** Kelompok tampilan kartu: dari halaman profil asalnya, atau dari jabatan di bagan. */
    /** Jabatan fungsional tertentu (bukan pelaksana) yang mungkin tercantum di halaman profil pelaksana SIMTEPA. */
    private const JF_RE = '/^(panitera pengganti|juru ?sita( pengganti)?|pranata komputer|arsiparis|pustakawan|(analis|pranata) (pengelolaan )?keuangan apbn|pengelola pengadaan barang|analis sumber daya manusia aparatur|(analis|pranata) sdm aparatur|pranata sumber daya manusia aparatur|perencana\b|statistisi|auditor|pranata hubungan masyarakat|penata kelola sistem dan teknologi informasi|analis kebijakan|penerjemah|mediator)/u';

    /**
     * @param list<string> $addJF  jabatan tambahan (isian admin) yang dimasukkan ke Pejabat Fungsional
     * @param list<string> $toStaf jabatan (isian admin) yang dimasukkan ke Pelaksana / Staf
     */
    public static function groupOf(array $p, array $addJF = [], array $toStaf = []): string
    {
        $jab = mb_strtolower(trim(($p['jabatan'] ?? '') !== '' ? $p['jabatan'] : ($p['role'] ?? '')));
        $g   = self::baseGroup($p, $jab);
        if ($g === 'fungsional' || $g === 'pelaksana') {
            $hit = static function (array $list) use ($jab): bool {
                foreach ($list as $x) {
                    $x = mb_strtolower(trim((string) $x));
                    if ($x !== '' && str_starts_with($jab, $x)) {
                        return true;
                    }
                }

                return false;
            };
            if ($hit($toStaf)) {
                return 'pelaksana';
            }
            if ($hit($addJF)) {
                return 'fungsional';
            }
        }

        return $g;
    }

    /** Daftar jabatan dari isian admin (satu per baris), dibersihkan. */
    public static function lines($v): array
    {
        $list = is_array($v) ? $v : preg_split('/\r\n|\r|\n|,|;/', (string) $v);
        $out  = [];
        foreach ($list ?: [] as $x) {
            if (! is_string($x)) {
                continue; // isian tidak wajar (angka/objek/larik) diabaikan
            }
            $x = mb_substr(self::clean($x), 0, 100);
            if ($x !== '' && ! in_array(mb_strtolower($x), array_map('mb_strtolower', $out), true)) {
                $out[] = $x;
            }
        }

        return array_slice($out, 0, 50);
    }

    private static function baseGroup(array $p, string $jab): string
    {
        $src = (string) ($p['src'] ?? '');
        if (in_array($src, ['ketua', 'wakil', 'hakim', 'fungsional', 'ppnpn'], true)) {
            return $src; // langsung dari halaman profil SIMTEPA-nya
        }
        if ($src === '' || $src === 'kepaniteraan' || $src === 'kesekretariatan') {
            if (preg_match('/^ketua\b/', $jab) && $src === '') {
                return 'ketua';
            }
            if (preg_match('/^wakil ketua\b/', $jab) && $src === '') {
                return 'wakil';
            }
            if (preg_match('/^hakim\b/', $jab) && $src === '') {
                return 'hakim';
            }
            if (preg_match('/^panitera(\s+muda\b.*)?$/u', $jab)) {
                return 'kepaniteraan';
            }
            if (preg_match('/^(sekretaris|kepala (sub ?bagian|subbagian|bagian))\b/u', $jab)) {
                return 'kesekretariatan';
            }
            if (preg_match('/panitera pengganti|juru ?sita/u', $jab) || $src === 'kepaniteraan') {
                return 'fungsional';
            }
            if ($src === 'kesekretariatan') {
                return 'kesekretariatan';
            }
        }

        return preg_match(self::JF_RE, $jab) ? 'fungsional' : 'pelaksana';
    }

    /** Kelompok bernomor ("1 - 10", "11 - 19") hanyalah halaman daftar: digabung. */
    private static function mergeRanges(array $groups): array
    {
        $out = [];
        foreach ($groups as $g) {
            if (preg_match('/^\d+\s*-\s*\d+$/', $g['label'])) {
                $last = array_key_last($out);
                if ($last !== null && $out[$last]['label'] === '') {
                    $out[$last]['persons'] = array_values(array_unique(array_merge($out[$last]['persons'], $g['persons'])));
                    continue;
                }
                $g['label'] = '';
            }
            $out[] = $g;
        }

        return $out;
    }

    private static function photoAllowed(string $url): bool
    {
        $p = parse_url($url);

        return $p && strtolower($p['scheme'] ?? '') === 'https'
            && (bool) preg_match('/(^|\.)(badilag\.net|mahkamahagung\.go\.id)$/i', $p['host'] ?? '');
    }

    private function saveJpeg(string $bin, string $file): bool
    {
        if (! function_exists('imagecreatefromstring') || strlen($bin) < 100) {
            return false;
        }
        $info = @getimagesizefromstring($bin);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 25_000_000) {
            return false;
        }
        $src = @imagecreatefromstring($bin);
        if (! $src) {
            return false;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $s = min(1, 300 / max($w, $h));
        $nw = max(1, (int) round($w * $s));
        $nh = max(1, (int) round($h * $s));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $tmp = $file . '.' . bin2hex(random_bytes(3)) . '.tmp';
        $ok  = imagejpeg($dst, $tmp, 85) && @rename($tmp, $file);
        imagedestroy($src);
        imagedestroy($dst);
        @unlink($tmp);

        return $ok;
    }

    private function missingPhotos(array $data): bool
    {
        foreach ($data['people'] ?? [] as $p) {
            if (! empty($p['photo_url']) && (empty($p['photo']) || ! is_file(FCPATH . $p['photo']))) {
                return true;
            }
        }

        return false;
    }

    /** Perbarui setelah halaman terkirim ke pengunjung (PHP-FPM). */
    private function later(string $code, bool $full = true): void
    {
        static $queued = [];
        if (isset($queued[$code]) || ENVIRONMENT === 'testing') {
            return;
        }
        $queued[$code] = true;
        $self = $this;
        SimtepaMirror::afterResponse(static function () use ($self, $code, $full) {
            try {
                $self->setDeadline(120);
                if ($full) {
                    $self->refresh($code, true);
                } else {
                    $data = $self->read($code);
                    if ($data) {
                        $self->copyPhotos($data);
                        $self->write($self->path($code), (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    }
                }
            } catch (\Throwable) {
                // dicatat di refresh()
            }
        });
    }

    public function setDeadline(?int $seconds): void
    {
        $this->deadline = $seconds === null ? null : microtime(true) + $seconds;
    }

    /** @return array{0:string,1:string,2:array} */
    private function fetch(string $url, int $max = 3145728, int $limit = 15): array
    {
        $timeout = $limit;
        if ($this->deadline !== null) {
            $left = $this->deadline - microtime(true);
            if ($left < 2) {
                throw new RuntimeException('SIMTEPA terlalu lama merespons (batas waktu habis).');
            }
            $timeout = (int) min($limit, floor($left));
        }
        if (self::$fetcher) {
            return (self::$fetcher)($url);
        }

        return (new SimtepaMirror())->get($url, $timeout, $max);
    }

    private function dom(string $html): DOMXPath
    {
        $doc  = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        if (! preg_match('/<meta[^>]+charset/i', $html)) {
            $html = '<meta charset="utf-8">' . $html;
        }
        $doc->loadHTML($html, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return new DOMXPath($doc);
    }

    public static function clean(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    public static function normName(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(self::clean($s))) ?? '';
    }

    public function read(string $code): ?array
    {
        $f = $this->path($code);
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;

        return is_array($d) && (! empty($d['tree']) || ! empty($d['people'])) ? $d : null;
    }

    private function state(string $code): array
    {
        $f = $this->dir . '/struktur-' . $code . '.state';
        $s = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;

        return is_array($s) ? $s : [];
    }

    private function saveState(string $code, array $s): void
    {
        try {
            $this->write($this->dir . '/struktur-' . $code . '.state', (string) json_encode($s + $this->state($code)));
        } catch (\Throwable) {
        }
    }

    public function path(string $code): string
    {
        return $this->dir . '/struktur-' . $code . '.json';
    }

    private function ensureDir(): void
    {
        if (! is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
            @file_put_contents($this->dir . '/index.html', '');
        }
    }

    public function write(string $file, string $data): void
    {
        $this->ensureDir();
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $data, LOCK_EX) === false || ! @rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Tidak dapat menulis ke folder ' . $this->dir);
        }
    }
}
