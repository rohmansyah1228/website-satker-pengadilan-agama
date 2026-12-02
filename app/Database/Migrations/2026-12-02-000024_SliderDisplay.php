<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Slider Beranda: cara menampilkan gambar (otomatis / latar judul / utuh untuk poster & infografis bertulisan)
 * dan gambar khusus HP (opsional), agar gambar tidak terpotong di layar HP.
 */
class SliderDisplay extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('display', 'sliders')) {
            $this->forge->addColumn('sliders', ['display' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'auto', 'null' => false]]);
        }
        if (! $this->db->fieldExists('image_mobile', 'sliders')) {
            $this->forge->addColumn('sliders', ['image_mobile' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]]);
        }
    }

    public function down()
    {
        foreach (['display', 'image_mobile'] as $c) {
            if ($this->db->fieldExists($c, 'sliders')) {
                $this->forge->dropColumn('sliders', $c);
            }
        }
    }
}
