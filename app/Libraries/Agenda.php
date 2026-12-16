<?php

namespace App\Libraries;

/** Agenda Kegiatan: pilihan tampilan halaman (module_param) dan bantuan format. */
class Agenda
{
    /** Kolom opsional yang bisa dipilih tampil: kode => [kolom tabel, judul]. Tanggal & Kegiatan selalu tampil. */
    public const COLS = [
        'jam'           => ['time', 'Jam'],
        'tempat'        => ['place', 'Tempat'],
        'hadir'         => ['attendees', 'Yang Menghadiri'],
        'penyelenggara' => ['organizer', 'Penyelenggara'],
        'keterangan'    => ['notes', 'Keterangan'],
        'tautan'        => ['link', 'Dokumentasi'],
    ];

    public const DEFAULT_PARAM = 'tampilan=tabel&kolom=jam,tempat,hadir,tautan&urut=lama';

    /**
     * Pilihan tampilan dari module_param halaman, mis. "tampilan=kartu&kolom=jam,tempat&urut=baru".
     * @return array{tampilan:string,kolom:list<string>,urut:string}
     */
    public static function options(?string $param): array
    {
        $param = trim((string) $param) !== '' ? (string) $param : self::DEFAULT_PARAM;
        parse_str($param, $p);
        $tampilan = ($p['tampilan'] ?? '') === 'kartu' ? 'kartu' : 'tabel';
        $kolom    = array_values(array_filter(explode(',', (string) ($p['kolom'] ?? '')), static fn ($k) => isset(self::COLS[$k])));

        return [
            'tampilan' => $tampilan,
            'kolom'    => array_key_exists('kolom', $p) ? $kolom : ['jam', 'tempat', 'hadir', 'tautan'],
            'urut'     => in_array($p['urut'] ?? '', ['lama', 'baru'], true) ? $p['urut'] : ($tampilan === 'kartu' ? 'baru' : 'lama'),
        ];
    }

    /** Simpan pilihan dari isian Ubah Halaman. */
    public static function paramFromPost(array $post): string
    {
        $cols = array_values(array_filter((array) ($post['agenda_kolom'] ?? []), static fn ($k) => isset(self::COLS[(string) $k])));

        return http_build_query([
            'tampilan' => ($post['agenda_tampilan'] ?? '') === 'kartu' ? 'kartu' : 'tabel',
            'kolom'    => implode(',', $cols),
            'urut'     => ($post['agenda_urut'] ?? '') === 'baru' ? 'baru' : 'lama',
        ]);
    }

    /** "3 Desember 2026", atau rentang "3 – 5 Desember 2026" / "30 November – 2 Desember 2026". */
    public static function dateLabel(array $r): string
    {
        $a = (string) $r['date'];
        $b = (string) ($r['date_end'] ?? '');
        if ($b === '' || $b <= $a) {
            return tanggal_id($a);
        }
        [$ya, $ma] = [substr($a, 0, 4), substr($a, 5, 2)];
        [$yb, $mb] = [substr($b, 0, 4), substr($b, 5, 2)];
        if ($ya === $yb && $ma === $mb) {
            return (int) substr($a, 8, 2) . ' – ' . tanggal_id($b);
        }
        if ($ya === $yb) {
            return (int) substr($a, 8, 2) . ' ' . bulan_id((int) $ma) . ' – ' . tanggal_id($b);
        }

        return tanggal_id($a) . ' – ' . tanggal_id($b);
    }

    /**
     * Tujuan klik satu agenda: tautan agenda itu bila diisi, selain itu halaman Agenda Kegiatan
     * pada bulan agenda tersebut (#agenda-{id} → digulir & disorot). '' bila tidak ada tujuan.
     */
    public static function itemUrl(array $r, ?array $page): string
    {
        if (trim((string) ($r['link'] ?? '')) !== '') {
            return link_url((string) $r['link']);
        }
        if (! $page) {
            return '';
        }

        return site_url($page['section'] . '/' . $page['slug']) . '?' . http_build_query(['tahun' => (int) substr((string) $r['date'], 0, 4), 'bulan' => (int) substr((string) $r['date'], 5, 2)])
            . '#agenda-' . (int) $r['id'];
    }

    /** Halaman publik yang menampilkan agenda (terbit), atau null. */
    public static function page(): ?array
    {
        try {
            return db_connect()->table('pages')->where('module', 'agenda')->where('status', 'published')->orderBy('id')->get(1)->getRowArray() ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
