<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Agenda Kegiatan (agenda pimpinan & satker): tanggal, jam, kegiatan, tempat, yang menghadiri, penyelenggara,
 * keterangan, tautan berita/dokumentasi. Semua isian selain tanggal & kegiatan boleh kosong.
 * Halaman & menunya dipasang dari menu admin Agenda Kegiatan (tombol "Pasang di website"), tidak otomatis.
 */
class Agenda extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('agendas')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'date'       => ['type' => 'DATE'],
                'date_end'   => ['type' => 'DATE', 'null' => true],
                'time'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 255],
                'place'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'attendees'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'organizer'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'notes'      => ['type' => 'TEXT', 'null' => true],
                'link'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['is_active', 'date']);
            $this->forge->createTable('agendas', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('agendas', true);
    }
}
