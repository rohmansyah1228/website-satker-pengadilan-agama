<?php

namespace App\Controllers\Admin;

use App\Libraries\PageBlocks;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** Halaman (konten statis + modul). Halaman wajib SK: slug, bagian & modul dikunci. */
class Pages extends AdminController
{
    private function sections(): array
    {
        $out = [];
        foreach (config('SiteStructure')->sections as $k => $s) {
            if (can($s['roles'])) {
                $out[$k] = $s['label'];
            }
        }
        if (can([])) {
            $out['informasi'] = 'Informasi Lainnya';
        }

        return $out;
    }

    /** Calon induk: halaman yang bukan sub-halaman (satu tingkat), dikelompokkan per bagian. */
    private function parentOptions(?int $id): array
    {
        $labels = config('SiteStructure')->sections;
        $out    = [];
        foreach ($this->db->table('pages')->select('id, section, title')->where('parent_id', null)->orderBy('section')->orderBy('title')->get()->getResultArray() as $p) {
            if ((int) $p['id'] === (int) $id) {
                continue;
            }
            $out[$labels[$p['section']]['label'] ?? ($p['section'] === 'informasi' ? 'Informasi Lainnya' : $p['section'])][$p['id']] = $p['title'];
        }

        return $out;
    }

    private function find(int $id): array
    {
        $p = $this->db->table('pages')->where('id', $id)->get()->getRowArray();
        if (! $p || ! array_key_exists($p['section'], $this->sections())) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $p;
    }

    public function index()
    {
        $sections = $this->sections();
        if (! $sections) {
            $this->authorize(['__none__']);
        }
        $rows = $this->db->table('pages')->whereIn('section', array_keys($sections))->orderBy('section')->orderBy('id')->get()->getResultArray();
        $ids  = array_column($rows, 'id');
        $kids = [];
        foreach ($rows as $r) {
            // sub-halaman tampil di bawah induknya (bila induknya terlihat oleh pengguna ini)
            if (! empty($r['parent_id']) && in_array($r['parent_id'], $ids, false)) {
                $kids[(int) $r['parent_id']][] = $r;
            }
        }
        $by = [];
        foreach ($rows as $r) {
            if (! empty($r['parent_id']) && in_array($r['parent_id'], $ids, false)) {
                continue;
            }
            $by[$r['section']][] = $r;
        }
        $criteria = [];
        foreach (config('SiteStructure')->criteria as $c) {
            if ($c[3]) {
                $criteria[$c[3]][] = $c[0];
            }
        }

        return $this->view('pages/index', ['title' => 'Halaman', 'sections' => $sections, 'grouped' => $by, 'children' => $kids, 'criteria' => $criteria]);
    }

    public function create()
    {
        if (! $this->sections()) {
            $this->authorize(['__none__']);
        }

        return $this->form(['section' => array_key_first($this->sections()), 'status' => 'published', 'module' => '', 'is_required' => 0], null);
    }

    public function edit(int $id)
    {
        return $this->form($this->find($id), $id);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($id);
    }

    public function delete(int $id)
    {
        $p = $this->find($id);
        if ($p['is_required'] && ! sk_unlocked()) {
            return redirect()->back()->with('error', 'Halaman wajib SK tidak dapat dihapus. Buka kuncinya dulu di Pengaturan → Keamanan bila SK berubah.');
        }
        $this->db->table('menus')->where(['type' => 'page', 'page_id' => $id])->delete();
        service('uploader')->deleteImage($p['image']);
        foreach ((new PageBlocks())->images((new PageBlocks())->decode($p)) as $img) {
            service('uploader')->deleteImage($img);
        }
        if (page_parent_ready()) {
            $this->db->table('pages')->where('parent_id', $id)->update(['parent_id' => null]);
        }
        $this->db->table('pages')->where('id', $id)->delete();
        $this->log('hapus', 'Halaman: ' . $p['title']);
        $this->flushPublic();

        return redirect()->to(admin_url('halaman'))->with('success', 'Halaman dihapus beserta tautan menunya.');
    }

