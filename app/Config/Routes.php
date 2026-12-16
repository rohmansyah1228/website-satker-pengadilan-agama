<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$admin = trim(config('App')->adminPath ?: 'panel-satker', '/');

// Pemasangan lewat browser (tertutup otomatis setelah terpasang)
$routes->match(['GET', 'POST'], 'pasang', 'Install::index');

// SIPP API Kantor: server kantor mengirim jadwal sidang, statistik, panggilan ghaib (API key + HMAC, tanpa CSRF)
$routes->post('api/sipp/terima', 'Api\Sipp::terima');
$routes->get('api/sipp/(:segment)', 'Api\Sipp::ambil/$1');

// ===================== PANEL ADMIN =====================
$routes->group($admin, ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attempt');
    $routes->get('login/mfa', 'Auth::mfa');
    $routes->post('login/mfa', 'Auth::mfaVerify');
    $routes->post('logout', 'Auth::logout');

    $routes->group('', ['filter' => 'adminauth'], static function ($routes) {
        $routes->get('/', 'Dashboard::index');

        $routes->get('halaman', 'Pages::index');
        $routes->get('halaman/baru', 'Pages::create');
        $routes->post('halaman/baru', 'Pages::store');
        $routes->get('halaman/(:num)', 'Pages::edit/$1');
        $routes->post('halaman/(:num)', 'Pages::update/$1');
        $routes->post('halaman/(:num)/hapus', 'Pages::delete/$1');

        $routes->get('menu', 'Menus::index');
        $routes->get('menu/baru', 'Menus::create');
        $routes->post('menu/baru', 'Menus::store');
        $routes->get('menu/(:num)', 'Menus::edit/$1');
        $routes->post('menu/(:num)', 'Menus::update/$1');
        $routes->post('menu/susun', 'Menus::arrange');
        $routes->post('menu/(:num)/pindah', 'Menus::move/$1');
        $routes->post('menu/(:num)/hapus', 'Menus::delete/$1');

        $routes->get('beranda', 'Home::index');
        $routes->get('beranda/baru', 'Home::create');
        $routes->post('beranda/tata-letak', 'Home::layout');
        $routes->post('beranda/susunan', 'Home::arrange');
        $routes->post('beranda/baru', 'Home::store');
        $routes->get('beranda/(:num)', 'Home::edit/$1');
        $routes->post('beranda/(:num)', 'Home::update/$1');
        $routes->post('beranda/(:num)/pindah', 'Home::move/$1');
        $routes->post('beranda/(:num)/status', 'Home::toggle/$1');
        $routes->post('beranda/(:num)/salin', 'Home::duplicate/$1');
        $routes->post('beranda/(:num)/hapus', 'Home::delete/$1');

        $routes->get('pengaturan', 'Settings::index');
        $routes->post('pengaturan', 'Settings::save');
        $routes->post('pengaturan/pengumuman-segarkan', 'Settings::refreshFeed');
        $routes->post('pengaturan/menu-otomatis', 'Settings::adoptMenus');
        $routes->get('pengaturan/sipp-kantor', 'Settings::downloadSippKantor');

        $routes->get('pengguna', 'Users::index');
        $routes->get('pengguna/baru', 'Users::create');
        $routes->post('pengguna/baru', 'Users::store');
        $routes->get('pengguna/(:num)', 'Users::edit/$1');
        $routes->post('pengguna/(:num)', 'Users::update/$1');
        $routes->post('pengguna/(:num)/hapus', 'Users::delete/$1');
        $routes->post('pengguna/(:num)/reset-2fa', 'Users::reset2fa/$1');

        $routes->get('akun', 'Account::index');
        $routes->post('akun/password', 'Account::password');
        $routes->get('akun/2fa', 'Account::twofa');
        $routes->post('akun/2fa/aktifkan', 'Account::enable2fa');
        $routes->post('akun/2fa/nonaktifkan', 'Account::disable2fa');

        $routes->get('log', 'Logs::index');
        $routes->get('statistik-pengunjung', 'Visitors::index');
        $routes->get('panduan', 'Guide::index');
        $routes->get('impor', 'Import::index');
        $routes->get('impor/wordpress', 'Import::wordpress');
        $routes->post('impor/kategori-wp', 'Import::wpCategories');
        $routes->post('impor/daftar', 'Import::list');
        $routes->post('impor/jalankan', 'Import::run');
        $routes->post('impor/satu', 'Import::one');
        $routes->post('editor/gambar', 'Editor::image');
        $routes->post('editor/pdf', 'Editor::pdf');
        $routes->post('editor/berkas', 'Editor::file');
        $routes->get('editor/tautan', 'Editor::links');
        $routes->post('cache/bersihkan', 'Dashboard::clearCache');
        $routes->post('pembaruan-database', 'Dashboard::migrate');
        $routes->post('pembaruan-aplikasi', 'Dashboard::selfUpdate');
        $routes->post('pembaruan-aplikasi/batalkan', 'Dashboard::rollbackUpdate');
        $routes->get('cadangan', 'Backups::index');
        $routes->post('cadangan/buat', 'Backups::create');
        $routes->get('cadangan/unduh/(:segment)', 'Backups::download/$1');
        $routes->post('cadangan/hapus', 'Backups::delete');
        $routes->post('cadangan/pengaturan', 'Backups::settings');
        $routes->get('keamanan', 'Security::index');
        $routes->post('keamanan/periksa', 'Security::run');
        $routes->post('keamanan/pulihkan', 'Security::restore');
        $routes->post('keamanan/karantina', 'Security::quarantine');
        $routes->post('keamanan/aman', 'Security::ignore');

        // Modul data generik (slider, dokumen, pegawai, dst.) — lihat app/Config/AdminResources.php
        $routes->post('data/agenda/pasang', 'Agenda::install');
        $routes->post('data/berita/(:num)/arsip', 'PostArchive::toggle/$1');
        $routes->get('data/pegawai/kelompok', 'OptionLists::index/pegawai');
        $routes->post('data/pegawai/kelompok', 'OptionLists::save/pegawai');
        $routes->get('data/banner/kategori', 'OptionLists::index/banner');
        $routes->post('data/banner/kategori', 'OptionLists::save/banner');
        $routes->get('data/pengaduan/jenis', 'OptionLists::index/pengaduan');
        $routes->post('data/pengaduan/jenis', 'OptionLists::save/pengaduan');
        $routes->get('data/(:segment)', 'Crud::index/$1');
        $routes->get('data/(:segment)/baru', 'Crud::create/$1');
        $routes->post('data/(:segment)/baru', 'Crud::store/$1');
        $routes->get('data/(:segment)/(:num)', 'Crud::edit/$1/$2');
        $routes->post('data/(:segment)/(:num)', 'Crud::update/$1/$2');
        $routes->post('data/(:segment)/(:num)/hapus', 'Crud::delete/$1/$2');
    });
});

