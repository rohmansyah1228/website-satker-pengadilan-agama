<?php

use App\Libraries\SiteSettings;

if (! function_exists('setting')) {
    /** Ambil nilai pengaturan situs. */
    function setting(string $key, string $default = ''): string
    {
        $v = service('siteSettings')->get($key);

        return ($v === null || $v === '') ? $default : $v;
    }
}

if (! function_exists('is_pta')) {
    function is_pta(): bool
    {
        return setting('court_level', 'pa') === 'pta';
    }
}

if (! function_exists('asset')) {
    /** URL aset publik dengan versi berdasarkan waktu ubah berkas (cache busting). */
    function asset(string $path): string
    {
        $file = FCPATH . ltrim($path, '/');
        $v    = is_file($file) ? '?v=' . filemtime($file) : '';

        return base_url(ltrim($path, '/')) . $v;
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path): string
    {
        return $path ? base_url(ltrim($path, '/')) : '';
    }
}

if (! function_exists('file_url')) {
    /** URL unduh berkas tersimpan (PDF) berdasarkan id tabel files. */
    function file_url(?int $fileId): string
    {
        if (! $fileId) {
            return '';
        }
        $f = service('uploader')->find($fileId);

        return $f ? site_url('berkas/' . $f['uuid']) : '';
    }
}

if (! function_exists('link_url')) {
    /** Ubah URL relatif (/profil/visi-misi) menjadi absolut; URL luar dibiarkan. */
    function link_url(?string $url): string
    {
        // Token pengaturan, mis. {sipp_url}, {ecourt_url}, {direktori_url}, {siwas_url}, {survey_url}
        $url = preg_replace_callback('/\{([a-z_]+)\}/', static fn ($m) => setting($m[1]), trim((string) $url));
        if ($url === '' || $url === null) {
            return '#';
        }
        if (preg_match('#^(https?:)?//#i', $url) || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
            return $url;
        }

        return site_url(ltrim($url, '/'));
    }
}

if (! function_exists('is_external')) {
    function is_external(?string $url): bool
    {
        return (bool) preg_match('#^(https?:)?//#i', trim((string) $url))
            && ! str_starts_with(trim((string) $url), rtrim(base_url(), '/'));
    }
}

if (! function_exists('bulan_id')) {
    function bulan_id(int $m): string
    {
        return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$m] ?? '';
    }
}

if (! function_exists('tanggal_id')) {
    /** 2026-11-19 → 19 November 2026 (opsional dengan nama hari). */
    function tanggal_id(?string $date, bool $withDay = false): string
    {
        if (! $date) {
            return '';
        }
        $t = strtotime($date);
        if ($t === false) {
            return '';
        }
        $s = date('j', $t) . ' ' . bulan_id((int) date('n', $t)) . ' ' . date('Y', $t);
        if ($withDay) {
            $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $s    = $days[(int) date('w', $t)] . ', ' . $s;
        }

        return $s;
    }
}

if (! function_exists('format_bytes')) {
    function format_bytes(int $b): string
    {
        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB';
    }
}

if (! function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        return site_url(trim(config('App')->adminPath ?? 'panel-satker', '/') . '/' . ltrim($path, '/'));
    }
}

if (! function_exists('admin_user')) {
    function admin_user(): ?array
    {
        return service('adminAuth')->user();
    }
}

if (! function_exists('sk_unlocked')) {
    /** True bila kunci halaman/menu wajib SK sedang dibuka (Pengaturan → Keamanan) untuk menyesuaikan SK baru. */
    function sk_unlocked(): bool
    {
        return setting('sk_unlock') === '1';
    }
}

if (! function_exists('can')) {
    /** Cek apakah pengguna admin aktif memiliki salah satu peran. superadmin & admin selalu boleh kecuali dibatasi. */
    function can(array $roles, bool $superOnly = false): bool
    {
        $u = admin_user();
        if (! $u) {
            return false;
        }
        if ($u['role'] === 'superadmin') {
            return true;
        }
        if ($superOnly) {
            return false;
        }

        return $u['role'] === 'admin' || in_array($u['role'], $roles, true);
    }
}

