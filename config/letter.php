<?php

use Nfgarching\Lettergenerator\Data\GeneralProvider;
use Nfgarching\Lettergenerator\Data\KanzleiProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Gotenberg (PDF-Erzeugung)
    |--------------------------------------------------------------------------
    | Eigener Container neben der App (siehe docker/gotenberg.compose.yml).
    | HTML-Vorlagen rendert Chromium, Word-Vorlagen LibreOffice.
    | Prüfen mit: php artisan nfletter:check
    */
    'gotenberg' => [
        'url'     => env('NFLETTER_GOTENBERG_URL', 'http://gotenberg:3000'),
        'timeout' => (int) env('NFLETTER_GOTENBERG_TIMEOUT', 60),

        // Archivformat für erzeugte PDFs: null, 'PDF/A-1b', 'PDF/A-2b' oder 'PDF/A-3b'
        'pdfa'  => env('NFLETTER_PDFA'),
        'pdfua' => (bool) env('NFLETTER_PDFUA', false),   // barrierefrei (getaggt)
    ],

    // Ablage der erzeugten Briefe (PDF, ausgefüllte DOCX, hochgeladene Vorlagen, Logos)
    'storage' => [
        'disk'      => env('NFLETTER_DISK', 'local'),
        'directory' => 'nfletter',
    ],

    /*
    |--------------------------------------------------------------------------
    | Datenquellen für Platzhalter
    |--------------------------------------------------------------------------
    | Jede Klasse implementiert Nfgarching\Lettergenerator\Contracts\DataProvider.
    | Sie liefern Werte wie ${kanzlei.name}, ${heute} oder – mit eigener Quelle –
    | ${akte.az}, ${mandant.name}, ${empfaenger.anschrift}.
    | Spätere Quellen überschreiben frühere bei gleichem Schlüssel.
    */
    'providers' => [
        GeneralProvider::class,
        KanzleiProvider::class,
        // 'App\\Letters\\AkteDataProvider',   // php artisan vendor:publish --tag=nfletter-stubs
    ],

    // Stammdaten für ${kanzlei.*} – in Briefkopf und Fußzeile verwendbar
    'kanzlei' => [
        'name'     => env('NFLETTER_KANZLEI_NAME', 'Kanzlei Muster'),
        'zusatz'   => env('NFLETTER_KANZLEI_ZUSATZ', 'Rechtsanwälte · Steuerberater'),
        'strasse'  => env('NFLETTER_KANZLEI_STRASSE', 'Musterstraße 1'),
        'plz_ort'  => env('NFLETTER_KANZLEI_PLZ_ORT', '12345 Musterstadt'),
        'telefon'  => env('NFLETTER_KANZLEI_TELEFON', ''),
        'telefax'  => env('NFLETTER_KANZLEI_TELEFAX', ''),
        'email'    => env('NFLETTER_KANZLEI_EMAIL', ''),
        'web'      => env('NFLETTER_KANZLEI_WEB', ''),
        'bank'     => env('NFLETTER_KANZLEI_BANK', ''),
        'iban'     => env('NFLETTER_KANZLEI_IBAN', ''),
        'bic'      => env('NFLETTER_KANZLEI_BIC', ''),
        'ustid'    => env('NFLETTER_KANZLEI_USTID', ''),
        'steuernr' => env('NFLETTER_KANZLEI_STEUERNR', ''),
    ],

    'categories' => [
        'brief'        => 'Brief',
        'vereinbarung' => 'Vereinbarung',
        'vertrag'      => 'Vertrag',
        'sonstiges'    => 'Sonstiges',
    ],

    // Schriften zur Auswahl im Layout-Editor (CSS font-family). Im Gotenberg-Container
    // sind u. a. Liberation (metrisch wie Arial/Times), Carlito (wie Calibri) und Noto installiert.
    'fonts' => [
        'Arial'       => 'Arial, "Liberation Sans", Helvetica, sans-serif',
        'Calibri'     => 'Calibri, Carlito, "Liberation Sans", sans-serif',
        'Times'       => '"Times New Roman", "Liberation Serif", Times, serif',
        'Cambria'     => 'Cambria, Caladea, "Liberation Serif", serif',
        'Noto Sans'   => '"Noto Sans", "Liberation Sans", sans-serif',
        'Noto Serif'  => '"Noto Serif", "Liberation Serif", serif',
    ],

    // Blade-Layout der Editor-Seiten (wie beim Mailer)
    'layout' => 'layout::popup',

    // Optionaler Gate-Name für Layouts und Vorlagen, z. B. 'manage-templates' – sonst nur Login
    'gate' => null,

    // Optionaler Gate-Name für den Abruf erzeugter Briefe; erhält das Letter-Model
    'gate_letters' => null,

    // Hochgeladene Word-Vorlagen und Logos
    'uploads' => [
        'max_kb' => 10240,
    ],

    // Vorschau-PDFs im Cache (Minuten)
    'preview_minutes' => 10,

    'route_prefix' => 'nfletter',
];
