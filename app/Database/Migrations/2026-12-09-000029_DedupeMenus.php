<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Dulu (2.2.2–2.2.3) membersihkan menu dobel secara otomatis. Dinonaktifkan sejak 2.2.4 karena ikut
 * menghapus menu buatan satker; menu yang terlanjur terhapus dikembalikan oleh migrasi RestoreMenus.
 * Berkas ini dipertahankan (tanpa tindakan) agar riwayat migrasi tetap utuh.
 */
class DedupeMenus extends Migration
{
    public function up()
    {
    }

    public function down()
    {
    }
}
