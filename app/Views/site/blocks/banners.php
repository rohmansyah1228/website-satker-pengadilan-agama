<?php
/**
 * Blok "Banner Bergilir": memutar banner terbaru dari satu kelompok buatan admin
 * (Publikasi → Ucapan & Banner, Jenis "Banner lain"). Memakai tampilan carousel
 * yang sama dengan blok Ucapan & Belasungkawa.
 * @var array $data  ['items' => []]
 * @var array $b     blok + settings
 */
$grp = trim((string) ($b['settings']['group'] ?? ''));
echo view('site/blocks/greetings', [
    'b'        => $b,
    'data'     => [],
    'cols'     => ['grp' . substr(md5($grp), 0, 6) => [$grp !== '' ? $grp : 'Banner', $data['items'] ?? []]],
    'interval' => (int) ($b['settings']['interval'] ?? 6) * 1000,
], ['saveData' => false]); // $cols/$interval tidak boleh terbawa ke blok Ucapan & Belasungkawa
