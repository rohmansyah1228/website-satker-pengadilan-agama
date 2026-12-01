<?php

namespace App\Controllers\Admin;

use App\Libraries\Agenda as AgendaLib;
use App\Libraries\MenuTree;

/** Pasang halaman Agenda Kegiatan (Profil Pengadilan) beserta menunya, satu klik dari menu admin Agenda. */
class Agenda extends AdminController
{
    public function install()
    {
        $this->authorize(config('AdminResources')->resources['agenda']['roles'] ?? []);
        // satu pemasangan dalam satu waktu (klik ganda / beberapa admin bersamaan tidak membuat halaman/menu ganda)
        $lock = (int) ($this->db->query("SELECT GET_LOCK('pasang_agenda', 10) AS l")->getRow()->l ?? 0);
        try {
            return $this->doInstall();
        } finally {
            if ($lock) {
                $this->db->query("SELECT RELEASE_LOCK('pasang_agenda')");
            }
        }
    }

    private function doInstall()
    {
        $now  = date('Y-m-d H:i:s');
        $page = $this->db->table('pages')->where('module', 'agenda')->orderBy('id')->get(1)->getRowArray();
        if (! $page) {
            $slug = 'agenda-kegiatan';
            for ($n = 2; $this->db->table('pages')->where(['section' => 'profil', 'slug' => $slug])->countAllResults(); $n++) {
                $slug = 'agenda-kegiatan-' . $n;
            }
            $this->db->table('pages')->insert([
                'section' => 'profil', 'slug' => $slug, 'title' => 'Agenda Kegiatan', 'content' => '', 'module' => 'agenda',
                'module_param' => AgendaLib::DEFAULT_PARAM, 'is_required' => 0, 'status' => 'published',
                'updated_by' => $this->user['id'] ?? null, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $page = $this->db->table('pages')->where('id', $this->db->insertID())->get()->getRowArray();
        } elseif ($page['status'] !== 'published') {
            $this->db->table('pages')->where('id', $page['id'])->update(['status' => 'published', 'updated_at' => $now]);
        }

        $menu = $this->db->table('menus')->where('type', 'page')->where('page_id', $page['id'])->get(1)->getRowArray();
        if ($menu) {
            $this->db->table('menus')->where('id', $menu['id'])->update(['is_active' => 1]);
        } else {
            $parent = $this->db->table('menus')->where('parent_id', null)->where('type', 'section')->where('section', $page['section'])->get(1)->getRowArray();
            $sort   = (int) ($this->db->table('menus')->selectMax('sort')->where('parent_id', $parent['id'] ?? null)->get()->getRow()->sort ?? 0);
            $this->db->table('menus')->insert(['parent_id' => $parent['id'] ?? null, 'label' => $page['title'], 'type' => 'page', 'page_id' => $page['id'],
                'sort' => $sort + 1, 'is_required' => 0, 'is_active' => 1, 'new_tab' => 0]);
        }
        MenuTree::flush();
        $this->flushPublic();
        $this->log('Pasang', 'Halaman Agenda Kegiatan');

        return redirect()->to(admin_url('data/agenda'))->with('success', 'Halaman Agenda Kegiatan tampil di menu ' . (config('SiteStructure')->sections[$page['section']]['label'] ?? 'website') . '.');
    }
}
