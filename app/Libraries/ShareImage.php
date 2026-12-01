<?php

namespace App\Libraries;

/**
 * Gambar pratinjau saat tautan dibagikan (WhatsApp, Facebook, Telegram, X).
 *
 * WhatsApp hanya menampilkan foto besar bila og:image berupa JPG/PNG yang cukup kecil (± di bawah 300 KB) dan
 * lebarnya minimal 300 piksel. Foto berita disimpan sebagai WebP & bisa besar, jadi dibuatkan salinan JPG
 * 1200 piksel di uploads/og/ (sekali saja, dipakai ulang).
 */
class ShareImage
{
    private const MAX_W   = 1200;
    private const MAX_H   = 1200;
    private const QUALITY = 80;
    private const DIR     = 'uploads/og/';

    /**
     * @return array{url:string,width:?int,height:?int}|null
     */
    public static function forPost(array $post): ?array
    {
        $cands = [];
        if (! empty($post['image'])) {
            $cands[] = (string) $post['image'];
        }
        foreach (self::contentImages((string) ($post['content'] ?? '')) as $src) {
            $cands[] = $src;
        }

        return self::first($cands);
    }

    /** Halaman: gambar sampul, atau gambar pertama di isi/blok. */
    public static function forPage(array $page): ?array
    {
        $cands = [];
        if (! empty($page['image'])) {
            $cands[] = (string) $page['image'];
        }
        foreach (self::contentImages((string) ($page['content'] ?? '') . ' ' . (string) ($page['blocks'] ?? '')) as $src) {
            $cands[] = $src;
        }

        return self::first($cands);
    }

    /** Logo satker sebagai cadangan (bukan SVG: WhatsApp tidak menampilkan SVG). */
    public static function logo(): ?array
    {
        $logo = (string) setting('logo');

        return $logo !== '' ? self::make($logo, false) : null;
    }

    /** @param list<string> $cands */
    private static function first(array $cands): ?array
    {
        foreach (array_slice(array_unique($cands), 0, 5) as $c) {
            $r = self::make($c, true);
            if ($r) {
                return $r;
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function contentImages(string $html): array
    {
        if ($html === '' || ! preg_match_all('/<img\b[^>]*?\bsrc\s*=\s*(?:\\\\?["\'])([^"\'\\\\]+)/i', $html, $m)) {
            return [];
        }

        return array_values(array_filter(array_map('html_entity_decode', $m[1]), static fn ($s) => ! str_starts_with($s, 'data:')));
    }

    /** Ubah alamat gambar (relatif, {{SITE_URL}}/, atau alamat situs sendiri) menjadi path di folder public. */
    private static function localPath(string $src): ?string
    {
        $src  = trim($src);
        $base = rtrim(base_url(), '/') . '/';
        foreach (['{{SITE_URL}}/', $base, '/'] as $pre) {
            if (str_starts_with($src, $pre)) {
                $src = substr($src, strlen($pre));
                break;
            }
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $src) || str_starts_with($src, '//')) {
            // alamat situs ini dengan domain lain (http/https, www) → tetap berkas lokal
            $path = (string) parse_url($src, PHP_URL_PATH);
            $host = (string) parse_url($src, PHP_URL_HOST);
            $self = (string) parse_url($base, PHP_URL_HOST);
            if ($host === '' || $self === '' || preg_replace('/^www\./', '', strtolower($host)) !== preg_replace('/^www\./', '', strtolower($self))) {
                return null;
            }
            $src = ltrim($path, '/');
        }
        $src = rawurldecode(strtok($src, '?#'));
        if ($src === '' || str_contains($src, '..') || ! preg_match('#^(uploads|assets)/#', $src)) {
            return null;
        }

        return is_file(FCPATH . $src) ? $src : null;
    }

    /** @return array{url:string,width:?int,height:?int}|null */
    private static function make(string $src, bool $allowRemote): ?array
    {
        $local = self::localPath($src);
        if ($local === null) {
            // gambar di situs lain (mis. hasil impor dari i.ibb.co): dipakai apa adanya
            if ($allowRemote && preg_match('#^https?://[^\s"\'<>]+\.(?:jpe?g|png|webp)(?:\?[^\s"\'<>]*)?$#i', trim($src))) {
                return ['url' => trim($src), 'width' => null, 'height' => null];
            }

            return null;
        }
        $info = @getimagesize(FCPATH . $local);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) || $info[0] < 200 || $info[1] < 100) {
            return null; // ikon kecil / SVG tidak cocok untuk pratinjau
        }
        [$w, $h] = [$info[0], $info[1]];
        $small   = filesize(FCPATH . $local) <= 300 * 1024;
        if (in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) && $small && $w <= self::MAX_W && $h <= self::MAX_H) {
            return ['url' => base_url($local), 'width' => $w, 'height' => $h];
        }

        $out = self::DIR . substr(sha1($local . '|' . filemtime(FCPATH . $local) . '|' . filesize(FCPATH . $local)), 0, 24) . '.jpg';
        if (! is_file(FCPATH . $out) && ! self::convert(FCPATH . $local, $info, FCPATH . $out)) {
            return ['url' => base_url($local), 'width' => $w, 'height' => $h]; // tidak bisa dibuat: pakai aslinya
        }
        $o = @getimagesize(FCPATH . $out);

        return ['url' => base_url($out), 'width' => $o[0] ?? null, 'height' => $o[1] ?? null];
    }

    private static function convert(string $file, array $info, string $out): bool
    {
        $fn = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'][$info[2]];
        if (! function_exists($fn) || ! function_exists('imagejpeg') || $info[0] * $info[1] > 40_000_000) {
            return false;
        }
        $src = @$fn($file);
        if (! $src) {
            return false;
        }
        $scale = min(1, self::MAX_W / $info[0], self::MAX_H / $info[1]);
        $nw    = max(1, (int) round($info[0] * $scale));
        $nh    = max(1, (int) round($info[1] * $scale));
        $dst   = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG/WebP transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $info[0], $info[1]);
        imagedestroy($src);
        if (! is_dir(dirname($out)) && ! @mkdir(dirname($out), 0755, true)) {
            imagedestroy($dst);

            return false;
        }
        imageinterlace($dst, true);
        $tmp = $out . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $ok  = @imagejpeg($dst, $tmp, self::QUALITY) && @rename($tmp, $out);
        imagedestroy($dst);
        @unlink($tmp);

        return $ok;
    }
}
