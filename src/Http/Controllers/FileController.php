<?php

namespace Nfgarching\Lettergenerator\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Nfgarching\Lettergenerator\Models\Letter;
use Nfgarching\Lettergenerator\Models\LetterTemplate;
use Nfgarching\Lettergenerator\Pdf\Gotenberg;
use Symfony\Component\HttpFoundation\Response;

class FileController
{
    /** Vorschau-PDF aus dem Cache (nur für den Benutzer, der sie erzeugt hat) */
    public function preview(string $key): Response
    {
        $item = Cache::get(self::cacheKey($key));

        abort_unless($item && $item['user'] === auth()->id(), 404, 'Die Vorschau ist abgelaufen.');

        return response($item['pdf'], 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Vorschau.pdf"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    public function letter(Letter $letter, string $format = 'pdf'): Response
    {
        if ($gate = config('nfletter.gate_letters')) {
            Gate::authorize($gate, $letter);
        }

        $path = $format === 'docx' ? $letter->docx_path : $letter->path;
        abort_unless($path && Storage::disk($letter->disk)->exists($path), 404, 'Die Datei ist nicht mehr verfügbar.');

        $name = $letter->fileName($format);

        return Storage::disk($letter->disk)->response($path, $name, [
            'Content-Type' => $format === 'docx'
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                : 'application/pdf',
        ], request()->boolean('download') || $format === 'docx' ? 'attachment' : 'inline');
    }

    public function templateDocx(LetterTemplate $template): Response
    {
        if ($gate = config('nfletter.gate')) {
            Gate::authorize($gate);
        }

        $disk = Storage::disk(config('nfletter.storage.disk', 'local'));
        abort_unless($template->docx_path && $disk->exists($template->docx_path), 404);

        return $disk->download($template->docx_path, Str::slug($template->name).'.docx');
    }

    public function paged(): Response
    {
        return response()->file(Gotenberg::pagedJs(), [
            'Content-Type'                 => 'text/javascript; charset=utf-8',
            'Cache-Control'                => 'public, max-age=604800',
            'Access-Control-Allow-Origin'  => '*',
        ]);
    }

    /** Legt ein Vorschau-PDF ab und liefert die URL */
    public static function storePreview(string $pdf): string
    {
        $key = Str::random(40);
        Cache::put(self::cacheKey($key), ['user' => auth()->id(), 'pdf' => $pdf], now()->addMinutes((int) config('nfletter.preview_minutes', 10)));

        return route('nfletter.preview', $key);
    }

    private static function cacheKey(string $key): string
    {
        return 'nfletter.preview.'.$key;
    }
}
