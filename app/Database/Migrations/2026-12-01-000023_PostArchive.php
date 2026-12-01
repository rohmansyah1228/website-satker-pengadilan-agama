<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tombol "Arsipkan" berita (bila diaktifkan di Pengaturan → Tampilan): berita yang diarsipkan tidak tampil di Beranda
 * dan daftar utama Berita, tetapi tetap bisa dibuka lewat Arsip Berita (tahun/bulan/cari/daftar), pencarian, dan alamatnya.
 */
class PostArchive extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('is_archived', 'posts')) {
            $this->forge->addColumn('posts', ['is_archived' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false]]);
            $this->db->query('CREATE INDEX posts_archived ON posts (is_archived, status, published_at)');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('is_archived', 'posts')) {
            $this->forge->dropColumn('posts', 'is_archived');
        }
    }
}
