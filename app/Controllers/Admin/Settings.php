<?php

namespace App\Controllers\Admin;

use RuntimeException;

class Settings extends AdminController
{
    /** Kelompok pengaturan: [judul, [key => [label, type, help]]] */
    public static function groups(): array
    {
        return [
            'identitas' => ['Identitas Satker', [
                'site_name'        => ['Nama Satuan Kerja', 'text', 'Mis. Pengadilan Agama Sleman'],
                'site_tagline'     => ['Sub-judul', 'text', ''],
                'court_level'      => ['Tingkat Pengadilan', 'select', 'Menyesuaikan kriteria SINOVA & teks (kecamatan / kab-kota, panggilan ghaib, SIPP banding).', ['pa' => 'Tingkat Pertama (PA / MS)', 'pta' => 'Tingkat Banding (PTA / MS Aceh)']],
                'court_code'       => ['Kode Satker', 'text', 'Mis. PA.Smn'],
                'timezone'         => ['Zona Waktu', 'select', 'Dipakai untuk tanggal "hari ini" (agenda, jadwal sidang, panggilan ghaib), jadwal terbit berita, dan catatan waktu di panel admin.', ['Asia/Jakarta' => 'WIB (Sumatra, Jawa, Kalimantan Barat & Tengah)', 'Asia/Makassar' => 'WITA (Kalimantan Selatan, Timur & Utara, Sulawesi, Bali, NTB, NTT)', 'Asia/Jayapura' => 'WIT (Maluku, Papua)']],
                'logo'             => ['Logo (PNG/WebP)', 'image', 'Logo resmi Mahkamah Agung RI.'],
                'meta_description' => ['Deskripsi Situs (SEO)', 'textarea', ''],
                'footer_note'      => ['Catatan Kaki', 'text', ''],
                'lhkpn_jabatan'    => ['Urutan jabatan LHKPN', 'textarea', 'Satu jabatan per baris, dari yang paling atas. Tabel LHKPN diurutkan menurut daftar ini (baris 1 paling atas). Cukup tulis bagian khas jabatannya, mis. "Ketua" cocok dengan "Ketua Pengadilan Agama …"; "Wakil Ketua" tetap dibedakan dari "Ketua". Jabatan yang tidak ada di daftar tampil paling bawah. Kosongkan semua untuk kembali ke urutan bawaan.'],
            ]],
            'kontak' => ['Alamat & Kontak', [
                'address_street'   => ['Nama Jalan', 'text', ''],
                'address_village'  => ['Desa/Kelurahan', 'text', ''],
                'address_district' => ['Kecamatan', 'text', ''],
                'address_city'     => ['Kabupaten/Kota', 'text', ''],
                'address_province' => ['Provinsi', 'text', ''],
                'postal_code'      => ['Kode Pos', 'text', ''],
                'phone'            => ['Telepon', 'text', ''],
                'whatsapp'         => ['WhatsApp PTSP', 'text', 'Mis. 0812 3456 7890. Tombol WhatsApp hijau tampil di kiri bawah semua halaman.'],
                'whatsapp_text'    => ['Pesan awal WhatsApp', 'text', 'Teks yang otomatis terisi saat pengunjung membuka chat. Mis. Assalamualaikum, saya ingin bertanya tentang layanan pengadilan.'],
                'email'            => ['Email Resmi', 'email', ''],
                'website_url'      => ['Alamat Website', 'url', 'Wajib domain .go.id'],
                'office_hours'     => ['Jam Pelayanan', 'textarea', 'Satu baris per hari, format "Hari: jam". Mis. Senin – Kamis: 08.00 – 16.30 WIB'],
                'break_hours'      => ['Jam Istirahat', 'textarea', 'Format sama. Mis. Senin – Kamis: 12.00 – 13.00 WIB (baris kedua: Jumat: 11.30 – 13.00 WIB)'],
                'hearing_hours'    => ['Jam Sidang', 'textarea', 'Format sama. Mis. Senin – Kamis: 09.00 WIB – selesai. Tampil di blok Jam Pelayanan Beranda, kaki halaman, dan halaman Jadwal Sidang.'],
                'map_url'          => ['Tautan Peta (Google Maps)', 'url', ''],
                'building_photo'   => ['Foto Gedung Kantor', 'image', 'Wajib (kriteria 1.5 Informasi Wajib).'],
                'facebook'         => ['Facebook', 'url', ''],
                'instagram'        => ['Instagram', 'url', ''],
                'youtube'          => ['YouTube', 'url', ''],
            ]],
            'tautan' => ['Tautan Layanan', [
                'sipp_url'      => ['URL SIPP Satker', 'url', 'Tingkat banding: https://banding.mahkamahagung.go.id/'],
                'ecourt_url'    => ['URL e-Court', 'url', ''],
                'direktori_url' => ['URL Direktori Putusan Satker', 'url', 'Tautan langsung ke direktori putusan satker Anda di putusan3.mahkamahagung.go.id'],
                'siwas_url'     => ['URL SIWAS', 'url', ''],
                'ppid_form_url' => ['URL Formulir Permohonan Informasi', 'url', ''],
                'footer_links_title' => ['Judul tautan di kaki halaman', 'text', 'Bawaan: Tautan Ekosistem Peradilan'],
                'footer_links'  => ['Tautan di kaki halaman', 'textarea', 'Satu tautan per baris dengan format: Nama | https://alamat. Urutan baris = urutan tampil. Hapus baris untuk menghilangkan tautan; kosongkan semua untuk kembali ke tautan bawaan.'],
                'footer_links2_title' => ['Judul kolom tautan kedua (opsional)', 'text', 'Mis. Tautan Ekosistem Pengadilan Agama Tulang Bawang. Kolom kedua tampil di kaki halaman, di samping kolom tautan pertama.'],
                'footer_links2' => ['Tautan kolom kedua (opsional)', 'textarea', 'Format sama: Nama | https://alamat — satu per baris, mis. aplikasi milik satker. Boleh juga halaman website ini: Nama | /layanan-hukum/jadwal-sidang. Kosongkan bila tidak dipakai.'],
                'cctv_url'      => ['URL Akses CCTV Online', 'url', 'Tautan display CCTV satker di cctv.badilag.net. Tombol CCTV tampil di kiri atas semua halaman.'],
                'cctv_image'    => ['Ikon/GIF tombol CCTV (opsional)', 'image', 'Kosongkan untuk memakai ikon kamera beranimasi bawaan. PNG/GIF/WebP, sebaiknya persegi.'],
                'survey_url'    => ['URL Website Survei (tombol “Isi Survei Pelayanan”)', 'url', 'Mis. https://survei.badilag.net/s/… — tampil sebagai tombol di Beranda & halaman Survei.'],
                'feed_badilag_url' => ['Sumber Pengumuman Badilag (otomatis)', 'url', 'Pengumuman Badilag tampil otomatis di halaman Pengumuman Badilag & MA dan blok Beranda. Kosongkan untuk mematikan. Bawaan: https://badilag.mahkamahagung.go.id/pengumuman-elektronik'],
                'feed_ma_url'      => ['Sumber Pengumuman Mahkamah Agung (otomatis)', 'url', 'Bawaan: https://www.mahkamahagung.go.id/id/pengumuman. Kosongkan untuk mematikan.'],
                'feed_since'       => ['Arsip pengumuman Badilag & MA mulai tahun', 'select', 'Pengumuman lama diambil bertahap mundur sampai tahun ini. Pengumuman yang sudah ada tidak diambil ulang.', array_combine($y = array_map('strval', range((int) date('Y'), 2012)), $y)],
            ]],
            'sipp' => ['Integrasi SIPP', [
                'sipp_api_aktif'     => ['Pakai data kiriman SIPP API kantor', 'select', 'Jadwal Sidang (halaman & Beranda), Statistik Perkara, dan Panggilan Ghaib diisi otomatis dari data yang dikirim aplikasi SIPP API di server kantor. Input manual tetap dipakai sebagai cadangan.', ['0' => 'Tidak', '1' => 'Ya']],
                'sipp_api_tempel'    => ['Tempel kunci dari dashboard SIPP API kantor', 'textarea', 'Di dashboard SIPP API kantor: Pengaturan → Website satker → klik Salin, lalu tempel seluruh teksnya di sini dan Simpan. Kosongkan bila tidak ingin mengganti kunci. Kunci yang tersimpan tidak ditampilkan lagi.'],
                'sipp_api_statistik' => ['Isi Statistik Perkara otomatis', 'select', 'Data per bulan tahun berjalan dari SIPP menimpa isian Statistik Perkara bulan yang sama.', ['1' => 'Ya', '0' => 'Tidak']],
                'sipp_api_ghaib'     => ['Isi Panggilan Ghaib otomatis', 'select', 'Perkara ghaib yang belum putus (dengan tanggal sidang berikutnya) dan yang sudah putus 1 tahun terakhir (tabel Sudah Putus) ditambahkan ke Panggilan Ghaib.', ['1' => 'Ya', '0' => 'Tidak']],
                'sipp_api_relaas'    => ['Relaas (PDF) ikut dikirim otomatis', 'select', 'Relaas terbaru Tergugat/Termohon di SIPP dipasang ke Panggilan Ghaib. Relaas yang diunggah manual tidak pernah ditimpa.', ['1' => 'Ya', '0' => 'Tidak']],
                'sipp_sync'          => ['Cara lain: baca langsung database SIPP', 'select', 'Hanya bila website satu jaringan dengan server SIPP (bukan hosting). Butuh koneksi database grup "sipp" di .env dan query di app/Config/Sipp.php.', ['0' => 'Tidak (disarankan untuk hosting)', '1' => 'Ya']],
            ]],
            'survei' => ['Nilai Survei', [
                'ikm'           => ['Indeks Kepuasan Masyarakat (IKM)', 'text', ''],
                'ipkp'          => ['Indeks Persepsi Kualitas Pelayanan (IPKP)', 'text', ''],
                'ipak'          => ['Indeks Persepsi Anti Korupsi (IPAK)', 'text', ''],
                'survey_period' => ['Periode Survei', 'text', 'Mis. Triwulan III 2026'],
            ]],
            'popup' => ['Popup Pembuka', [
                'popup_active'    => ['Tampilkan popup', 'select', 'Popup muncul saat pengunjung membuka website (mis. ucapan selamat datang, maklumat, pengumuman penting).', ['0' => 'Tidak', '1' => 'Ya']],
                'popup_where'     => ['Tampil di', 'select', '', ['home' => 'Beranda saja', 'all' => 'Semua halaman']],
                'popup_frequency' => ['Seberapa sering', 'select', 'Popup baru (gambar/judul diganti) otomatis tampil lagi untuk semua pengunjung.', ['session' => 'Sekali per kunjungan (disarankan)', 'day' => 'Sekali sehari', 'always' => 'Setiap kali halaman dibuka']],
                'popup_size'      => ['Ukuran', 'select', '', ['md' => 'Sedang — lebar maks. 720 px (disarankan)', 'sm' => 'Kecil — lebar maks. 480 px', 'lg' => 'Besar — lebar maks. 960 px']],
                'popup_image'     => ['Gambar / Banner', 'image', 'JPG/PNG/WebP. Gambar diperkecil agar pas di layar (tidak memenuhi layar).'],
                'popup_title'     => ['Judul (opsional)', 'text', 'Juga dipakai sebagai teks alternatif gambar untuk pembaca layar.'],
                'popup_text'      => ['Teks (opsional)', 'textarea', ''],
                'popup_button'    => ['Teks tombol (opsional)', 'text', 'Mis. Selengkapnya'],
                'popup_link'      => ['Tautan tombol / gambar (opsional)', 'url', ''],
            ]],
            'tampilan' => ['Tampilan', [
                'site_font_size' => ['Ukuran huruf website', 'select', 'Berlaku untuk seluruh halaman pengunjung: teks, judul, menu, tombol, dan kartu ikut menyesuaikan. Pengunjung tetap bisa memperbesar/memperkecil sendiri lewat tombol Disabilitas (tombol Atur Ulang kembali ke ukuran ini).', ['16' => 'Sedang — 16 px (bawaan)', '14' => 'Sangat kecil — 14 px', '15' => 'Kecil — 15 px', '17' => 'Besar — 17 px', '18' => 'Sangat besar — 18 px']],
                'image_zoom' => ['Foto dapat diklik untuk dilihat besar', 'select', 'Foto di slider Beranda, berita, halaman, dan galeri bisa diklik pengunjung untuk dilihat dalam ukuran besar (layar penuh; tombol panah untuk foto berikutnya, Esc untuk menutup). Foto yang sudah bertaut ke halaman lain tetap membuka tautannya.', ['1' => 'Ya (disarankan)', '0' => 'Tidak']],
                'news_archive' => ['Arsip Berita', 'select', 'Di halaman Berita & Publikasi pengunjung dapat memilih Tahun, Bulan, mencari judul, dan beralih ke tampilan Daftar (Judul – Tanggal – Dilihat). Semua berita, termasuk yang lama, bisa ditelusuri di sini. Berita yang diarsipkan ada di halaman tersendiri /arsip (menu Arsip Berita).', ['1' => 'Ya (disarankan)', '0' => 'Tidak']],
                'news_archive_button' => ['Tombol Arsipkan pada berita', 'select', 'Untuk mengarsipkan berita satu per satu (otomatis aktif juga bila Arsip otomatis di bawah dipakai). Bila dipakai, halaman Arsip (/arsip) beserta menu Arsip Berita, Arsip Pengumuman (dan Arsip Artikel) otomatis ditambahkan. Bila Ya, di menu Berita & Publikasi ada tombol Arsipkan. Berita yang diarsipkan tidak tampil di Beranda dan daftar utama Berita, tetapi tetap bisa dibuka lewat Arsip Berita, pencarian, dan alamatnya (mis. pengumuman lowongan yang sudah lewat). Bila Tidak, semua berita tampil seperti biasa.', ['0' => 'Tidak', '1' => 'Ya']],
                'artikel_aktif' => ['Kanal Artikel & Makalah', 'select', 'Tulisan ilmiah/makalah hakim & aparatur (kategori Artikel Ilmiah), lengkap dengan nama & jabatan penulis. Bila Ya, menu "Artikel" (dan "Arsip Artikel" bila fitur Arsipkan dipakai) otomatis ditambahkan di bawah Berita & Publikasi. Bila Tidak, menu disembunyikan & artikel tidak tampil untuk pengunjung (data tidak dihapus).', ['1' => 'Ya', '0' => 'Tidak']],
                ...self::autoArchiveFields(),
                'news_show_views' => ['Tampilkan jumlah dilihat', 'select', 'Jumlah dilihat tampil di halaman berita/pengumuman/artikel (mis. "1.234 kali dilihat") dan di kartu daftar berita. Kunjungan mesin pencari (bot) dan admin yang sedang masuk tidak dihitung.', ['1' => 'Ya', '0' => 'Tidak']],
                'news_popular' => ['Kotak Berita Terpopuler', 'select', 'Menampilkan 5 berita yang paling banyak dibaca di samping daftar Berita & Publikasi.', ['0' => 'Tidak', '1' => 'Ya']],
                'news_title_size' => ['Ukuran judul kartu berita', 'select', 'Berlaku untuk semua kartu berita: Beranda, Berita & Publikasi, Arsip, dan kategori. Pilih Kecil bila judul sering panjang.', ['sedang' => 'Sedang (disarankan)', 'kecil' => 'Kecil', 'besar' => 'Besar (seperti versi lama)']],
                'news_title_lines' => ['Batas baris judul kartu berita', 'select', 'Judul yang lebih panjang dipotong dengan "…" agar tinggi kartu seragam. Judul lengkap tetap tampil di halaman beritanya.', ['3' => '3 baris (disarankan)', '2' => '2 baris', '4' => '4 baris', '0' => 'Tanpa batas']],
                'news_title_case' => ['Judul berhuruf KAPITAL SEMUA', 'select', 'Judul yang diketik huruf kapital semua (mis. "RAPAT EVALUASI AKHIR TAHUN") dapat ditampilkan sebagai Huruf Awal Kapital ("Rapat Evaluasi Akhir Tahun") di kartu, daftar, dan halaman berita. Isi judul yang tersimpan tidak diubah. Singkatan umum (PA, PTA, MARI, SAKIP, PTSP, …), angka romawi, dan kata tanpa huruf vokal tetap kapital.', ['0' => 'Tampilkan apa adanya', '1' => 'Rapikan menjadi Huruf Awal Kapital']],
            ]],
            'keamanan' => ['Keamanan', [
                'cloudflare'  => ['Cloudflare', 'select', 'Otomatis: bila domain dilewatkan Cloudflare, IP asli pengunjung dibaca dari Cloudflare (hanya dari jaringan resmi Cloudflare) agar hitungan pengunjung, kunci login, dan log aktivitas tetap benar. Tanpa Cloudflare pilihan ini tidak berpengaruh. Pilih Nonaktif bila satker tidak memakai Cloudflare.', ['1' => 'Otomatis (dikenali bila memakai Cloudflare)', '0' => 'Nonaktif (tidak memakai Cloudflare)']],
                'turnstile'   => ['Cloudflare Turnstile di halaman login', 'select', 'Kotak verifikasi "Berhasil!" dari Cloudflare di halaman login admin untuk menahan robot (pengganti CAPTCHA; gratis, tidak perlu memakai Cloudflare untuk domain). Isi Site Key & Secret Key, centang kotak uji di bawah, lalu pilih Aktif dan Simpan.', ['0' => 'Nonaktif', '1' => 'Aktif']],
                'turnstile_site_key'      => ['Turnstile — Site Key', 'text', 'Dari dash.cloudflare.com → Turnstile → Add widget (masukkan domain website ini). Diawali 0x…'],
                'turnstile_secret_tempel' => ['Turnstile — Secret Key', 'text', 'Kosongkan bila tidak diganti. Disimpan rahasia, tidak ditampilkan lagi.'],
                'visitor_detail_days' => ['Statistik pengunjung rinci disimpan selama', 'select', 'Jumlah pengunjung per perangkat, browser, sistem operasi, dan asal daerah (perkiraan dari IP) — lihat di menu Statistik Pengunjung. Hanya jumlah yang disimpan, bukan IP atau data per orang; data yang lebih lama dihapus otomatis.', ['30' => '30 hari (bawaan, maksimal)', '14' => '14 hari', '7' => '7 hari', '3' => '3 hari', '1' => '1 hari (hari ini saja)', '0' => 'Tidak dicatat']],
                'visitor_detail_public' => ['Tampilkan jenis perangkat, browser & sistem operasi di halaman publik', 'select', 'Di halaman Statistik Kunjungan Website. Asal provinsi & kota hanya tampil di panel admin (menu Statistik Pengunjung).', ['1' => 'Ya, tampilkan', '0' => 'Tidak, hanya di panel admin']],
                'log_retention' => ['Simpan Log Aktivitas selama', 'select', 'Log Aktivitas yang lebih lama dari ini dihapus otomatis setiap hari agar database tidak terus membesar. Catatan percobaan login selalu disimpan 90 hari.', ['6' => '6 bulan', '12' => '1 tahun', '24' => '2 tahun (bawaan)', '36' => '3 tahun', '60' => '5 tahun', '0' => 'Selamanya (tidak dihapus)']],
                'require_2fa' => ['Wajibkan MFA untuk semua pengguna', 'select', 'SK 2722/2026 Bab II B.3: login admin dilindungi Captcha dan/atau MFA. Dinilai pada kriteria Keamanan.', ['1' => 'Ya (disarankan)', '0' => 'Tidak']],
                'sk_unlock'   => ['Buka kunci halaman & menu wajib SK', 'select', 'Normalnya halaman dan menu wajib SK terkunci (slug & jenis tidak bisa diubah, tidak bisa dihapus/dipindah) agar alamat yang dinilai SINOVA tetap berlaku. Buka HANYA saat ada SK baru yang mengubah struktur, sesuaikan halaman/menunya, lalu kunci kembali. Saat terbuka, mengubah alamat halaman yang sudah dinilai dapat memengaruhi penilaian SINOVA sampai diperbarui.', ['0' => 'Terkunci (disarankan)', '1' => 'Terbuka — untuk menyesuaikan SK baru']],
            ]],
        ];
    }

