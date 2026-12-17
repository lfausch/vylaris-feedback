<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\Prepare;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit;
use App\Services\PersonalData;
use App\Services\Updater;
use App\Services\Uploads;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/** Nur für Superadmins (Route geschützt durch can:superadmin). */
class SystemController extends Controller
{
    public function status()
    {
        $token = Settings::get('cron.token');

        return view('admin.system.status', ['checks' => [
            __('Version') => Updater::current(),
            'PHP' => PHP_VERSION,
            __('Datenbank') => DB::connection()->getDriverName(),
            __('Letzter Cron-Lauf') => cache('cron.last') ? \Illuminate\Support\Carbon::parse(cache('cron.last'))->diffForHumans() : __('noch nie'),
            __('Wartende Aufgaben') => DB::table('jobs')->count(),
            __('Fehlgeschlagene Aufgaben') => DB::table('failed_jobs')->count(),
            __('Speicher beschreibbar') => is_writable(storage_path()) ? __('Ja') : __('Nein'),
            __('Debug-Modus') => config('app.debug') ? __('Ja') : __('Nein'),
        ], 'cronUrl' => $token ? route('cron', $token) : null, 'php' => base_path('artisan')]);
    }

    public function users(Request $request)
    {
        $q = (string) $request->query('q');

        return view('admin.system.users', ['users' => User::when($q, fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))->orderBy('name')->paginate(40)->withQueryString(), 'q' => $q]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:190|unique:users,email']);
        $user = User::create(['name' => $data['name'], 'email' => strtolower($data['email'])]);
        $user->forceFill(['is_superadmin' => $request->boolean('admin')])->save();
        Audit::log('user.created', $user->name);
        try {
            $text = __('Für dich wurde ein Konto bei :app angelegt. Melde dich hier mit dieser E-Mail-Adresse an:', ['app' => Settings::get('app.name')])."\n".route('login');
            Mail::raw($text, fn ($m) => $m->to($user->email)->subject(__('Dein Konto bei :app', ['app' => Settings::get('app.name')])));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['send' => __('Das Konto ist angelegt, die E-Mail konnte aber nicht verschickt werden.')]);
        }

