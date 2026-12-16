<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Banner Lain-lain: banner berkategori (mis. Pengumuman, Pengumuman Pengadaan)
 * yang diputar bergantian oleh blok beranda "Banner Bergilir".
 * Kategori (kunci => nama) diatur di Publikasi → Banner Lain-lain → Kelola Kategori
 * dan disimpan di pengaturan "banner_categories".
 */
class Banners extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('banners')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'cat'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pengumuman'],
                'title'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'image'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'image_alt'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'link_url'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'published_at' => ['type' => 'DATE', 'null' => true],
                'sort'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['cat', 'is_active']);
            $this->forge->addKey('published_at');
            $this->forge->createTable('banners', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('banners', true);
    }
}
