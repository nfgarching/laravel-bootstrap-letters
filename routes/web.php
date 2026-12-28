<?php

use Illuminate\Support\Facades\Route;
use Nfgarching\Lettergenerator\Http\Controllers\FileController;
use Nfgarching\Lettergenerator\Livewire\LetterComposer;
use Nfgarching\Lettergenerator\Livewire\LayoutEditor;
use Nfgarching\Lettergenerator\Livewire\Library;
use Nfgarching\Lettergenerator\Livewire\TemplateEditor;

$prefix = config('nfletter.route_prefix', 'nfletter');

Route::middleware(['web', 'auth'])
    ->prefix($prefix)
    ->name('nfletter.')
    ->group(function () {
        // Verwaltung: Vorlagen, Briefbögen, erzeugte Briefe
        Route::get('/', Library::class)->name('index');

        Route::get('layouts/create', LayoutEditor::class)->name('layouts.create');
        Route::get('layouts/{layout}', LayoutEditor::class)->whereNumber('layout')->name('layouts.edit');

        Route::get('templates/create', TemplateEditor::class)->name('templates.create');
        Route::get('templates/{template}', TemplateEditor::class)->whereNumber('template')->name('templates.edit');
        Route::get('templates/{template}/docx', [FileController::class, 'templateDocx'])->whereNumber('template')->name('templates.docx');

        // Brief erstellen als eigene Seite (Popup/Tab); sonst Modal über 'nfletter-open'
        Route::get('compose', LetterComposer::class)->name('compose');

        Route::get('preview/{key}', [FileController::class, 'preview'])->where('key', '[A-Za-z0-9]{40}')->name('preview');
        Route::get('letters/{letter}/{format?}', [FileController::class, 'letter'])
            ->whereNumber('letter')->whereIn('format', ['pdf', 'docx'])->name('letter');
    });

// paged.js für die Live-Vorschau (statische Bibliothek, MIT-Lizenz). Ohne Login, weil die
// Vorschau in einem abgeschotteten iframe (sandbox) läuft, das keine Cookies mitsendet.
Route::get($prefix.'/assets/paged.polyfill.min.js', [FileController::class, 'paged'])->name('nfletter.paged');
