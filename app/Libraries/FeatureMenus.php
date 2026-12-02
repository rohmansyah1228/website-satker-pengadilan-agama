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
    private static function ensure(string $label, string $url, bool $activate): void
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
        if ($db->table('menus')->where('parent_id', $parent['id'])->where('LOWER(label)', mb_strtolower($label))->countAllResults() > 0) {
            return; // sudah ada menu berlabel sama (mis. sisa website lama)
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

    private static function parent(): ?array
    {
        $db = db_connect();

        return $db->table('menus')->where('parent_id', null)->where('url', '/berita')->orderBy('sort')->get(1)->getRowArray()
            ?: ($db->table('menus')->where('parent_id', null)->like('label', 'Berita', 'after')->orderBy('sort')->get(1)->getRowArray() ?: null);
    }

    private static function flush(): void
    {
        try {
            MenuTree::flush();
        } catch (\Throwable) {
        }
    }
}
