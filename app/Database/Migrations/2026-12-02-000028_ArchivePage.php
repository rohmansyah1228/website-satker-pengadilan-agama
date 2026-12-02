<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Halaman Arsip tersendiri (/arsip/berita, /arsip/pengumuman, /arsip/artikel): menu otomatis dari versi 2.1.5 dipindahkan ke alamat baru.
 * Halaman arsip hanya berisi berita yang diarsipkan, jadi menunya disembunyikan bila fitur Arsipkan tidak dipakai.
 */
class ArchivePage extends Migration
{
    private const MAP = [
        '/berita?tampilan=daftar'                     => '/arsip/berita',
        '/berita/kategori/pengumuman?tampilan=daftar' => '/arsip/pengumuman',
        '/berita/kategori/artikel?tampilan=daftar'    => '/arsip/artikel',
    ];

    public function up()
    {
        try {
            helper('site');
            cache()->delete('site_settings');
            $active = news_archiving();
            foreach (self::MAP as $old => $new) {
                $upd = ['url' => $new];
                if (! $active) {
                    $upd['is_active'] = 0;
                }
                $this->db->table('menus')->where('type', 'route')->where('url', $old)->update($upd);
            }
            \App\Libraries\MenuTree::flush();
        } catch (\Throwable $e) {
            log_message('error', 'Halaman arsip (menu): ' . $e->getMessage());
        }
    }

    public function down()
    {
        foreach (self::MAP as $old => $new) {
            $this->db->table('menus')->where('type', 'route')->where('url', $new)->update(['url' => $old]);
        }
    }
}