    /** Modul halaman → data di menu samping (app/Config/AdminResources.php) */
    public const MODULE_RESOURCES = [
        'documents' => 'dokumen', 'survei' => 'dokumen', 'pegawai' => 'pegawai', 'yurisdiksi' => 'wilayah',
        'jadwal' => 'jadwal-sidang', 'ghaib' => 'panggilan-ghaib', 'statistik' => 'statistik-perkara', 'lhkpn' => 'lhkpn',
        'akses_informasi' => 'akses-informasi', 'pengaduan' => 'pengaduan', 'hukdis' => 'pengaduan', 'agenda' => 'agenda',
    ];

    /**
     * Data modul yang tampil di halaman ini — sama persis dengan data di menu samping,
     * sehingga menambah/mengubah dari Ubah Halaman otomatis tampil di menu tersebut.
     */
    private function moduleData(array $page, int $id): ?array
    {
        $module = (string) ($page['module'] ?? '');
        if ($module === 'kontak' || $module === 'ecourt') {
            return can([]) ? ['settings' => true, 'title' => $module === 'kontak' ? 'Alamat & Kontak' : 'Tautan e-Court'] : null;
        }
        $key = self::MODULE_RESOURCES[$module] ?? null;
        $res = $key ? (config('AdminResources')->resources[$key] ?? null) : null;
        if (! $res || ! can($res['roles'])) {
            return null;
        }
        $back = admin_url('halaman/' . $id) . '#data-modul';
        $b    = $this->db->table($res['table']);
        $adds = [];
        if ($res['table'] === 'documents') {
            $codes = array_filter(explode(',', (string) $page['module_param']));
            $types = $codes ? $this->db->table('doc_types')->whereIn('code', $codes)->orderBy('sort')->get()->getResultArray() : [];
            $b->whereIn('doc_type_id', $types ? array_column($types, 'id') : [0]);
            foreach ($types as $t) {
                $adds[] = ['label' => $t['name'], 'url' => admin_url('data/dokumen/baru') . '?' . http_build_query(['jenis' => $t['id'], 'kembali' => $back])];
            }
        } else {
            if ($res['table'] === 'complaints') {
                $b->whereIn('kind', \App\Libraries\ModuleData::complaintKinds($module, (string) $page['module_param']));
            }
            $adds[] = ['label' => $res['singular'], 'url' => admin_url("data/{$key}/baru") . '?' . http_build_query(['kembali' => $back])];
        }
        $order = $res['order'] ?? ['id', 'DESC'];
        for ($i = 0; $i < count($order); $i += 2) {
            $b->orderBy($order[$i], $order[$i + 1]);
        }
        $total = (clone $b)->countAllResults(false);
        $rows  = $b->orderBy('id', 'DESC')->get(100)->getResultArray();

        $lookups = [];
        foreach ($res['fields'] as $name => $f) {
            if (isset($f['source'])) {
                [$t, $k, $l]    = $f['source'];
                $lookups[$name] = array_column($this->db->table($t)->select("{$k}, {$l}")->get()->getResultArray(), $l, $k);
            }
        }

        return ['key' => $key, 'res' => $res, 'rows' => $rows, 'total' => $total, 'lookups' => $lookups, 'back' => $back, 'adds' => $adds,
            'manage' => admin_url("data/{$key}")];
    }