if (! function_exists('plain_excerpt')) {
    function plain_excerpt(?string $html, int $len = 160): string
    {
        $html = preg_replace('#<(/(p|li|h[1-6]|div|blockquote|tr)|br\s*/?)>#i', ' $0', (string) $html);
        $t    = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));

        return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len)) . '…' : $t;
    }
}

if (! function_exists('content_collapse_urls')) {
    /**
     * Alamat situs di dalam isi (gambar/tautan dari editor) disimpan sebagai penanda {{SITE_URL}}/,
     * lalu diganti dengan alamat terkini saat ditampilkan — isi tetap benar bila domain/folder berubah.
     */
    function content_collapse_urls(string $html): string
    {
        $base = rtrim(base_url(), '/') . '/';
        $alt  = str_starts_with($base, 'https://') ? 'http://' . substr($base, 8) : 'https://' . substr($base, 7);

        return str_replace([$base, $alt], '{{SITE_URL}}/', $html);
    }
}

if (! function_exists('content_expand_urls')) {
    function content_expand_urls(string $html): string
    {
        return str_contains($html, '{{SITE_URL}}/') ? str_replace('{{SITE_URL}}/', rtrim(base_url(), '/') . '/', $html) : $html;
    }
}

if (! function_exists('html_has_content')) {
    /** Isi HTML tidak kosong: ada tulisan, atau gambar/iframe/video/tabel/garis (mis. blok yang hanya berisi iframe). */
    function html_has_content(string $html): bool
    {
        return trim(strip_tags($html, '<img><iframe><video><audio><table><hr><embed><object><svg>')) !== '';
    }
}

if (! function_exists('content_fix_local_urls')) {
    /**
     * Tautan/gambar di isi yang menunjuk ke komputer lokal (http://localhost/website-satker/…, 127.0.0.1, ::1 —
     * biasanya dibuat saat website masih di XAMPP) diarahkan ke alamat situs yang sedang dipakai.
     * Folder XAMPP di depan jalur (mis. /website-satker/ atau /public/) dibuang.
     */
    function content_fix_local_urls(string $html): string
    {
        if (stripos($html, 'localhost') === false && ! str_contains($html, '127.0.0.1') && ! str_contains($html, '[::1]')) {
            return $html;
        }
        static $known = null;
        if ($known === null) {
            $known = array_merge(array_keys(config('SiteStructure')->sections ?? []), ['berita', 'cari', 'galeri-prestasi', 'galeri-video',
                'pengumuman-badilag-ma', 'berkas', 'uploads', 'assets', 'api', trim((string) config('App')->adminPath ?? '', '/')]);
            $known = array_values(array_filter(array_map('strtolower', $known)));
        }
        $base = rtrim(base_url(), '/') . '/';

        return (string) preg_replace_callback(
            '~(\b(?:href|src|data-src|poster)\s*=\s*)(["\'])\s*(?:https?:)?/*(?:https?:?/+)?(?:localhost|127\.0\.0\.1|\[::1\])(:\d{1,5})?(/[^"\'\s]*)?\2~i',
            static function (array $m) use ($known, $base): string {
                $port  = $m[3] ?? '';
                $path  = $m[4] ?? '';
                $rest  = '';
                if (preg_match('~^([^?#]*)([?#].*)?$~', $path, $p)) {
                    $path = $p[1];
                    $rest = $p[2] ?? '';
                }
                $segs = array_values(array_filter(explode('/', $path), static fn ($x) => $x !== ''));
                // XAMPP: http://localhost/<folder website>/… → buang <folder website> (dan /public/ sesudahnya).
                // "php spark serve" (ada nomor port) tidak memakai folder, jadi jalurnya dipakai apa adanya.
                if ($port === '' && $segs && ! in_array(strtolower($segs[0]), $known, true)) {
                    array_shift($segs);
                }
                if ($segs && strtolower($segs[0]) === 'public') {
                    array_shift($segs);
                }

                return $m[1] . $m[2] . $base . implode('/', $segs) . (str_ends_with($path, '/') && $segs ? '/' : '') . $rest . $m[2];
            },
            $html
        );
    }
}

