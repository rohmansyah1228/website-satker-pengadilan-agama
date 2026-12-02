<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Halaman Arsip yang berdiri sendiri-sendiri: Arsip Berita (/arsip/berita, Berita Kegiatan), Arsip Pengumuman
 * (/arsip/pengumuman), Arsip Artikel (/arsip/artikel). Isinya berita yang sudah diarsipkan (tombol Arsipkan atau
 * Arsip otomatis), disusun Tahun → Bulan. Berita arsip kategori lain tetap bisa ditemukan lewat pencarian situs,
 * saringan Tahun/Bulan di Berita & Publikasi, dan alamatnya.
 */
class Archive extends BaseController
{
    private const PER_PAGE = 30;

    /** kategori => judul halaman */
    public const PAGES = ['berita' => 'Arsip Berita', 'pengumuman' => 'Arsip Pengumuman', 'artikel' => 'Arsip Artikel'];

    public function index(?string $category = null)
    {
        if ($category === null) {
            return redirect()->to(site_url('arsip/berita'), 301);
        }
        if (! $this->db->fieldExists('is_archived', 'posts')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $cats = public_post_categories();
        if (! isset(self::PAGES[$category], $cats[$category])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $now  = date('Y-m-d H:i:s');
        $base = fn () => hide_disabled_categories($this->db->table('posts'))
            ->where(['status' => 'published', 'is_archived' => 1])->where('published_at <=', $now);

        $year  = (int) $this->request->getGet('tahun');
        $month = $year ? (int) $this->request->getGet('bulan') : 0;
        $month = $month >= 1 && $month <= 12 ? $month : 0;
        $q     = trim(mb_substr(get_str('cari'), 0, 100));

        // Tahun → Bulan (jumlah) untuk panel samping
        $tq = $base()->select('YEAR(published_at) AS y, MONTH(published_at) AS m, COUNT(*) AS n', false)->where('category', $category);
        $tree = [];
        foreach ($tq->groupBy('y, m')->orderBy('y', 'DESC')->orderBy('m', 'DESC')->get()->getResultArray() as $r) {
            $tree[(int) $r['y']]['n']                = ($tree[(int) $r['y']]['n'] ?? 0) + (int) $r['n'];
            $tree[(int) $r['y']]['months'][(int) $r['m']] = (int) $r['n'];
        }
        if ($year && ! isset($tree[$year])) {
            $year = $month = 0; // tahun tanpa arsip
        }

        $b = $base()->where('category', $category);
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

        $title = self::PAGES[$category];

        return $this->render('site/archive', [
            'title'      => $title,
            'metaDescription' => $title . ' ' . setting('site_name') . ': publikasi yang telah diarsipkan, disusun per tahun dan bulan.',
            'category'   => $category, 'catLabel' => $cats[$category], 'tree' => $tree,
            'year'       => $year, 'month' => $month, 'q' => $q, 'posts' => $rows, 'total' => $total,
            'pager'      => service('pager')->makeLinks($page, self::PER_PAGE, $total, 'default_full'),
        ]);
    }
}
