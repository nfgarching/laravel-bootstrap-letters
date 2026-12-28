<?php

namespace Nfgarching\Lettergenerator\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Nfgarching\Lettergenerator\LetterManager;
use Nfgarching\Lettergenerator\Http\Controllers\FileController;
use Nfgarching\Lettergenerator\Models\Letter;
use Nfgarching\Lettergenerator\Models\LetterTemplate;
use Throwable;

/**
 * Brief aus einer Vorlage erstellen: Vorlage wählen, Felder ausfüllen,
 * Live-Vorschau, PDF erzeugen und ablegen, optional per E-Mail versenden.
 *
 * Öffnen:   Livewire.dispatch('nfletter-open', { options: { context: { akte: 123 }, template: 'anschreiben' } })
 *           $this->dispatch('nfletter-open', options: [...])
 * Seite:    route('nfletter.compose', ['akte' => 123, 'template' => 'anschreiben'])
 * Danach:   Event 'nfletter-created' mit { id } (ID des Briefs)
 */
class LetterComposer extends Component
{
    #[Locked]
    public array $context = [];

    #[Locked]
    public ?int $templateId = null;

    /** Eingaben je Feld; Punkte im Schlüssel als „__“ (Livewire liest Punkte als Verschachtelung) */
    public array $input = [];

    public string $title = '';
    public string $search = '';
    public string $category = '';

    public ?int $letterId = null;
    public ?string $notice = null;
    public array $missing = [];

    /** Eigenständige Seite statt Modal */
    #[Locked]
    public bool $page = false;

    public function mount(): void
    {
        if (request()->routeIs('nfletter.compose')) {
            $this->page = true;
            $q = request()->query();
            $this->open([
                'context'  => (array) ($q['context'] ?? array_diff_key($q, array_flip(['template', 'values', 'title']))),
                'template' => $q['template'] ?? null,
                'values'   => (array) ($q['values'] ?? []),
                'title'    => $q['title'] ?? null,
            ], show: false);
        }
    }

    #[On('nfletter-open')]
    public function open(array $options = [], bool $show = true): void
    {
        $this->reset(['templateId', 'input', 'title', 'search', 'category', 'letterId', 'notice', 'missing']);
        $this->context = (array) ($options['context'] ?? []);

        if ($tpl = $options['template'] ?? null) {
            $template = LetterTemplate::query()->active()
                ->where(is_numeric($tpl) ? 'id' : 'slug', $tpl)
                ->first();

            if ($template) {
                $this->choose($template->id, (array) ($options['values'] ?? []), $options['title'] ?? null);
            }
        }

        if ($show) {
            $this->dispatch('nfletter-show');
        }
    }

    public function choose(int $id, array $values = [], ?string $title = null): void
    {
        $template = LetterTemplate::query()->active()->findOrFail($id);
        $letters = app(LetterManager::class);

        $this->templateId = $template->id;
        $this->input = static::toWire(array_replace(
            $letters->defaults($template, $this->context),
            array_intersect_key($values, array_flip(array_column($template->allFields(), 'key'))),
        ));
        $this->title = $title ?: $template->name;
        $this->letterId = null;
        $this->notice = null;
        $this->missing = [];
    }

    /** Eingaben mit echten Schlüsseln */
    public function values(): array
    {
        $out = [];

        foreach ($this->input as $k => $v) {
            $out[str_replace('__', '.', $k)] = $v;
        }

        return $out;
    }

    public static function toWire(array $values): array
    {
        $out = [];

        foreach ($values as $k => $v) {
            $out[str_replace('.', '__', $k)] = $v;
        }

        return $out;
    }

    public static function wireKey(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function back(): void
    {
        $this->reset(['templateId', 'input', 'title', 'letterId', 'notice', 'missing']);
    }

    #[Computed]
    public function chosen(): ?LetterTemplate
    {
        return $this->templateId ? LetterTemplate::with('layout')->find($this->templateId) : null;
    }

    #[Computed]
    public function templates()
    {
        return LetterTemplate::query()->active()
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('sort')->orderBy('name')
            ->get(['id', 'name', 'category', 'engine', 'description'])
            ->groupBy('category');
    }

    /** Frühere Briefe aus derselben Vorlage im selben Kontext */
    #[Computed]
    public function history()
    {
        if (! $this->templateId || ! $this->context) {
            return collect();
        }

        return Letter::query()->forContext($this->context)
            ->where('template_id', $this->templateId)
            ->latest()->limit(5)->get(['id', 'title', 'version', 'created_at', 'engine']);
    }

    #[Computed]
    public function previewHtml(): ?string
    {
        $t = $this->chosen();

        if (! $t || $t->engine !== 'html') {
            return null;
        }

        return app(LetterManager::class)->previewHtml($t, $this->context, $this->values());
    }

    public function pdfPreview(): void
    {
        $this->notice = null;

        try {
            $pdf = app(LetterManager::class)->pdf($this->chosen(), $this->context, $this->values(), draft: true);
            $this->js('window.open('.json_encode(FileController::storePreview($pdf)).', "_blank")');
        } catch (Throwable $e) {
            $this->notice = $e->getMessage();
        }
    }

    public function generate(): void
    {
        $this->notice = null;
        $t = $this->chosen();
        $letters = app(LetterManager::class);

        if (! $t) {
            return;
        }

        $this->missing = $letters->missing($t, $this->values());

        if ($this->missing) {
            $this->notice = 'Bitte noch ausfüllen: '.implode(', ', $this->missing);

            return;
        }

        try {
            $letter = $letters->generate($t, $this->context, $this->values(), $this->title);
        } catch (Throwable $e) {
            report($e);
            $this->notice = $e->getMessage();

            return;
        }

        $this->letterId = $letter->id;
        unset($this->history);
        $this->dispatch('nfletter-created', id: $letter->id);
    }

    #[Computed]
    public function letter(): ?Letter
    {
        return $this->letterId ? Letter::find($this->letterId) : null;
    }

    public function mailerAvailable(): bool
    {
        return class_exists(\Nfgarching\Mailer\MailerServiceProvider::class);
    }

    /** Übergabe an nfgarching/mailer (Pfad muss in nfmailer.attachments erlaubt sein) */
    public function sendByMail(): void
    {
        $letter = $this->letter();

        if (! $letter || ! $this->mailerAvailable()) {
            return;
        }

        $this->dispatch('nfletter-hide');
        $this->dispatch('nfmailer-open', options: [
            'context'     => $this->context,
            'subject'     => $letter->title,
            'attachments' => [$letter->mailAttachment()],
        ]);
    }

    public function render()
    {
        $view = view('nfletter::livewire.letter-composer', [
            'categories' => (array) config('nfletter.categories'),
        ]);

        return $this->page ? $view->layout(config('nfletter.layout', 'layout::popup')) : $view;
    }
}
