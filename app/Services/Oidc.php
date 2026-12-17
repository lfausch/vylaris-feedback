<?php

namespace App\Services;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** OpenID Connect (Authorization Code mit PKCE), z. B. für VylarisAuth. */
class Oidc
{
    public static function enabled(): bool
    {
        return Settings::get('oidc.enabled') === '1' && Settings::get('oidc.issuer') && Settings::get('oidc.client_id');
    }

    public static function discovery(): array
    {
        $issuer = rtrim((string) Settings::get('oidc.issuer'), '/');

        return Cache::remember('oidc:'.sha1($issuer), 3600, function () use ($issuer) {
            $doc = Http::timeout(10)->get($issuer.'/.well-known/openid-configuration')->throw()->json();
            if (rtrim($doc['issuer'] ?? '', '/') !== $issuer || empty($doc['authorization_endpoint']) || empty($doc['token_endpoint']) || empty($doc['userinfo_endpoint'])) {
                throw new RuntimeException('Invalid OIDC discovery document');
            }

            return $doc;
        });
    }

    public static function authorizationUrl(): string
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verifier = Str::random(80);
        session(['oidc' => compact('state', 'nonce', 'verifier')]);

        $endpoint = self::discovery()['authorization_endpoint'];

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'response_type' => 'code',
            'client_id' => Settings::get('oidc.client_id'),
            'redirect_uri' => route('oidc.callback'),
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
    }

    public static function handle(?string $code, ?string $state): User
    {
        $session = session()->pull('oidc');
        if (! $code || ! $session || ! hash_equals($session['state'], (string) $state)) {
            throw new RuntimeException('Invalid state');
        }
        $doc = self::discovery();
        $token = Http::asForm()->timeout(10)->post($doc['token_endpoint'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => route('oidc.callback'),
            'client_id' => Settings::get('oidc.client_id'),
            'client_secret' => Settings::get('oidc.client_secret'),
            'code_verifier' => $session['verifier'],
        ])->throw()->json();

        // Das ID-Token kommt direkt vom Token-Endpunkt über TLS (OIDC Core 3.1.3.7); geprüft werden die Claims.
        $claims = json_decode(base64_decode(strtr(explode('.', $token['id_token'] ?? '..')[1] ?? '', '-_', '+/')), true) ?: [];
        $audience = (array) ($claims['aud'] ?? []);
        if (rtrim($claims['iss'] ?? '', '/') !== rtrim($doc['issuer'], '/') || ! in_array(Settings::get('oidc.client_id'), $audience, true)
            || ($claims['exp'] ?? 0) < time() || ! hash_equals($session['nonce'], (string) ($claims['nonce'] ?? ''))) {
            throw new RuntimeException('Invalid ID token');
        }
        $info = Http::withToken($token['access_token'])->timeout(10)->get($doc['userinfo_endpoint'])->throw()->json();
        if (empty($info['sub']) || $info['sub'] !== ($claims['sub'] ?? null)) {
            throw new RuntimeException('Subject mismatch');
        }

        return self::user($info);
    }

    public static function user(array $info): User
    {
        if ($user = User::where('oidc_sub', $info['sub'])->first()) {
            return $user;
        }
        $email = strtolower((string) ($info['email'] ?? ''));
        $verified = filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        // Verknüpfung über die E-Mail-Adresse nur, wenn der Anbieter sie bestätigt hat.
        if (! $email || ! $verified) {
            throw new RuntimeException('Email not verified');
        }
        // Konten legt nur die Administration an; die Anmeldung beim Anbieter allein genügt nicht.
        $user = User::where('email', $email)->first() ?? throw new RuntimeException('No account for this address');
        $user->forceFill(['oidc_sub' => $info['sub'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        return $user;
    }
}
