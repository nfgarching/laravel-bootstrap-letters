<?php

namespace Nfgarching\Lettergenerator;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Nfgarching\Lettergenerator\Models\Letter;
use Nfgarching\Lettergenerator\Models\LetterLayout;
use Nfgarching\Lettergenerator\Models\LetterTemplate;
use Nfgarching\Lettergenerator\Pdf\Gotenberg;
use Nfgarching\Lettergenerator\Rendering\DataResolver;
use Nfgarching\Lettergenerator\Rendering\DocxRenderer;
use Nfgarching\Lettergenerator\Rendering\HtmlRenderer;
use Nfgarching\Lettergenerator\Rendering\Placeholders;
use Nfgarching\Lettergenerator\Rendering\Values;
use RuntimeException;

/**
 * Einstieg für Apps und andere Packages:
 *
 *   $letters = app(LetterManager::class);
 *   $letter  = $letters->generate($template, ['akte' => 123], ['betreff' => '…']);
 *   $pdf  = $letters->pdf($template, $context, $input);           // nur Bytes, ohne Speichern
 *   $pdf  = $letters->htmlToPdf('<p>…</p>', $layout, $values);    // freier Text auf Briefbogen
 */
class LetterManager
{
    public function __construct(
        private DataResolver $data,
        private HtmlRenderer $html,
        private DocxRenderer $docx,
    ) {}

    public function data(): DataResolver
    {
        return $this->data;
    }

    public function gotenberg(): Gotenberg
    {
        return Gotenberg::fromConfig();
    }

    /** Eingabefelder mit Vorgabewerten für den Kontext */
    public function defaults(LetterTemplate $template, array $context = []): array
    {
        return $this->data->defaults($template->allFields(), $context);
    }

    public function values(LetterTemplate $template, array $context, array $input): Values
    {
        return $this->data->values($template->allFields(), $input, $context);
    }

    /** Felder, die Pflicht sind und leer blieben: [key => label] */
    public function missing(LetterTemplate $template, array $input): array
    {
        return collect($template->allFields())
            ->filter(fn ($f) => ! empty($f['required']) && trim((string) ($input[$f['key']] ?? '')) === '')
            ->mapWithKeys(fn ($f) => [$f['key'] => $f['label'] ?? $f['key']])
            ->all();
    }

    /** Vollständige HTML-Seite (Vorschau im Browser oder für Gotenberg) */
    public function renderHtml(
        ?LetterLayout $layout,
        string $body,
        Values $values,
        bool $preview = false,
        bool $guides = false,
        ?string $title = null,
    ): string {
        return $this->html->render($layout, $body, $values, [
            'mode'      => $preview ? 'preview' : 'final',
            'guides'    => $guides,
            'title'     => $title,
            'paged_src' => $preview ? route('nfletter.paged') : 'paged.polyfill.min.js',
        ]);
    }

    public function previewHtml(LetterTemplate $template, array $context, array $input): string
    {
        return $this->renderHtml(
            $template->resolvedLayout(),
            (string) $template->body,
            $this->values($template, $context, $input),
            preview: true,
            title: $template->name,
        );
    }

    /** PDF-Bytes ohne Speichern (Vorschau) */
    public function pdf(LetterTemplate $template, array $context, array $input, bool $draft = false): string
    {
        return $this->build($template, $this->values($template, $context, $input), $draft)['pdf'];
    }

    /** Freier HTML-Text auf einem Briefbogen, z. B. aus dem Textgenerator */
    public function htmlToPdf(string $body, ?LetterLayout $layout = null, ?Values $values = null, ?string $title = null): string
    {
        $layout ??= LetterLayout::defaultLayout();
        $values ??= $this->data->providerValues([]);

        return $this->gotenberg()->html(
            $this->renderHtml($layout, $body, $values, title: $title),
            ['Title' => $title, 'Creator' => config('nfletter.kanzlei.name')],
        );
    }

