<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Induk halaman: mengelompokkan halaman (mis. 15 laporan di bawah "Laporan Perkara"). Satu tingkat. */
class PageParent extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('parent_id', 'pages')) {
            $this->forge->addColumn('pages', ['parent_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'section']]);
            $this->db->query('CREATE INDEX pages_parent_id ON ' . $this->db->prefixTable('pages') . ' (parent_id)');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('parent_id', 'pages')) {
            $this->forge->dropColumn('pages', 'parent_id');
        }
    }
}
