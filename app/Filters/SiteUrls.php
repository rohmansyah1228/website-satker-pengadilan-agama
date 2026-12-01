<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Mengganti penanda {{SITE_URL}}/ di isi halaman dengan alamat situs yang sedang dipakai (dan tautan localhost lama). */
class SiteUrls implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $type = $response->getHeaderLine('Content-Type');
        $body = $response->getBody();
        // tautan isi yang masih menunjuk ke localhost (dibuat saat website di XAMPP) → alamat situs sekarang
        // function_exists: pada permintaan "Update Website" berkas filter ini bisa sudah versi baru sementara
        // pembantu (site_helper) yang termuat masih versi lama — jangan sampai halaman hasil pembaruan galat
        if (is_string($body) && str_contains($type, 'html') && function_exists('is_local_host') && function_exists('content_fix_local_urls') && ! is_local_host()) {
            $fixed = content_fix_local_urls($body);
            if ($fixed !== $body) {
                $response->setBody($body = $fixed);
            }
        }
        if (is_string($body) && ($type === '' || str_contains($type, 'html') || str_contains($type, 'json')) && str_contains($body, '{{SITE_URL}}/')) {
            $base = rtrim(base_url(), '/') . '/';
            // dalam JSON garis miring bisa ditulis \/
            $response->setBody(str_replace(['{{SITE_URL}}/', '{{SITE_URL}}\\/'], [$base, str_replace('/', '\\/', $base)], $body));
        }

        return $response;
    }
}
