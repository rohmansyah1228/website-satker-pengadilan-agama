<?php

namespace App\Controllers;

class Posts extends BaseController
{
    public function index(?string $category = null)
    {
        $cats = public_post_categories();
        if ($category !== null && ! isset($cats[$category])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $now     = date('Y-m-d H:i:s');
        $archive = setting('news_archive', '1') === '1';
        $rq      = $this->request;
        // pilihan arsip: tahun, bulan, kata kunci, tampilan (kartu | daftar)
        $year  = $archive ? (int) $rq->getGet('tahun') : 0;
        $month = $archive && $year ? (int) $rq->getGet('bulan') : 0;
        $month = $month >= 1 && $month <= 12 ? $month : 0;
        $q     = $archive ? trim(mb_substr(get_str('cari'), 0, 100)) : '';
        $list  = $archive && get_str('tampilan') === 'daftar';
        // berita yang diarsipkan hanya tampil saat pengunjung membuka arsip (pilih tahun/bulan, mencari, atau tampilan daftar)
        $inArchive = $year || $q !== '' || $list;

        $b = hide_disabled_categories($this->db->table('posts'))->where('status', 'published')->where('published_at <=', $now);
        if ($category) {
            $b->where('category', $category);
        }
        if (! $inArchive) {
            hide_archived_posts($b);
        }
        if ($year >= 2000 && $year <= (int) date('Y') + 1) {
            $from = sprintf('%04d-%02d-01 00:00:00', $year, $month ?: 1);
            $to   = $month ? date('Y-m-t 23:59:59', strtotime($from)) : $year . '-12-31 23:59:59';
            $b->where('published_at >=', $from)->where('published_at <=', $to);
        } else {
            $year = $month = 0;
        }
        if ($q !== '') {
            $b->groupStart()->like('title', $q)->orLike('excerpt', $q)->groupEnd();
        }
        $page    = max(1, (int) $rq->getGet('page'));
        $perPage = $list ? 20 : 9;
        $total   = (clone $b)->countAllResults();
        $page    = min($page, max(1, (int) ceil($total / $perPage))); // nomor halaman melebihi jumlah → halaman terakhir
        $rows    = $b->orderBy('published_at', 'DESC')->get($perPage, ($page - 1) * $perPage)->getResultArray();

        $years = [];
        if ($archive) {
            $yq = hide_disabled_categories($this->db->table('posts'))->select('YEAR(published_at) AS y', false)->distinct()->where('status', 'published')->where('published_at <=', $now);
            if ($category) {
                $yq->where('category', $category);
            }
            $years = array_map('intval', array_column($yq->orderBy('y', 'DESC')->get()->getResultArray(), 'y'));
        }
        $popular = [];
        if (setting('news_popular', '0') === '1') {
            $popular = hide_archived_posts($this->db->table('posts'))->select('slug, title, views, published_at')->where('status', 'published')
                ->where('published_at <=', $now)->where('views >', 0)->orderBy('views', 'DESC')->get(5)->getResultArray();
        }

        return $this->render('site/posts', [
            'title' => $category ? $cats[$category] : 'Berita & Publikasi',
            'posts' => $rows, 'categories' => $cats, 'category' => $category, 'total' => $total,
            'archive' => $archive, 'years' => $years, 'year' => $year, 'month' => $month, 'q' => $q, 'list' => $list,
            'inArchive' => $inArchive, 'popular' => $popular,
            'pager' => service('pager')->makeLinks($page, $perPage, $total, 'default_full'),
        ]);
    }

    public function show(string $slug)
    {
        $post = $this->db->table('posts')->where('slug', $slug)->get()->getRowArray();
        $live = $post && $post['status'] === 'published' && $post['published_at'] <= date('Y-m-d H:i:s');
        // draft / terjadwal: hanya admin yang sedang masuk yang dapat melihat (pratinjau)
        // kanal Artikel dinonaktifkan: artikelnya tidak tampil untuk pengunjung (admin tetap bisa pratinjau)
        if ($post && $post['category'] === 'artikel' && ! articles_enabled() && ! admin_user()) {
            $post = null;
        }
        if (! $post || (! $live && ! admin_user())) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        // hitung dilihat: bukan pratinjau, bukan admin yang sedang masuk, bukan mesin pencari/bot
        $ua = (string) $this->request->getUserAgent();
        if ($live && ! admin_user() && ! preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|curl|wget|python|headless|lighthouse|monitor/i', $ua) && $ua !== '') {
            $this->db->table('posts')->where('id', $post['id'])->set('views', 'views + 1', false)->update();
            $post['views'] = (int) $post['views'] + 1;
        }
        $related = hide_archived_posts($this->db->table('posts'))->where(['status' => 'published', 'category' => $post['category']])
            ->where('id !=', $post['id'])->where('published_at <=', date('Y-m-d H:i:s'))
            ->orderBy('published_at', 'DESC')->get(3)->getResultArray();

        // berita sebelumnya / berikutnya di kategori yang sama (termasuk yang diarsipkan: bagian dari arsip)
        $nav = static fn (string $op, string $dir) => db_connect()->table('posts')->select('slug, title, published_at')
            ->where(['status' => 'published', 'category' => $post['category']])->where('published_at <=', date('Y-m-d H:i:s'))
            ->where('id !=', $post['id'])->where("published_at {$op}", $post['published_at'])->orderBy('published_at', $dir)->orderBy('id', $dir)
            ->get(1)->getRowArray();

        return $this->render('site/post', [
            'prev' => $live ? $nav('<', 'DESC') : null, 'next' => $live ? $nav('>', 'ASC') : null,
            'title' => $post['title'], 'post' => $post, 'related' => $related, 'preview' => ! $live,
            'categories' => config('SiteStructure')->postCategories,
            'metaDescription' => $post['excerpt'] ?: plain_excerpt($post['content'], 155),
            // pratinjau saat dibagikan ke WhatsApp/Facebook: foto berita + judul + ringkasan
            'ogImage'         => \App\Libraries\ShareImage::forPost($post),
            'ogImageAlt'      => $post['image_alt'] ?: $post['title'],
            'ogType'          => 'article',
            'ogPublished'     => $post['published_at'],
        ]);
    }
}