    public function index()
    {
        $this->authorize([]);

        $tab  = $this->request->getGet('tab') ?: 'identitas';
        $feed = null;
        if ($tab === 'tautan') {
            $f    = new \App\Libraries\AnnouncementFeed();
            $feed = ['sources' => $f->sources(), 'status' => $f->status()];
        }

        $values = service('siteSettings')->all();
        foreach (array_keys(config('SiteStructure')->postCategories) as $c) {
            $values += ['news_auto_archive_' . $c => '0'];
        }
        $values += ['artikel_aktif' => articles_enabled() ? '1' : '0'];
        $values += ['timezone' => 'Asia/Jakarta', 'cloudflare' => '1', 'image_zoom' => '1', 'news_archive' => '1', 'news_show_views' => '1', 'news_archive_button' => '0', 'news_popular' => '0', 'site_font_size' => '16', 'news_title_size' => 'sedang', 'news_title_lines' => '3', 'news_title_case' => '0', 'log_retention' => '24', 'visitor_detail_days' => '30', 'visitor_detail_public' => '1']; // nilai bawaan yang berlaku
        if (trim((string) ($values['lhkpn_jabatan'] ?? '')) === '') {
            $values['lhkpn_jabatan'] = \App\Libraries\LhkpnOrder::defaultText();
        }
        $sipp   = null;
        if ($tab === 'sipp') {
            $this->authorize([], true);
            [$key, $secret, $from] = \App\Libraries\SippApi::credentials();
            $sipp = ['url' => site_url('api/sipp/terima'), 'from' => $from, 'hasKey' => $key !== '' && $secret !== '',
                'keyHint' => $key !== '' ? '…' . substr($key, -4) : '', 'status' => (new \App\Libraries\SippApi())->status()];
            unset($values['sipp_api_key'], $values['sipp_api_secret']);
            $values += ['sipp_api_aktif' => '0', 'sipp_api_statistik' => '1', 'sipp_api_ghaib' => '1', 'sipp_api_relaas' => '1', 'sipp_sync' => '0']; // nilai bawaan yang berlaku
        }
        if ($feed) {
            $values['feed_since'] = (string) $f->sinceYear(); // tampilkan nilai yang berlaku walau belum pernah disimpan
            $values['footer_links'] = trim((string) ($values['footer_links'] ?? '')) !== '' ? $values['footer_links'] : footer_links_default();
            foreach (\App\Libraries\AnnouncementFeed::DEFAULT as $k => [, $url]) {
                $values['feed_' . $k . '_url'] ??= $url;
            }
        }

        $featureMenus = $tab === 'tampilan' ? \App\Libraries\FeatureMenus::status() : [];

        return $this->view('settings', ['title' => 'Pengaturan', 'groups' => self::groups(), 'values' => $values, 'tab' => $tab, 'feed' => $feed, 'sipp' => $sipp, 'featureMenus' => $featureMenus]);
    }

