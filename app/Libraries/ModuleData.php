<?php

namespace App\Libraries;

use Config\SiteStructure;

/** Mengambil data untuk modul yang ditempelkan pada halaman publik. */
class ModuleData
{
    public function load(string $module, string $param, array $page): array
    {
        $db = db_connect();
        $rq = service('request');

        switch ($module) {
            case 'documents':
                $codes = array_filter(array_map('trim', explode(',', $param)));
                if (! $codes) {
                    return ['groups' => []];
                }
                $types  = $db->table('doc_types')->whereIn('code', $codes)->orderBy('sort')->get()->getResultArray();
                $groups = [];
                foreach ($types as $t) {
                    $docs = $db->table('documents d')->select('d.*, f.uuid, f.size, f.original_name')
                        ->join('files f', 'f.id = d.file_id', 'left')
                        ->where('d.doc_type_id', $t['id'])
                        ->orderBy('d.year', 'DESC')->orderBy('d.month', 'DESC')->orderBy('d.id', 'DESC')
                        ->get()->getResultArray();
                    $byYear = [];
                    foreach ($docs as $d) {
                        $byYear[$d['year']][] = $d;
                    }
                    $groups[] = ['type' => $t, 'years' => $byYear];
                }

                return ['groups' => $groups];

            case 'pegawai':
                if (str_starts_with($param, 'simtepa:')) {
                    return ['simtepa' => substr($param, 8), 'groups' => ['simtepa' => [1]], 'labels' => []];
                }
                $rows = $db->table('employees')->where('is_active', 1)->orderBy('sort')->orderBy('name')->get()->getResultArray();
                $by   = [];
                foreach ($rows as $r) {
                    $by[$r['grp']][] = $r;
                }
                // salinan cadangan profil SIMTEPA disiapkan di latar belakang
                \App\Libraries\SimtepaMirror::warmLater(array_column($rows, 'profile_url'));

                return ['groups' => $by, 'labels' => employee_groups()];

            case 'yurisdiksi':
                return ['items' => $db->table('jurisdictions')->orderBy('sort')->orderBy('name')->get()->getResultArray()];

            case 'jadwal':
                $date = get_str('tanggal');
                $date = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date)) ? $date : date('Y-m-d');
                $rows = service('sippSource')->hearings($date);

                return ['date' => $date, 'rows' => $rows];

            case 'ghaib':
                $putusOk = $db->fieldExists('decided_at', 'ghaib');
                $q = $db->table('ghaib g')->select('g.*, f.uuid')->join('files f', 'f.id = g.file_id', 'left')
                    ->where('g.is_active', 1)->where('g.hearing_date >=', date('Y-m-d', strtotime('-7 days')));
                if ($putusOk) {
                    $q->where('g.decided_at', null);
                }
                $rows  = $q->orderBy('g.hearing_date')->get()->getResultArray();
                // perkara ghaib yang sudah putus (1 tahun terakhir), terbaru lebih dulu
                $putus = $putusOk ? $db->table('ghaib g')->select('g.*, f.uuid')->join('files f', 'f.id = g.file_id', 'left')
                    ->where('g.is_active', 1)->where('g.decided_at >=', date('Y-m-d', strtotime('-1 year')))
                    ->orderBy('g.decided_at', 'DESC')->orderBy('g.id', 'DESC')->get()->getResultArray() : [];

                return ['rows' => $rows, 'putus' => $putus];

            case 'statistik':
                $year  = (int) ($rq->getGet('tahun') ?: date('Y'));
                $years = array_column($db->table('case_stats')->select('year')->distinct()->orderBy('year', 'DESC')->get()->getResultArray(), 'year');

                return ['year' => $year, 'years' => $years ?: [(int) date('Y')],
                    'rows' => $db->table('case_stats')->where('year', $year)->orderBy('month')->get()->getResultArray()];

            case 'lhkpn':
                return ['rows' => $db->table('lhkpn l')->select('l.*, f.uuid')->join('files f', 'f.id = l.file_id', 'left')
                    ->orderBy('l.year', 'DESC')
                    ->orderBy(\App\Libraries\LhkpnOrder::sql('l.', \App\Libraries\LhkpnOrder::hasSortColumn()), '', false)
                    ->orderBy('l.id')->get()->getResultArray()];

            case 'akses_informasi':
                return ['rows' => $db->table('info_requests')->orderBy('year', 'DESC')->orderBy('month', 'DESC')->limit(24)->get()->getResultArray()];

