<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Prepare;
use App\Services\Notifier;
use App\Services\PersonalData;
use App\Services\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('account.show', ['user' => $request->user(), 'events' => Notifier::eventLabels(), 'locales' => Prepare::LOCALES]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'alpha_num:ascii', 'min:2', 'max:40', Rule::unique('users')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(Prepare::LOCALES))],
            'avatar' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:2048',
        ]);
        unset($data['avatar']);
        $user->fill($data);
        if ($request->hasFile('avatar')) {
            $user->avatar_path = Uploads::image($request->file('avatar'), 'avatars', $user->avatar_path);
        }
        $user->save();

        return back()->with('status', __('Gespeichert.'));
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(10)]];
        if ($user->password) {
            $rules['current_password'] = 'required|current_password';
        }
        $user->update(['password' => $request->validate($rules)['password']]);
        $request->session()->regenerate();

        return back()->with('status', __('Passwort gespeichert.'));
    }

    public function preferences(Request $request)
    {
        $prefs = [];
        foreach (Notifier::EVENTS as $event) {
            foreach (['app', 'mail'] as $channel) {
                $prefs[$event][$channel] = $request->boolean("prefs.{$event}.{$channel}");
            }
        }
        $request->user()->update(['notification_prefs' => $prefs]);

        return back()->with('status', __('Gespeichert.'));
    }

    public function export(Request $request)
    {
        return response()->json(PersonalData::export($request->user()), 200, ['Content-Disposition' => 'attachment; filename="daten.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Request $request)
    {
        $request->validate(['confirm' => ['required', Rule::in([$request->user()->email])]]);
        $user = $request->user();
        if ($user->is_superadmin && \App\Models\User::where('is_superadmin', true)->count() < 2) {
            return back()->withErrors(['confirm' => __('Das letzte Superadmin-Konto kann nicht gelöscht werden.')]);
        }
        Auth::logout();
        PersonalData::anonymize($user);
        $request->session()->invalidate();

        return redirect()->route('home')->with('status', __('Dein Konto wurde gelöscht.'));
    }

    public function notifications(Request $request)
    {
        return view('account.notifications', ['items' => $request->user()->notifications()->paginate(30)]);
    }

    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();
        $url = $n->data['url'] ?? route('notifications');

        return redirect()->to(str_starts_with($url, url('/')) ? $url : route('notifications'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(isset(Prepare::LOCALES[$locale]), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
