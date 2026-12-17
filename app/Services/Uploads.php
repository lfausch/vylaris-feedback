<?php

namespace App\Services;

use App\Models\Attachment;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Uploads
{
    /** Endung => erlaubte, anhand des Inhalts erkannte MIME-Typen. */
    public const TYPES = [
        'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
        'pdf' => ['application/pdf'], 'txt' => ['text/plain'], 'log' => ['text/plain', 'text/x-log'], 'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'zip' => ['application/zip'], 'json' => ['application/json', 'text/plain'], 'mp4' => ['video/mp4'], 'webm' => ['video/webm'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    ];

    public static function extensions(): array
    {
        $wanted = array_map('trim', explode(',', strtolower((string) Settings::get('upload.extensions'))));

        return array_values(array_intersect($wanted, array_keys(self::TYPES)));
    }

    /** @param UploadedFile[] $files */
    public static function check(array $files): void
    {
        $maxKb = (int) Settings::get('upload.max_kb');
        if (count($files) > 5) {
            throw ValidationException::withMessages(['attachments' => __('Maximal 5 Dateien.')]);
        }
        foreach ($files as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (! $file->isValid() || $file->getSize() > $maxKb * 1024) {
                throw ValidationException::withMessages(['attachments' => __('Die Datei ist zu gross.')]);
            }
            if (! in_array($ext, self::extensions(), true) || ! in_array($file->getMimeType(), self::TYPES[$ext], true)) {
                throw ValidationException::withMessages(['attachments' => __('Dieser Dateityp ist nicht erlaubt.')]);
            }
        }
    }

    public static function store(UploadedFile $file, int $projectId, array $link): Attachment
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs("attachments/{$projectId}", Str::random(40).'.'.$ext, 'local');

        return Attachment::create($link + [
            'project_id' => $projectId,
            'user_id' => auth()->id(),
            'path' => $path,
            'name' => Str::limit(preg_replace('/[^\p{L}\p{N} ._-]+/u', '_', $file->getClientOriginalName()), 180, ''),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    public static function delete(Attachment $attachment): void
    {
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();
    }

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
