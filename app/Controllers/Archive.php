<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Halaman Arsip: berita/pengumuman/artikel yang sudah diarsipkan (tombol Arsipkan atau Arsip otomatis),
 * disusun Tahun → Bulan. /arsip = semua kategori, /arsip/{kategori} = satu kategori.
 * Berita arsip tetap bisa ditemukan lewat pencarian situs, saringan Tahun/Bulan di Berita & Publikasi, dan alamatnya.
 */
class Archive extends BaseController
{
    private const PER_PAGE = 30;

    public function index(?string $category = null)
    {
        if (! $this->db->fieldExists('is_archived', 'posts')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $cats = public_post_categories();
        if ($category !== null && ! isset($cats[$category])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $now  = date('Y-m-d H:i:s');
        $base = fn () => hide_disabled_categories($this->db->table('posts'))
            ->where(['status' => 'published', 'is_archived' => 1])->where('published_at <=', $now);

        $year  = (int) $this->request->getGet('tahun');
        $month = $year ? (int) $this->request->getGet('bulan') : 0;
        $month = $month >= 1 && $month <= 12 ? $month : 0;
        $q     = trim(mb_substr(get_str('cari'), 0, 100));

        // Tahun → Bulan (jumlah) untuk panel samping, mengikuti kategori yang dipilih
        $tq = $base()->select('YEAR(published_at) AS y, MONTH(published_at) AS m, COUNT(*) AS n', false);
        if ($category) {
            $tq->where('category', $category);
        }
        $tree = [];
        foreach ($tq->groupBy('y, m')->orderBy('y', 'DESC')->orderBy('m', 'DESC')->get()->getResultArray() as $r) {
            $tree[(int) $r['y']]['n']                = ($tree[(int) $r['y']]['n'] ?? 0) + (int) $r['n'];
            $tree[(int) $r['y']]['months'][(int) $r['m']] = (int) $r['n'];
        }
        if ($year && ! isset($tree[$year])) {
            $year = $month = 0; // tahun tanpa arsip
        }

        // jumlah per kategori (untuk tombol kategori)
        $catCount = array_column($base()->select('category, COUNT(*) AS n')->groupBy('category')->get()->getResultArray(), 'n', 'category');

        $b = $base();
        if ($category) {
            $b->where('category', $category);
        }
        if ($year) {
            $from = sprintf('%04d-%02d-01 00:00:00', $year, $month ?: 1);
            $to   = $month ? date('Y-m-t 23:59:59', strtotime($from)) : $year . '-12-31 23:59:59';
            $b->where('published_at >=', $from)->where('published_at <=', $to);
        }
        if ($q !== '') {
            $b->groupStart()->like('title', $q)->orLike('excerpt', $q)->groupEnd();
        }
        $total = (clone $b)->countAllResults();
        $page  = max(1, (int) $this->request->getGet('page'));
        $page  = min($page, max(1, (int) ceil($total / self::PER_PAGE)));
        $rows  = $b->select('slug, title, category, published_at, views')->orderBy('published_at', 'DESC')
            ->get(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->getResultArray();

        $label = $category ? $cats[$category] : 'Berita';

        return $this->render('site/archive', [
            'title'      => 'Arsip ' . $label,
            'metaDescription' => 'Arsip ' . $label . ' ' . setting('site_name') . ' yang telah diarsipkan, disusun per tahun dan bulan.',
            'category'   => $category, 'categories' => $cats, 'catCount' => $catCount, 'tree' => $tree,
            'year'       => $year, 'month' => $month, 'q' => $q, 'posts' => $rows, 'total' => $total,
            'pager'      => service('pager')->makeLinks($page, self::PER_PAGE, $total, 'default_full'),
        ]);
    }
}
