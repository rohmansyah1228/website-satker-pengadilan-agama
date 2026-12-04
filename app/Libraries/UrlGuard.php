<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Penjaga URL untuk pengambilan dari luar (impor berita & pengumuman Badilag/MA).
 * Mencegah SSRF: hanya http/https ke alamat publik. Alamat loopback, jaringan lokal,
 * link-local, dan metadata cloud (169.254.169.254) ditolak — IP publik tetap diizinkan.
 */
class UrlGuard
{
    /**
     * Domain resmi yang boleh memakai cadangan DNS publik (lihat $officialFallback di assertPublic()).
     * Hanya sumber pengumuman bawaan (Badilag & Mahkamah Agung) yang alamatnya tertanam di kode.
     */
    private const OFFICIAL = ['mahkamahagung.go.id', 'badilag.net'];

    /** Server DNS publik lewat HTTPS (alamat IP langsung agar tidak bergantung pada DNS hosting). */
    private const DOH = [
        'https://8.8.8.8/resolve?type=A&name=',                      // Google
        'https://1.1.1.1/dns-query?type=A&name=',                    // Cloudflare
        'https://dns.google/resolve?type=A&name=',
        'https://cloudflare-dns.com/dns-query?type=A&name=',
    ];

    /** Untuk pengujian: pengganti penanya DNS publik, fn(string $host): list<string>. */
    public static ?\Closure $dohOverride = null;

    /**
     * Periksa sebelum permintaan: skema http/https dan host menunjuk ke IP publik.
     *
     * $officialFallback: untuk domain resmi (OFFICIAL), bila DNS server/hosting membelokkan host ke alamat
     * internal (mis. 127.0.0.1), alamat yang benar ditanyakan ke DNS publik (Google/Cloudflare lewat HTTPS).
     * Mengembalikan daftar CURLOPT_RESOLVE ("host:port:ip") yang harus dipakai, atau [] bila DNS server normal.
     *
     * @return list<string>
     */
    public static function assertPublic(string $url, bool $officialFallback = false): array
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Hanya alamat http/https yang diperbolehkan.');
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '') {
            throw new RuntimeException('Alamat tidak memiliki nama host yang sah.');
        }
        $ips = self::resolve($host);
        try {
            if (! $ips) {
                throw new RuntimeException('Nama host tidak dapat diterjemahkan ke alamat IP.');
            }
            foreach ($ips as $ip) {
                self::assertPublicIp($ip);
            }

            return [];
        } catch (RuntimeException $e) {
            if (! $officialFallback || ! self::isOfficial($host)) {
                throw $e;
            }
            $pub = self::resolvePublicDns($host);
            if (! $pub) {
                throw new RuntimeException($e->getMessage() . ' DNS server hosting membelokkan alamat ' . $host
                    . ', dan DNS publik (Google/Cloudflare) juga tidak dapat dihubungi dari server.');
            }
            log_message('info', 'UrlGuard: DNS server membelokkan ' . $host . ' ke ' . implode(',', $ips) . '; memakai DNS publik ' . $pub[0]);
            $port = (int) (parse_url($url, PHP_URL_PORT) ?: 0);
            $pins = [];
            foreach (array_unique(array_filter([80, 443, $port])) as $p) {
                $pins[] = $host . ':' . $p . ':' . $pub[0];
            }

            return $pins;
        }
    }

    public static function isOfficial(string $host): bool
    {
        $host = strtolower(trim($host, '.'));
        foreach (self::OFFICIAL as $d) {
            if ($host === $d || str_ends_with($host, '.' . $d)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tanyakan alamat IPv4 publik host ke DNS publik lewat HTTPS (hasil disimpan 1 jam).
     *
     * @return list<string>
     */
    public static function resolvePublicDns(string $host): array
    {
        if (self::$dohOverride) {
            $ips = (self::$dohOverride)($host);
        } else {
            $key = 'doh_' . md5($host);
            $ips = cache($key);
            if (! is_array($ips)) {
                $ips = [];
                foreach (self::DOH as $ep) {
                    $ips = self::askDoh($ep . rawurlencode($host));
                    if ($ips) {
                        break;
                    }
                }
                cache()->save($key, $ips, $ips ? 3600 : 300);
            }
        }

        return array_values(array_filter($ips, static fn ($ip) => (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            && ! str_starts_with($ip, '169.254.')));
    }

    /** @return list<string> */
    private static function askDoh(string $url): array
    {
        if (! function_exists('curl_init')) {
            return [];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 6,
            CURLOPT_HTTPHEADER => ['Accept: application/dns-json'], CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $j = is_string($body) && $code === 200 ? json_decode($body, true) : null;
        $out = [];
        foreach ((array) ($j['Answer'] ?? []) as $a) {
            if ((int) ($a['type'] ?? 0) === 1 && is_string($a['data'] ?? null)) {
                $out[] = trim($a['data']);
            }
        }

        return $out;
    }

    /** Periksa setelah permintaan: IP yang benar-benar dihubungi curl (menangkal redirect / DNS-rebinding). */
    public static function assertConnectedIpPublic($ch): void
    {
        $ip = (string) curl_getinfo($ch, CURLINFO_PRIMARY_IP);
        if ($ip !== '') {
            self::assertPublicIp($ip);
        }
    }

    private static function assertPublicIp(string $ip): void
    {
        // tolak loopback, privat, link-local, dan rentang khusus lainnya
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new RuntimeException('Alamat IP internal/privat tidak diperbolehkan (' . $ip . ').');
        }
        // 169.254.0.0/16 (link-local & metadata cloud) — sebagian versi PHP tidak menandainya reserved
        if (str_starts_with($ip, '169.254.') || strcasecmp($ip, 'fe80::') === 0 || stripos($ip, 'fe80:') === 0) {
            throw new RuntimeException('Alamat link-local tidak diperbolehkan (' . $ip . ').');
        }
    }

    /** @return list<string> daftar IP (IPv4 & IPv6) untuk host, atau host itu sendiri bila sudah berupa IP. */
    private static function resolve(string $host): array
    {
        $host = trim($host, '[]'); // IPv6 literal
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        $ips = gethostbynamel($host) ?: [];
        if (function_exists('dns_get_record')) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
                if (! empty($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