    /** Ambil pengumuman Badilag & MA yang belum ada sekarang (tanpa menunggu 1 jam), termasuk isi awal arsip lama. */
    public function refreshFeed()
    {
        $this->authorize([]);
        $f = new \App\Libraries\AnnouncementFeed();
        $r = redirect()->to(admin_url('pengaturan?tab=tautan'));
        try {
            $d = $f->sync(15);
        } catch (\Throwable $e) {
            return $r->with('error', esc($e->getMessage()));
        }
        $msg = [];
        foreach ($f->sources() as $k => [$label]) {
            $msg[] = $label . ': ' . (isset($d['errors'][$k]) ? 'gagal (' . $d['errors'][$k] . ')'
                : ($d['added'][$k] ?? 0) . ' pengumuman baru' . (empty($d['done'][$k]) ? ', arsip lama masih dilanjutkan (klik lagi untuk mempercepat)' : ''));
        }
        $this->flushPublic();
        $this->log('ubah', 'Ambil pengumuman Badilag & MA');

        return $d['errors'] ? $r->with('error', esc(implode(' · ', $msg))) : $r->with('success', esc(implode(' · ', $msg)));
    }

    /** Unduh aplikasi SIPP API Kantor yang sudah berisi alamat & kunci website ini (Super Admin). */
    public function downloadSippKantor()
    {
        $this->authorize([], true);
        try {
            $tmp = (new \App\Libraries\SippApi())->buildKantorZip();
        } catch (\Throwable $e) {
            return redirect()->to(admin_url('pengaturan?tab=sipp'))->with('error', esc($e->getMessage()));
        }
        $data = (string) file_get_contents($tmp);
        @unlink($tmp);
        if (setting('sipp_api_aktif') !== '1') { // aman: selama belum ada kiriman, website tetap memakai data manual
            service('siteSettings')->set(['sipp_api_aktif' => '1']);
        }
        $this->log('unduh', 'Aplikasi SIPP API Kantor (berisi kunci integrasi)');
        $host = preg_replace('/[^a-z0-9.-]+/i', '-', (string) parse_url(base_url(), PHP_URL_HOST));

        return $this->response->download('sipp-api-kantor-' . $host . '.zip', $data)
            ->setHeader('Cache-Control', 'no-store, max-age=0');
    }

