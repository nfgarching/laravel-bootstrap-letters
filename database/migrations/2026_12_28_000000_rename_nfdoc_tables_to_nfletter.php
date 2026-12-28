<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Package umbenannt (documents → lettergenerator): Tabellen nfdoc_* → nfletter_*, Daten bleiben erhalten */
return new class extends Migration
{
    private const TABLES = [
        'nfdoc_layouts'   => 'nfletter_layouts',
        'nfdoc_templates' => 'nfletter_templates',
        'nfdoc_documents' => 'nfletter_letters',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            Schema::rename($from, $to);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $from => $to) {
            Schema::rename($to, $from);
        }
    }
};
