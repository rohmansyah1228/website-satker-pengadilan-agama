<?php

namespace App\Libraries;

/**
 * Menu otomatis untuk fitur yang bisa dinyalakan/dimatikan di Pengaturan → Tampilan,
 * diletakkan di bawah menu "Berita & Publikasi":
 *  - Arsip Berita      (/berita?tampilan=daftar)                      ← "Arsip Berita" = Ya
 *  - Arsip Pengumuman  (/berita/kategori/pengumuman?tampilan=daftar)  ← "Arsip Berita" = Ya
 *  - Artikel       (/berita/kategori/artikel)                  ← "Kanal Artikel & Makalah" = Ya
 *  - Arsip Artikel (/berita/kategori/artikel?tampilan=daftar)  ← keduanya Ya
 *
 * initial(): hanya MEMBUAT menu yang belum ada untuk fitur yang sedang aktif (saat update & instalasi baru).
 * changed(): dipanggil saat pilihan di Pengaturan diubah → menu dibuat/ditampilkan, atau disembunyikan.
 * Menu yang sudah ada (mis. menu "Artikel" dari website lama) tidak dibuat dobel; menu buatan admin tidak dihapus.
 */
class FeatureMenus
{
    /** @return array<string, array{0:string,1:string,2:bool}> kunci => [label, url, harus aktif] */
    public static function wanted(?bool $archive = null, ?bool $articles = null): array
    {
        $archive  ??= setting('news_archive', '1') === '1';
        $articles ??= articles_enabled();

        return [
            'artikel'       => ['Artikel', '/berita/kategori/artikel', $articles],
            'arsip_berita'  => ['Arsip Berita', '/berita?tampilan=daftar', $archive],
            'arsip_pengumuman' => ['Arsip Pengumuman', '/berita/kategori/pengumuman?tampilan=daftar', $archive],
            'arsip_artikel' => ['Arsip Artikel', '/berita/kategori/artikel?tampilan=daftar', $archive && $articles],
        ];
    }

    /** Buat menu yang belum ada untuk fitur aktif (tidak mengubah menu yang sudah ada). */
    public static function initial(): void
    {
        foreach (self::wanted() as [$label, $url, $on]) {
            if ($on) {
                self::ensure($label, $url, false);
            }
        }
        self::flush();
    }

    /**
     * Instalasi baru: menu bawaan Berita & Publikasi yang di website lama dibuat oleh pembaruan database
     * (pembaruan itu berjalan sebelum menu awal dibuat, sehingga pada instalasi baru terlewat).
     */
    public static function installDefaults(): void
    {
        self::ensure('Galeri Video', '/galeri-video', false);
        self::ensure('Pengumuman Badilag & MA', '/pengumuman-badilag-ma', false);
        self::initial();
    }

    /**
     * Status tiap menu fitur untuk Pengaturan → Tampilan.
     *
     * @return list<array{label:string,url:string,on:bool,state:string,own:list<array>}>
     *         state: otomatis (dikelola website) | sendiri (dibuat satker) | belum
     */
    public static function status(): array
    {
        $menus = db_connect()->table('menus')->select('id, parent_id, label, type, url, page_id, is_active')->get()->getResultArray();
        $label = array_column($menus, 'label', 'id');
        $out   = [];
        foreach (self::wanted() as [$lbl, $url, $on]) {
            $auto = $own = [];
            foreach ($menus as $m) {
                if ($m['type'] === 'route' && $m['url'] === $url) {
                    $auto[] = $m;
                } elseif (self::adoptable($m, $lbl, $url) || self::normLabel((string) $m['label']) === self::normLabel($lbl)
                    || (in_array($m['type'], ['route', 'url'], true) && self::sameTarget((string) $m['url'], $url))) {
                    $m['induk'] = $m['parent_id'] ? ($label[$m['parent_id']] ?? '') : '';
                    $m['bisa']  = self::adoptable($m, $lbl, $url);
                    $own[]      = $m;
                }
            }
            $out[] = ['label' => $lbl, 'url' => $url, 'on' => $on, 'state' => $auto ? 'otomatis' : ($own ? 'sendiri' : 'belum'), 'own' => $own];
        }

        return $out;
    }

