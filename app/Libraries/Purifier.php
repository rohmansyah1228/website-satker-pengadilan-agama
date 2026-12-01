<?php

namespace App\Libraries;

/** Membersihkan HTML dari editor (cegah XSS) — Bab II huruf B.3. */
class Purifier
{
    private ?\HTMLPurifier $p = null;

    public function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }
        if ($this->p === null) {
            if (! class_exists(\HTMLPurifier::class)) {
                // fallback bila tidak dipasang lewat Composer
                $auto = ROOTPATH . 'vendor/ezyang/htmlpurifier/library/HTMLPurifier.auto.php';
                if (is_file($auto)) {
                    require_once $auto;
                }
            }
            $cfg = \HTMLPurifier_Config::createDefault();
            $dir = WRITEPATH . 'cache/htmlpurifier';
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $cfg->set('Cache.SerializerPath', $dir);
            $cfg->set('HTML.DefinitionID', 'satker-editor');
            $cfg->set('HTML.DefinitionRev', 5);
            $cfg->set('HTML.Doctype', 'XHTML 1.0 Transitional');
            $cfg->set('HTML.Allowed', implode(',', [
                'h1[style|id]', 'h2[style|id]', 'h3[style|id]', 'h4[style|id]', 'h5[style|id]', 'h6[style|id]',
                'p[style|class]', 'div[style|class]', 'span[style|class]', 'br', 'hr', 'blockquote[style]', 'pre', 'code',
                'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup', 'small',
                'ol[style|start|type]', 'ul[style|type]', 'li[style]', 'dl', 'dt', 'dd',
                'a[href|target|rel|title|id|name]',
                'img[src|alt|title|width|height|style]',
                'table[style|border|cellpadding|cellspacing|width|class]', 'caption[style]', 'colgroup', 'col[width|span|style]',
                'thead', 'tbody', 'tfoot', 'tr[style]', 'th[style|colspan|rowspan|width|scope]', 'td[style|colspan|rowspan|width]',
                'iframe[src|width|height|title|style|frameborder]',
            ]));
            $cfg->set('CSS.AllowedProperties', [
                'color', 'background-color', 'font-family', 'font-size', 'font-weight', 'font-style', 'text-decoration', 'text-align',
                'line-height', 'letter-spacing', 'vertical-align', 'width', 'height', 'max-width', 'float', 'list-style-type',
                'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom', 'padding', 'padding-left', 'padding-right',
                'border', 'border-collapse', 'border-color', 'border-style', 'border-width', 'border-spacing',
            ]);
            $cfg->set('CSS.MaxImgLength', null);
            $cfg->set('HTML.MaxImgLength', null);
            $cfg->set('Attr.EnableID', true);
            // "tampil" = buka tautan dalam penampil (popup) di dalam website, lihat site.js
            $cfg->set('Attr.AllowedFrameTargets', ['_blank', 'tampil', 'tampil-saja']);
            $cfg->set('HTML.TargetNoopener', true);
            $cfg->set('HTML.TargetNoreferrer', true);
            $cfg->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $cfg->set('Attr.AllowedClasses', ['ql-align-center', 'ql-align-right', 'ql-align-justify', 'ql-indent-1', 'ql-indent-2', 'ql-indent-3']);
            // iframe hanya dari layanan tepercaya: YouTube, Google Drive/Docs/Maps, situs pemerintah (*.go.id, mis. aplikasi
            // panggilan ghaib / SIPP / antrian milik satker) dan website ini sendiri. Wajib HTTPS (kecuali website ini).
            // Sematan dari situs lain tersedia lewat blok "Sematkan".
            $own = preg_quote(strtolower((string) parse_url(base_url(), PHP_URL_HOST)), '%');
            $cfg->set('HTML.SafeIframe', true);
            $cfg->set('URI.SafeIframeRegexp', '%^(https://(www\\.youtube(-nocookie)?\\.com/embed/|drive\\.google\\.com/|docs\\.google\\.com/|www\\.google\\.com/maps/embed'
                . '|([a-z0-9-]+\\.)+go\\.id(:\\d+)?(/|$))' . ($own !== '' ? '|https?://' . $own . '(:\\d+)?(/|$)' : '') . ')%i');
            $cfg->set('AutoFormat.RemoveEmpty', true);
            if ($def = $cfg->maybeGetRawHTMLDefinition()) {
                $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
            }
            $this->p = new \HTMLPurifier($cfg);
        }

        // alamat situs sendiri → penanda {{SITE_URL}}/ (diganti alamat terkini saat tampil, lihat Filters\SiteUrls)
        $html = content_expand_urls($html);
        if (! is_local_host()) {
            $html = content_fix_local_urls($html); // tautan localhost dari masa XAMPP → alamat situs (lalu jadi penanda)
        }

        // iframe http:// atau //… ke situs pemerintah / website ini → https:// (website memakai HTTPS; browser
        // tidak menampilkan iframe http di halaman https)
        $own  = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
        $html = (string) preg_replace_callback('~(<iframe\b[^>]*?\bsrc\s*=\s*["\'])\s*(?:http:)?//([a-z0-9.-]+)~i', static function (array $m) use ($own): string {
            $host = strtolower($m[2]);

            return (preg_match('~(^|\.)go\.id$~', $host) || ($own !== '' && $host === $own) || ! str_contains($m[0], 'http:')) ? $m[1] . 'https://' . $m[2] : $m[0];
        }, $html);

        $out = $this->p->purify($html);
        $this->warnRemovedIframes($html, $out);

        return content_collapse_urls($out);
    }

    /** Beri tahu admin bila ada iframe yang tidak disimpan (dan alasannya), alih-alih hilang diam-diam. */
    private function warnRemovedIframes(string $in, string $out): void
    {
        if (stripos($in, '<iframe') === false) {
            return;
        }
        preg_match_all('~<iframe\b[^>]*?\bsrc\s*=\s*["\']([^"\']*)~i', $in, $a);
        preg_match_all('~<iframe\b[^>]*?\bsrc\s*=\s*["\']([^"\']*)~i', $out, $b);
        $gone = array_values(array_diff(array_map('html_entity_decode', $a[1]), array_map('html_entity_decode', $b[1])));
        if (! $gone) {
            return;
        }
        $why = [];
        foreach (array_unique($gone) as $src) {
            $host = (string) parse_url($src, PHP_URL_HOST);
            $why[] = mb_substr($src, 0, 90) . ' — ' . match (true) {
                $host === '' => 'alamat tidak lengkap (harus diawali https://)',
                (bool) filter_var($host, FILTER_VALIDATE_IP) => 'memakai alamat IP; pakai nama domain (mis. https://aplikasi.pa-namasatker.go.id)',
                str_starts_with(strtolower($src), 'http:') => 'bukan HTTPS',
                default => 'situs ini tidak termasuk yang diizinkan',
            };
        }
        $msg = 'Iframe berikut TIDAK disimpan: ' . implode('; ', $why)
            . '. Iframe yang diizinkan di blok Teks: YouTube, Google Drive/Docs/Maps, situs pemerintah *.go.id, dan website ini (HTTPS). '
            . 'Untuk situs lain pakai blok "Sematkan".';
        try {
            $old = (string) session()->getFlashdata('warning');
            session()->setFlashdata('warning', $old !== '' && ! str_contains($old, $msg) ? $old . ' ' . $msg : $msg);
        } catch (\Throwable) {
        }
    }
}