    private function form(array $page, ?int $id, array $errors = [])
    {
        $crit = [];
        if ($id) {
            foreach (config('SiteStructure')->criteria as $c) {
                if ($c[3] === $page['section'] . '/' . $page['slug']) {
                    $crit[] = $c;
                }
            }
        }

        $pb     = new PageBlocks();
        $blocks = isset($page['blocks_json']) ? (json_decode((string) $page['blocks_json'], true) ?: []) : $pb->decode($page);

        return $this->view('pages/form', [
            'blocks' => $blocks, 'moduleData' => $id ? $this->moduleData($page, $id) : null, 'blockTypes' => PageBlocks::TYPES, 'sizes' => PageBlocks::SIZES, 'aligns' => PageBlocks::ALIGNS,
            'pageBuilder' => true,
            'title' => $id ? 'Ubah Halaman' : 'Halaman Baru', 'page' => $page, 'id' => $id, 'errors' => $errors,
            'sections' => $this->sections(), 'modules' => config('SiteStructure')->modules, 'criteria' => $crit,
            'parents' => page_parent_ready() ? $this->parentOptions($id) : null, 'childCount' => $id && page_parent_ready() ? $this->db->table('pages')->where('parent_id', $id)->countAllResults() : 0,
            'docTypes' => $this->db->table('doc_types')->orderBy('sort')->get()->getResultArray(),
            'richtext' => true,
        ]);
    }

    private function save(?int $id)
    {
        $old      = $id ? $this->find($id) : ['is_required' => 0, 'image' => null];
        $required = (bool) $old['is_required'] && ! sk_unlocked();
        $post     = $this->request->getPost();

        $rules = [
            'title'            => ['label' => 'Judul', 'rules' => 'required|max_length[255]'],
            'status'           => ['label' => 'Status', 'rules' => 'required|in_list[published,draft]'],
            'meta_description' => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[255]'],
        ];
        if (! $required) {
            $rules['section'] = ['label' => 'Bagian', 'rules' => 'required|in_list[' . implode(',', array_keys($this->sections())) . ']'];
            $rules['slug']    = ['label' => 'Alamat (slug)', 'rules' => 'permit_empty|alpha_dash|max_length[120]'];
            $rules['module']  = ['label' => 'Modul', 'rules' => 'permit_empty|in_list[' . implode(',', array_filter(array_keys(config('SiteStructure')->modules))) . ']'];
        }
        if (! $this->validateData($post, $rules)) {
            return $this->form(array_merge($old, $post), $id, $this->validator->getErrors());
        }

        // induk halaman (opsional, satu tingkat)
        $parentId = page_parent_ready() ? ((int) ($post['parent_id'] ?? 0) ?: null) : null;
        if ($parentId !== null) {
            $par = $this->db->table('pages')->select('id, parent_id')->where('id', $parentId)->get()->getRowArray();
            $err = ! $par ? 'Halaman induk tidak ditemukan.'
                : ($id && $parentId === $id ? 'Halaman tidak bisa menjadi induk bagi dirinya sendiri.'
                : (! empty($par['parent_id']) ? 'Halaman induk yang dipilih sendiri adalah sub-halaman. Pilih halaman tingkat atas.'
                : ($id && $this->db->table('pages')->where('parent_id', $id)->countAllResults() ? 'Halaman ini sudah menjadi induk bagi halaman lain, jadi tidak bisa menjadi sub-halaman.' : null)));
            if ($err) {
                return $this->form(array_merge($old, $post), $id, ['parent_id' => $err]);
            }
        }

        $data = [
            'title'            => trim($post['title']),
            'status'           => $required ? 'published' : $post['status'],
            'meta_description' => trim((string) ($post['meta_description'] ?? '')),
            'updated_by'       => $this->user['id'],
            'updated_at'       => date('Y-m-d H:i:s'),
        ];
        if (page_parent_ready()) {
            $data['parent_id'] = $parentId;
        }
        if (! $required) {
            $data['section']      = $post['section'];
            $data['slug']         = strtolower($post['slug'] ?: url_title($post['title'], '-', true)) ?: 'halaman';
            $data['module']       = $post['module'] ?? '';
            $data['module_param'] = $data['module'] === 'documents' || $data['module'] === 'survei' ? implode(',', (array) ($post['doc_codes'] ?? []))
                : ($data['module'] === 'pegawai' ? $this->employeeParam($post)
                : (in_array($data['module'], ['pengaduan', 'hukdis'], true) ? $this->complaintParam($post)
                : ($data['module'] === 'agenda' ? \App\Libraries\Agenda::paramFromPost($post) : '')));

            $dup = $this->db->table('pages')->where(['section' => $data['section'], 'slug' => $data['slug']]);
            if ($id) {
                $dup->where('id !=', $id);
            }
            if ($dup->countAllResults() || in_array($data['slug'], ['baru'], true)) {
                return $this->form(array_merge($old, $post), $id, ['slug' => 'Alamat halaman sudah dipakai pada bagian ini.']);
            }
        } elseif ($old['module'] === 'pegawai') {
            $data['module_param'] = $this->employeeParam($post);
        } elseif (in_array($old['module'], ['pengaduan', 'hukdis'], true)) {
            $data['module_param'] = $this->complaintParam($post);
        } elseif ($old['module'] === 'documents' && isset($post['doc_codes'])) {
            // halaman wajib: jenis dokumen bawaan tetap, boleh ditambah jenis lain
            $base                 = array_filter(explode(',', (string) $old['module_param']));
            $data['module_param'] = implode(',', array_unique(array_merge($base, (array) $post['doc_codes'])));
        }

        if ((($data['module'] ?? $old['module'] ?? '') === 'pegawai') && ($post['employee_view'] ?? '') === 'simtepa'
            && ! \App\Libraries\SimtepaStructure::codeFromUrl((string) ($post['simtepa_url'] ?? ''))) {
            return $this->form(array_merge($old, $post), $id, ['simtepa_url' => 'Tautan SIMTEPA tidak dikenali. Salin tautan Struktur Organisasi atau profil dari SIMTEPA, mis. https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/kode-satker']);
        }

        // ---- isi halaman (blok) ----
        $pb       = new PageBlocks();
        $raw      = (string) ($post['blocks_json'] ?? '[]');
        $decoded  = strlen($raw) <= 4_000_000 ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return $this->form(array_merge($old, $post), $id, ['blocks' => 'Isi halaman tidak terbaca. Muat ulang halaman lalu coba lagi.']);
        }
        $oldImages = $id ? $pb->images($pb->decode($old)) : [];
        $newFiles  = [];
        [$blocks, $blockErrors] = $pb->sanitize($decoded, $oldImages, function (string $key) use (&$newFiles): ?string {
            $f = $this->request->getFile('block_file.' . $key);
            if (! $f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                return null;
            }

            return $newFiles[] = service('uploader')->storeImage($f, 1600);
        });
        $dropNew = static function () use (&$newFiles): void {
            foreach ($newFiles as $f) {
                service('uploader')->deleteImage($f);
            }
        };
        if ($blockErrors) {
            $dropNew();

            return $this->form(array_merge($old, $post), $id, $blockErrors);
        }
        $data['blocks']  = json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $data['content'] = $pb->searchText($blocks);