    /**
     * "Jadikan otomatis": menu arsip/artikel buatan satker diarahkan ke halaman standar (letak & label tetap),
     * sehingga ikut tampil/tersembunyi mengikuti Pengaturan. Menu yang belum ada dibuat.
     * Menu khusus (mis. arsip per tahun) tidak diubah.
     *
     * @return array{diubah:int,dibuat:int,grup:list<string>,gagal:list<string>}
     */
    public static function adopt(): array
    {
        $db  = db_connect();
        $res = ['diubah' => 0, 'dibuat' => 0, 'grup' => [], 'gagal' => []];
        foreach (self::status() as $s) {
            if (! $s['on'] || $s['state'] === 'otomatis') {
                continue;
            }
            $ids = array_column(array_filter($s['own'], static fn ($m) => $m['bisa']), 'id');
            if ($ids) {
                $db->table('menus')->whereIn('id', $ids)->update(['type' => 'route', 'url' => $s['url'], 'page_id' => null, 'is_active' => 1]);
                $res['diubah'] += count($ids);
            } elseif (array_filter($s['own'], static fn ($m) => $m['type'] === 'none')) {
                $res['grup'][] = $s['label']; // grup menu buatan satker berlabel sama: jangan dibuat dobel
            } else {
                $before = $db->table('menus')->countAllResults();
                self::ensure($s['label'], $s['url'], true, true);
                if ($db->table('menus')->countAllResults() > $before) {
                    $res['dibuat']++;
                } else {
                    $res['gagal'][] = $s['label'];
                }
            }
        }
        self::flush();

        return $res;
    }

    /** Menu buatan satker yang aman diarahkan ke halaman standar: label sama, atau menuju halaman yang sama tanpa parameter tambahan (mis. tahun). */
    private static function adoptable(array $m, string $label, string $url): bool
    {
        if (self::normLabel((string) $m['label']) === self::normLabel($label)) {
            return $m['type'] !== 'none'; // judul grup tanpa tautan tidak diubah
        }
        if (! in_array($m['type'], ['route', 'url'], true) || ! self::sameTarget((string) $m['url'], $url)) {
            return false;
        }
        parse_str((string) parse_url((string) $m['url'], PHP_URL_QUERY), $h);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $w);