    /** Pilihan "Arsip otomatis" untuk tiap kategori berita (Pengaturan → Tampilan). */
    private static function autoArchiveFields(): array
    {
        $opts = ['0' => 'Tidak (manual dengan tombol Arsipkan)', '3' => '3 bulan setelah terbit', '6' => '6 bulan setelah terbit',
            '12' => '1 tahun setelah terbit', '24' => '2 tahun setelah terbit', '36' => '3 tahun setelah terbit'];
        $out  = [];
        $first = true;
        foreach (config('SiteStructure')->postCategories as $cat => $label) {
            // keterangan cukup sekali (di kategori pertama) agar halaman tidak penuh tulisan yang sama
            $out['news_auto_archive_' . $cat] = ['Arsip otomatis — ' . $label, 'select', $first
                ? 'Berlaku untuk semua pilihan "Arsip otomatis": publikasi yang terbit lebih lama dari batas ini otomatis diarsipkan (dicek sekali sehari). Tetap bisa dibuka & dicari di Arsip Berita. Publikasi yang dikeluarkan admin dari arsip tidak diarsipkan ulang.'
                : '', $opts];
            $first = false;
        }

        return $out;
    }

    /** Pengaturan → Tampilan → Menu otomatis → "Jadikan otomatis". */
    public function adoptMenus()
    {
        $this->authorize([]);
        $r = \App\Libraries\FeatureMenus::adopt();
        $this->flushPublic();
        $this->log('ubah', 'Menu otomatis: ' . $r['diubah'] . ' menu diarahkan, ' . $r['dibuat'] . ' menu dibuat');
        $to   = redirect()->to(admin_url('pengaturan?tab=tampilan') . '#menu-otomatis');
        $note = [];
        if ($r['grup']) {
            $note[] = 'Tidak dibuat karena sudah ada grup menu buatan satker dengan nama yang sama: ' . implode(', ', $r['grup'])
                . '. Bila ingin, tambahkan sub-menu ke grup itu (Alamat internal sesuai tabel) atau ganti nama grupnya, lalu klik lagi.';
        }
        if ($r['gagal']) {
            $note[] = 'Tidak bisa dibuat karena menu induk "Berita & Publikasi" tidak ditemukan: ' . implode(', ', $r['gagal'])
                . '. Tambahkan lewat Menu Navigasi (Alamat internal sesuai tabel).';
        }
        if ($r['diubah'] + $r['dibuat']) {
            $to->with('success', 'Menu otomatis: ' . $r['diubah'] . ' menu buatan satker diarahkan ke halaman standar, ' . $r['dibuat'] . ' menu baru dibuat. Menu ini sekarang tampil/tersembunyi mengikuti Pengaturan.');
        } elseif (! $note) {
            $to->with('success', 'Semua menu sudah otomatis.');
        }

        return $note ? $to->with('warning', implode(' ', $note)) : $to;
    }

