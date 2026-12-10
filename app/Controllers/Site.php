<?php

namespace App\Controllers;

use App\Libraries\ModuleData;

class Site extends BaseController
{
    public function home(): string
    {
        $blocks = new \App\Libraries\HomeBlocks();
        // data Beranda di-cache 60 detik (dikosongkan otomatis setiap ada perubahan di panel admin)
        $key   = 'home_blocks_' . substr(md5(base_url()), 0, 10);
        $items = cache($key);
        if (! is_array($items)) {
            $items = $blocks->withData($blocks->tree());
            cache()->save($key, $items, 60);
        }

        return $this->render('site/home', [
            'title'    => setting('site_name'),
            'segments' => $blocks->segments($items),
            'hasH1'    => (bool) array_filter($items, static fn ($i) => $i['type'] === 'slider' && ! empty($i['data']['sliders'])),
        ]);
    }

    /** /profil → halaman pertama pada menu bagian tersebut. */
    public function section(string $section)
    {
        foreach (service('menuTree')->tree() as $top) {
            if ($top['type'] === 'section' && $top['section'] === $section && $top['children']) {
                return redirect()->to($top['children'][0]['href']);
            }
        }
        $p = $this->db->table('pages')->where(['section' => $section, 'status' => 'published'])->orderBy('id')->get(1)->getRowArray();
        if ($p) {
            return redirect()->to(site_url("{$p['section']}/{$p['slug']}"));
        }

        return $this->notFound();
    }

    public function page(string $section, string $slug)
    {
        $page = $this->db->table('pages')->where(['section' => $section, 'slug' => $slug])->get()->getRowArray();
        if (! $page || ($page['status'] !== 'published' && ! admin_user())) {
            return $this->notFound();
        }

        $data = $this->pageContext($page) + [
            'title'           => $page['title'],
            'page'            => $page,
            'blocks'          => (new \App\Libraries\PageBlocks())->decode($page),
            'moduleData'      => $page['module'] ? (new ModuleData())->load($page['module'], (string) $page['module_param'], $page) : [],
            'metaDescription' => $page['meta_description'] ?: (plain_excerpt($page['content'], 155)
                ?: (self::blockExcerpt($page) ?: $page['title'] . ' — ' . setting('site_name'))),
            'ogImage'         => \App\Libraries\ShareImage::forPage($page),
        ];

        return $this->render('site/page', $data);
    }

    /** Halaman bagan struktur organisasi tersendiri (lebar penuh, bisa diunduh/cetak): /{bagian}/{halaman}/bagan */
    public function chart(string $section, string $slug)
    {
        $page = $this->db->table('pages')->where(['section' => $section, 'slug' => $slug])->get()->getRowArray();
        if (! $page || ($page['status'] !== 'published' && ! admin_user())) {
            return $this->notFound();
        }
        $blocks = (new \App\Libraries\PageBlocks())->decode($page);
        $want   = (int) ($this->request->getGet('b') ?? -1);
        $block  = null;
        foreach ($blocks as $i => $b) {
            if ($b['type'] === 'simtepa' && ($b['view'] ?? 'bagan') === 'bagan' && ($want < 0 || $want === $i)) {
                $block = $b;
                break;
            }
        }
        if (! $block) {
            return $this->notFound();
        }

        return view('site/chart_full', ['page' => $page, 'b' => $block]);
    }

    /** Profil lengkap seorang pegawai: /{bagian}/{halaman-pegawai}/{id} */
    public function employee(string $section, string $slug, int $id)
    {
        $page = $this->db->table('pages')->where(['section' => $section, 'slug' => $slug, 'module' => 'pegawai'])->get()->getRowArray();
        $emp  = $this->db->table('employees')->where('id', $id)->get()->getRowArray();
        if (! $page || ! $emp || ((! $emp['is_active'] || $page['status'] !== 'published') && ! admin_user())) {
            return $this->notFound();
        }
        $title = 'Profil ' . ($emp['position'] ?: 'Pegawai') . ' — ' . $emp['name'];

        return $this->render('site/employee', $this->pageContext($page) + [
            'title'           => $title,
            'page'            => $page,
            'emp'             => $emp,
            'groupLabel'      => employee_groups()[$emp['grp']] ?? '',
            'metaDescription' => plain_excerpt($emp['name'] . ', ' . $emp['position'] . ' ' . setting('site_name') . '. ' . (string) $emp['bio'], 155),
        ]);
    }

