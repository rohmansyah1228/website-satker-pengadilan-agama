<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menu Arsip Berita / Artikel / Arsip Artikel dibuat otomatis untuk satker yang fiturnya sudah aktif
 * (lihat App\Libraries\FeatureMenus). Menu yang sudah ada tidak diubah; bila dihapus admin tidak dibuat lagi.
 */
class FeatureMenus extends Migration
{
    public function up()
    {
        try {
            helper('site');
            cache()->delete('site_settings');
            \App\Libraries\FeatureMenus::initial();
        } catch (\Throwable $e) {
            log_message('error', 'Menu fitur otomatis: ' . $e->getMessage());
        }
    }

    public function down()
    {
    }
}
