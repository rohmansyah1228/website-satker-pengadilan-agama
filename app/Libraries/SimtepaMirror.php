<?php

namespace App\Libraries;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;

/**
 * Salinan halaman profil SIMTEPA (simtepa.mahkamahagung.go.id/share/...) untuk popup profil pegawai.
 *
 * SIMTEPA mengirim "X-Frame-Options: SAMEORIGIN", sehingga browser menolak menampilkannya di dalam website lain
 * (popup kosong / ikon halaman rusak). Karena itu website menyimpan salinannya (skrip dibuang, CSS & foto
 * ditanam ke dalam berkas) dan menampilkannya di popup:
 * - SIMTEPA dapat diakses: salinan diperbarui berkala (SNAPSHOT_EVERY); bila SIMTEPA kelak mengizinkan
 *   dibingkai, pengunjung langsung diarahkan ke halaman aslinya.
 * - SIMTEPA mati / lambat: salinan terakhir ditampilkan dengan keterangan tanggalnya.
 *
 * Salinan disajikan dengan Content-Security-Policy "sandbox" sehingga isinya tidak dapat menjalankan skrip
 * di domain website.
 */
class SimtepaMirror
{
    public const HOST = 'simtepa.mahkamahagung.go.id';

    /** Selang pemeriksaan ulang status SIMTEPA (detik). */
    private const CHECK_EVERY = 300;

    /** Umur salinan sebelum diperbarui (detik). */
    private const SNAPSHOT_EVERY = 21600;

    /** Host aset yang boleh ditanam (foto pegawai di img.badilag.net, ikon di cdn.jsdelivr.net). */
    private const ASSET_HOSTS = ['mahkamahagung.go.id', 'badilag.net', 'cdn.jsdelivr.net'];

    /** Stylesheet yang tidak berguna tanpa skrip (dilewati agar salinan ringan; pace menampilkan bilah muat). */
    private const SKIP_CSS = '#(/(plugins|pace|sweetalert2?|bootstrap-table|jvectormap|datatables?)[/.@-]|/template_v2/css/icons\.css$)#i';

    private const MAX_ASSET = 1048576;      // 1 MB per berkas CSS/gambar

    private const MAX_TOTAL = 12582912;     // 12 MB seluruh aset dalam satu salinan

    private const MAX_ASSETS = 120;

    private int $assetBytes = 0;

    private int $assetCount = 0;

    /** @var array<string,string|null> */
    private array $assetCache = [];

