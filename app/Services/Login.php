<?php

namespace App\Services;

use App\Models\LoginToken;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Magic Link und sechsstelliger Code per E-Mail. */
class Login
{
    public static function send(string $email, ?string $name = null): void
    {
        $email = strtolower(trim($email));
        $user = User::where('email', $email)->first();
        if ($user?->blocked_at || (! $user && Settings::get('app.registration') !== '1')) {
            return; // Keine Rückmeldung, ob ein Konto besteht.
        }
        LoginToken::where('email', $email)->delete();
        $token = Str::random(48);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        LoginToken::create(['email' => $email, 'name' => $name, 'token_hash' => hash('sha256', $token), 'code_hash' => hash('sha256', $code), 'expires_at' => now()->addMinutes(20)]);

        $app = Settings::get('app.name');
        $text = implode("\n\n", array_filter([
            __('Mit diesem Link meldest du dich an (20 Minuten gültig):'),
            route('login.link', $token),
            __('Oder gib diesen Code ein: :code', ['code' => $code]),
            __('Wenn du das nicht warst, ignoriere diese Nachricht.'),
            Settings::get('mail.footer'),
        ]));
        Mail::raw($text, fn ($m) => $m->to($email)->subject(__('Anmeldung bei :app', ['app' => $app])));
    }

    public static function byToken(string $token): ?LoginToken
    {
        return LoginToken::where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
    }

    public static function byCode(string $email, string $code): ?LoginToken
    {
        $row = LoginToken::where('email', strtolower(trim($email)))->where('expires_at', '>', now())->first();
        if (! $row || $row->attempts >= 5) {
            return null;
        }
        if (! hash_equals($row->code_hash, hash('sha256', $code))) {
            $row->increment('attempts');

            return null;
        }

        return $row;
    }

    /** Verbraucht den Token und liefert das (ggf. neue) Konto. */
    public static function complete(LoginToken $row): ?User
    {
        if (! LoginToken::whereKey($row->id)->delete()) {
            return null;
        }
        $user = User::where('email', $row->email)->first()
            ?? User::create(['name' => $row->name ?: Str::headline(Str::before($row->email, '@')), 'email' => $row->email, 'locale' => app()->getLocale()]);
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user->blocked_at ? null : $user;
    }
}