    /** Label bagian & sidebar untuk sebuah halaman. */
    private function pageContext(array $page): array
    {
        // Sub-halaman: konteks (bagian, menu samping, jejak halaman) mengikuti induknya
        $parent = null;
        if (! page_parent_ready()) {
            return $this->sectionContext($page);
        }
        if (! empty($page['parent_id'])) {
            $parent = $this->db->table('pages')->select('id, section, slug, title')
                ->where(['id' => (int) $page['parent_id'], 'status' => 'published'])->get()->getRowArray();
        }
        $data = $this->sectionContext($parent ?? $page);
        $data['parentPage'] = $parent;

        // Induk & anak-anaknya tampil bertingkat di menu samping saat membuka induk atau salah satu anaknya
        $head = $parent ?? $page;
        $kids = $this->db->table('pages')->select('section, slug, title')->where(['parent_id' => (int) $head['id'], 'status' => 'published'])
            ->orderBy('id')->get()->getResultArray();
        if ($kids && ! empty($data['sidebar'])) {
            $headHref = rtrim(site_url("{$head['section']}/{$head['slug']}"), '/');
            $kidItems = array_map(static fn ($k) => ['label' => $k['title'], 'href' => site_url("{$k['section']}/{$k['slug']}"), 'children' => [], 'type' => 'page'], $kids);
            $kidHrefs = array_map(static fn ($k) => rtrim($k['href'], '/'), $kidItems);
            $found    = false;
            $walk     = static function (array $items) use (&$walk, $headHref, $kidItems, $kidHrefs, &$found): array {
                $out = [];
                foreach ($items as $it) {
                    if (in_array(rtrim((string) ($it['href'] ?? ''), '/'), $kidHrefs, true)) {
                        continue; // sub-halaman yang juga terpasang di menu tidak diulang
                    }
                    if (! $found && rtrim((string) ($it['href'] ?? ''), '/') === $headHref) {
                        $it['children'] = $kidItems;
                        $found          = true;
                    } elseif (! empty($it['children'])) {
                        $it['children'] = $walk($it['children']);
                    }
                    $out[] = $it;
                }

                return $out;
            };
            $data['sidebar'] = $walk($data['sidebar']);
            if (! $found) { // induk tidak ada di menu: tampilkan induk + anak-anaknya di atas
                array_unshift($data['sidebar'], ['label' => $head['title'], 'href' => $headHref, 'children' => $kidItems, 'type' => 'page']);
            }
        }

        return $data;
    }

    /** Label bagian & menu samping untuk sebuah halaman. */
    private function sectionContext(array $page): array
    {
        $sections = config('SiteStructure')->sections;
        $data     = ['sectionLabel' => $sections[$page['section']]['label'] ?? ucwords(str_replace('-', ' ', $page['section']))];

        // Sidebar: anak-anak menu level-1 yang memuat halaman ini; jika tidak ada, halaman satu bagian.
        $top = service('menuTree')->activeTop("/{$page['section']}/{$page['slug']}");
        if ($top && $top['children']) {
            $data['sidebar']      = $top['children'];
            $data['sectionLabel'] = $top['label'];
        } else {
            $data['sidebar'] = array_map(fn ($p) => ['label' => $p['title'], 'href' => site_url("{$p['section']}/{$p['slug']}"), 'children' => [], 'type' => 'page'],
                (page_parent_ready()
                    ? $this->db->table('pages')->where(['section' => $page['section'], 'status' => 'published'])->where('parent_id', null)
                    : $this->db->table('pages')->where(['section' => $page['section'], 'status' => 'published']))->orderBy('id')->get()->getResultArray());
        }

        return $data;
    }

    public function notFound()
    {
        // URL lama yang sudah dipindahkan (mis. slug halaman berubah) → redirect permanen
        $path = '/' . trim(service('request')->getPath(), '/');
        try {
            $r = db_connect()->table('redirects')->where('old_path', $path)->get()->getRowArray();
            if ($r) {
                return redirect()->to(site_url(ltrim($r['new_path'], '/')), 301);
            }
            // alamat berita website lama (Joomla, mis. /berita/berita-terkini/3064-judul.html, atau tanpa .html
            // seperti /publikasi/arsip-berita/875-judul) → berita hasil impor
            if (preg_match('#/(\d+)-[^/.]+(?:\.html?)?$#i', $path, $m)) {
                $post = db_connect()->table('posts')->select('slug')->where('source_ref', 'joomla:' . (int) $m[1])->get()->getRowArray();
                if ($post) {
                    return redirect()->to(site_url('berita/' . $post['slug']), 301);
                }
            }
            // alamat berita website lama WordPress (mis. /judul-berita/ atau /2026/11/20/judul-berita/) → berita hasil impor
            $last = strtolower(rawurldecode((string) basename($path)));
            if ($last !== '' && preg_match('/^[a-z0-9-]{3,160}$/', $last)) {
                $rows = db_connect()->table('posts')->select('slug')->like('source_ref', 'wp:', 'after')
                    ->groupStart()->where('slug', $last)->orLike('slug', $last . '-', 'after')->groupEnd()->get(20)->getResultArray();
                $post = null;
                foreach ($rows as $r) { // sama persis, atau + akhiran "-<id>" bila slug bentrok saat impor
                    if ($r['slug'] === $last || preg_match('/^' . preg_quote($last, '/') . '-\d+$/', $r['slug'])) {
                        $post = $r;
                        if ($r['slug'] === $last) {
                            break;
                        }
                    }
                }
                if ($post) {
                    return redirect()->to(site_url('berita/' . $post['slug']), 301);
                }
            }
        } catch (\Throwable) {
        }

        $this->db       ??= db_connect();
        $this->request  ??= service('request');
        $this->response ??= service('response');
        $this->response->setStatusCode(404);

        return $this->render('site/not_found', ['title' => 'Halaman tidak ditemukan']);
    }

    private function published()
    {
        return hide_disabled_categories($this->db->table('posts'))->where('status', 'published')->where('published_at <=', date('Y-m-d H:i:s'))
            ->orderBy('published_at', 'DESC');
    }

    /** Ringkasan 155 karakter dari isi blok halaman (untuk meta description); tidak pernah menggagalkan halaman. */
    private static function blockExcerpt(array $page): string
    {
        try {
            $pb = new \App\Libraries\PageBlocks();

            return plain_excerpt($pb->searchText($pb->decode($page)), 155);
        } catch (\Throwable $e) {
            log_message('warning', 'Ringkasan blok halaman ' . ($page['slug'] ?? '') . ': ' . $e->getMessage());

            return '';
        }
    }
}
