<?php

namespace App\Controllers;

/**
 * Peta situs untuk mesin pencari (Google, Bing):
 * - /sitemap.xml: Beranda, halaman terbit, daftar & kategori berita, berita terbit, halaman galeri yang ada di menu.
 * - /robots.txt: mengizinkan semua perayap dan menunjuk ke sitemap.xml.
 * Tidak memuat panel admin, halaman draf, berita terjadwal (belum terbit), atau data pribadi pegawai.
 */
class Sitemap extends BaseController
{
    /** Batas protokol sitemap: 50.000 alamat per berkas. */
    private const MAX_URLS = 50000;

    private const CACHE_KEY = 'sitemap_xml';

    public function index()
    {
        $xml = cache(self::CACHE_KEY);
        if (! is_string($xml)) {
            $xml = $this->build();
            cache()->save(self::CACHE_KEY, $xml, 3600); // berita terjadwal ikut muncul paling lambat 1 jam setelah terbit
        }
        // alamat disimpan dengan penanda agar tetap benar bila website dibuka dari alamat lain (mis. www / tanpa www)
        $base = rtrim(base_url(), '/') . '/';

        return $this->response
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('X-Robots-Tag', 'noindex')
            ->setBody(str_replace('{{SITEMAP_URL}}/', esc($base), $xml));
    }

    public function robots()
    {
        $body = "User-agent: *\nDisallow:\n\nSitemap: " . rtrim(base_url(), '/') . "/sitemap.xml\n";

        return $this->response->setHeader('Content-Type', 'text/plain; charset=UTF-8')->setBody($body);
    }

    /**
     * /llms.txt — ringkasan situs untuk asisten AI (llmstxt.org): identitas satker, kontak, dan daftar halaman
     * yang terbit per bagian. Dibuat otomatis dari data website; disimpan di cache bersama sitemap.
     */
    public function llms()
    {
        $body = cache('llms_txt');
        if (! is_string($body)) {
            $site  = (string) setting('site_name', 'Pengadilan Agama');
            $desc  = trim((string) setting('meta_description'));
            $home  = rtrim(base_url(), '/');
            $lines = ['# ' . $site, '', '> ' . ($desc !== '' ? $desc : 'Portal resmi ' . $site . ', satuan kerja di bawah Mahkamah Agung Republik Indonesia.'), ''];
            $addr  = trim(implode(', ', array_filter([setting('address_street'), setting('address_village'), setting('address_district'), setting('address_city'), setting('address_province')])));
            $info  = array_filter(['Alamat' => $addr, 'Telepon' => setting('phone'), 'Email' => setting('email'), 'Jam pelayanan' => setting('office_hours')]);
            foreach ($info as $k => $v) {
                $lines[] = '- ' . $k . ': ' . preg_replace('/\s+/', ' ', strip_tags((string) $v));
            }
            $lines[] = '';

            $sections = [];
            foreach ((new \Config\SiteStructure())->sections ?? [] as $key => $sec) {
                $sections[$key] = is_array($sec) ? ($sec['title'] ?? $sec['label'] ?? $key) : (string) $sec;
            }
            $pages = $this->db->table('pages')->select('section, slug, title, meta_description')->where('status', 'published')
                ->orderBy('section')->orderBy('id')->get()->getResultArray();
            $by = [];
            foreach ($pages as $p) {
                if ($p['section'] !== '' && $p['slug'] !== '') {
                    $by[$p['section']][] = $p;
                }
            }
            foreach ($by as $sec => $list) {
                $lines[] = '## ' . ($sections[$sec] ?? ucwords(str_replace('-', ' ', $sec)));
                $lines[] = '';
                foreach ($list as $p) {
                    $d = trim((string) $p['meta_description']);
                    $lines[] = '- [' . str_replace(['[', ']'], ['(', ')'], $p['title']) . '](' . $home . '/' . rawurlencode($p['section']) . '/' . rawurlencode($p['slug']) . ')' . ($d !== '' ? ': ' . preg_replace('/\s+/', ' ', $d) : '');
                }
                $lines[] = '';
            }
            $lines[] = '## Lainnya';
            $lines[] = '';
            $lines[] = '- [Berita & Publikasi](' . $home . '/berita): berita, pengumuman, dan artikel terbaru';
            $lines[] = '- [Pencarian](' . $home . '/cari): cari halaman dan berita';
            $lines[] = '- [Peta situs XML](' . $home . '/sitemap.xml)';
            $body = implode("\n", $lines) . "\n";
            cache()->save('llms_txt', $body, 21600);
        }

        return $this->response->setHeader('Content-Type', 'text/plain; charset=UTF-8')->setBody($body);
    }