    public function save()
    {
        $this->authorize([]);
        $groups = self::groups();
        $tab    = (string) $this->request->getPost('_tab');
        if (! isset($groups[$tab])) {
            return redirect()->back();
        }
        if ($tab === 'keamanan' || $tab === 'sipp') {
            $this->authorize([], true);
        }
        $values = [];
        $errors = [];
        $artikelBefore = articles_enabled() ? '1' : '0'; // nilai lama (termasuk bawaan otomatis) untuk menu Artikel
        $archiveBefore = news_archiving() ? '1' : '0'; // fitur Arsipkan dipakai (tombol atau arsip otomatis)
        foreach ($groups[$tab][1] as $key => [$label, $type]) {
            if ($type === 'image') {
                $f = $this->request->getFile($key);
                try {
                    if ($f && $f->getError() !== UPLOAD_ERR_NO_FILE) {
                        $values[$key] = service('uploader')->storeImage($f, $key === 'logo' ? 400 : 1600);
                        service('uploader')->deleteImage(setting($key));
                    } elseif ($this->request->getPost($key . '__remove')) {
                        service('uploader')->deleteImage(setting($key));
                        $values[$key] = '';
                    }
                } catch (RuntimeException $e) {
                    $errors[] = "{$label}: " . $e->getMessage();
                }
                continue;
            }
            $v = trim((string) $this->request->getPost($key));
            if ($key === 'sipp_api_tempel') { // kunci SIPP API: dipisah, disimpan, tidak pernah ditampilkan lagi
                if ($v !== '') {
                    $keys = \App\Libraries\SippApi::parseKeys($v);
                    if ($keys) {
                        [$values['sipp_api_key'], $values['sipp_api_secret']] = $keys;
                    } else {
                        $errors[] = "{$label}: teks tidak dikenali. Salin ulang dari dashboard SIPP API kantor (tombol Salin).";
                    }
                }
                continue;
            }
            if ($key === 'turnstile_secret_tempel') { // rahasia: disimpan, tidak pernah ditampilkan lagi
                if ($v !== '') {
                    if (\App\Libraries\Turnstile::keyFormatOk($v)) {
                        $values['turnstile_secret'] = $v;
                    } else {
                        $errors[] = "{$label}: format tidak dikenali. Salin Secret Key dari dashboard Cloudflare Turnstile.";
                    }
                }
                continue;
            }
            if ($key === 'turnstile_site_key' && $v !== '' && ! \App\Libraries\Turnstile::keyFormatOk($v)) {
                $errors[] = "{$label}: format tidak dikenali. Salin Site Key dari dashboard Cloudflare Turnstile (diawali 0x).";
                continue;
            }
            if ($key === 'lhkpn_jabatan') {
                $v = implode("\n", \App\Libraries\LhkpnOrder::clean((string) $v));
                if ($v === \App\Libraries\LhkpnOrder::defaultText()) {
                    $v = ''; // sama dengan bawaan
                }
            }
            if ($key === 'footer_links2') {
                $bad = [];
                parse_footer_links($v, $bad);
                if ($bad) {
                    $errors[] = "{$label}: " . implode('; ', $bad) . '.';
                    continue;
                }
                $v = trim(preg_replace('/\R/', "\n", $v));
            }
            if ($key === 'footer_links') {
                $bad = [];
                parse_footer_links($v, $bad);
                if ($bad) {
                    $errors[] = "{$label}: " . implode('; ', $bad) . '.';
                    continue;
                }
                $v = trim(preg_replace('/\R/', "\n", $v));
                if ($v === trim(footer_links_default())) {
                    $v = ''; // sama dengan bawaan: tetap ikut perubahan URL SIWAS
                }
            }
            if ($type === 'url' && $v !== '' && (! filter_var($v, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $v))) {
                $errors[] = "{$label}: format URL tidak valid (awali dengan https://).";
                continue;
            }
            if ($type === 'email' && $v !== '' && ! filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "{$label}: format email tidak valid.";
                continue;
            }
            if ($type === 'select' && ! array_key_exists($v, $groups[$tab][1][$key][3])) {
                continue;
            }
            $values[$key] = mb_substr($v, 0, 2000);
        }
        if ($tab === 'keamanan') {
            $this->checkTurnstile($values, $errors);
        }
        service('siteSettings')->set($values);
        if ($tab === 'tautan') {
            cache()->delete('ann_feed'); // sumber / batas tahun mungkin berubah → ambil lagi saat halaman dibuka
        }
        $this->flushPublic();
        $this->log('ubah', 'Pengaturan: ' . $groups[$tab][0]);
        $archived = $tab === 'tampilan' && ! $errors ? auto_archive_run(true) : 0;
        // menu Artikel / Arsip Berita / Arsip Artikel hanya disesuaikan bila pilihannya benar-benar diubah (menu yang diatur admin tidak diganggu)
        if ($tab === 'tampilan' && ! $errors) {
            $art = (string) ($values['artikel_aktif'] ?? $artikelBefore);
            $arc = '0';
            foreach ($values as $k => $v) { // fitur Arsipkan aktif bila tombol Arsipkan = Ya atau ada Arsip otomatis
                if (($k === 'news_archive_button' && $v === '1') || (str_starts_with($k, 'news_auto_archive_') && (int) $v > 0)) {
                    $arc = '1';
                }
            }
            if ($art !== $artikelBefore || $arc !== $archiveBefore) {
                \App\Libraries\FeatureMenus::changed($arc === '1', $art === '1', $arc !== $archiveBefore, $art !== $artikelBefore);
            }
        }

        $r = redirect()->to(admin_url('pengaturan?tab=' . $tab));

        return $errors ? $r->with('error', implode('<br>', array_map('esc', $errors)))
            : $r->with('success', 'Pengaturan tersimpan.' . ($archived ? ' Arsip otomatis: ' . $archived . ' berita lama diarsipkan.' : ''));
    }

