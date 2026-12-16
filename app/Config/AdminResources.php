<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Definisi modul data di panel admin (CRUD generik).
 * Menambah modul baru cukup dengan menambah entri di sini + tabel di migration.
 *
 * Jenis field: text, textarea, richtext, number, date, time, url, select, image, pdf, checkbox, icon, month, year
 */
class AdminResources extends BaseConfig
{
    public array $resources = [];

    public function __construct()
    {
        parent::__construct();
        $s      = config(SiteStructure::class);
        $grp    = employee_groups();
        $kinds  = complaint_kinds();
        $bcats  = banner_categories();
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = bulan_id($m);
        }

        $archiving = news_archiving();
        $this->resources = [
            // ------------------------------------------------ PUBLIKASI
            'berita' => [
                'table' => 'posts', 'title' => 'Berita & Publikasi', 'singular' => 'Publikasi', 'icon' => 'bi-newspaper',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['published_at', 'DESC'],
                'list'  => ['title' => 'Judul', 'category' => 'Kategori', 'status' => 'Status', 'published_at' => 'Tanggal Terbit', 'views' => 'Dibaca'],
                'search' => ['title', 'content'], 'filter' => ['category' => $s->postCategories] + ($archiving ? ['is_archived' => ['0' => 'Tidak diarsipkan', '1' => 'Diarsipkan']] : []),
                'slug'  => ['field' => 'slug', 'from' => 'title'], 'view' => 'berita/{slug}',
                'rowPartial' => $archiving ? 'admin/post_archive_btn' : null, 'filterLabels' => ['is_archived' => 'Status arsip'],
                'hint'  => 'Berita berorientasi pada pelayanan masyarakat dan inovasi, bukan sekadar liputan seremonial (Bab III huruf D). Kategori "Informasi Serta Merta" tampil sebagai pita pengumuman di atas semua halaman sampai waktu di "Tampilkan pita sampai" (bila kosong: 7 hari sejak terbit).',
                'fields' => [
                    'title'        => ['Judul', 'text', 'required|max_length[255]'],
                    'category'     => ['Kategori', 'select', 'required', 'options' => $s->postCategories],
                    'excerpt'      => ['Ringkasan', 'textarea', 'permit_empty|max_length[500]', 'help' => 'Tampil di daftar berita & hasil pencarian. Kosongkan untuk otomatis.'],
                    'content'      => ['Isi', 'richtext', 'required'],
                    'image'        => ['Gambar Utama', 'image', 'permit_empty', 'width' => 1200],
                    'image_alt'    => ['Teks Alternatif Gambar (alt)', 'text', 'permit_empty|max_length[255]', 'help' => 'Deskripsikan gambar untuk pengguna pembaca layar.'],
                    'author'       => ['Penulis', 'text', 'permit_empty|max_length[120]', 'help' => 'Untuk Artikel/Opini tulis nama lengkap dengan gelar, mis. Dr. H. Ahmad, S.H.I., M.H.'],
                    'author_title' => ['Jabatan penulis', 'text', 'permit_empty|max_length[150]', 'show_when' => 'category=artikel,opini',
                        'help' => 'Mis. Hakim Pengadilan Agama Tulang Bawang. Tampil di bawah judul: "Oleh: [Penulis] — [Jabatan]".'],
                    'published_at' => ['Tanggal Terbit', 'datetime', 'required'],
                    'expires_at'   => ['Tampilkan pita sampai', 'datetime', 'permit_empty', 'show_when' => 'category=serta-merta',
                        'help' => 'Pita kuning "Informasi Serta Merta" di atas semua halaman hilang otomatis setelah waktu ini (mis. Sabtu 24.00). Kosongkan = 7 hari sejak terbit. Beritanya tetap ada di daftar berita.'],
                    'status'       => ['Status', 'select', 'required|in_list[published,draft]', 'options' => ['published' => 'Terbit', 'draft' => 'Draft']],
                ] + ($archiving ? ['is_archived' => ['Arsipkan', 'checkbox', 'permit_empty', 'help' => 'Berita yang diarsipkan tidak tampil di Beranda dan daftar utama Berita, tetapi tetap bisa dibuka lewat Arsip Berita, pencarian, dan alamatnya.']] : []),
            ],
            'slider' => [
                'table' => 'sliders', 'title' => 'Slider Beranda', 'singular' => 'Slide', 'icon' => 'bi-images',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['sort', 'ASC'], 'max' => $s->maxSliders,
                'list'  => ['image' => 'Gambar', 'title' => 'Judul', 'sort' => 'Urutan', 'is_active' => 'Aktif'],
                'hint'  => 'Maksimal ' . $s->maxSliders . ' slide aktif (Bab III huruf C). Gambar otomatis dikompres ke WebP. Tombol dapat memakai token {sipp_url}, {ecourt_url}, {direktori_url}.',
                'fields' => [
                    'badge'        => ['Label Kecil', 'text', 'permit_empty|max_length[120]'],
                    'title'        => ['Judul', 'text', 'required|max_length[255]'],
                    'subtitle'     => ['Deskripsi', 'textarea', 'permit_empty|max_length[400]'],
                    'image'        => ['Gambar (opsional)', 'image', 'permit_empty', 'width' => 1600,
                        'help' => 'Ukuran sesuai "Tampilan gambar": Foto latar 1600×700 px (42,3×18,5 cm) · Utuh (spanduk) 1600×500 px (42,3×13,2 cm) · Gambar di samping 1200×800 px (31,8×21,2 cm). Lihat tabel ukuran di atas. Kosongkan untuk slide hijau berisi tulisan saja.'],
                    'image_alt'    => ['Teks Alternatif Gambar', 'text', 'permit_empty|max_length[255]'],
                    'display'      => ['Tampilan gambar', 'select', 'permit_empty|in_list[auto,latar,samping,utuh]', 'options' => [
                        'auto'    => 'Otomatis (disarankan)',
                        'latar'   => 'Foto latar — judul & tombol di atas foto (1600×700 px / 42,3×18,5 cm, foto tanpa tulisan)',
                        'samping' => 'Gambar di samping — latar hijau, tulisan kiri, gambar kanan (1200×800 px / 31,8×21,2 cm, boleh bertulisan)',
                        'utuh'    => 'Utuh — poster/spanduk yang sudah bertulisan, tanpa judul tambahan, tidak terpotong (1600×500 px / 42,3×13,2 cm)',
                    ], 'help' => 'Otomatis: gambar ±1600×700 dipakai sebagai foto latar; gambar yang jauh lebih lebar (spanduk) atau tegak/persegi (poster) ditampilkan utuh. Banner yang sudah berisi tulisan/logo besar sebaiknya memakai "Gambar di samping" atau "Utuh" agar tidak bertumpuk dengan judul.'],
                    'image_mobile' => ['Gambar khusus HP (opsional)', 'image', 'permit_empty', 'width' => 1080,
                        'help' => 'Bila diisi, gambar ini yang tampil di HP. Ukuran 1080×810 px (28,6×21,4 cm) atau persegi 1080×1080 px (28,6×28,6 cm). Cocok untuk versi HP dari spanduk/infografis lebar agar tulisannya terbaca.'],
                    'button_text'  => ['Teks Tombol Utama', 'text', 'permit_empty|max_length[60]'],
                    'button_url'   => ['Tautan Tombol Utama', 'url', 'permit_empty|max_length[255]'],
                    'button2_text' => ['Teks Tombol Kedua', 'text', 'permit_empty|max_length[60]'],
                    'button2_url'  => ['Tautan Tombol Kedua', 'url', 'permit_empty|max_length[255]'],
                    'sort'         => ['Urutan', 'number', 'permit_empty|integer'],
                    'is_active'    => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],
            'pintasan' => [
                'table' => 'shortcuts', 'title' => 'Pintasan Layanan', 'singular' => 'Pintasan', 'icon' => 'bi-grid-3x3-gap',
                'group' => 'Publikasi', 'roles' => [], 'order' => ['sort', 'ASC'],
                'list'  => ['image' => 'Gambar', 'icon' => 'Ikon', 'title' => 'Judul', 'grp' => 'Kelompok', 'url' => 'Tautan', 'sort' => 'Urutan', 'is_active' => 'Aktif'],
                'search' => ['title', 'grp'],
                'hint'  => 'Kartu pintasan di beranda (SIPP, e-Court, Direktori Putusan, pengaduan, Zona Integritas, aplikasi pendukung). Bisa memakai gambar atau ikon. Tautan dapat berupa token {sipp_url}, {ecourt_url}, {direktori_url}, {siwas_url}, {survey_url} yang diambil dari Pengaturan.',
                'fields' => [
                    'title'       => ['Judul', 'text', 'required|max_length[120]'],
                    'description' => ['Keterangan', 'text', 'permit_empty|max_length[255]'],
                    'grp'         => ['Kelompok', 'text', 'permit_empty|max_length[60]', 'datalist' => 'shortcut_groups',
                        'help' => 'Kosongkan untuk Pintasan Layanan Utama. Isi nama kelompok (mis. "Zona Integritas", "Aplikasi Pendukung") lalu tambahkan blok Pintasan dengan kelompok tersebut di Tampilan Beranda.'],
                    'image'       => ['Gambar (opsional)', 'image', 'permit_empty', 'width' => 800, 'help' => 'Bila diisi, gambar dipakai menggantikan ikon (mis. logo aplikasi atau banner Zona Integritas). PNG/JPG/WebP.'],
                    'icon'        => ['Ikon (Bootstrap Icons)', 'icon', 'permit_empty|max_length[60]', 'help' => 'Dipakai bila tidak ada gambar. Klik "Pilih ikon" untuk memilih dari daftar bergambar.'],
                    'url'         => ['Tautan', 'url', 'required|max_length[255]'],
                    'sort'        => ['Urutan', 'number', 'permit_empty|integer'],
                    'is_active'   => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],

            'video' => [
                'table' => 'videos', 'title' => 'Galeri Video', 'singular' => 'Video', 'icon' => 'bi-camera-video',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['published_at', 'DESC'],
                'list'  => ['image' => 'Sampul', 'title' => 'Judul', 'published_at' => 'Tanggal', 'is_active' => 'Tampil'],
                'search' => ['title', 'description'], 'view' => 'galeri-video',
                'hint'  => 'Video kegiatan & layanan (maklumat pelayanan, penandatanganan komitmen, inovasi). Tampil di halaman Galeri Video dan blok Galeri Video di Beranda.',
                'fields' => [
                    'title'        => ['Judul Video', 'text', 'required|max_length[255]'],
                    'url'          => ['Tautan Video', 'url', 'required|max_length[500]', 'help' => 'Tautan YouTube (youtube.com/watch?v=…, youtu.be/…, youtube.com/shorts/…) atau Google Drive.'],
                    'description'  => ['Keterangan', 'textarea', 'permit_empty|max_length[1000]'],
                    'image'        => ['Gambar Sampul (opsional)', 'image', 'permit_empty', 'width' => 800, 'help' => 'Kosongkan untuk YouTube: sampul diambil otomatis.'],
                    'published_at' => ['Tanggal', 'date', 'permit_empty|valid_date[Y-m-d]'],
                    'sort'         => ['Urutan', 'number', 'permit_empty|integer'],
                    'is_active'    => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],

            'ucapan' => [
                'table' => 'greetings', 'title' => 'Ucapan & Belasungkawa', 'singular' => 'Ucapan', 'icon' => 'bi-card-image',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['published_at', 'DESC'], 'timestamps' => true,
                'list'  => ['image' => 'Banner', 'kind' => 'Jenis', 'title' => 'Judul', 'published_at' => 'Tanggal', 'is_active' => 'Tampil'],
                'search' => ['title'], 'filter' => ['kind' => ['selamat' => 'Ucapan Selamat', 'belasungkawa' => 'Belasungkawa']],
                'hint'  => 'Banner ucapan selamat (mis. hari besar) dan belasungkawa. Di Beranda tampil 2 kolom bersebelahan yang memutar banner terbaru (atur jumlahnya di Tampilan Beranda → blok "Ucapan & Belasungkawa"). Gambar otomatis dikompres ke WebP.',
                'fields' => [
                    'kind'         => ['Jenis', 'select', 'required|in_list[selamat,belasungkawa]', 'options' => ['selamat' => 'Ucapan Selamat', 'belasungkawa' => 'Belasungkawa']],
                    'title'        => ['Judul / Keterangan', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. "Hari Guru Nasional 2026" atau nama yang berduka. Dipakai sebagai teks alternatif bila kosong.'],
                    'image'        => ['Banner', 'image', 'permit_empty', 'width' => 1000, 'help' => 'Poster/banner ucapan. PNG/JPG/WebP, sebaiknya rasio sekitar 1:1 atau potret.'],
                    'image_alt'    => ['Teks Alternatif Gambar', 'text', 'permit_empty|max_length[255]'],
                    'link_url'     => ['Tautan (opsional)', 'url', 'permit_empty|max_length[255]', 'help' => 'Bila diisi, banner dapat diklik menuju tautan ini.'],
                    'published_at' => ['Tanggal', 'date', 'permit_empty|valid_date[Y-m-d]', 'help' => 'Menentukan urutan "terbaru". Kosongkan = otomatis hari ini saat disimpan.'],
                    'sort'         => ['Urutan', 'number', 'permit_empty|integer'],
                    'is_active'    => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],

            'banner' => [
                'table' => 'banners', 'title' => 'Banner Lain-lain', 'singular' => 'Banner', 'icon' => 'bi-collection',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['published_at', 'DESC'], 'timestamps' => true,
                'list'  => ['image' => 'Banner', 'cat' => 'Kategori', 'title' => 'Judul', 'published_at' => 'Tanggal', 'is_active' => 'Tampil'],
                'search' => ['title'], 'filter' => ['cat' => $bcats],
                'tools' => [['url' => 'data/banner/kategori', 'label' => 'Kelola Kategori', 'icon' => 'bi-tags']],
                'hint'  => 'Banner berkategori selain ucapan & belasungkawa (mis. Pengumuman, Pengumuman Pengadaan). Setiap kategori tampil di Beranda sebagai kotak "Banner Bergilir" yang memutar banner terbaru (atur di Tampilan Beranda). Tambah atau ganti nama kategori lewat tombol Kelola Kategori. Gambar otomatis dikompres ke WebP.',
                'fields' => [
                    'cat'          => ['Kategori', 'select', 'required|in_list[' . implode(',', array_keys($bcats)) . ']', 'options' => $bcats, 'help' => 'Kategori baru ditambahkan lewat tombol Kelola Kategori di halaman Banner Lain-lain.'],
                    'title'        => ['Judul / Keterangan', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. "Pengadaan Tenaga Outsourcing 2027". Dipakai sebagai teks alternatif bila kosong.'],
                    'image'        => ['Banner', 'image', 'permit_empty', 'width' => 1000, 'help' => 'Poster/banner. PNG/JPG/WebP, sebaiknya rasio sekitar 1:1 atau potret.'],
                    'image_alt'    => ['Teks Alternatif Gambar', 'text', 'permit_empty|max_length[255]'],
                    'link_url'     => ['Tautan (opsional)', 'url', 'permit_empty|max_length[255]', 'help' => 'Bila diisi, banner dapat diklik menuju tautan ini (mis. berita atau berkas pengumuman lengkap).'],
                    'published_at' => ['Tanggal', 'date', 'permit_empty|valid_date[Y-m-d]', 'help' => 'Menentukan urutan "terbaru". Kosongkan = otomatis hari ini saat disimpan.'],
                    'sort'         => ['Urutan', 'number', 'permit_empty|integer'],
                    'is_active'    => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],

            'prestasi' => [
                'table' => 'achievements', 'title' => 'Galeri Prestasi', 'singular' => 'Prestasi', 'icon' => 'bi-trophy',
                'group' => 'Publikasi', 'roles' => ['humas'], 'order' => ['awarded_at', 'DESC'], 'timestamps' => true,
                'list'  => ['image' => 'Piagam', 'title' => 'Prestasi', 'issuer' => 'Pemberi', 'awarded_at' => 'Tanggal', 'is_active' => 'Tampil'],
                'search' => ['title', 'issuer'],
                'hint'  => 'Piagam / penghargaan yang diterima satker. Tampil di Beranda (blok "Galeri Prestasi", prestasi dengan tanggal terbaru tampil paling awal; jumlahnya diatur di Tampilan Beranda) dan di halaman Galeri Prestasi.',
                'fields' => [
                    'title'       => ['Nama Prestasi', 'text', 'required|max_length[255]', 'help' => 'mis. Predikat SANGAT BAIK IKPA DIPA 04 Triwulan III 2026.'],
                    'issuer'      => ['Pemberi Penghargaan', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. Pengadilan Tinggi Agama Banten, Badilag MA RI.'],
                    'awarded_at'  => ['Tanggal Penghargaan', 'date', 'permit_empty|valid_date[Y-m-d]', 'help' => 'Menentukan urutan: yang terbaru tampil paling awal. Kosongkan = hari ini.'],
                    'image'       => ['Foto Piagam / Penghargaan', 'image', 'permit_empty', 'width' => 1600, 'help' => 'Scan/foto piagam. PNG/JPG/WebP, otomatis dikompres ke WebP.'],
                    'image_alt'   => ['Teks Alternatif Gambar', 'text', 'permit_empty|max_length[255]', 'help' => 'Kosongkan = memakai nama prestasi.'],
                    'description' => ['Keterangan (opsional)', 'textarea', 'permit_empty|max_length[2000]'],
                    'sort'        => ['Urutan', 'number', 'permit_empty|integer', 'help' => 'Hanya dipakai bila tanggalnya sama.'],
                    'is_active'   => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],

            'agenda' => [
                'table' => 'agendas', 'title' => 'Agenda Kegiatan', 'singular' => 'Agenda', 'icon' => 'bi-calendar-event',
                'group' => 'Publikasi', 'roles' => ['humas', 'kesekretariatan'], 'order' => ['date', 'DESC', 'id', 'DESC'], 'timestamps' => true,
                'list'  => ['date' => 'Tanggal', 'time' => 'Jam', 'title' => 'Kegiatan', 'place' => 'Tempat', 'attendees' => 'Yang Menghadiri', 'is_active' => 'Tampil'],
                'search' => ['title', 'place', 'attendees', 'organizer'],
                'partial' => 'admin/agenda_notice',
                'hint'  => 'Agenda pimpinan & kegiatan satker. Cukup isi Tanggal dan Kegiatan; isian lain boleh dikosongkan. Kolom yang tampil dan bentuk tampilannya (tabel / kartu) diatur di halaman Agenda Kegiatan (Halaman → Ubah Halaman).',
                'fields' => [
                    'date'      => ['Tanggal', 'date', 'required|valid_date[Y-m-d]|year_between[2000,5]'],
                    'date_end'  => ['Sampai Tanggal (opsional)', 'date', 'permit_empty|valid_date[Y-m-d]|date_not_before[date]|year_between[2000,5]', 'help' => 'Isi bila kegiatan lebih dari satu hari, mis. Bimtek 3–5 Desember.'],
                    'time'      => ['Jam (opsional)', 'text', 'permit_empty|max_length[60]', 'help' => 'Bebas, mis. 09.00 WIB, 08.00 – selesai, Pagi.', 'datalist' => ['agendas', 'time']],
                    'title'     => ['Kegiatan', 'text', 'required|max_length[255]', 'help' => 'mis. Rapat Koordinasi Pimpinan PTA Bandar Lampung.'],
                    'place'     => ['Tempat (opsional)', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. Ruang Sidang Utama, Zoom Meeting, Aula PTA.', 'datalist' => ['agendas', 'place']],
                    'attendees' => ['Yang Menghadiri / Memimpin (opsional)', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. Ketua, Panitera, Sekretaris.', 'datalist' => ['agendas', 'attendees']],
                    'organizer' => ['Penyelenggara (opsional)', 'text', 'permit_empty|max_length[255]', 'help' => 'mis. PTA Bandar Lampung, Ditjen Badilag, Pemkab.', 'datalist' => ['agendas', 'organizer']],
                    'notes'     => ['Keterangan (opsional)', 'textarea', 'permit_empty|max_length[2000]'],
                    'link'      => ['Tautan Berita / Dokumentasi (opsional)', 'url', 'permit_empty|max_length[500]', 'help' => 'Alamat berita kegiatan ini di website (mis. /berita/judul-berita) atau tautan lain (foto, video, undangan).'],
                    'is_active' => ['Tampilkan di website', 'checkbox', 'permit_empty'],
                ],
            ],

            // ------------------------------------------------ DOKUMEN
            'dokumen' => [
                'table' => 'documents', 'title' => 'Arsip Dokumen', 'singular' => 'Dokumen', 'icon' => 'bi-file-earmark-pdf',
                'group' => 'Dokumen', 'roles' => ['kepaniteraan', 'kesekretariatan'], 'order' => ['year', 'DESC'], 'scopeDocTypes' => true,
                'list'  => ['title' => 'Judul', 'doc_type_id' => 'Jenis', 'year' => 'Tahun', 'month' => 'Bulan', 'file_id' => 'Berkas'],
                'search' => ['title'], 'filter' => ['doc_type_id' => 'doc_types'],
                'hint'  => 'Dokumen SAKIP, keuangan, PBJ, laporan bulanan, SK panjar, dll. Dokumen tahunan wajib tersedia minimal 5 tahun terakhir untuk Renstra, RKT, PK, IKU, LKjIP, Rencana Aksi & Laporan Tahunan.',
                'fields' => [
                    'doc_type_id'  => ['Jenis Dokumen', 'select', 'required|is_natural_no_zero', 'source' => ['doc_types', 'id', 'name']],
                    'title'        => ['Judul Dokumen', 'text', 'required|max_length[255]'],
                    'year'         => ['Tahun', 'year', 'required|integer|greater_than[1999]|less_than[2100]'],
                    'month'        => ['Bulan (untuk laporan bulanan)', 'select', 'permit_empty|integer', 'options' => ['' => '—'] + $months],
                    'file_id'      => ['Berkas PDF', 'pdf', 'permit_empty'],
                    'external_url' => ['atau Tautan Luar', 'url', 'permit_empty|valid_url_strict|max_length[255]', 'help' => 'Isi bila dokumen tersimpan di sistem lain. Diutamakan unggah PDF.'],
                ],
            ],
            'jenis-dokumen' => [
                'table' => 'doc_types', 'title' => 'Jenis Dokumen', 'singular' => 'Jenis Dokumen', 'icon' => 'bi-tags',
                'group' => 'Dokumen', 'roles' => [], 'order' => ['sort', 'ASC'], 'locked' => 'is_required',
                'list'  => ['name' => 'Nama', 'code' => 'Kode', 'section' => 'Bagian', 'period' => 'Periode', 'min_years' => 'Min. Tahun'],
                'hint'  => 'Jenis dokumen bawaan SK terkunci (tidak dapat dihapus/diubah kodenya). Tambahkan jenis baru lalu tempelkan pada halaman lewat modul "Daftar Dokumen".',
                'fields' => [
                    'name'        => ['Nama', 'text', 'required|max_length[150]'],
                    'code'        => ['Kode (huruf kecil & tanda -)', 'text', 'required|alpha_dash|max_length[60]', 'lockable' => true],
                    'section'     => ['Bagian Pengelola', 'select', 'required', 'options' => array_map(static fn ($x) => $x['label'], $s->sections)],
                    'period'      => ['Periode', 'select', 'required|in_list[tahunan,bulanan,tetap]', 'options' => ['tahunan' => 'Tahunan', 'bulanan' => 'Bulanan', 'tetap' => 'Tetap / sewaktu-waktu']],
                    'min_years'   => ['Minimal Tahun Tersedia', 'number', 'required|integer|greater_than[0]|less_than[11]'],
                    'description' => ['Keterangan', 'textarea', 'permit_empty'],
                    'sort'        => ['Urutan', 'number', 'permit_empty|integer'],
                ],
            ],

            // ------------------------------------------------ KEPANITERAAN
            'jadwal-sidang' => [
                'table' => 'hearings', 'title' => 'Jadwal Sidang', 'singular' => 'Jadwal', 'icon' => 'bi-calendar-week',
                'group' => 'Kepaniteraan', 'roles' => ['kepaniteraan'], 'order' => ['hearing_date', 'DESC'],
                'list'  => ['hearing_date' => 'Tanggal', 'hearing_time' => 'Jam', 'case_number' => 'Nomor Perkara', 'agenda' => 'Agenda', 'room' => 'Ruang'],
                'search' => ['case_number', 'agenda'],
                'hint'  => 'Diisi manual bila integrasi SIPP tidak diaktifkan (Pengaturan → Integrasi).',
                'fields' => [
                    'hearing_date' => ['Tanggal Sidang', 'date', 'required|valid_date[Y-m-d]'],
                    'hearing_time' => ['Jam', 'time', 'permit_empty|max_length[10]'],
                    'case_number'  => ['Nomor Perkara', 'text', 'required|max_length[80]'],
                    'agenda'       => ['Agenda Sidang', 'text', 'permit_empty|max_length[255]'],
                    'room'         => ['Ruang Sidang', 'text', 'permit_empty|max_length[100]'],
                ],
            ],
            'panggilan-ghaib' => [
                'table' => 'ghaib', 'title' => 'Panggilan Ghaib', 'singular' => 'Panggilan Ghaib', 'icon' => 'bi-megaphone',
                'group' => 'Kepaniteraan', 'roles' => ['kepaniteraan'], 'order' => ['hearing_date', 'DESC'], 'timestamps' => true,
                'list'  => ['party_name' => 'Nama Pihak', 'case_number' => 'Nomor Perkara', 'hearing_date' => 'Tanggal Sidang', 'decided_at' => 'Putus', 'file_id' => 'Relaas', 'is_active' => 'Tampil'],
                'search' => ['party_name', 'case_number'],
                'hint'  => 'Wajib memuat nama pihak, nomor perkara, tanggal sidang, dan tautan relaas. Panggilan otomatis tidak tampil 7 hari setelah tanggal sidang. Isi Tanggal Putus bila perkara sudah diputus: baris pindah ke tabel "Sudah Putus" (tampil 1 tahun).',
                'fields' => [
                    'party_name'   => ['Nama Pihak', 'text', 'required|max_length[150]'],
                    'case_number'  => ['Nomor Perkara', 'text', 'required|max_length[80]'],
                    'hearing_date' => ['Tanggal Sidang', 'date', 'required|valid_date[Y-m-d]'],
                    'decided_at'   => ['Tanggal Putus', 'date', 'permit_empty|valid_date[Y-m-d]', 'help' => 'Kosongkan selama perkara belum diputus.'],
                    'file_id'      => ['Dokumen Relaas (PDF)', 'pdf', 'permit_empty'],
                    'is_active'    => ['Tampilkan', 'checkbox', 'permit_empty'],
                ],
            ],
            'statistik-perkara' => [
                'table' => 'case_stats', 'title' => 'Statistik Perkara', 'singular' => 'Statistik Bulanan', 'icon' => 'bi-bar-chart',
                'group' => 'Kepaniteraan', 'roles' => ['kepaniteraan'], 'order' => ['year', 'DESC', 'month', 'DESC'], 'unique' => ['year', 'month'],
                'list'  => ['year' => 'Tahun', 'month' => 'Bulan', 'carried_over' => 'Sisa Lalu', 'received' => 'Masuk', 'decided' => 'Putus', 'remaining' => 'Sisa'],
                'hint'  => 'Isi setiap awal bulan untuk bulan sebelumnya. Sisa perkara dihitung otomatis bila dikosongkan.',
                'fields' => [
                    'year'         => ['Tahun', 'year', 'required|integer'],
                    'month'        => ['Bulan', 'select', 'required|integer|greater_than[0]|less_than[13]', 'options' => $months],
                    'carried_over' => ['Sisa Perkara Bulan Lalu', 'number', 'required|integer'],
                    'received'     => ['Perkara Masuk', 'number', 'required|integer'],
                    'decided'      => ['Perkara Putus', 'number', 'required|integer'],
                    'remaining'    => ['Sisa Perkara', 'number', 'permit_empty|integer'],
                ],
            ],

            // ------------------------------------------------ KESEKRETARIATAN
            'pegawai' => [
                'table' => 'employees', 'title' => 'Pejabat & Pegawai', 'singular' => 'Pegawai', 'icon' => 'bi-person-badge',
                'group' => 'Kesekretariatan', 'roles' => ['kesekretariatan'], 'order' => ['sort', 'ASC'],
                'list'  => ['photo' => 'Foto', 'name' => 'Nama', 'position' => 'Jabatan', 'grp' => 'Kelompok', 'is_active' => 'Tampil'],
                'search' => ['name', 'position'], 'filter' => ['grp' => $grp],
                'tools' => [['url' => 'data/pegawai/kelompok', 'label' => 'Kelola Kelompok', 'icon' => 'bi-diagram-3']],
                'hint'  => 'Data dapat diambil dari SIMTEPA. Setiap pegawai yang ditampilkan memiliki halaman profil sendiri (tombol mata di daftar). Tampilan daftar (kartu/tabel) diatur pada Halaman → Profil Pejabat dan Pegawai.',
                'view'  => 'profil/pegawai/{id}',
                'fields' => [
                    'name'      => ['Nama Lengkap & Gelar', 'text', 'required|max_length[150]', 'help' => 'mis. Rifky Ardhitika, S.H.I., M.H.I.'],
                    'position'  => ['Jabatan', 'text', 'permit_empty|max_length[150]', 'help' => 'mis. Ketua, Wakil Ketua, Hakim, Panitera, Sekretaris, Juru Sita'],
                    'grp'       => ['Kelompok', 'select', 'required|in_list[' . implode(',', array_keys($grp)) . ']', 'options' => $grp, 'help' => 'Nama, jumlah, dan urutan kelompok diatur lewat tombol Kelola Kelompok di halaman Pejabat & Pegawai.'],
                    'rank'      => ['Pangkat/Golongan', 'text', 'permit_empty|max_length[100]', 'help' => 'mis. Pembina Tingkat I (IV/b). Kosongkan untuk PPNPN.'],
                    'tmt'       => ['TMT Jabatan Terakhir / Mulai Bekerja', 'date', 'permit_empty|valid_date[Y-m-d]'],
                    'religion'  => ['Agama', 'select', 'permit_empty|in_list[,Islam,Kristen,Katolik,Hindu,Buddha,Konghucu]', 'options' => ['' => '—', 'Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu', 'Buddha' => 'Buddha', 'Konghucu' => 'Konghucu']],
                    'gender'    => ['Jenis Kelamin', 'select', 'permit_empty|in_list[,L,P]', 'options' => ['' => '—', 'L' => 'Pria', 'P' => 'Wanita']],
                    'photo'     => ['Foto', 'image', 'permit_empty', 'width' => 600, 'help' => 'Foto formal, sebaiknya rasio 3:4 atau persegi.'],
                    'profile_url' => ['Tautan Profil SIMTEPA (opsional)', 'url', 'permit_empty|valid_url_strict[http,https]|max_length[500]', 'help' => 'Bila diisi (mis. https://simtepa.mahkamahagung.go.id/share/profil_ketua/html/…), tombol profil membuka halaman ini di dalam website (popup). Website menyimpan salinannya otomatis, sehingga saat SIMTEPA sedang tidak dapat diakses popup menampilkan salinan terakhir. Bila kosong, memakai profil dari isian di bawah.'],
                    'bio'       => ['Profil Singkat / Sambutan (opsional)', 'richtext', 'permit_empty', 'height' => 320],
                    'education' => ['Riwayat Pendidikan', 'richtext', 'permit_empty', 'height' => 300, 'plainAs' => 'ol', 'help' => 'Gunakan daftar bernomor, mis. S-1 - IAIN Raden Fatah Palembang, Tahun Lulus 2003. Teks yang ditempel dari SIMTEPA boleh langsung dipakai.'],
                    'career'    => ['Riwayat Pekerjaan/Jabatan', 'richtext', 'permit_empty', 'height' => 300, 'plainAs' => 'ol', 'help' => 'Gunakan daftar bernomor, mis. Hakim, Pengadilan Agama Kayuagung, Tahun 2011.'],
                    'training'  => ['Riwayat Diklat/Pelatihan (opsional)', 'richtext', 'permit_empty', 'height' => 260, 'plainAs' => 'ol'],
                    'sort'      => ['Urutan', 'number', 'permit_empty|integer', 'help' => 'Angka kecil tampil lebih dulu dalam kelompoknya.'],
                    'is_active' => ['Tampilkan di website', 'checkbox', 'permit_empty'],
                ],
            ],
            'lhkpn' => [
                'table' => 'lhkpn', 'title' => 'LHKPN / LHKASN', 'singular' => 'LHKPN', 'icon' => 'bi-wallet2',
                'group' => 'Kesekretariatan', 'roles' => ['kesekretariatan'], 'order' => ['year', 'DESC'],
                'orderRaw' => static fn () => \App\Libraries\LhkpnOrder::sql('', \App\Libraries\LhkpnOrder::hasSortColumn()),
                'list'  => ['name' => 'Nama', 'position' => 'Jabatan', 'year' => 'Tahun', 'file_id' => 'Ikhtisar'],
                'search' => ['name'],
                'hint'  => 'Dokumen yang ditampilkan adalah Ikhtisar Kekayaan, minimal 2 tahun terakhir per pejabat.',
                'fields' => [
                    'name'     => ['Nama Pejabat', 'text', 'required|max_length[150]'],
                    'position' => ['Jabatan', 'combo', 'permit_empty|max_length[150]', 'combo_source' => 'lhkpn',
                        'help' => 'Pilihan diambil dari daftar urutan jabatan (Pengaturan → Identitas Satker). Pilih "Lainnya" bila jabatan belum ada di daftar.'],
                    'year'     => ['Tahun Lapor', 'year', 'required|integer'],
                    'file_id'  => ['Ikhtisar Kekayaan (PDF)', 'pdf', 'permit_empty'],
                    'sort'     => ['Urutan Tampil', 'number', 'permit_empty|integer|greater_than_equal_to[0]', 'blank_zero' => true, 'placeholder' => 'Otomatis', 'help' => 'Kosongkan = otomatis menurut jabatan (daftar urutan jabatan diatur Admin di Pengaturan → Identitas Satker). Isi angka untuk mengatur sendiri; angka kecil tampil lebih atas, mis. 31, 32, 33 untuk mengurutkan para hakim.', 'help_dynamic' => 'lhkpn'],
                ],
            ],
            'wilayah' => [
                'table' => 'jurisdictions', 'title' => 'Wilayah Yurisdiksi', 'singular' => 'Wilayah', 'icon' => 'bi-geo-alt',
                'group' => 'Kesekretariatan', 'roles' => ['kesekretariatan'], 'order' => ['sort', 'ASC'],
                'list'  => ['name' => 'Nama', 'sort' => 'Urutan'],
                'hint'  => 'Tingkat pertama: nama kecamatan. Tingkat banding: nama kabupaten/kota. Peta diunggah sebagai gambar pada halaman Profil → Wilayah Yurisdiksi.',
                'fields' => [
                    'name' => ['Nama Kecamatan / Kabupaten/Kota', 'text', 'required|max_length[150]'],
                    'sort' => ['Urutan', 'number', 'permit_empty|integer'],
                ],
            ],

            // ------------------------------------------------ LAYANAN PUBLIK
            'pengaduan' => [
                'table' => 'complaints', 'title' => 'Pengaduan & Hukuman Disiplin', 'singular' => 'Data Pengawasan', 'icon' => 'bi-shield-exclamation',
                'group' => 'Layanan Publik', 'roles' => [], 'order' => ['year', 'DESC'],
                'list'  => ['kind' => 'Jenis', 'year' => 'Tahun', 'initials' => 'Inisial', 'violation' => 'Pelanggaran', 'status' => 'Status'],
                'filter' => ['kind' => $kinds],
                'tools' => [['url' => 'data/pengaduan/jenis', 'label' => 'Kelola Jenis', 'icon' => 'bi-tags']],
                'hint'  => 'Hanya inisial nama yang ditampilkan.',
                'fields' => [
                    'kind'        => ['Jenis', 'select', 'required|in_list[' . implode(',', array_keys($kinds)) . ']', 'options' => $kinds, 'help' => 'Nama, jumlah, dan urutan jenis diatur lewat tombol Kelola Jenis. Jenis yang tampil di tiap halaman dipilih di Halaman → Ubah Halaman.'],
                    'year'        => ['Tahun', 'year', 'required|integer'],
                    'initials'    => ['Inisial Nama', 'text', 'required|max_length[20]'],
                    'violation'   => ['Jenis Pelanggaran', 'text', 'required|max_length[255]'],
                    'description' => ['Deskripsi Singkat', 'textarea', 'permit_empty'],
                    'status'      => ['Tindak Lanjut / Status Pemeriksaan', 'text', 'permit_empty|max_length[255]'],
                    'penalty'     => ['Hukuman Disiplin', 'text', 'permit_empty|max_length[255]'],
                ],
            ],
            'akses-informasi' => [
                'table' => 'info_requests', 'title' => 'Laporan Akses Informasi', 'singular' => 'Laporan Bulanan', 'icon' => 'bi-info-circle',
                'group' => 'Layanan Publik', 'roles' => [], 'order' => ['year', 'DESC', 'month', 'DESC'], 'unique' => ['year', 'month'],
                'list'  => ['year' => 'Tahun', 'month' => 'Bulan', 'received' => 'Diterima', 'granted_full' => 'Dikabulkan', 'rejected' => 'Ditolak'],
                'fields' => [
                    'year'            => ['Tahun', 'year', 'required|integer'],
                    'month'           => ['Bulan', 'select', 'required|integer', 'options' => $months],
                    'received'        => ['Jumlah Permohonan Diterima', 'number', 'required|integer'],
                    'avg_days'        => ['Rata-rata Waktu Pemenuhan (hari)', 'number', 'permit_empty|decimal'],
                    'granted_full'    => ['Dikabulkan Seluruhnya', 'number', 'required|integer'],
                    'granted_partial' => ['Dikabulkan Sebagian', 'number', 'required|integer'],
                    'rejected'        => ['Ditolak', 'number', 'required|integer'],
                    'reject_reasons'  => ['Alasan Penolakan', 'textarea', 'permit_empty'],
                ],
            ],
        ];

        /*
         * Tata letak form tambah/ubah (mengikuti tampilan Ubah Halaman):
         *   main  = kolom kiri, dikelompokkan per bagian (judul bagian => field)
         *   side  = panel kanan (pengaturan) beserta tombol Simpan
         *   intro = petunjuk singkat di atas form
         * Field yang tidak disebut otomatis masuk kolom kiri.
         */
        $layouts = [
            'berita' => [
                'main'  => ['' => ['title', 'excerpt', 'content']],
                'side'  => ['Publikasi' => ['status', 'category', 'published_at', 'expires_at', 'author'], 'Gambar Utama' => ['image', 'image_alt']],
                'intro' => 'Tulis berita, pengumuman, atau artikel. Gambar utama tampil di daftar berita dan di atas isi.',
            ],
            'slider' => [
                'main'  => ['Teks Slide' => ['badge', 'title', 'subtitle'], 'Tombol' => ['button_text', 'button_url', 'button2_text', 'button2_url']],
                'side'  => ['Gambar' => ['image', 'image_alt', 'display', 'image_mobile'], 'Tampilan' => ['sort', 'is_active']],
                'intro' => 'Slide tampil bergantian di bagian atas Beranda (maksimal 5 slide aktif).',
                'guide' => 'admin/slider_ukuran',
            ],
            'pintasan' => [
                'main'  => ['' => ['title', 'description', 'url'], 'Gambar atau Ikon' => ['image', 'icon']],
                'side'  => ['Tampilan' => ['grp', 'sort', 'is_active']],
                'intro' => 'Pintasan tampil sebagai kotak bergambar/ikon di Beranda. Kelompokkan (mis. Zona Integritas) untuk ditampilkan sebagai bagian tersendiri.',
            ],
            'video' => [
                'main'  => ['' => ['title', 'url', 'description']],
                'side'  => ['Tampilan' => ['published_at', 'sort', 'is_active'], 'Gambar Sampul' => ['image']],
                'intro' => 'Tempel tautan YouTube (atau Google Drive). Gambar sampul YouTube diambil otomatis; video diputar di dalam website.',
            ],
            'ucapan' => [
                'main'  => ['' => ['title', 'link_url']],
                'side'  => ['Banner' => ['image', 'image_alt'], 'Tampilan' => ['kind', 'published_at', 'sort', 'is_active']],
                'intro' => 'Unggah banner ucapan selamat atau belasungkawa. Di Beranda tampil bergantian (carousel) pada blok "Ucapan & Belasungkawa".',
            ],
            'banner' => [
                'main'  => ['' => ['title', 'link_url']],
                'side'  => ['Banner' => ['image', 'image_alt'], 'Tampilan' => ['cat', 'published_at', 'sort', 'is_active']],
                'intro' => 'Unggah banner dan pilih kategorinya (mis. Pengumuman). Di Beranda, banner terbaru tiap kategori tampil bergantian pada blok "Banner Bergilir".',
            ],
            'prestasi' => [
                'main'  => ['' => ['title', 'issuer', 'description']],
                'side'  => ['Piagam' => ['image', 'image_alt'], 'Tampilan' => ['awarded_at', 'sort', 'is_active']],
                'intro' => 'Unggah foto/scan piagam penghargaan. Di Beranda tampil bergantian (slider), prestasi terbaru lebih dulu.',
            ],
            'dokumen' => [
                'main'  => ['' => ['title'], 'Berkas' => ['file_id', 'external_url']],
                'side'  => ['Klasifikasi' => ['doc_type_id', 'year', 'month']],
                'intro' => 'Dokumen otomatis tampil di halaman yang memakai jenis dokumen ini (lihat panel kanan).',
            ],
            'jenis-dokumen' => [
                'main'  => ['' => ['name', 'code', 'description']],
                'side'  => ['Pengaturan' => ['section', 'period', 'min_years', 'sort']],
            ],
            'jadwal-sidang' => [
                'main'  => ['' => ['case_number', 'agenda']],
                'side'  => ['Waktu & Tempat' => ['hearing_date', 'hearing_time', 'room']],
                'intro' => 'Jadwal tampil di halaman Jadwal Persidangan sesuai tanggal sidang.',
            ],
            'panggilan-ghaib' => [
                'main'  => ['' => ['party_name', 'case_number'], 'Relaas' => ['file_id']],
                'side'  => ['Sidang' => ['hearing_date', 'decided_at'], 'Tampilan' => ['is_active']],
            ],
            'statistik-perkara' => [
                'main'  => ['Jumlah Perkara' => ['carried_over', 'received', 'decided', 'remaining']],
                'side'  => ['Periode' => ['year', 'month']],
                'intro' => 'Sisa Perkara dihitung otomatis bila dikosongkan: sisa bulan lalu + masuk − putus.',
            ],
            'pegawai' => [
                'main'  => ['' => ['name', 'position', 'rank', 'profile_url'], 'Profil Singkat' => ['bio'], 'Riwayat' => ['education', 'career', 'training']],
                'side'  => ['Foto' => ['photo'], 'Data Pegawai' => ['grp', 'tmt', 'religion', 'gender'], 'Tampilan' => ['sort', 'is_active']],
            ],
            'lhkpn' => [
                'main'  => ['' => ['name', 'position'], 'Berkas' => ['file_id']],
                'side'  => ['Periode' => ['year'], 'Tampilan' => ['sort']],
                'intro' => 'Unggah Ikhtisar Kekayaan, minimal 2 tahun terakhir untuk setiap pejabat wajib lapor.',
            ],
            'wilayah' => [
                'main'  => ['' => ['name']],
                'side'  => ['Tampilan' => ['sort']],
            ],
            'pengaduan' => [
                'main'  => ['' => ['initials', 'violation', 'description'], 'Penanganan' => ['status', 'penalty']],
                'side'  => ['Klasifikasi' => ['kind', 'year']],
                'intro' => 'Gunakan inisial (bukan nama lengkap) untuk melindungi privasi pihak yang dilaporkan.',
            ],
            'agenda' => [
                'main'  => ['' => ['title', 'time', 'place', 'attendees', 'organizer', 'notes', 'link']],
                'side'  => ['Waktu' => ['date', 'date_end'], 'Tampilan' => ['is_active']],
            ],
            'akses-informasi' => [
                'main'  => ['Permohonan Informasi' => ['received', 'avg_days', 'granted_full', 'granted_partial', 'rejected', 'reject_reasons']],
                'side'  => ['Periode' => ['year', 'month']],
            ],
        ];
        foreach ($layouts as $k => $l) {
            if (isset($this->resources[$k])) {
                $this->resources[$k]['layout'] = $l;
            }
        }
    }
}