if (! function_exists('is_local_host')) {
    /** Website sedang dibuka dari komputer lokal (XAMPP)? */
    function is_local_host(): bool
    {
        $h = strtolower((string) parse_url(base_url(), PHP_URL_HOST));

        return $h === '' || in_array($h, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }
}

if (! function_exists('url_scheme_ok')) {
    /**
     * Tautan isian admin hanya boleh http(s), mailto:, tel:, jalur lokal "/…", "#…", "?…" atau token "{…}".
     * Menolak javascript:, data:, vbscript: dsb. (termasuk yang disamarkan dengan spasi/tab/baris baru).
     */
    function url_scheme_ok(string $u): bool
    {
        $t = preg_replace('/[\x00-\x20\x7f]+/', '', $u);
        if ($t === '' || ! preg_match('#^([a-z][a-z0-9+.\-]*):#i', $t, $m)) {
            return true; // tanpa skema: jalur relatif / domain tanpa https:// / token
        }

        return in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true);
    }
}

if (! function_exists('safe_href')) {
    /** Untuk ditampilkan di href: tautan berskema berbahaya diganti "#". */
    function safe_href(?string $u): string
    {
        $u = (string) $u;

        return url_scheme_ok($u) ? $u : '#';
    }
}

if (! function_exists('favicon_tags')) {
    /** Ikon tab browser = logo satker yang diunggah (Pengaturan), sama di situs publik & panel admin. */
    function favicon_tags(): string
    {
        $path = '';
        try {
            $path = (string) setting('logo');
        } catch (\Throwable $e) {
            // basis data belum siap (mis. saat pemasangan)
        }
        if ($path !== '' && is_file(FCPATH . ltrim($path, '/'))) {
            $url = media_url($path) . '?v=' . filemtime(FCPATH . ltrim($path, '/'));
        } else {
            $path = 'assets/img/logo-default.svg';
            $url  = base_url($path);
        }
        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'ico' => 'image/x-icon', default => '',
        };
        $t = $type ? ' type="' . $type . '"' : '';

        return '<link rel="icon" href="' . esc($url) . '"' . $t . '>' . "\n    "
            . '<link rel="apple-touch-icon" href="' . esc($url) . '">' . "\n";
    }
}

if (! function_exists('survey_category')) {
    /**
     * Kategori nilai survei (skala 1,00–4,00):
     *   1,00–2,5996 Tidak Baik · 2,60–3,0640 Kurang Baik · 3,0644–3,532 Baik · 3,5324–4,00 Sangat Baik.
     * Nilai skala 100 (mis. IKM 92,40) dikonversi dulu (÷ 25). IPAK memakai sebutan "Bersih".
     */
    function survey_category(string $value, string $kind = 'ikm'): string
    {
        $v = str_replace([' ', ','], ['', '.'], trim($value));
        if (substr_count($v, '.') > 1) {
            $v = preg_replace('/\.(?=.*\.)/', '', $v); // 1.234,56 → 1234.56
        }
        if ($v === '' || ! is_numeric($v)) {
            return '';
        }
        $n = (float) $v;
        if ($n > 4) {
            $n /= 25; // skala 25–100 → 1–4
        }
        if ($n <= 0 || $n > 4.0001) {
            return '';
        }
        $label = $n < 2.60 ? 'Tidak Baik' : ($n < 3.0644 ? 'Kurang Baik' : ($n < 3.5324 ? 'Baik' : 'Sangat Baik'));

        return strtolower($kind) === 'ipak' ? str_replace('Baik', 'Bersih', $label) : $label;
    }
}

