<?php

namespace App\Services;

class HtmlStorageUrlNormalizer
{
    /**
     * Normalize relative storage URLs in HTML to absolute using app URL.
     * Handles src, href, data-mce-src, data-mce-href, and srcset.
     * Leaves absolute (http, https, //) and blob:/data: URLs untouched.
     */
    public function normalize(?string $html): ?string
    {
        if (!is_string($html) || $html === '') {
            return $html;
        }

        $appUrl = rtrim(config('app.url'), '/');

        // Normalize standard attributes (src, href, data-mce-*) with single URL values
        $html = preg_replace_callback(
            '/\b(src|href|data-mce-src|data-mce-href)\s*=\s*([\"\'])([^\"\']*)\2/i',
            function ($m) use ($appUrl) {
                $attr = $m[1];
                $q = $m[2];
                $val = $m[3];
                $new = $this->normalizeUrlIfStorage($val, $appUrl);
                return $attr . '=' . $q . $new . $q;
            },
            $html
        );

        // Normalize srcset (multiple candidates separated by commas)
        $html = preg_replace_callback(
            '/\bsrcset\s*=\s*([\"\'])([^\"\']*)\1/i',
            function ($m) use ($appUrl) {
                $q = $m[1];
                $val = $m[2];
                $candidates = array_map('trim', array_filter(explode(',', $val), function ($s) {
                    return trim($s) !== '';
                }));

                $normalized = [];
                foreach ($candidates as $cand) {
                    // Split into URL and descriptor (e.g., "image.jpg 2x" or "image.jpg 300w")
                    $parts = preg_split('/\s+/', $cand, 2);
                    $url = $parts[0] ?? '';
                    $descriptor = $parts[1] ?? '';

                    $url = $this->normalizeUrlIfStorage($url, $appUrl);
                    $normalized[] = $descriptor !== '' ? ($url . ' ' . $descriptor) : $url;
                }

                return 'srcset=' . $q . implode(', ', $normalized) . $q;
            },
            $html
        );

        return $html;
    }

    /**
     * If URL points to a relative storage path, convert to absolute using app URL.
     * Recognizes prefixes: storage/, /storage/, ./storage/, ../storage/, ../../storage/ ...
     * Skips absolute (scheme: or //) and blob:/data: URLs.
     */
    private function normalizeUrlIfStorage(string $url, string $appUrl): string
    {
        $trimmed = trim($url);

        // Absolute or scheme URLs (http:, https:, blob:, data:, //, etc.) -> unchanged
        if (preg_match('/^(?:[a-z][a-z0-9+\-.]*:|\/\/)/i', $trimmed)) {
            return $trimmed;
        }

        // Strip leading ../, ./, and / sequences
        $stripped = preg_replace('/^(?:\.{1,2}\/|\/)+/i', '', $trimmed);

        // Only rewrite when it begins with storage/
        if (preg_match('/^storage\//i', $stripped)) {
            return $appUrl . '/' . $stripped;
        }

        return $trimmed;
    }
}
