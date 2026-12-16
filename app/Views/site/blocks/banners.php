<?php
/**
 * Blok "Banner Bergilir": memutar banner terbaru dari satu kategori Banner Lain-lain
 * (Publikasi → Banner Lain-lain). Memakai tampilan carousel yang sama dengan blok
 * Ucapan & Belasungkawa.
 * @var array $data  ['items' => []]
 * @var array $b     blok + settings
 */
$cat  = (string) ($b['settings']['category'] ?? '');
$name = banner_categories()[$cat] ?? 'Banner';
echo view('site/blocks/greetings', [
    'b'        => $b,
    'data'     => [],
    'cols'     => ['banner-' . preg_replace('/[^a-z0-9-]/', '', $cat) => [$name, $data['items'] ?? []]],
    'interval' => (int) ($b['settings']['interval'] ?? 6) * 1000,
], ['saveData' => false]); // $cols/$interval tidak boleh terbawa ke blok Ucapan & Belasungkawa