    /**
     * Brief erzeugen und ablegen. Gleiche Vorlage im gleichen Kontext → neue Fassung.
     */
    public function generate(LetterTemplate $template, array $context = [], array $input = [], ?string $title = null): Letter
    {
        $values = $this->values($template, $context, $input);
        $built = $this->build($template, $values);

        $title = trim((string) ($title ?: Placeholders::renderText($template->name, $values))) ?: 'Brief';
        $contextKey = Letter::contextKey($context);
        $version = 1 + (int) Letter::query()
            ->where('template_id', $template->id)
            ->where('context_key', $contextKey)
            ->where('title', $title)
            ->max('version');

        $diskName = config('nfletter.storage.disk', 'local');
        $disk = Storage::disk($diskName);
        $dir = trim(config('nfletter.storage.directory', 'nfletter'), '/').'/'.now()->format('Y/m');
        $base = $dir.'/'.now()->format('Ymd-His').'-'.Str::slug($title).'-'.Str::lower(Str::random(6));

        $disk->put($base.'.pdf', $built['pdf']);

        $docxPath = null;
        if ($built['docx']) {
            $docxPath = $base.'.docx';
            $disk->put($docxPath, file_get_contents($built['docx']));
            @unlink($built['docx']);
        }

        return Letter::create([
            'template_id' => $template->id,
            'layout_id'   => $template->engine === 'html' ? $template->resolvedLayout()?->id : null,
            'user_id'     => auth()->id(),
            'title'       => $title,
            'engine'      => $template->engine,
            'context'     => $context ?: null,
            'context_key' => $contextKey,
            'data'        => $input,
            'html'        => $built['html'],
            'disk'        => $diskName,
            'path'        => $base.'.pdf',
            'docx_path'   => $docxPath,
            'sha256'      => hash('sha256', $built['pdf']),
            'size'        => strlen($built['pdf']),
            'version'     => $version,
        ]);
    }

    /** @return array{pdf: string, html: ?string, docx: ?string} */
    private function build(LetterTemplate $template, Values $values, bool $draft = false): array
    {
        $meta = ['Title' => $template->name, 'Creator' => (string) config('nfletter.kanzlei.name')];

        if ($template->engine === 'docx') {
            $source = $this->templateFile($template);
            $filled = $this->docx->fill($source, $values, highlight: $draft);

            try {
                $pdf = $this->gotenberg()->docx($filled, $meta);
            } finally {
                @unlink($source);
                if ($draft) {
                    @unlink($filled);
                }
            }

            return ['pdf' => $pdf, 'html' => null, 'docx' => $draft ? null : $filled];
        }

        $html = $this->renderHtml($template->resolvedLayout(), (string) $template->body, $values, title: $template->name);

        return ['pdf' => $this->gotenberg()->html($html, $meta), 'html' => $html, 'docx' => null];
    }

    /** Word-Vorlage als lokale temporäre Datei (Disk kann auch S3/NAS sein) */
    public function templateFile(LetterTemplate $template): string
    {
        $disk = Storage::disk(config('nfletter.storage.disk', 'local'));

        if (! $template->docx_path || ! $disk->exists($template->docx_path)) {
            throw new RuntimeException("Für die Vorlage „{$template->name}“ ist keine Word-Datei hinterlegt.");
        }

        $tmp = tempnam(sys_get_temp_dir(), 'nflettertpl');
        @unlink($tmp);
        $tmp .= '.docx';
        file_put_contents($tmp, $disk->get($template->docx_path));

        return $tmp;
    }

    /** Ausgefüllte Word-Datei ohne PDF (zum Weiterbearbeiten in Word) */
    public function filledDocx(LetterTemplate $template, array $context, array $input): string
    {
        $source = $this->templateFile($template);

        try {
            return $this->docx->fill($source, $this->values($template, $context, $input));
        } finally {
            @unlink($source);
        }
    }

    /** Platzhalter einer Word-Vorlage */
    public function docxPlaceholders(LetterTemplate $template): array
    {
        $source = $this->templateFile($template);

        try {
            return $this->docx->placeholders($source);
        } finally {
            @unlink($source);
        }
    }
}
