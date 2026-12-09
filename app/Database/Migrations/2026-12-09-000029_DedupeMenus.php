<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membersihkan menu dobel akibat halaman instalasi yang dijalankan berulang (sebelum 2.2.2):
 * - menu "Beranda" (tautan "/") di tingkat atas: disisakan satu;
 * - menu bagian wajib (mis. "Profil Pengadilan") yang kembar dan tidak punya sub-menu: dihapus,
 *   yang punya sub-menu tetap dipertahankan.
 * Hanya menu bawaan (wajib SK) yang labelnya sama persis dengan menu yang disimpan; menu buatan admin
 * dan menu yang masih punya sub-menu tidak pernah dihapus.
 */
class DedupeMenus extends Migration
{
    public function up()
    {
        try {
            $rows = $this->db->table('menus')->where('parent_id', null)->orderBy('id')->get()->getResultArray();
            $kids = [];
            foreach ($this->db->table('menus')->select('parent_id, COUNT(*) n')->where('parent_id IS NOT NULL', null, false)
                ->groupBy('parent_id')->get()->getResultArray() as $r) {
                $kids[(int) $r['parent_id']] = (int) $r['n'];
            }

            $groups = [];
            foreach ($rows as $r) {
                if ($r['type'] === 'route' && trim((string) $r['url']) === '/') {
                    $groups['home'][] = $r;
                } elseif ($r['type'] === 'section' && (string) $r['section'] !== '') {
                    $groups['sec:' . $r['section']][] = $r;
                }
            }

            $drop = [];
            foreach ($groups as $list) {
                if (count($list) < 2) {
                    continue;
                }
                // yang disimpan: paling banyak sub-menu, lalu yang aktif, lalu yang paling awal dibuat
                usort($list, static fn ($a, $b) => [$kids[(int) $b['id']] ?? 0, (int) $b['is_active'], -(int) $b['id']]
                    <=> [$kids[(int) $a['id']] ?? 0, (int) $a['is_active'], -(int) $a['id']]);
                $keep = mb_strtolower(trim((string) $list[0]['label']));
                foreach (array_slice($list, 1) as $r) {
                    if (empty($kids[(int) $r['id']]) && (int) $r['is_required'] === 1
                        && mb_strtolower(trim((string) $r['label'])) === $keep) {
                        $drop[] = (int) $r['id'];
                    }
                }
            }

            if ($drop) {
                $this->db->table('menus')->whereIn('id', $drop)->delete();
                log_message('notice', 'Menu dobel dibersihkan: ' . count($drop) . ' menu (id ' . implode(', ', $drop) . ')');
                \App\Libraries\MenuTree::flush();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Bersihkan menu dobel: ' . $e->getMessage());
        }
    }

    public function down()
    {
        // tidak dapat dikembalikan (menu dobel memang tidak diinginkan)
    }
}