// ===================== SITUS PUBLIK =====================
$routes->get('berkas/(:segment)', 'Files::show/$1');
$routes->get('favicon.ico', 'Files::favicon');
$routes->get('sitemap.xml', 'Sitemap::index');
$routes->get('robots.txt', 'Sitemap::robots');
$routes->get('llms.txt', 'Sitemap::llms');
$routes->get('profil-simtepa/(:num)', 'SimtepaProfile::show/$1');

$routes->group('', ['filter' => 'visitor'], static function ($routes) {
    $routes->get('/', 'Site::home');
    $routes->get('cari', 'Search::index');
    $routes->get('arsip', 'Archive::index');
    $routes->get('arsip/(:segment)', 'Archive::index/$1');
    $routes->get('berita', 'Posts::index');
    $routes->get('berita/kategori/(:segment)', 'Posts::index/$1');
    $routes->get('berita/(:segment)', 'Posts::show/$1');
    $routes->get('galeri-video', 'Videos::index');
    $routes->get('galeri-prestasi', 'Achievements::index');
    $routes->get('pengumuman-badilag-ma', 'ExternalNotices::index');
    $routes->get('(:segment)', 'Site::section/$1');
    $routes->get('(:segment)/(:segment)', 'Site::page/$1/$2');
    $routes->get('(:segment)/(:segment)/bagan', 'Site::chart/$1/$2');
    $routes->get('(:segment)/(:segment)/(:num)', 'Site::employee/$1/$2/$3');
});

$routes->set404Override('App\Controllers\Site::notFound');
