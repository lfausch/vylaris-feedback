<?php

namespace App\Http\Controllers;

use App\Services\Login;
use App\Services\Oidc;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuthController extends Controller
{
    public function show(Request $request)
    {
        $this->rememberOrigin($request);

        return view('auth.login', ['oidc' => Oidc::enabled(), 'registration' => Settings::get('app.registration') === '1']);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'name' => 'nullable|string|max:100']);
        Login::send($data['email'], $data['name'] ?? null);
        $request->session()->put('login_email', $data['email']);

        return redirect()->route('login.code')->with('status', __('Wenn die Adresse verwendet werden kann, haben wir dir eine E-Mail geschickt.'));
    }

    public function password(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data + ['blocked_at' => null], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['password' => __('E-Mail-Adresse oder Passwort ist falsch.')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function codeForm(Request $request)
    {
        return view('auth.code', ['email' => $request->session()->get('login_email')]);
    }

    public function code(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'code' => 'required|digits:6']);
        $row = Login::byCode($data['email'], $data['code']);

        return $row ? $this->finish($request, $row) : back()->withInput()->withErrors(['code' => __('Der Code ist ungültig oder abgelaufen.')]);
    }

    /** GET zeigt nur eine Bestätigung, damit Mail-Scanner den Link nicht verbrauchen. */
    public function link(string $token)
    {
        return view('auth.link', ['token' => $token, 'valid' => (bool) Login::byToken($token)]);
    }

    public function consume(Request $request, string $token)
    {
        $row = Login::byToken($token);

        return $row ? $this->finish($request, $row) : redirect()->route('login')->withErrors(['email' => __('Der Link ist ungültig oder abgelaufen.')]);
    }

    private function finish(Request $request, $row)
    {
        $user = Login::complete($row);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => __('Die Anmeldung ist nicht möglich.')]);
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function oidcRedirect()
    {
        abort_unless(Oidc::enabled(), 404);
        try {
            return redirect()->away(Oidc::authorizationUrl());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('Der Anmeldedienst ist nicht erreichbar.')]);
        }
    }

    public function oidcCallback(Request $request)
    {
        abort_unless(Oidc::enabled(), 404);
        try {
            $user = Oidc::handle($request->query('code'), $request->query('state'));
            abort_if($user->blocked_at, 403);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('Die Anmeldung ist nicht möglich.')]);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /** Merkt sich, wohin es nach der Anmeldung zurückgehen soll. Nur eigene Pfade. */
    private function rememberOrigin(Request $request): void
    {
        $next = (string) $request->query('next');
        if ($next === '' && ! $request->session()->has('url.intended')) {
            $previous = (string) $request->headers->get('referer');
            $root = url('/');
            $next = str_starts_with($previous, $root.'/') ? substr($previous, strlen($root)) : '';
        }
        if (preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1f]*$#', $next) && ! preg_match('#^/(login|logout|auth)(/|\?|$)#', $next) && $next !== '/') {
            $request->session()->put('url.intended', url($next));
        }
    }
}
