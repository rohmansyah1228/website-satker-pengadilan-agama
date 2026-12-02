<?php

namespace App\Controllers\Admin;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Tombol Arsipkan / Keluarkan dari arsip pada Berita & Publikasi (bila diaktifkan di Pengaturan → Tampilan). */
class PostArchive extends AdminController
{
    public function toggle(int $id)
    {
        $this->authorize(config('AdminResources')->resources['berita']['roles'] ?? []);
        if (! news_archiving()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $post = $this->db->table('posts')->select('id, title, is_archived')->where('id', $id)->get()->getRowArray();
        if (! $post) {
            throw PageNotFoundException::forPageNotFound();
        }
        $on = empty($post['is_archived']);
        $upd = ['is_archived' => $on ? 1 : 0];
        if ($this->db->fieldExists('archive_exempt', 'posts')) {
            $upd['archive_exempt'] = $on ? 0 : 1; // dikeluarkan admin → tidak diarsipkan otomatis lagi
        }
        $this->db->table('posts')->where('id', $id)->update($upd);
        $this->log($on ? 'Arsipkan' : 'Keluarkan dari arsip', 'Berita: ' . $post['title']);
        $this->flushPublic();
        $back = previous_url();

        return redirect()->to(str_starts_with($back, admin_url('data/berita')) ? $back : admin_url('data/berita'))
            ->with('success', $on ? '"' . $post['title'] . '" diarsipkan: tidak tampil lagi di Beranda & daftar utama, tetapi tetap ada di Arsip Berita.'
                : '"' . $post['title'] . '" dikeluarkan dari arsip dan tampil lagi seperti biasa.');
    }
}