            case 'pengaduan':
            case 'hukdis':
                // jenis yang ditampilkan dipilih di Ubah Halaman (module_param); urutan mengikuti Kelola Jenis
                $all  = complaint_kinds();
                $sel  = self::complaintKinds($module, $param);
                $rows = $db->table('complaints')->whereIn('kind', $sel)->orderBy('year', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
                $sections = [];
                foreach ($sel as $k) {
                    $sections[] = ['key' => $k, 'label' => $all[$k] ?? $k, 'rows' => array_values(array_filter($rows, static fn ($r) => $r['kind'] === $k))];
                }

                return ['rows' => $rows, 'sections' => $sections];

            case 'agenda':
                return self::agenda($param, $rq);

            case 'survei':
                $docs = $param ? $this->load('documents', $param, $page) : ['groups' => []];

                return $docs;

            case 'pengunjung':
                return service('visitorStats')->summary() + ['monthly' => service('visitorStats')->monthly(12), 'details' => service('visitorStats')->details()];
        }

        return [];
    }

    /**
     * Apakah data modul kosong? Bila halaman sudah punya isi sendiri, modul yang kosong
     * tidak ditampilkan (tidak muncul tulisan "… belum tersedia").
     * Modul berfilter/berbasis tanggal (jadwal, statistik, pengunjung, kontak, e-Court) selalu tampil.
     */
    public static function isEmpty(string $module, array $data): bool
    {
        switch ($module) {
            case 'documents':
                foreach ($data['groups'] ?? [] as $g) {
                    if (! empty($g['years'])) {
                        return false;
                    }
                }

                return true;

            case 'pegawai':
                return empty($data['groups']);

            case 'yurisdiksi':
                return empty($data['items']);

            case 'ghaib':
                return empty($data['rows']) && empty($data['putus']);

            case 'lhkpn':
            case 'akses_informasi':
            case 'pengaduan':
            case 'hukdis':
                return empty($data['rows']);
        }

        return false;
    }

    /** Jenis data pengawasan untuk halaman modul pengaduan/hukdis: pilihan di halaman, atau jenis bawaan modul. */
    public static function complaintKinds(string $module, string $param): array
    {
        $chosen = array_filter(explode(',', $param));
        $sel    = array_values(array_filter(array_keys(complaint_kinds()), static fn ($k) => in_array($k, $chosen, true)));

        return $sel ?: [$module === 'hukdis' ? 'hukdis' : 'pengaduan'];
    }

    /** Agenda Kegiatan: per tahun (pilihan ?tahun=), opsional per bulan (?bulan=), dengan pilihan tampilan halaman. */
    public static function agenda(string $param, $rq = null): array
    {
        $db  = db_connect();
        $opt = Agenda::options($param);
        $out = ['rows' => [], 'years' => [], 'year' => (int) date('Y'), 'month' => 0, 'opt' => $opt];
        if (! $db->tableExists('agendas')) {
            return $out;
        }
        $years = array_map('intval', array_column($db->query('SELECT DISTINCT YEAR(`date`) AS y FROM agendas WHERE is_active = 1 ORDER BY y DESC')->getResultArray(), 'y'));
        $cur   = (int) date('Y');
        $y     = $rq ? (int) $rq->getGet('tahun') : 0;
        if (! in_array($y, $years, true)) {
            $y = in_array($cur, $years, true) || ! $years ? $cur : $years[0];
        }
        $m = $rq ? (int) $rq->getGet('bulan') : 0;
        $m = $m >= 1 && $m <= 12 ? $m : 0;
        $from = sprintf('%04d-%02d-01', $y, $m ?: 1);
        $to   = $m ? date('Y-m-t', strtotime($from)) : sprintf('%04d-12-31', $y);
        // kegiatan beberapa hari ikut tampil bila rentangnya menyentuh periode ini
        $dir  = $opt['urut'] === 'baru' ? 'DESC' : 'ASC';
        $rows = $db->table('agendas')->where('is_active', 1)->where('date <=', $to)
            ->where("COALESCE(date_end, `date`) >= " . $db->escape($from), null, false)
            ->orderBy('date', $dir)->orderBy('time', $dir)->orderBy('id', $dir)->get()->getResultArray();

        return ['rows' => $rows, 'years' => $years ?: [$cur], 'year' => $y, 'month' => $m, 'opt' => $opt];
    }
}