        return back()->with('status', __('Konto angelegt. :email wurde benachrichtigt.', ['email' => $user->email]));
    }

    public function userAction(Request $request, User $user, string $action)
    {
        if ($action === 'export') {
            Audit::log('user.exported', $user->name);

            return response()->json(PersonalData::export($user), 200, ['Content-Disposition' => 'attachment; filename="user-'.$user->id.'.json"']);
        }
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => __('Das geht nicht mit dem eigenen Konto.')]);
        }
        abort_if($user->anonymized_at, 422);
        Audit::log('user.'.$action, $action === 'anonymize' ? '#'.$user->id : $user->name);
        match ($action) {
            'block' => $user->forceFill(['blocked_at' => $user->blocked_at ? null : now()])->save(),
            'superadmin' => $user->forceFill(['is_superadmin' => ! $user->is_superadmin])->save(),
            'anonymize' => PersonalData::anonymize($user),
        };

        return back()->with('status', __('Gespeichert.'));
    }

    public function settings()
    {
        return view('admin.system.settings', ['locales' => Prepare::LOCALES]);
    }

    public function saveSettings(Request $request, string $section)
    {
        $rules = [
            'general' => [
                'app.name' => 'required|string|max:60', 'company.name' => ['nullable', 'string', 'max:120', 'not_regex:/[\r\n]/'], 'company.reply_to' => 'nullable|email|max:190',
                'app.accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'app.default_locale' => ['required', Rule::in(array_keys(Prepare::LOCALES))],
                'app.imprint_url' => 'nullable|url:http,https', 'app.privacy_url' => 'nullable|url:http,https',
            ],
            'mail' => [
                'mail.host' => 'nullable|string|max:190', 'mail.port' => 'nullable|integer|min:1|max:65535', 'mail.encryption' => 'required|in:tls,ssl',
                'mail.username' => 'nullable|string|max:190', 'mail.password' => 'nullable|string|max:190', 'mail.from' => 'nullable|email',
                'mail.intro' => 'nullable|string|max:500', 'mail.footer' => 'nullable|string|max:500',
            ],
            'oidc' => ['oidc.issuer' => 'nullable|url:http,https', 'oidc.client_id' => 'nullable|string|max:190', 'oidc.client_secret' => 'nullable|string|max:300', 'oidc.label' => 'nullable|string|max:40'],
            'privacy' => ['retention.audit_days' => 'required|integer|min:30|max:3650', 'retention.delivery_days' => 'required|integer|min:1|max:365'],
        ][$section];
        $toggles = ['general' => ['app.show_vylaris_branding', 'webhooks.allow_private'], 'oidc' => ['oidc.enabled']][$section] ?? [];

        // Formularfelder heissen z. B. app__name, weil Punkte in Regeln Verschachtelung bedeuten.
        $mapped = [];
        foreach ($rules as $key => $rule) {
            $mapped[str_replace('.', '__', $key)] = $rule;
        }
        $data = $request->validate($mapped);
        foreach (array_keys($rules) as $key) {
            $value = $data[str_replace('.', '__', $key)] ?? null;
            // Leere Geheimnisfelder behalten den gespeicherten Wert.
            if (in_array($key, ['mail.password', 'oidc.client_secret'], true) && ($value === null || $value === '')) {
                continue;
            }
            Settings::set($key, $value);
        }
        foreach ($toggles as $key) {
            Settings::set($key, $request->boolean(str_replace('.', '__', $key)) ? '1' : '0');
        }
        if ($section === 'general' && $request->hasFile('logo')) {
            $request->validate(['logo' => 'image|mimes:png,jpg,jpeg,gif,webp|max:2048']);
            Settings::set('app.logo', Uploads::image($request->file('logo'), 'branding', Settings::get('app.logo')));
        } elseif ($section === 'general' && $request->boolean('remove_logo')) {
            Settings::set('app.logo', null);
        }
        Audit::log('settings.'.$section);

        return back()->with('status', __('Gespeichert.'));
    }

    public function testMail(Request $request)
    {
        try {
            Mail::raw(__('Der E-Mail-Versand funktioniert.'), fn ($m) => $m->to($request->user()->email)->subject(__('Testnachricht')));
        } catch (Throwable $e) {
            return back()->withErrors(['mail' => mb_substr($e->getMessage(), 0, 300)]);
        }

        return back()->with('status', __('Testnachricht an :email gesendet.', ['email' => $request->user()->email]));
    }

    public function audit()
    {
        return view('admin.audit', ['logs' => AuditLog::with('user')->orderByDesc('id')->paginate(50)]);
    }

    public function updates()
    {
        return view('admin.system.updates', ['current' => Updater::current(), 'release' => cache('update.release'), 'channel' => Settings::get('updates.channel')]);
    }

    public function update(Request $request, string $action)
    {
        try {
            if ($action === 'settings') {
                $data = $request->validate(['channel' => 'required|in:stable,beta', 'token' => 'nullable|string|max:200']);
                Settings::set('updates.channel', $data['channel']);
                if (! empty($data['token'])) {
                    Settings::set('updates.token', $data['token']);
                }
                cache()->forget('update.release');

                return back()->with('status', __('Gespeichert.'));
            }
            if ($action === 'check') {
                $release = Updater::latest();
                cache(['update.release' => $release], 3600);

                return back()->with('status', $release ? __('Version :version ist verfügbar.', ['version' => $release['version']]) : __('Du verwendest die neuste Version.'));
            }
            if ($action === 'migrate') {
                Artisan::call('migrate', ['--force' => true]);

                return back()->with('status', __('Datenbank ist aktuell.'));
            }
            $release = Updater::latest();
            if (! $release) {
                return back()->with('status', __('Du verwendest die neuste Version.'));
            }
            Audit::log('update.started', $release['version']);
            Updater::install($release);
            cache()->forget('update.release');

            return back()->with('status', __('Update auf :version abgeschlossen.', ['version' => $release['version']]));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['update' => __('Update fehlgeschlagen: :info', ['info' => mb_substr($e->getMessage(), 0, 300)])]);
        }
    }
}