    /**
     * Turnstile hanya boleh diaktifkan bila kotak uji di halaman Pengaturan berhasil diverifikasi dengan kunci yang akan dipakai —
     * kunci yang salah tidak boleh mengunci semua admin di luar halaman login.
     */
    private function checkTurnstile(array &$values, array &$errors): void
    {
        if (($values['turnstile'] ?? setting('turnstile', '0')) !== '1') {
            return;
        }
        $site    = $values['turnstile_site_key'] ?? setting('turnstile_site_key');
        $secret  = $values['turnstile_secret'] ?? setting('turnstile_secret');
        $changed = setting('turnstile', '0') !== '1' || $site !== setting('turnstile_site_key') || $secret !== setting('turnstile_secret');
        $why     = '';
        if ($site === '' || $secret === '') {
            $why = 'isi Site Key dan Secret Key lebih dulu.';
        } elseif ($changed) {
            $r = \App\Libraries\Turnstile::verify((string) $this->request->getPost('cf-turnstile-response'), $this->request->getIPAddress(), $secret);
            if (! $r['ok']) {
                $why = $r['error'] . ($r['reachable'] ? '' : ' Server website harus bisa menghubungi challenges.cloudflare.com.');
            }
        }
        if ($why !== '') {
            $values['turnstile'] = '0';
            $errors[] = 'Cloudflare Turnstile belum diaktifkan: ' . $why . ' (Kunci lain tetap tersimpan.)';
        }
    }
}
