<?php

namespace App\Database\Migrations;

use App\Libraries\Backup;
use CodeIgniter\Database\Migration;

/**
 * Mengembalikan menu yang terhapus oleh pembersih menu dobel versi 2.2.2–2.2.3.
 *
 * Sumber: cadangan database terbaru yang dibuat SEBELUM pembersih berjalan (biasanya cadangan
 * "Sebelum Update" otomatis). Menu yang ada di cadangan tetapi tidak ada lagi sekarang dikembalikan
 * dengan id, urutan, dan induk yang sama, kecuali:
 * - menu yang dihapus sendiri oleh admin (tercatat di log aktivitas),
 * - menu ke halaman yang sudah dihapus,
 * - menu yang induknya sudah tidak ada,
 * - menu bawaan (wajib SK) yang kembar persis hasil instalasi ganda (mis. "Beranda" dobel).
 * Tidak ada menu yang diubah atau dihapus oleh migrasi ini.
 */
class RestoreMenus extends Migration
{
    private const TMP = 'menus_pulih_tmp';

    public function up()
    {
        try {
            $ran = $this->db->table('migrations')->like('class', 'DedupeMenus', 'before')->get()->getRowArray();
            if (! $ran) {
                return;
            }
            // Pembersih yang bermasalah hanya ada di 2.2.2–2.2.3. Versi tanpa tindakan (sejak 2.2.8) meninggalkan
            // penanda: bila ada, tidak ada menu yang terhapus — lewati tanpa membuka cadangan.
            if ($this->db->table('settings')->where('key', 'menu_dedupe_noop')->countAllResults()) {
                return;
            }
            $since  = (int) $ran['time'];
            $backup = $this->pickBackup($since);
            if ($backup === null) {
                log_message('warning', 'Pulihkan menu: tidak ada cadangan database sebelum ' . date('Y-m-d H:i:s', $since) . '.');

                return;
            }
            $old = $this->menusFromBackup($backup);
            if (! $old) {
                return;
            }

            $now      = $this->db->table('menus')->get()->getResultArray();
            $nowIds   = array_flip(array_map('intval', array_column($now, 'id')));
            $pageIds  = array_flip(array_map('intval', array_column($this->db->table('pages')->select('id')->get()->getResultArray(), 'id')));
            $deleted  = [];
            foreach ($this->db->table('activity_logs')->select('subject')->where('action', 'hapus')->like('subject', 'Menu: ', 'after')
                ->where('created_at >=', date('Y-m-d H:i:s', $since - 86400))->get()->getResultArray() as $l) {
                $deleted[mb_strtolower(trim(mb_substr($l['subject'], 6)))] = true;
            }
            $required = [];
            foreach ($now as $m) {
                if ((int) $m['is_required'] === 1 && $m['parent_id'] === null) {
                    $required[$this->key($m)] = true;
                }
            }

            $missing = array_filter($old, static fn ($m) => ! isset($nowIds[(int) $m['id']]));
            usort($missing, static fn ($a, $b) => ($a['parent_id'] === null ? 0 : 1) <=> ($b['parent_id'] === null ? 0 : 1) ?: (int) $a['id'] <=> (int) $b['id']);

            $restored = [];
            $pending  = $missing;
            // beberapa putaran agar sub-menu dari menu yang juga dikembalikan ikut terpasang
            for ($round = 0; $round < 5 && $pending; $round++) {
                $next = [];
                foreach ($pending as $m) {
                    $label = mb_strtolower(trim((string) $m['label']));
                    if (isset($deleted[$label])) {
                        continue; // sengaja dihapus admin
                    }
                    if ($m['type'] === 'page' && ! isset($pageIds[(int) $m['page_id']])) {
                        continue; // halamannya sudah dihapus
                    }
                    if ($m['parent_id'] === null && (int) $m['is_required'] === 1 && isset($required[$this->key($m)])
                        && ! $this->hasChildren($old, (int) $m['id'])) {
                        continue; // menu bawaan kembar hasil instalasi ganda
                    }
                    if ($m['parent_id'] !== null && ! isset($nowIds[(int) $m['parent_id']])) {
                        $next[] = $m; // tunggu induknya

                        continue;
                    }
                    $this->db->table('menus')->insert($m);
                    $nowIds[(int) $m['id']] = true;
                    $restored[]             = $m['label'];
                    if ($m['parent_id'] === null && (int) $m['is_required'] === 1) {
                        $required[$this->key($m)] = true;
                    }
                }
                if (count($next) === count($pending)) {
                    break;
                }
                $pending = $next;
            }

            if ($restored) {
                \App\Libraries\MenuTree::flush();
                $msg = 'Menu dikembalikan otomatis dari cadangan ' . $backup . ': ' . count($restored) . ' menu ('
                    . mb_strimwidth(implode(', ', $restored), 0, 160, '…') . ')';
                log_message('notice', $msg);

                try {
                    $this->db->table('activity_logs')->insert([
                        'user_id' => null, 'username' => 'sistem', 'action' => 'pulihkan',
                        'subject' => mb_substr($msg, 0, 250), 'ip' => '-', 'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable) {
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Pulihkan menu: ' . $e->getMessage());
        } finally {
            try {
                $this->db->query('DROP TABLE IF EXISTS ' . $this->db->escapeIdentifiers(self::TMP));
            } catch (\Throwable) {
            }
        }
    }

    public function down()
    {
    }

    /** Cadangan terbaru (jenis apa pun) yang dibuat sebelum pembersih berjalan. */
    private function pickBackup(int $since): ?string
    {
        foreach ((new Backup())->list() as $b) { // terbaru lebih dulu
            if ($b['time'] <= $since + 5) {
                return $b['name'];
            }
        }

        return null;
    }

    /** Baca isi tabel menus dari berkas cadangan lewat tabel sementara. */
    private function menusFromBackup(string $name): array
    {
        $gz = @gzopen(Backup::dir() . $name, 'rb');
        if (! $gz) {
            return [];
        }
        $in = false;
        $sql = '';
        while (($line = gzgets($gz)) !== false) {
            if (str_starts_with($line, '-- Tabel ')) {
                if ($in) {
                    break;
                }
                $in = trim(substr($line, 9)) === 'menus';

                continue;
            }
            if ($in) {
                $sql .= $line;
            }
        }
        gzclose($gz);
        if ($sql === '' || ! preg_match_all('/^INSERT INTO `menus` .*?;\n/ms', $sql, $m)) {
            return [];
        }

        $tmp = $this->db->escapeIdentifiers(self::TMP);
        $this->db->query('DROP TABLE IF EXISTS ' . $tmp);
        $this->db->query('CREATE TABLE ' . $tmp . ' LIKE ' . $this->db->escapeIdentifiers('menus'));
        foreach ($m[0] as $stmt) {
            $this->db->query(preg_replace('/^INSERT INTO `menus`/', 'INSERT INTO ' . $tmp, $stmt));
        }
        $rows = $this->db->table(self::TMP)->get()->getResultArray();
        $this->db->query('DROP TABLE IF EXISTS ' . $tmp);

        foreach ($rows as &$r) {
            $r['parent_id'] = $r['parent_id'] === null ? null : (int) $r['parent_id'];
        }

        return $rows;
    }

    private function key(array $m): string
    {
        return mb_strtolower(trim((string) $m['label'])) . '|' . $m['type'] . '|' . trim((string) $m['url']) . '|' . $m['section'];
    }

    private function hasChildren(array $rows, int $id): bool
    {
        foreach ($rows as $r) {
            if ($r['parent_id'] === $id) {
                return true;
            }
        }

        return false;
    }
}