if (! function_exists('footer_links_default')) {
    /** Teks bawaan "Tautan Ekosistem Peradilan" (satu tautan per baris: Nama | URL). */
    function footer_links_default(): string
    {
        return "Mahkamah Agung RI | https://www.mahkamahagung.go.id\n"
            . "Ditjen Badan Peradilan Agama | https://badilag.mahkamahagung.go.id\n"
            . "JDIH Mahkamah Agung RI | https://jdih.mahkamahagung.go.id\n"
            . 'SIWAS Mahkamah Agung RI | ' . (setting('siwas_url') ?: 'https://siwas.mahkamahagung.go.id');
    }
}

if (! function_exists('parse_footer_links')) {
    /**
     * Uraikan teks tautan (satu per baris "Nama | URL"). Baris tidak sah diabaikan, atau dicatat di $errors.
     * @return list<array{0:string,1:string}>
     */
    function parse_footer_links(string $text, ?array &$errors = null): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $i => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $url   = $parts[1] ?? '';
            $local = (bool) preg_match('#^/(?!/)[A-Za-z0-9\-._~/%?=&\#]*$#', $url); // halaman website ini, mis. /layanan-hukum/jadwal-sidang
            if ($parts[0] === '' || (! $local && (! preg_match('#^https?://#i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)))) {
                $errors[] = 'baris ' . ($i + 1) . ' (' . mb_substr($line, 0, 60) . ') harus berformat Nama | https://alamat (atau Nama | /alamat-halaman)';
                continue;
            }
            $out[] = [mb_substr($parts[0], 0, 80), $url];
        }

        return $out;
    }
}

if (! function_exists('footer_links2')) {
    /** Kolom tautan kedua di kaki halaman (mis. Tautan Ekosistem Pengadilan Agama …); kosong bila tidak dipakai. */
    function footer_links2(): array
    {
        return parse_footer_links((string) setting('footer_links2', ''));
    }
}

if (! function_exists('footer_links')) {
    /** Tautan Ekosistem Peradilan di kaki halaman (bawaan bila belum pernah diatur). */
    function footer_links(): array
    {
        $t = (string) setting('footer_links', '');

        return parse_footer_links(trim($t) !== '' ? $t : footer_links_default());
    }
}


if (! function_exists('option_list')) {
    /**
     * Daftar pilihan yang dapat diatur admin (kunci => nama, sesuai urutan), disimpan di pengaturan $setting sebagai JSON.
     * Kunci di $locked selalu ada (bila terhapus dari pengaturan, ditambahkan kembali dengan nama bawaan).
     */
    function option_list(string $setting, array $default, int $maxKey = 20, array $locked = []): array
    {
        $raw = '';
        try {
            $raw = setting($setting);
        } catch (\Throwable) {
            // database belum siap (mis. saat instalasi) → bawaan
        }
        $out = [];
        foreach ((array) json_decode($raw, true) as $g) {
            $k = is_array($g) ? (string) ($g['key'] ?? '') : '';
            $l = is_array($g) ? trim((string) ($g['label'] ?? '')) : '';
            if (preg_match('/^[a-z0-9-]{1,' . $maxKey . '}$/', $k) && $l !== '' && ! isset($out[$k])) {
                $out[$k] = $l;
            }
        }
        if (! $out) {
            return $default;
        }
        foreach ($locked as $k) {
            $out[$k] ??= $default[$k] ?? $k;
        }

        return $out;
    }
}

if (! function_exists('employee_groups')) {
    /** Kelompok pegawai (kunci => nama) sesuai urutan tampil; diatur di Pejabat & Pegawai → Kelola Kelompok. */
    function employee_groups(): array
    {
        return option_list('employee_groups', config(\Config\SiteStructure::class)->employeeGroups, 20);
    }
}

if (! function_exists('complaint_kinds')) {
    /**
     * Jenis data pengawasan (kunci => nama); diatur di Pengaduan & Hukuman Disiplin → Kelola Jenis.
     * "pengaduan" dan "hukdis" wajib (kriteria SK B4.2/B4.3) sehingga tidak dapat dihapus.
     */
    function complaint_kinds(): array
    {
        return option_list('complaint_kinds', ['pengaduan' => 'Rekapitulasi Pengaduan', 'hukdis' => 'Hukuman Disiplin Hasil Pengawasan'], 10, ['pengaduan', 'hukdis']);
    }
}

if (! function_exists('banner_categories')) {
    /** Kategori Banner Lain-lain (kunci => nama) sesuai urutan; diatur di Banner Lain-lain → Kelola Kategori. */
    function banner_categories(): array
    {
        return option_list('banner_categories', ['pengumuman' => 'Pengumuman', 'pengadaan' => 'Pengumuman Pengadaan'], 20);
    }
}

if (! function_exists('news_archiving')) {
    /** Tombol "Arsipkan" berita aktif (Pengaturan → Tampilan) dan kolomnya sudah ada di database. */
    function news_archiving(): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $ok = (setting('news_archive_button', '0') === '1' || auto_archive_rules() !== [])
                    && db_connect()->fieldExists('is_archived', 'posts');
            } catch (\Throwable) {
                $ok = false;
            }
        }

        return $ok;
    }
}

