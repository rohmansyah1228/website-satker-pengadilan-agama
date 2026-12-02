<?php

namespace App\Controllers;

/** Pencarian internal (Lampiran II huruf B – Navigasi & Pencarian). */
class Search extends BaseController
{
    public function index(): string
    {
        $q       = trim(get_str('q'));
        $q       = mb_substr(preg_replace('/\s+/', ' ', $q), 0, 100);
        $results = [];
        $more    = false; // berita yang cocok lebih dari yang ditampilkan → tautan ke Arsip Berita

        if (mb_strlen($q) >= 3) {
            $db = $this->db;
            // LIKE di database = penyaring awal; kecocokan akhir diperiksa pada teks tanpa tag HTML,
            // agar kode format editor (span, style, warna) tidak ikut cocok
            $visible = static function (string ...$parts) use ($q): bool {
                $text = html_entity_decode(strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', implode(' ', $parts))), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return mb_stripos(preg_replace('/\s+/u', ' ', $text), $q) !== false;
            };
            foreach ($db->table('pages')->where('status', 'published')->groupStart()->like('title', like_text($q))->orLike('content', like_text($q))->groupEnd()
                ->get(200)->getResultArray() as $p) {
                if (! $visible($p['title'], (string) $p['content']) || count(array_filter($results, static fn ($r) => $r['type'] === 'Halaman')) >= 30) {
                    continue;
                }
                $results[] = ['type' => 'Halaman', 'title' => $p['title'], 'url' => site_url("{$p['section']}/{$p['slug']}"), 'snippet' => plain_excerpt($p['content'], 180)];
            }
            foreach (hide_disabled_categories($db->table('posts'))->where('status', 'published')->where('published_at <=', date('Y-m-d H:i:s'))
                ->groupStart()->like('title', like_text($q))->orLike('content', like_text($q))->orLike('excerpt', like_text($q))->groupEnd()
                ->orderBy('published_at', 'DESC')->get(300)->getResultArray() as $p) {
                if (! $visible($p['title'], (string) $p['excerpt'], (string) $p['content'])) {
                    continue;
                }
                if (count(array_filter($results, static fn ($r) => $r['type'] === 'Berita')) >= 30) {
                    $more = true;

                    break;
                }
                $results[] = ['type' => 'Berita', 'title' => $p['title'], 'url' => site_url('berita/' . $p['slug']), 'snippet' => tanggal_id($p['published_at']) . ' — ' . ($p['excerpt'] ?: plain_excerpt($p['content'], 150))];
            }
            // Agenda Kegiatan (bila halamannya dipasang): judul, tempat, yang menghadiri, penyelenggara
            $agPage = \App\Libraries\Agenda::page();
            if ($agPage && $db->tableExists('agendas')) {
                foreach ($db->table('agendas')->where('is_active', 1)->groupStart()->like('title', like_text($q))->orLike('place', like_text($q))->orLike('attendees', like_text($q))->orLike('organizer', like_text($q))->groupEnd()
                    ->orderBy('date', 'DESC')->get(10)->getResultArray() as $a) {
                    $results[] = ['type' => 'Agenda', 'title' => $a['title'],
                        'url' => site_url($agPage['section'] . '/' . $agPage['slug']) . '?' . http_build_query(['tahun' => (int) substr($a['date'], 0, 4), 'bulan' => (int) substr($a['date'], 5, 2)]),
                        'snippet' => \App\Libraries\Agenda::dateLabel($a) . (trim((string) $a['place']) !== '' ? ' — ' . $a['place'] : '')];
                }
            }
            // Dokumen: cari judul/jenis → arahkan ke halaman yang menampilkan jenis dokumen tsb.
            $pagesByDoc = [];
            foreach ($db->table('pages')->where(['module' => 'documents', 'status' => 'published'])->get()->getResultArray() as $p) {
                foreach (explode(',', (string) $p['module_param']) as $c) {
                    $pagesByDoc[trim($c)] ??= site_url("{$p['section']}/{$p['slug']}");
                }
            }
            foreach ($db->table('documents d')->select('d.title, d.year, t.code, t.name')->join('doc_types t', 't.id = d.doc_type_id')
                ->groupStart()->like('d.title', like_text($q))->orLike('t.name', like_text($q))->orLike('t.code', like_text($q))->groupEnd()
                ->orderBy('d.year', 'DESC')->get(30)->getResultArray() as $d) {
                if (isset($pagesByDoc[$d['code']])) {
                    $results[] = ['type' => 'Dokumen', 'title' => $d['title'], 'url' => $pagesByDoc[$d['code']], 'snippet' => $d['name'] . ' — Tahun ' . $d['year']];
                }
            }
        }

        $perPage = 15;
        $total   = count($results);
        $page    = min(max(1, (int) $this->request->getGet('page')), max(1, (int) ceil($total / $perPage)));

        return $this->render('site/search', [
            'title' => 'Pencarian', 'q' => $q, 'total' => $total, 'more' => $more,
            'results' => array_slice($results, ($page - 1) * $perPage, $perPage),
            'pager'   => $total > $perPage ? service('pager')->makeLinks($page, $perPage, $total, 'default_full') : '',
        ]);
    }
}
