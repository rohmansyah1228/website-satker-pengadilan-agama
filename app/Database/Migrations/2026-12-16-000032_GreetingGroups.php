<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kelompok banner sendiri (mis. "Pengumuman", "Pengumuman Pengadaan") di modul
 * Ucapan & Banner: banner berjenis "lain" dikelompokkan lewat kolom grp dan
 * ditampilkan oleh blok beranda "Banner Bergilir".
 */
class GreetingGroups extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('greetings') && ! $this->db->fieldExists('grp', 'greetings')) {
            $this->forge->addColumn('greetings', ['grp' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'kind']]);
            $this->db->query('CREATE INDEX greetings_grp ON ' . $this->db->prefixTable('greetings') . ' (grp)');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('greetings') && $this->db->fieldExists('grp', 'greetings')) {
            $this->forge->dropColumn('greetings', 'grp');
        }
    }
}