if (! function_exists('like_text')) {
    /**
     * Kata kunci pencarian untuk LIKE: tanda % dan _ dicari sebagai huruf biasa, bukan "sembarang huruf"
     * (CodeIgniter menambahkan ESCAPE '!' tetapi tidak meloloskan isinya).
     */
    function like_text(string $s): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
    }
}

if (! function_exists('get_int')) {
    /** Angka dari alamat (?tahun=2025); isian berbentuk daftar (?tahun[]=…) atau teks dianggap 0. */
    function get_int(string $key): int
    {
        $v = get_str($key);

        return ctype_digit($v) ? (int) $v : 0;
    }
}

if (! function_exists('articles_enabled')) {
    /**
     * Kanal "Artikel & Makalah" (kategori artikel) aktif? Pengaturan → Tampilan.
     * Belum pernah diatur: aktif bila satker sudah punya artikel (agar artikel lama tidak hilang setelah update).
     */
    function articles_enabled(): bool
    {
        static $on = null;
        if ($on === null) {
            $v = setting('artikel_aktif', '');
            if ($v === '' || $v === null) {
                try {
                    $v = db_connect()->table('posts')->where('category', 'artikel')->countAllResults() > 0 ? '1' : '0';
                } catch (\Throwable) {
                    $v = '1';
                }
            }
            $on = $v === '1';
        }

        return $on;
    }
}

if (! function_exists('public_post_categories')) {
    /** Kategori berita yang tampil untuk pengunjung (tanpa kanal yang dinonaktifkan). */
    function public_post_categories(): array
    {
        $cats = config('SiteStructure')->postCategories;
        if (! articles_enabled()) {
            unset($cats['artikel']);
        }

        return $cats;
    }
}

if (! function_exists('hide_disabled_categories')) {
    /** Sembunyikan berita dari kanal yang dinonaktifkan (mis. Artikel) di semua daftar/pencarian publik. */
    function hide_disabled_categories($builder, string $alias = '')
    {
        if (! articles_enabled()) {
            $builder->where(($alias !== '' ? $alias . '.' : '') . 'category !=', 'artikel');
        }

        return $builder;
    }
}

if (! function_exists('auto_archive_rules')) {
    /**
     * Arsip otomatis per kategori (Pengaturan → Tampilan): [kategori => jumlah bulan setelah terbit].
     *
     * @return array<string, int>
     */
    function auto_archive_rules(): array
    {
        $rules = [];
        foreach (array_keys(config('SiteStructure')->postCategories) as $cat) {
            $m = (int) setting('news_auto_archive_' . $cat, '0');
            if (in_array($m, [3, 6, 12, 24, 36], true)) {
                $rules[$cat] = $m;
            }
        }

        return $rules;
    }
}

