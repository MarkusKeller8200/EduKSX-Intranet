<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Papierkorb (#42, DB-Standard B3): Hauptobjekte werden zuerst vorläufig gelöscht. */
return new class extends Migration
{
    private const TABLES = ['announcements', 'calendar_events', 'pins', 'polls', 'documents', 'handbook_pages', 'contacts', 'resources', 'apps', 'categories', 'locations'];

    /** Eindeutig nur unter den vorhandenen Einträgen: Der Name eines gelöschten ist wieder frei. */
    private const UNIQUE = ['resources' => ['name'], 'apps' => ['name'], 'categories' => ['area', 'name'], 'locations' => ['name']];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            StrictSchema::addColumns($table, function (Blueprint $t): void {
                $t->timestamp('deleted_at')->nullable();
                $t->uuid('deleted_by_id')->nullable();
            });
        }
        foreach (self::UNIQUE as $table => $columns) {
            Schema::table($table, fn (Blueprint $t) => $t->dropUnique(['organization_id', ...$columns]));
            $list = implode(', ', array_map(fn (string $c): string => "\"{$c}\"", ['organization_id', ...$columns]));
            DB::statement("create unique index \"{$this->index($table)}\" on \"{$table}\" ({$list}) where \"deleted_at\" is null");
        }
    }

    /** Was im Papierkorb liegt, ist gelöscht und darf mit der alten Fassung nicht wieder erscheinen. */
    public function down(): void
    {
        DB::table('handbook_pages')->whereIn('parent_id', DB::table('handbook_pages')->whereNotNull('deleted_at')->select('id'))->update(['parent_id' => null]);
        foreach (self::TABLES as $table) {
            DB::table($table)->whereNotNull('deleted_at')->delete();
        }
        foreach (self::UNIQUE as $table => $columns) {
            DB::statement("drop index \"{$this->index($table)}\"");
            Schema::table($table, fn (Blueprint $t) => $t->unique(['organization_id', ...$columns]));
        }
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['deleted_at', 'deleted_by_id']));
        }
    }

    private function index(string $table): string
    {
        return "{$table}_present_unique";
    }
};
