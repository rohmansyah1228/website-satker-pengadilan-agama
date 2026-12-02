<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Kanal Artikel & Makalah: jabatan penulis (mis. "Hakim Pengadilan Agama Tulang Bawang"). */
class PostAuthorTitle extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('author_title', 'posts')) {
            $this->forge->addColumn('posts', ['author_title' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true]]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('author_title', 'posts')) {
            $this->forge->dropColumn('posts', 'author_title');
        }
    }
}