    /** Dipanggil saat isi website diubah dari panel admin. */
    public static function flush(): void
    {
        cache()->delete(self::CACHE_KEY);
        cache()->delete('llms_txt');
    }

    private function build(): string
    {
        $now  = date('Y-m-d H:i:s');
        $urls = []; // path => lastmod (Y-m-d H:i:s) | null
        $add  = static function (string $path, ?string $mod) use (&$urls): void {
            $path = ltrim($path, '/');
            if (! isset($urls[$path]) || ($mod !== null && $mod > (string) $urls[$path])) {
                $urls[$path] = $mod;
            }
        };

        $posts = hide_disabled_categories($this->db->table('posts'))->select('slug, category, updated_at, published_at')
            ->where('status', 'published')->where('published_at <=', $now)
            ->orderBy('published_at', 'DESC')->get(self::MAX_URLS - 500)->getResultArray();
        $latestPost = $posts ? max(array_map(static fn ($p) => (string) ($p['updated_at'] ?: $p['published_at']), $posts)) : null;

        $pages      = $this->db->table('pages')->select('section, slug, updated_at, created_at')->where('status', 'published')->get()->getResultArray();
        $latestPage = $pages ? max(array_map(static fn ($p) => (string) ($p['updated_at'] ?: $p['created_at']), $pages)) : null;

        $add('', max((string) $latestPost, (string) $latestPage) ?: null);

        foreach ($pages as $p) {
            if ($p['section'] !== '' && $p['slug'] !== '') {
                $add(rawurlencode($p['section']) . '/' . rawurlencode($p['slug']), $p['updated_at'] ?: $p['created_at']);
            }
        }

        if ($posts) {
            $add('berita', $latestPost);
            $cats     = public_post_categories();
            $catLatest = [];
            foreach ($posts as $p) {
                $m = (string) ($p['updated_at'] ?: $p['published_at']);
                if (isset($cats[$p['category']]) && $m > ($catLatest[$p['category']] ?? '')) {
                    $catLatest[$p['category']] = $m;
                }
            }
            foreach ($catLatest as $c => $m) {
                $add('berita/kategori/' . rawurlencode($c), $m);
            }
        }

        // halaman Arsip Berita / Pengumuman / Artikel (bila fitur Arsipkan dipakai & ada isinya)
        if (news_archiving()) {
            $pub = public_post_categories();
            foreach (array_keys(\App\Controllers\Archive::PAGES) as $c) {
                if (isset($pub[$c]) && $this->db->table('posts')->where(['status' => 'published', 'is_archived' => 1, 'category' => $c])->countAllResults() > 0) {
                    $add('arsip/' . $c, null);
                }
            }
        }

        // halaman bawaan (galeri video, galeri prestasi, pengumuman Badilag/MA) hanya bila dipasang di menu yang aktif
        $routes = ['galeri-video', 'galeri-prestasi', 'pengumuman-badilag-ma'];
        foreach ($this->db->table('menus')->select('url')->where(['type' => 'route', 'is_active' => 1])->get()->getResultArray() as $m) {
            $r = trim(parse_url((string) $m['url'], PHP_URL_PATH) ?? '', '/');
            if (in_array($r, $routes, true)) {
                $add($r, null);
            }
        }

        foreach ($posts as $p) {
            $add('berita/' . rawurlencode($p['slug']), $p['updated_at'] ?: $p['published_at']);
        }

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_slice($urls, 0, self::MAX_URLS, true) as $path => $mod) {
            $out .= '<url><loc>{{SITEMAP_URL}}/' . htmlspecialchars((string) $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            $ts = $mod ? strtotime((string) $mod) : false;
            if ($ts) {
                $out .= '<lastmod>' . date('c', $ts) . '</lastmod>';
            }
            $out .= "</url>\n";
        }

        return $out . "</urlset>\n";
    }
}
