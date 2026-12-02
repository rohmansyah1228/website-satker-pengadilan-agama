<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Arsip otomatis berita per kategori (Pengaturan → Tampilan).
 * posts.archive_exempt = 1: admin mengeluarkan berita dari arsip, jadi tidak diarsipkan otomatis lagi.
 */
class PostArchiveExempt extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('archive_exempt', 'posts')) {
            $this->forge->addColumn('posts', ['archive_exempt' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false]]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('archive_exempt', 'posts')) {
            $this->forge->dropColumn('posts', 'archive_exempt');
        }
    }
}