    /** @var callable|null pengganti pengambil HTTP untuk pengujian: fn(string $url): array{0:string,1:string,2:array} */
    public static $fetcher = null;

    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? WRITEPATH . 'simtepa';
    }

    /** Alamat SIMTEPA yang sah (https/http, host SIMTEPA, jalur /share/...). */
    public static function isSimtepa(?string $url): bool
    {
        if (! $url) {
            return false;
        }
        $p = parse_url($url);

        return $p && in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)
            && strtolower($p['host'] ?? '') === self::HOST
            && str_starts_with($p['path'] ?? '', '/share/')
            && empty($p['user']) && empty($p['port']);
    }

    /**
     * Status halaman. Memeriksa SIMTEPA bila pemeriksaan terakhir sudah lewat CHECK_EVERY detik.
     * - reachable: SIMTEPA merespons dengan isi profil;
     * - live: dapat diakses DAN boleh ditampilkan di dalam website (tanpa X-Frame-Options).
     *
     * @return array{live:bool,reachable:bool,snap_at:int|null,need_snapshot:bool,html:string|null}
     */
    public function check(string $url): array
    {
        $state = $this->state($url);
        $now   = time();
        $html  = null;
        if ($now - (int) ($state['checked_at'] ?? 0) >= self::CHECK_EVERY) {
            $state['checked_at'] = $now;
            try {
                [$body, $type, $headers] = $this->fetch($url, 8);
                if (! str_contains($type, 'html') || ! $this->hasContent($body)) {
                    throw new RuntimeException('isi halaman kosong');
                }
                $state['reachable'] = true;
                $state['live']      = ! $this->refusesFrame($headers);
                $state['error']     = '';
                $html               = $body;
            } catch (\Throwable $e) {
                $state['reachable'] = false;
                $state['live']      = false;
                $state['error'] = mb_substr($e->getMessage(), 0, 200);
                log_message('info', 'SIMTEPA tidak dapat diakses (' . $url . '): ' . $e->getMessage());
            }
            $this->saveState($url, $state);
        }
        $snapAt = is_file($this->snapPath($url)) ? (int) ($state['snap_at'] ?? filemtime($this->snapPath($url))) : null;

        return [
            'live'          => (bool) ($state['live'] ?? false),
            'reachable'     => (bool) ($state['reachable'] ?? false),
            'snap_at'       => $snapAt,
            'need_snapshot' => ! empty($state['reachable']) && ($snapAt === null || $now - $snapAt >= self::SNAPSHOT_EVERY),
            'html'          => $html,
        ];
    }

    /**
     * Siapkan salinan di latar belakang (setelah halaman terkirim ke pengunjung), paling banyak satu halaman
     * per permintaan, hanya bila salinannya belum ada atau sudah lebih dari sehari.
     *
     * @param list<string> $urls
     */
    public static function warmLater(array $urls): void
    {
        static $done = false;
        $urls = array_values(array_unique(array_filter($urls, [self::class, 'isSimtepa'])));
        if ($done || ! $urls || ENVIRONMENT === 'testing') {
            return;
        }
        $m    = new self();
        $todo = null;
        foreach ($urls as $u) {
            $st = $m->state($u);
            $at = (int) ($st['snap_at'] ?? 0);
            if (time() - $at >= self::SNAPSHOT_EVERY && time() - (int) ($st['tried_at'] ?? 0) >= 1800) {
                $todo = $u;
                break;
            }
        }
        if ($todo === null) {
            return;
        }
        $done = true;
        self::afterResponse(static function () use ($m, $todo) {
            $st             = $m->state($todo);
            $st['tried_at'] = time();
            try {
                $m->saveState($todo, $st);
            } catch (\Throwable) {
                return;
            }
            $m->refresh($todo);
        });
    }

    /**
     * Jalankan pekerjaan setelah halaman terkirim ke pengunjung (pengunjung tidak menunggu).
     * PHP-FPM: fastcgi_finish_request; LiteSpeed: litespeed_finish_request; lainnya (mod_php):
     * keluaran dikirim dulu (flush) lalu pekerjaan dijalankan.
     */
    public static function afterResponse(callable $job): void
    {
        register_shutdown_function(static function () use ($job) {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            } elseif (PHP_SAPI !== 'cli') {
                ignore_user_abort(true);
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
                @flush();
            }
            @set_time_limit(180);
            try {
                $job();
            } catch (\Throwable $e) {
                log_message('warning', 'Pekerjaan latar SIMTEPA gagal: ' . $e->getMessage());
            }
        });
    }

    /** Salinan tersimpan (HTML siap tampil) atau null. */
    public function snapshot(string $url): ?string
    {
        $f = $this->snapPath($url);

        return is_file($f) ? (string) file_get_contents($f) : null;
    }

    /** Buat / perbarui salinan. $html: isi halaman yang baru diambil (agar tidak mengambil dua kali). */
    public function refresh(string $url, ?string $html = null): bool
    {
        $lock = $this->path($url, 'lock');
        if (is_file($lock) && time() - filemtime($lock) < 120) {
            return false; // sedang dibuat oleh permintaan lain
        }
        @touch($lock);
        try {
            if ($html === null) {
                [$html, $type] = $this->fetch($url, 15);
                if (! str_contains($type, 'html')) {
                    throw new RuntimeException('bukan halaman HTML');
                }
            }
            if (! $this->hasContent($html)) {
                throw new RuntimeException('isi halaman kosong');
            }
            $out = $this->build($html, $url);
            $this->write($this->snapPath($url), $out);
            $state            = $this->state($url);
            $state['snap_at'] = time();
            $this->saveState($url, $state);

            return true;
        } catch (\Throwable $e) {
            log_message('warning', 'Salinan SIMTEPA gagal dibuat (' . $url . '): ' . $e->getMessage());

            return false;
        } finally {
            @unlink($lock);
        }
    }

    /** Ubah halaman SIMTEPA menjadi satu berkas HTML mandiri tanpa skrip. */
    public function build(string $html, string $url): string
    {
        $this->assetBytes = 0;
        $this->assetCount = 0;

        $doc  = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        if (! preg_match('/<meta[^>]+charset/i', $html)) {
            $html = '<meta charset="utf-8">' . $html;
        }
        $doc->loadHTML($html, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new DOMXPath($doc);

        // 1. buang semua yang dapat menjalankan kode / memuat halaman lain
        foreach (['script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'base', 'noscript', 'template'] as $tag) {
            foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        foreach (iterator_to_array($xp->query('//meta[@http-equiv]')) as $n) {
            $n->parentNode?->removeChild($n);
        }
        foreach (iterator_to_array($xp->query('//@*')) as $attr) {
            $name = strtolower($attr->nodeName);
            $val  = trim((string) $attr->nodeValue);
            if (str_starts_with($name, 'on') || $name === 'srcset' || $name === 'formaction'
                || (in_array($name, ['href', 'src', 'action', 'poster', 'data', 'xlink:href'], true) && preg_match('/^\s*(javascript|vbscript|data:text)/i', $val))) {
                $attr->ownerElement->removeAttributeNode($attr);
            }
        }

        // 2. stylesheet SIMTEPA ditanam
        foreach (iterator_to_array($xp->query('//link')) as $link) {
            /** @var DOMElement $link */
            $rel  = strtolower($link->getAttribute('rel'));
            $href = $this->absolute($link->getAttribute('href'), $url);
            if (str_contains($rel, 'stylesheet') && $href && ! preg_match(self::SKIP_CSS, (string) parse_url($href, PHP_URL_PATH))
                && ($css = $this->asset($href, 'css')) !== null) {
                $style = $doc->createElement('style');
                $style->appendChild($doc->createTextNode($this->inlineCss($css, $href, true)));
                $link->parentNode->replaceChild($style, $link);
            } else {
                $link->parentNode?->removeChild($link);
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('style')) as $style) {
            $style->textContent = $this->inlineCss($style->textContent, $url);
        }
        foreach (iterator_to_array($xp->query('//*[@style]')) as $el) {
            $el->setAttribute('style', $this->inlineCss($el->getAttribute('style'), $url));
        }

        // 3. gambar ditanam (foto pegawai, logo)
        foreach (iterator_to_array($xp->query('//img|//input[@type="image"]')) as $img) {
            /** @var DOMElement $img */
            $src = $img->getAttribute('src') ?: $img->getAttribute('data-src');
            $abs = $src ? $this->absolute($src, $url) : null;
            $img->removeAttribute('data-src');
            $data = $abs ? $this->dataUri($abs) : null;
            if ($data) {
                $img->setAttribute('src', $data);
            } else {
                $img->removeAttribute('src');
            }
        }

        // 4. tautan dibuka di tab baru, alamat dibuat lengkap; formulir dimatikan
        foreach (iterator_to_array($xp->query('//a[@href]')) as $a) {
            /** @var DOMElement $a */
            $abs = $this->absolute($a->getAttribute('href'), $url);
            if ($abs) {
                $a->setAttribute('href', $abs);
                $a->setAttribute('target', '_blank');
                $a->setAttribute('rel', 'noopener noreferrer');
            } else {
                $a->removeAttribute('href');
            }
        }
        foreach (iterator_to_array($doc->getElementsByTagName('form')) as $f) {
            /** @var DOMElement $f */
            $f->removeAttribute('action');
        }

        // 5. penanda waktu salinan (diganti saat ditampilkan)
        $body = $doc->getElementsByTagName('body')->item(0);
        if ($body) {
            $body->insertBefore($doc->createComment('SIMTEPA-SALINAN'), $body->firstChild);
        }

        $out = $doc->saveHTML();

        return "<!DOCTYPE html>\n" . preg_replace('/^<!DOCTYPE[^>]*>\s*/i', '', (string) $out);
    }

    /** Tampilkan salinan dengan keterangan di bagian atas ($down: SIMTEPA sedang tidak dapat diakses). */
    public static function withBanner(string $snapshot, int $snapAt, string $url, bool $down = true): string
    {
        $tgl  = self::tanggal($snapAt);
        $font = 'font:13px/1.45 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif';
        $banner = $down
            ? '<div style="position:sticky;top:0;z-index:2147483647;background:#fff3cd;color:#664d03;border-bottom:1px solid #ffda6a;padding:8px 14px;' . $font . '">'
                . '<b>SIMTEPA sedang tidak dapat diakses.</b> Ditampilkan salinan tersimpan per ' . esc($tgl) . '. '
                . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener noreferrer" style="color:#664d03;text-decoration:underline">Coba buka SIMTEPA</a></div>'
            : '<div style="background:#eef5f0;color:#3d5245;border-bottom:1px solid #d3e3d8;padding:6px 14px;' . $font . '">'
                . 'Sumber: SIMTEPA Mahkamah Agung, diperbarui ' . esc($tgl) . '. '
                . '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener noreferrer" style="color:#0b6b3a">Lihat di SIMTEPA</a></div>';

        return str_replace('<!--SIMTEPA-SALINAN-->', $banner, $snapshot);
    }

    public static function tanggal(int $ts): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ' pukul ' . date('H.i', $ts);
    }

    // ------------------------------------------------------------------

    private function hasContent(string $html): bool
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html) ?? '')) ?? '');

        return mb_strlen($text) >= 40;
    }

    /** @param array<string,string> $headers */
    private function refusesFrame(array $headers): bool
    {
        $xfo = strtolower($headers['x-frame-options'] ?? '');
        if ($xfo !== '' && (str_contains($xfo, 'deny') || str_contains($xfo, 'sameorigin'))) {
            return true;
        }
        $csp = strtolower($headers['content-security-policy'] ?? '');

        return (bool) preg_match("/frame-ancestors\\s+('none'|'self')\\s*(;|$)/", $csp);
    }

    /** $fontsOnly: untuk berkas CSS umum hanya font woff2 yang ditanam (gambar latar halaman login, bendera, dll. tidak dipakai profil). */
    private function inlineCss(string $css, string $base, bool $fontsOnly = false): string
    {
        $css = preg_replace('/@import\s+[^;]+;/i', '', $css) ?? '';
        $css = preg_replace('/expression\s*\(/i', '(', $css) ?? '';

        return preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', function ($m) use ($base, $fontsOnly) {
            $ref = trim($m[2]);
            if (str_starts_with(strtolower($ref), 'data:image/') || str_starts_with(strtolower($ref), 'data:font/') || str_starts_with(strtolower($ref), 'data:application/font')) {
                return $m[0];
            }
            if (preg_match('/\.(eot|ttf|otf|woff)([?#]|$)/i', $ref) || preg_match('/\.svg[?]?[^#]*#/i', $ref)
                || ($fontsOnly && ! preg_match('/\.woff2([?#]|$)/i', $ref))) {
                return 'none'; // cukup woff2 (didukung semua browser modern) agar salinan ringan
            }
            $abs  = $this->absolute($ref, $base);
            $data = $abs ? $this->dataUri($abs) : null;

            return $data ? 'url("' . $data . '")' : 'none';
        }, $css) ?? '';
    }

    private function dataUri(string $url): ?string
    {
        $body = $this->asset($url, 'bin', $type);
        if ($body === null) {
            return null;
        }
        $type = strtolower(trim(explode(';', (string) $type)[0]));
        if (! preg_match('#^(image/(png|jpe?g|gif|webp|svg\+xml|x-icon|vnd\.microsoft\.icon)|font/[\w+.-]+|application/(font-woff2?|x-font-[\w-]+|vnd\.ms-fontobject))$#', $type)) {
            $type = $this->sniff($body, $url);
            if ($type === null) {
                return null;
            }
        }
        if ($type === 'image/svg+xml') {
            // SVG bisa memuat skrip; tampil sebagai <img> tidak menjalankannya, tetapi tetap dibersihkan
            $body = preg_replace('#<script\b.*?</script>#is', '', $body) ?? '';
        }

        return 'data:' . $type . ';base64,' . base64_encode($body);
    }

    private function sniff(string $body, string $url): ?string
    {
        $sig = substr($body, 0, 12);
        return match (true) {
            str_starts_with($sig, "\x89PNG")              => 'image/png',
            str_starts_with($sig, "\xFF\xD8\xFF")         => 'image/jpeg',
            str_starts_with($sig, 'GIF8')                 => 'image/gif',
            str_starts_with($sig, 'RIFF') && substr($sig, 8, 4) === 'WEBP' => 'image/webp',
            str_starts_with($sig, 'wOF2')                 => 'font/woff2',
            str_starts_with($sig, 'wOFF')                 => 'font/woff',
            (bool) preg_match('/\.(ttf|otf)(\?|$)/i', $url) => 'font/ttf',
            default                                       => null,
        };
    }

    /** Ambil aset dari situs Mahkamah Agung (CSS / gambar / font) dengan batas ukuran. */
    private function asset(string $url, string $kind, ?string &$type = null): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $ok   = false;
        foreach (self::ASSET_HOSTS as $h) {
            $ok = $ok || $host === $h || str_ends_with($host, '.' . $h);
        }
        if (! $ok) {
            return null; // aset dari situs lain tidak diambil
        }
        $key = $kind . '|' . $url;
        if (array_key_exists($key, $this->assetCache)) {
            [$body, $type] = $this->assetCache[$key] ?? [null, null];

            return $body;
        }
        $this->assetCache[$key] = null;
        if ($this->assetCount >= self::MAX_ASSETS || $this->assetBytes >= self::MAX_TOTAL) {
            return null;
        }
        $this->assetCount++;
        try {
            [$body, $type] = $this->fetch($url, 10, self::MAX_ASSET);
        } catch (\Throwable) {
            return null;
        }
        if (strlen($body) > self::MAX_ASSET || $this->assetBytes + strlen($body) > self::MAX_TOTAL) {
            return null;
        }
        $this->assetBytes += strlen($body);
        $this->assetCache[$key] = [$body, $type];

        return $body;
    }

    /** Ambil halaman/berkas dari SIMTEPA & situs MA/Badilag (dipakai juga oleh SimtepaStructure). */
    public function get(string $url, int $timeout = 10, int $max = 3145728): array
    {
        return $this->fetch($url, $timeout, $max);
    }

    /** @return array{0:string,1:string,2:array<string,string>} isi, content-type, header (huruf kecil) */
    private function fetch(string $url, int $timeout, int $max = 3145728): array
    {
        if (self::$fetcher) {
            return (self::$fetcher)($url);
        }
        if (! function_exists('curl_init')) {
            throw new RuntimeException('ekstensi PHP cURL belum aktif');
        }
        $pins    = UrlGuard::assertPublic($url, true);
        $ch      = curl_init($url);
        $buf     = '';
        $headers = [];
        if ($pins) {
            curl_setopt($ch, CURLOPT_RESOLVE, $pins);
        }
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 3,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT  => 5,
            CURLOPT_TIMEOUT         => $timeout,
            CURLOPT_ENCODING        => '',
            CURLOPT_USERAGENT       => 'Mozilla/5.0 (compatible; WebsiteSatker/1.0; +' . base_url() . ')',
            CURLOPT_HEADERFUNCTION  => static function ($c, $line) use (&$headers) {
                if (str_contains($line, ':')) {
                    [$k, $v]                          = explode(':', $line, 2);
                    $headers[strtolower(trim($k))] = trim($v);
                } elseif (preg_match('#^HTTP/#', $line)) {
                    $headers = []; // header dari pengalihan sebelumnya dibuang
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION   => static function ($c, $chunk) use (&$buf, $max) {
                $buf .= $chunk;

                return strlen($buf) > $max ? 0 : strlen($chunk);
            },
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $type = strtolower((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
        $err  = curl_errno($ch) ? curl_error($ch) : '';
        try {
            UrlGuard::assertConnectedIpPublic($ch);
        } finally {
            curl_close($ch);
        }
        if ($code === 0 || $code >= 400 || ($err !== '' && $buf === '')) {
            throw new RuntimeException($err ?: 'HTTP ' . $code);
        }

        return [$buf, $type, $headers];
    }

    private function absolute(string $href, string $from): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || $href[0] === '#' || preg_match('/^(javascript|vbscript|mailto|tel|data|about|blob):/i', $href)) {
            return $href !== '' && preg_match('/^(mailto|tel):/i', $href) ? $href : null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $f    = parse_url($from);
        $root = ($f['scheme'] ?? 'https') . '://' . ($f['host'] ?? '');
        if (str_starts_with($href, '//')) {
            return ($f['scheme'] ?? 'https') . ':' . $href;
        }
        if ($href[0] === '/') {
            return $root . $href;
        }
        if ($href[0] === '?') {
            return $root . ($f['path'] ?? '/') . $href;
        }
        $dir  = preg_replace('#/[^/]*$#', '/', $f['path'] ?? '/');
        $path = $dir . $href;
        // rapikan ../ dan ./
        $parts = [];
        foreach (explode('/', (string) parse_url('http://x' . $path, PHP_URL_PATH)) as $seg) {
            if ($seg === '..') {
                array_pop($parts);
            } elseif ($seg !== '.') {
                $parts[] = $seg;
            }
        }
        $q = parse_url('http://x' . $path, PHP_URL_QUERY);

        return $root . implode('/', $parts) . ($q !== null && $q !== false ? '?' . $q : '');
    }

    /** @return array<string,mixed> */
    private function state(string $url): array
    {
        $f = $this->path($url, 'json');
        $s = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;

        return is_array($s) ? $s : [];
    }

    private function saveState(string $url, array $state): void
    {
        $state['url'] = $url;
        $this->write($this->path($url, 'json'), (string) json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function snapPath(string $url): string
    {
        return $this->path($url, 'html');
    }

    private function path(string $url, string $ext): string
    {
        return $this->dir . '/' . md5($url) . '.' . $ext;
    }

    private function write(string $file, string $data): void
    {
        if (! is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
            @file_put_contents($this->dir . '/index.html', '');
        }
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $data, LOCK_EX) === false || ! @rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('tidak dapat menulis ke ' . $this->dir);
        }
    }
}
