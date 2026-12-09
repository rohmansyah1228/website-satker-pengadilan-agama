<?php

namespace App\Controllers;

use App\Libraries\PageBlocks;
use App\Libraries\SimtepaMirror;

/**
 * Penampil profil SIMTEPA di popup pegawai. SIMTEPA menolak ditampilkan di dalam website lain
 * (X-Frame-Options), maka yang ditampilkan adalah salinannya (lihat SimtepaMirror):
 * - SIMTEPA hidup → salinan (diperbarui berkala di latar belakang);
 * - SIMTEPA mati  → salinan terakhir dengan keterangan tanggal.
 */
class SimtepaProfile extends BaseController
{
    public function show(int $id)
    {
        $emp = $this->db->table('employees')->select('id, name, profile_url, is_active')->where('id', $id)->get()->getRowArray();
        $url = $emp ? PageBlocks::cleanUrl((string) $emp['profile_url']) : null;
        if (! $emp || (! $emp['is_active'] && ! admin_user()) || ! SimtepaMirror::isSimtepa($url)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $m  = new SimtepaMirror();
        $st = $m->check($url);

        $later = static function () use ($m, $url, $st) {
            register_shutdown_function(static function () use ($m, $url, $st) {
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request(); // pengunjung tidak menunggu
                }
                @set_time_limit(90);
                $m->refresh($url, $st['html']);
            });
        };

        if ($st['live']) {
            // SIMTEPA boleh ditampilkan di dalam website: buka halaman aslinya
            if ($st['need_snapshot']) {
                $later();
            }

            return redirect()->to($url)->setHeader('Cache-Control', 'no-store, max-age=0')
                ->setHeader('X-Robots-Tag', 'noindex');
        }

        $snap = $m->snapshot($url);
        if ($st['reachable'] && $st['need_snapshot']) {
            if ($snap === null) {
                // belum ada salinan: buat sekarang (sekali saja; berikutnya diperbarui di latar belakang)
                @set_time_limit(90);
                $m->refresh($url, $st['html']);
                $snap = $m->snapshot($url);
                $st   = ['snap_at' => $snap !== null ? time() : null] + $st;
            } else {
                $later();
            }
        }

        $this->response->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Referrer-Policy', 'no-referrer')
            // isi salinan tidak boleh menjalankan skrip di domain website
            ->setHeader('Content-Security-Policy', "sandbox allow-popups allow-popups-to-escape-sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'; font-src data:; frame-ancestors 'self'")
            ->setContentType('text/html', 'UTF-8');

        if ($snap !== null && $st['snap_at']) {
            return $this->response->setBody(SimtepaMirror::withBanner($snap, (int) $st['snap_at'], $url, ! $st['reachable']));
        }

        $this->response->setStatusCode(503)->setHeader('Retry-After', '300');

        return $this->response->setBody('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SIMTEPA tidak dapat diakses</title></head>'
            . '<body style="margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;background:#f6f7f6;font:15px/1.6 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#333">'
            . '<div style="max-width:460px;padding:24px;text-align:center"><div style="font-size:40px">&#9888;</div>'
            . '<h1 style="font-size:18px;margin:8px 0">SIMTEPA sedang tidak dapat diakses</h1>'
            . '<p>Profil ' . esc($emp['name']) . ' berasal dari aplikasi SIMTEPA Mahkamah Agung yang saat ini tidak merespons, dan salinannya belum tersedia di website ini. Silakan coba beberapa saat lagi.</p>'
            . '<p><a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener noreferrer" style="color:#0b6b3a">Coba buka SIMTEPA di tab baru</a></p></div></body></html>');
    }
}
