<?php

namespace App\Controllers\Admin;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Daftar pilihan yang dapat diatur admin: ubah nama, tambah, hapus (bila tidak dipakai), dan urutan.
 *  - data/pegawai/kelompok  → kelompok pegawai (employees.grp)
 *  - data/pengaduan/jenis   → jenis data pengawasan (complaints.kind)
 *  - data/banner/kategori    → kategori Banner Lain-lain (banners.cat)
 */
class OptionLists extends AdminController
{
    private const LISTS = [
        'pegawai' => [
            'path' => 'data/pegawai/kelompok', 'setting' => 'employee_groups', 'fn' => 'employee_groups',
            'table' => 'employees', 'col' => 'grp', 'max' => 20, 'locked' => [],
            'title' => 'Kelola Kelompok Pegawai', 'noun' => 'kelompok', 'unit' => 'pegawai', 'icon' => 'bi-diagram-3',
            'intro' => 'Kelompok dipakai untuk mengelompokkan pegawai di halaman Profil Pejabat dan Pegawai. Urutan di bawah ini = urutan tampil di website.',
            'placeholder' => 'mis. Hakim Ad Hoc',
            'note' => 'Urutan pegawai di dalam satu kelompok diatur lewat isian Urutan pada data masing-masing pegawai.',
        ],
        'banner' => [
            'path' => 'data/banner/kategori', 'setting' => 'banner_categories', 'fn' => 'banner_categories',
            'table' => 'banners', 'col' => 'cat', 'max' => 20, 'locked' => [],
            'title' => 'Kelola Kategori Banner', 'noun' => 'kategori', 'unit' => 'banner', 'icon' => 'bi-tags',
            'intro' => 'Setiap kategori dapat ditampilkan sebagai satu kotak "Banner Bergilir" di Beranda (Tampilan Beranda → Tambah Tampilan → Banner Bergilir), mis. Pengumuman, Pengumuman Pengadaan, Informasi Layanan.',
            'placeholder' => 'mis. Informasi Layanan',
            'note' => 'Kategori yang masih berisi banner tidak dapat dihapus; pindahkan dulu bannernya ke kategori lain. Mengganti nama kategori tidak memindahkan banner.',
        ],
        'pengaduan' => [
            'path' => 'data/pengaduan/jenis', 'setting' => 'complaint_kinds', 'fn' => 'complaint_kinds',
            'table' => 'complaints', 'col' => 'kind', 'max' => 10, 'locked' => ['pengaduan', 'hukdis'],
            'title' => 'Kelola Jenis Data Pengawasan', 'noun' => 'jenis', 'unit' => 'data', 'icon' => 'bi-tags',
            'intro' => 'Jenis dipakai untuk memilah data Pengaduan & Hukuman Disiplin. Jenis yang ditampilkan di tiap halaman (beserta urutannya mengikuti daftar ini) dipilih di Halaman → Ubah Halaman.',
            'placeholder' => 'mis. Rekapitulasi Pengawasan Bidang',
            'note' => 'Dua jenis bawaan (Rekapitulasi Pengaduan dan Hukuman Disiplin) wajib menurut SK Badilag sehingga hanya dapat diganti namanya.',
        ],
    ];

    private array $def;
    private string $key;

    private function load(string $key): void
    {
        if (! isset(self::LISTS[$key])) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->key = $key;
        $this->def = self::LISTS[$key];
        $this->authorize(config('AdminResources')->resources[$key]['roles'] ?? []);
        $this->requireTable($this->def['table']);
    }

    private function items(): array
    {
        return ($this->def['fn'])();
    }

    /** @return array<string,int> jumlah data per pilihan */
    private function counts(): array
    {
        $out = [];
        $c   = $this->def['col'];
        foreach ($this->db->table($this->def['table'])->select("{$c} AS k, COUNT(*) AS n")->groupBy($c)->get()->getResultArray() as $r) {
            $out[(string) $r['k']] = (int) $r['n'];
        }

        return $out;
    }

    public function index(string $key)
    {
        $this->load($key);

        return $this->view('option_list', [
            'title' => $this->def['title'], 'def' => $this->def, 'listKey' => $key,
            'items' => $this->items(), 'counts' => $this->counts(),
        ]);
    }

    public function save(string $key)
    {
        $this->load($key);
        $d      = $this->def;
        $keys   = array_values((array) $this->request->getPost('key'));
        $labels = array_values((array) $this->request->getPost('label'));
        $counts = $this->counts();
        $items  = $this->items();
        $known  = $items + $counts;

        $out  = [];
        $seen = [];
        foreach ($labels as $i => $label) {
            $label = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $label)));
            if ($label === '') {
                continue;
            }
            $label = mb_substr($label, 0, 80);
            $k     = (string) ($keys[$i] ?? '');
            // kunci lama dipertahankan (data tetap di pilihannya); baris baru dibuatkan kunci dari namanya
            if (! preg_match('/^[a-z0-9-]{1,' . $d['max'] . '}$/', $k) || ! array_key_exists($k, $known) || isset($seen[$k])) {
                $k = $this->newKey($label, $seen + $known);
            }
            $seen[$k] = true;
            $out[]    = ['key' => $k, 'label' => $label];
        }
        if (! $out) {
            return redirect()->back()->with('error', 'Minimal harus ada satu ' . $d['noun'] . '.');
        }
        if (count($out) > 50) {
            return redirect()->back()->with('error', 'Maksimal 50 ' . $d['noun'] . '.');
        }
        $lockedGone = array_values(array_filter($d['locked'], static fn ($k) => ! isset($seen[$k])));
        if ($lockedGone) {
            return redirect()->back()->with('error', ucfirst($d['noun']) . ' bawaan "' . implode('", "', array_map(static fn ($k) => $items[$k] ?? $k, $lockedGone))
                . '" wajib ada dan tidak dapat dihapus (boleh diganti namanya).');
        }
        $missed = [];
        foreach ($counts as $k => $n) {
            if ($n > 0 && ! isset($seen[$k])) {
                $missed[] = '"' . ($items[$k] ?? $k) . '" (' . $n . ' ' . $d['unit'] . ')';
            }
        }
        if ($missed) {
            return redirect()->back()->with('error', ucfirst($d['noun']) . ' ' . implode(', ', $missed)
                . ' masih dipakai, jadi tidak dapat dihapus. Pindahkan dulu datanya ke ' . $d['noun'] . ' lain.');
        }

        service('siteSettings')->set([$d['setting'] => json_encode($out, JSON_UNESCAPED_UNICODE)]);
        $this->log('Ubah', $d['title'] . ': ' . implode(', ', array_column($out, 'label')));
        $this->flushPublic();

        return redirect()->to(admin_url($d['path']))->with('success', ucfirst($d['noun']) . ' disimpan.');
    }

    private function newKey(string $label, array $taken): string
    {
        $max  = $this->def['max'];
        $base = trim(substr(url_title($label, '-', true), 0, $max), '-') ?: 'jenis';
        $k    = $base;
        for ($n = 2; isset($taken[$k]); $n++) {
            $k = rtrim(substr($base, 0, $max - strlen((string) $n) - 1), '-') . '-' . $n;
        }

        return $k;
    }
}