        return array_diff_key($h, $w) === []; // ada parameter lain (mis. &tahun=2025) → tautan khusus, biarkan
    }

    /** Pilihan Pengaturan berubah: sesuaikan menu fitur yang terpengaruh. */
    public static function changed(bool $archive, bool $articles, bool $archiveChanged, bool $articlesChanged): void
    {
        $affected = [
            'artikel'       => $articlesChanged,
            'arsip_berita'  => $archiveChanged,
            'arsip_pengumuman' => $archiveChanged,
            'arsip_artikel' => $archiveChanged || $articlesChanged,
        ];
        foreach (self::wanted($archive, $articles) as $k => [$label, $url, $on]) {
            if (! $affected[$k]) {
                continue;
            }
            if ($on) {
                self::ensure($label, $url, true);
            } else {
                db_connect()->table('menus')->where('type', 'route')->where('url', $url)->update(['is_active' => 0]);
            }
        }
        self::flush();
    }

    /** Pastikan menu ada (dan, bila $activate, tampil). Tidak membuat dobel bila label/alamat yang sama sudah ada. */
    private static function ensure(string $label, string $url, bool $activate, bool $force = false): void
    {
        $db       = db_connect();
        $existing = $db->table('menus')->where('type', 'route')->where('url', $url)->get()->getResultArray();
        if ($existing) {
            if ($activate) {
                $db->table('menus')->whereIn('id', array_column($existing, 'id'))->update(['is_active' => 1]);
            }

            return;
        }
        $parent = self::parent();
        if (! $parent) {
            return; // menu Berita & Publikasi tidak ada (diubah admin): biarkan admin menambah sendiri
        }
        // sudah dibuat satker sendiri (di induk mana pun): label sama, atau menuju halaman yang sama → jangan dibuat dobel
        foreach ($force ? [] : $db->table('menus')->select('label, type, url')->get()->getResultArray() as $m) {
            if (self::normLabel((string) $m['label']) === self::normLabel($label)
                || (in_array($m['type'], ['route', 'url'], true) && self::sameTarget((string) $m['url'], $url))) {
                return;
            }
        }
        // induk dropdown butuh tautan ke dirinya sendiri sebagai sub-menu pertama
        if (! $db->table('menus')->where('parent_id', $parent['id'])->countAllResults()) {
            $db->table('menus')->insert(['parent_id' => $parent['id'], 'label' => $parent['label'], 'type' => 'route', 'url' => '/berita',
                'sort' => 1, 'is_active' => 1, 'is_required' => 0, 'new_tab' => 0]);
        }
        $sort = (int) ($db->table('menus')->selectMax('sort', 'm')->where('parent_id', $parent['id'])->get()->getRow()->m ?? 0);
        $db->table('menus')->insert(['parent_id' => $parent['id'], 'label' => $label, 'type' => 'route', 'url' => $url,
            'sort' => $sort + 1, 'is_active' => 1, 'is_required' => 0, 'new_tab' => 0]);
    }

    private static function normLabel(string $s): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $s)));
    }

    /**
     * Apakah alamat menu $have menuju halaman $want? Alamat lengkap ke domain sendiri (http/https, www) dianggap sama
     * dengan alamat internal; parameter tambahan (mis. &tahun=2025) tetap dianggap halaman yang sama.
     */
    private static function sameTarget(string $have, string $want): bool
    {
        $have = trim($have);
        if (preg_match('#^(https?:)?//#i', $have)) {
            $host = strtolower((string) parse_url($have, PHP_URL_HOST));
            $self = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
            if ($host === '' || preg_replace('/^www\./', '', $host) !== preg_replace('/^www\./', '', $self)) {
                return false;
            }
            $base = '/' . trim((string) parse_url(base_url(), PHP_URL_PATH), '/');
            $path = (string) parse_url($have, PHP_URL_PATH);
            if ($base !== '/' && str_starts_with($path, $base)) {
                $path = substr($path, strlen($base));
            }
            $q    = (string) parse_url($have, PHP_URL_QUERY);
            $have = $path . ($q !== '' ? '?' . $q : '');
        }
        $p = static fn (string $u) => '/' . trim((string) parse_url($u, PHP_URL_PATH), '/');
        if ($p($have) !== $p($want)) {
            return false;
        }
        parse_str((string) parse_url($want, PHP_URL_QUERY), $w);
        parse_str((string) parse_url($have, PHP_URL_QUERY), $h);

        // halaman arsip (tampilan=daftar) dan halaman biasa dianggap berbeda
        if ((string) ($h['tampilan'] ?? '') !== (string) ($w['tampilan'] ?? '') && ($h['tampilan'] ?? '') === 'daftar' || ($w['tampilan'] ?? '') === 'daftar' && ($h['tampilan'] ?? '') !== 'daftar') {
            return false;
        }

        return array_intersect_assoc(array_map('strval', $w), array_map(static fn ($v) => is_string($v) ? $v : '', $h)) === $w;
    }

    /** Menu induk "Berita & Publikasi" (juga bila diganti nama/alamatnya oleh satker). */
    private static function parent(): ?array
    {
        $db = db_connect();
        if ($p = $db->table('menus')->where('parent_id', null)->where('url', '/berita')->orderBy('sort')->get(1)->getRowArray()) {
            return $p;
        }
        // induk yang berisi sub-menu ke /berita
        $c = $db->table('menus')->where('parent_id IS NOT NULL', null, false)->where('type', 'route')->where('url', '/berita')->orderBy('sort')->get(1)->getRowArray();
        if ($c && ($p = $db->table('menus')->where('id', $c['parent_id'])->where('parent_id', null)->get()->getRowArray())) {
            return $p;
        }
        foreach (['berita', 'publikasi'] as $w) {
            if ($p = $db->table('menus')->where('parent_id', null)->where("LOWER(label) LIKE '%{$w}%'", null, false)->orderBy('sort')->get(1)->getRowArray()) {
                return $p;
            }
        }

        return null;
    }

    private static function flush(): void
    {
        try {
            MenuTree::flush();
        } catch (\Throwable) {
        }
    }
}
