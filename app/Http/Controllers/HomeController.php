<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        // Meldungen (z. B. «Konto gelöscht») über die Weiterleitung mitnehmen.
        $request->session()->reflash();

        return redirect()->route($request->user() ? 'admin.dashboard' : 'login');
    }

    public function media(string $path)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }
}