        $file = $this->request->getFile('image');
        try {
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $data['image'] = service('uploader')->storeImage($file, 1600);
                service('uploader')->deleteImage($old['image']);
            } elseif (! empty($post['image__remove'])) {
                service('uploader')->deleteImage($old['image']);
                $data['image'] = null;
            }
        } catch (RuntimeException $e) {
            $dropNew();

            return $this->form(array_merge($old, $post), $id, ['image' => $e->getMessage()]);
        }
        foreach (array_diff($oldImages, $pb->images($blocks)) as $unused) {
            service('uploader')->deleteImage($unused);
        }

        if ($id) {
            // URL berubah → simpan redirect 301 agar tautan lama (mis. yang sudah diinput ke SINOVA) tetap berfungsi
            if (! $required && ($old['section'] !== $data['section'] || $old['slug'] !== $data['slug'])) {
                $oldPath = "/{$old['section']}/{$old['slug']}";
                $newPath = "/{$data['section']}/{$data['slug']}";
                $this->db->table('redirects')->where('old_path', $newPath)->delete();
                $this->db->table('redirects')->where('new_path', $oldPath)->update(['new_path' => $newPath]);
                $this->db->table('redirects')->where('old_path', $oldPath)->delete();
                $this->db->table('redirects')->insert(['old_path' => $oldPath, 'new_path' => $newPath, 'created_at' => date('Y-m-d H:i:s')]);
            }
            $this->db->table('pages')->where('id', $id)->update($data);
            $this->log('ubah', 'Halaman: ' . $data['title']);
        } else {
            $data['created_at']  = $data['updated_at'];
            $data['is_required'] = 0;
            $this->db->table('pages')->insert($data);
            $id = (int) $this->db->insertID();
            $this->log('tambah', 'Halaman: ' . $data['title']);
            if (! empty($post['add_to_menu'])) {
                $parent = $this->db->table('menus')->where(['type' => 'section', 'section' => $data['section']])->get()->getRowArray();
                $sort   = (int) ($this->db->table('menus')->selectMax('sort')->where('parent_id', $parent['id'] ?? null)->get()->getRow()->sort ?? 0);
                $this->db->table('menus')->insert(['parent_id' => $parent['id'] ?? null, 'label' => $data['title'], 'type' => 'page', 'page_id' => $id, 'sort' => $sort + 1, 'is_active' => 1]);
            }
        }
        // Nilai survei (IKM/IPKP/IPAK) diisi langsung dari halaman Survei → disimpan ke Pengaturan
        $survey = $post['survey'] ?? null;
        if (is_array($survey) && ($data['module'] ?? $old['module'] ?? '') === 'survei' && can([])) {
            $vals = [];
            foreach (['ikm' => 40, 'ipkp' => 40, 'ipak' => 40, 'survey_period' => 80, 'survey_url' => 500] as $k => $max) {
                if (array_key_exists($k, $survey)) {
                    $vals[$k] = mb_substr(trim((string) $survey[$k]), 0, $max);
                }
            }
            if (($vals['survey_url'] ?? '') !== '' && ! preg_match('#^https?://[^\s<>"]+$#i', $vals['survey_url'])) {
                unset($vals['survey_url']); // bukan alamat web → abaikan
                session()->setFlashdata('error', 'Tautan Website Survei tidak valid (awali dengan https://). Nilai lain tetap tersimpan.');
            }
            if ($vals && array_diff_assoc($vals, array_map(static fn ($k) => setting($k), array_combine(array_keys($vals), array_keys($vals))))) {
                service('siteSettings')->set($vals);
                $this->log('ubah', 'Nilai survei (dari halaman ' . $data['title'] . ')');
            }
        }
        $this->flushPublic();

        if ($this->request->getPost('_after') === 'view') {
            $p = $this->db->table('pages')->where('id', $id)->get()->getRowArray();

            return redirect()->to(site_url("{$p['section']}/{$p['slug']}"));
        }

        return redirect()->to(admin_url('halaman/' . $id))->with('success', 'Halaman tersimpan.');
    }

    /** Jenis data pengawasan yang dicentang di Ubah Halaman (hanya jenis yang dikenal), urut sesuai Kelola Jenis. */
    private function complaintParam(array $post): string
    {
        $chosen = array_map('strval', (array) ($post['complaint_kinds'] ?? []));

        return implode(',', array_filter(array_keys(complaint_kinds()), static fn ($k) => in_array($k, $chosen, true)));
    }

    /** Tampilan modul pegawai: '' (kartu), 'tabel', atau 'simtepa:{kode satker}'. */
    private function employeeParam(array $post): string
    {
        $v = (string) ($post['employee_view'] ?? '');
        if ($v === 'simtepa') {
            $code = \App\Libraries\SimtepaStructure::codeFromUrl((string) ($post['simtepa_url'] ?? ''));

            return $code ? 'simtepa:' . $code : '';
        }

        return $v === 'tabel' ? 'tabel' : '';
    }
}
