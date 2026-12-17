<?php

namespace App\Support;

/** Schutz vor Server-Side Request Forgery bei ausgehenden Aufrufen. */
class SafeUrl
{
    /** Liefert [host, port, ip] oder null, wenn das Ziel nicht erlaubt ist. */
    public static function resolve(string $url, bool $allowPrivate = false): ?array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $bare = trim($host, '[]');
        $ips = filter_var($bare, FILTER_VALIDATE_IP) ? [$bare] : (gethostbynamel($bare) ?: []);
        if (! $ips) {
            return null;
        }
        if (! $allowPrivate) {
            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return null;
                }
            }
        }

        return [$bare, $parts['port'] ?? ($scheme === 'https' ? 443 : 80), $ips[0]];
    }
}