if (! function_exists('auto_archive_run')) {
    /**
     * Arsipkan berita yang umurnya melewati batas kategori. Berjalan paling banyak sekali sehari
     * (dipicu kunjungan pertama hari itu, tanpa cron), atau langsung bila $force (saat pengaturan disimpan).
     * Berita yang pernah dikeluarkan admin dari arsip (archive_exempt = 1) tidak disentuh.
     *
     * @return int jumlah berita yang diarsipkan
     */
    function auto_archive_run(bool $force = false): int
    {
        $today = date('Y-m-d');
        if (! $force && cache('auto_archive_day') === $today) {
            return 0;
        }
        cache()->save('auto_archive_day', $today, 86400 * 2);
        $rules = auto_archive_rules();
        if (! $rules) {
            return 0;
        }
        $db = db_connect();
        if (! $db->fieldExists('archive_exempt', 'posts')) {
            return 0; // pembaruan database belum dijalankan
        }
        $total = 0;
        foreach ($rules as $cat => $months) {
            $db->table('posts')->set('is_archived', 1)
                ->where(['status' => 'published', 'is_archived' => 0, 'archive_exempt' => 0, 'category' => $cat])
                ->where('published_at <', date('Y-m-d H:i:s', strtotime("-{$months} months")))
                ->update();
            $total += $db->affectedRows();
        }
        if ($total > 0) {
            cache()->deleteMatching('home_blocks_*');
            \App\Controllers\Sitemap::flush();
            \App\Libraries\ActivityLog::add('Arsip otomatis', $total . ' berita melewati batas umur kategori', ['id' => null, 'username' => 'sistem']);
        }

        return $total;
    }
}

if (! function_exists('hide_archived_posts')) {
    /** Sembunyikan berita yang diarsipkan dari daftar utama (Beranda, daftar Berita, berita terkait) bila fitur Arsipkan aktif. */
    function hide_archived_posts($builder, string $alias = '')
    {
        if (news_archiving()) {
            $builder->where(($alias !== '' ? $alias . '.' : '') . 'is_archived', 0);
        }

        return hide_disabled_categories($builder, $alias);
    }
}

if (! function_exists('show_views')) {
    /** Jumlah dilihat ditampilkan di berita & daftar berita (Pengaturan → Tampilan). */
    function show_views(): bool
    {
        return setting('news_show_views', '1') === '1';
    }
}

if (! function_exists('views_label')) {
    /** "1.234 kali dilihat". */
    function views_label($n): string
    {
        return number_format((int) $n, 0, ',', '.') . ' kali dilihat';
    }
}

if (! function_exists('get_str')) {
    /** Parameter alamat (?nama=...) sebagai teks; bentuk daftar (?nama[]=...) dari bot/pemindai dianggap kosong, bukan galat. */
    function get_str(string $key): string
    {
        $v = service('request')->getGet($key);

        return is_scalar($v) ? (string) $v : '';
    }
}

