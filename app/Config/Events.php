<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

// Cloudflare dapat dimatikan di Pengaturan → Keamanan: IP pengunjung lalu dibaca langsung dari koneksi,
// tanpa mempercayai header CF-Connecting-IP (lihat Config\App::$proxyIPs).
Events::on('pre_system', static function (): void {
    if (is_cli() || ! is_file(ROOTPATH . '.env')) {
        return;
    }
    try {
        if (function_exists('setting') && setting('cloudflare', '1') === '0') {
            config('App')->proxyIPs = [];
        }
    } catch (\Throwable) {
        // database belum siap (mis. saat instalasi): pakai bawaan
    }
});

// Zona waktu satker (Pengaturan → Identitas): WIB / WITA / WIT. Dipakai untuk "hari ini", jadwal terbit berita, log, dll.
Events::on('pre_system', static function (): void {
    if (! is_file(ROOTPATH . '.env')) {
        return;
    }
    try {
        $tz = function_exists('setting') ? setting('timezone', '') : '';
        if (in_array($tz, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true) && $tz !== date_default_timezone_get()) {
            date_default_timezone_set($tz);
            config('App')->appTimezone = $tz;
        }
    } catch (\Throwable) {
        // database belum siap (mis. saat instalasi): pakai bawaan (WIB)
    }
});

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        $value = ini_get('zlib.output_compression');

        if (filter_var($value, FILTER_VALIDATE_BOOLEAN) || (int) $value > 0) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

// Arsip otomatis berita per kategori (Pengaturan → Tampilan): dicek sekali sehari saat ada kunjungan, tanpa cron
Events::on('post_controller_constructor', static function (): void {
    if (is_cli() || ! is_file(ROOTPATH . '.env') || ! function_exists('auto_archive_run')) {
        return;
    }
    try {
        auto_archive_run();
    } catch (\Throwable $e) {
        log_message('error', 'Arsip otomatis gagal: ' . $e->getMessage());
    }
});
