<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Uploads
{
    /** Öffentliche Bilder (Logo, Profilbild); nur Rastergrafiken. */
    public static function image(UploadedFile $file, string $folder, ?string $old = null): string
    {
        $path = $file->storeAs($folder, Str::random(40).'.'.$file->guessExtension(), 'local');
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return $path;
    }
}