if (! function_exists('judul_berita')) {
    /**
     * Judul berita untuk ditampilkan. Bila Pengaturan → Tampilan → "Judul berhuruf kapital semua" = Rapikan,
     * judul yang diketik HURUF KAPITAL SEMUA ditampilkan sebagai Huruf Awal Kapital. Isi di database tidak diubah;
     * singkatan (PA, PTA, MARI, SAKIP, …), angka romawi, dan kata tanpa huruf vokal tetap kapital.
     */
    function judul_berita(?string $title): string
    {
        $title = (string) $title;
        if (setting('news_title_case', '0') !== '1' || mb_strlen($title) < 12
            || ! preg_match('/\p{Lu}/u', $title) || preg_match('/\p{Ll}/u', $title)) {
            return $title;
        }

        static $acr = null;
        $acr ??= array_flip(['PA', 'PTA', 'PN', 'PT', 'MA', 'RI', 'MARI', 'MS', 'MSY', 'PTUN', 'SIPP', 'SIKEP', 'SIWAS', 'SAKIP', 'AKIP',
            'ZI', 'WBK', 'WBBM', 'IKU', 'LKJIP', 'DIPA', 'PNBP', 'BPJS', 'ASN', 'PNS', 'PPNPN', 'PPPK', 'CPNS', 'TNI', 'POLRI', 'UU', 'PERMA',
            'SEMA', 'KMA', 'SK', 'HUT', 'IKAHI', 'IPASPI', 'BUA', 'ATK', 'KPPN', 'SOP', 'APIP', 'SPIP', 'BPK', 'BPKP', 'KPK', 'OJK', 'DPR',
            'DPRD', 'PKK', 'RT', 'RW', 'UMKM', 'BUMN', 'BUMD', 'NIK', 'KTP', 'KK', 'SMA', 'SMK', 'SMP', 'SD', 'TK', 'UIN', 'IAIN', 'STAIN',
            'AI', 'IT', 'TI', 'CCTV', 'PTSP', 'APM', 'LHKPN', 'LHKASN', 'SPT', 'SPPD', 'RKA', 'RKT', 'PK', 'LRA', 'CALK', 'TUADA', 'TUAKA',
            'KPTA', 'WKPTA', 'KPA', 'WKPA', 'MOU', 'PKS', 'ISO', 'FGD', 'COVID', 'WIB', 'WITA', 'WIT', 'NKRI', 'PBB', 'TV', 'II', 'III', 'IV',
            'VI', 'VII', 'VIII', 'IX', 'XI', 'XII', 'XX', 'XXI', 'IA', 'IB', 'IIA', 'IIB', 'KIP', 'PPID', 'SIPP', 'E', 'TIK']);
        static $small = ['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'atau', 'oleh', 'serta', 'bagi', 'tentang', 'dalam',
            'sebagai', 'terhadap', 'kepada', 'atas', 'antara', 'secara', 'melalui', 'sampai', 'hingga', 'per'];

        $out   = [];
        $first = true;
        foreach (preg_split('/(\s+)/u', $title, -1, PREG_SPLIT_DELIM_CAPTURE) as $tok) {
            if ($tok === '' || preg_match('/^\s+$/u', $tok)) {
                $out[] = $tok;

                continue;
            }
            // kata boleh mengandung apostrof di tengah (SYAR’IYAH, QUR'AN) agar tidak dianggap dua kata
            $out[] = preg_replace_callback('/[\p{L}\p{N}]+(?:[\'’][\p{L}\p{N}]+)*/u', static function ($m) use ($acr, $small, &$first) {
                $w     = $m[0];
                $isFirst = $first;
                $first = false;
                if (isset($acr[$w]) || preg_match('/\p{N}/u', $w) || ! preg_match('/[AIUEOaiueo]/u', $w)) {
                    return $w; // singkatan, angka, atau kata tanpa vokal (mis. PTSP, MR)
                }
                $lw = mb_strtolower($w);
                if (! $isFirst && in_array($lw, $small, true)) {
                    return $lw;
                }

                return mb_strtoupper(mb_substr($lw, 0, 1)) . mb_substr($lw, 1);
            }, $tok);
        }

        return implode('', $out);
    }
}

if (! function_exists('judul_kartu_attr')) {
    /** Kelas & gaya judul kartu berita sesuai Pengaturan → Tampilan (ukuran & batas baris). */
    function judul_kartu_attr(bool $small = false): string
    {
        $size  = setting('news_title_size', 'sedang');
        $size  = in_array($size, ['kecil', 'sedang', 'besar'], true) ? $size : 'sedang';
        $lines = (int) setting('news_title_lines', '3');
        $lines = in_array($lines, [0, 2, 3, 4], true) ? $lines : 3;

        return 'class="font-display fw-bold text-pa-primary post-card__title is-' . $size . ($small ? ' is-nested' : '')
            . ($lines ? ' is-clamped" style="--judul-baris:' . $lines . '"' : '"');
    }
}

if (! function_exists('site_font_px')) {
    /** Ukuran huruf dasar website (px) dari Pengaturan → Tampilan → Ukuran huruf website. */
    function site_font_px(): int
    {
        $px = (int) setting('site_font_size', '16');

        return in_array($px, [14, 15, 16, 17, 18], true) ? $px : 16;
    }
}

if (! function_exists('json_ld_tags')) {
    /**
     * Data terstruktur Schema.org (JSON-LD) untuk mesin pencari & asisten AI:
     * Beranda → GovernmentOrganization + WebSite (kotak pencarian); berita → NewsArticle.
     */
    function json_ld_tags(array $c): string
    {
        $home = rtrim(base_url(), '/') . '/';
        $name = (string) setting('site_name', 'Pengadilan Agama');
        $org  = array_filter([
            '@type' => 'GovernmentOrganization',
            '@id'   => $home . '#organisasi',
            'name'  => $name,
            'url'   => $home,
            'logo'  => $c['logo'] ?? null,
            'email' => setting('email') ?: null,
            'telephone' => setting('phone') ?: null,
            'address' => array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => trim(implode(', ', array_filter([setting('address_street'), setting('address_village'), setting('address_district')]))) ?: null,
                'addressLocality' => setting('address_city') ?: null,
                'addressRegion'   => setting('address_province') ?: null,
                'postalCode'      => setting('postal_code') ?: null,
                'addressCountry'  => 'ID',
            ]),
            'parentOrganization' => ['@type' => 'GovernmentOrganization', 'name' => 'Mahkamah Agung Republik Indonesia', 'url' => 'https://www.mahkamahagung.go.id/'],
        ]);
        if (count($org['address']) <= 2) {
            unset($org['address']);
        }

        $graph = [];
        if (uri_string() === '') {
            $graph[] = $org;
            $graph[] = ['@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => $name, 'inLanguage' => 'id-ID',
                'publisher' => ['@id' => $home . '#organisasi'],
                'potentialAction' => ['@type' => 'SearchAction', 'target' => site_url('cari') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']];
        } elseif (($c['type'] ?? '') === 'article' && ! empty($c['title'])) {
            $graph[] = array_filter([
                '@type' => 'NewsArticle',
                'headline' => mb_strimwidth((string) $c['title'], 0, 110, '…'),
                'description' => $c['description'] ?: null,
                'image' => $c['image'] ? [$c['image']] : null,
                'datePublished' => $c['published'] ? date('c', strtotime((string) $c['published'])) : null,
                'mainEntityOfPage' => current_url(),
                'inLanguage' => 'id-ID',
                'publisher' => ['@type' => 'GovernmentOrganization', 'name' => $name, 'url' => $home] + ($c['logo'] ? ['logo' => ['@type' => 'ImageObject', 'url' => $c['logo']]] : []),
            ]);
        } else {
            return '';
        }

        $json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        return $json ? '<script type="application/ld+json">' . $json . '</script>' : '';
    }
}

if (! function_exists('page_parent_ready')) {
    /**
     * Kolom pages.parent_id (fitur Induk halaman) sudah ada? Selama update berkas baru terpasang sebelum migrasi
     * berjalan — atau migrasi gagal (mis. hak ALTER dibatasi) — website tetap berjalan tanpa fitur ini.
     */
    function page_parent_ready(): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $ok = db_connect()->fieldExists('parent_id', 'pages');
            } catch (\Throwable) {
                $ok = false;
            }
        }

        return $ok;
    }
}
