<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Fachtabellen des Intranets nach docs/DATENMODELL.md. «audience» ist die Liste der Gruppen, die einen Inhalt sehen
| (leer = alle); Zeitpunkte gelten in der Zeitzone der Schule.
*/
return new class extends Migration
{
    private const COLORS = "'brand', 'slate', 'sky', 'cyan', 'teal', 'emerald', 'amber', 'orange', 'rose', 'violet', 'indigo'";

    public function up(): void
    {
        // ---- Grundlagen --------------------------------------------------------------------------------------------------
        $this->table('audience_groups', function (Blueprint $t): void {
            $t->string('code', 40);
            $t->string('name', 80);
            $t->integer('position');
            $t->boolean('is_active');
            $t->unique(['organization_id', 'code']);
        });
        $this->table('categories', function (Blueprint $t): void {
            $t->string('area', 20);
            $t->string('name', 80);
            $t->string('color', 20);
            $t->integer('position');
            $t->unique(['organization_id', 'area', 'name']);
        }, [
            'area' => '"area" in (\'announcement\', \'event\', \'document\', \'pin\', \'app\')',
            'color' => '"color" in ('.self::COLORS.')',
        ]);
        $this->table('locations', function (Blueprint $t): void {
            $t->string('name', 80);
            $t->string('address', 200)->nullable();
            $t->integer('position');
            $t->unique(['organization_id', 'name']);
        });

        // ---- Kommunikation -----------------------------------------------------------------------------------------------
        $this->table('announcements', function (Blueprint $t): void {
            $t->string('title', 160);
            $t->text('body');
            $this->category($t);
            $t->json('audience');
            $t->boolean('is_pinned');
            $t->timestamp('published_at')->nullable();
            $t->date('expires_on')->nullable();
            $t->string('source_module', 16)->nullable();
            $t->index(['organization_id', 'published_at']);
        });
        $this->table('calendar_events', function (Blueprint $t): void {
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->string('place', 160)->nullable();
            $this->category($t);
            $t->json('audience');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('start_time', 5)->nullable();
            $t->string('end_time', 5)->nullable();
            $t->uuid('external_id')->nullable();
            $t->unique(['organization_id', 'external_id']);
            $t->index(['organization_id', 'starts_on']);
        }, ['range' => '"ends_on" >= "starts_on"']);
        $this->table('pins', function (Blueprint $t): void {
            $t->string('title', 120);
            $t->text('body');
            $this->category($t);
            $this->location($t);
            $t->date('expires_on');
            $t->index(['organization_id', 'expires_on']);
        });
        $this->table('pin_comments', function (Blueprint $t): void {
            $t->foreignUuid('pin_id')->constrained('pins')->cascadeOnDelete();
            $t->text('body');
            $t->index('pin_id');
        });
        $this->table('polls', function (Blueprint $t): void {
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->json('audience');
            $t->boolean('is_multiple');
            $t->boolean('is_anonymous');
            $t->date('closes_on');
            $t->timestamp('closed_at')->nullable();
            $t->index(['organization_id', 'closes_on']);
        });
        $this->table('poll_options', function (Blueprint $t): void {
            $t->foreignUuid('poll_id')->constrained('polls')->cascadeOnDelete();
            $t->string('label', 160);
            $t->integer('position');
            $t->integer('vote_count')->default(0);
            $t->index('poll_id');
        });
        // Wer teilgenommen hat; bei namentlichen Umfragen mit den gewählten Antworten, bei anonymen ohne
        $this->table('poll_participations', function (Blueprint $t): void {
            $t->foreignUuid('poll_id')->constrained('polls')->cascadeOnDelete();
            $t->uuid('user_id');
            $t->json('option_ids')->nullable();
            $t->unique(['poll_id', 'user_id']);
        });

        // ---- Wissen ------------------------------------------------------------------------------------------------------
        $this->table('documents', function (Blueprint $t): void {
            $t->string('title', 160);
            $t->text('description')->nullable();
            $this->category($t);
            $t->json('audience');
            $t->string('kind', 10);
            $t->boolean('is_template');
            $t->text('url')->nullable();
            $t->string('file_path', 120)->nullable();
            $t->string('file_name', 200)->nullable();
            $t->string('file_type', 10)->nullable();
            $t->integer('file_size')->nullable();
            $t->index(['organization_id', 'title']);
        }, [
            'kind' => '("kind" = \'link\' and "url" is not null) or ("kind" = \'file\' and "file_path" is not null)',
        ]);
        $this->table('handbook_pages', function (Blueprint $t): void {
            $t->uuid('parent_id')->nullable();
            $t->string('title', 160);
            $t->text('body');
            $t->integer('position');
            $t->string('responsible', 120)->nullable();
            $t->date('review_on')->nullable();
            $t->integer('version_number');
            $t->foreign('parent_id')->references('id')->on('handbook_pages')->restrictOnDelete();
            $t->index('parent_id');
        });
        $this->table('handbook_versions', function (Blueprint $t): void {
            $t->foreignUuid('page_id')->constrained('handbook_pages')->cascadeOnDelete();
            $t->integer('version_number');
            $t->string('title', 160);
            $t->text('body');
            $t->string('change_note', 200)->nullable();
            $t->unique(['page_id', 'version_number']);
        });
        $this->table('contacts', function (Blueprint $t): void {
            $t->string('kind', 10);
            $t->string('name', 120);
            $t->string('function_title', 120)->nullable();
            $t->string('email', 254)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('mobile', 40)->nullable();
            $t->string('note', 300)->nullable();
            $t->json('groups');
            $this->location($t);
            $t->integer('position');
            $t->index(['organization_id', 'name']);
        }, ['kind' => '"kind" in (\'person\', \'service\', \'emergency\')']);

        // ---- Ressourcen und Anwendungen ----------------------------------------------------------------------------------
        $this->table('resources', function (Blueprint $t): void {
            $t->string('kind', 10);
            $t->string('name', 120);
            $t->text('description')->nullable();
            $t->integer('capacity')->nullable();
            $this->location($t);
            $t->boolean('needs_approval');
            $t->boolean('is_active');
            $t->unique(['organization_id', 'name']);
        }, ['kind' => '"kind" in (\'room\', \'device\')']);
        $this->table('reservations', function (Blueprint $t): void {
            $t->foreignUuid('resource_id')->constrained('resources')->cascadeOnDelete();
            $t->uuid('user_id');
            $t->uuid('series_id')->nullable();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->string('purpose', 160);
            $t->string('status', 10);
            $t->string('decision_note', 300)->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->index(['resource_id', 'starts_at']);
            $t->index(['organization_id', 'user_id']);
        }, [
            'status' => '"status" in (\'requested\', \'approved\', \'declined\', \'cancelled\')',
            'range' => '"ends_at" > "starts_at"',
        ]);
        $this->table('apps', function (Blueprint $t): void {
            $t->string('name', 80);
            $t->string('description', 300)->nullable();
            $t->text('url');
            $this->category($t);
            $t->json('audience');
            $t->string('open_mode', 10);
            $t->boolean('is_active');
            $t->integer('position');
            $t->unique(['organization_id', 'name']);
        }, [
            'open_mode' => '"open_mode" in (\'tab\', \'embed\', \'both\')',
            'url' => '"url" like \'https://%\'',
        ]);
        $this->table('modules', function (Blueprint $t): void {
            $t->string('module_key', 16);
            $t->string('name', 80);
            $t->text('base_url');
            $t->boolean('is_active');
            $t->json('menu');
            $t->string('module_version', 40)->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->string('last_error', 200)->nullable();
            $t->unique(['organization_id', 'module_key']);
        });
    }

    public function down(): void
    {
        foreach (['modules', 'apps', 'reservations', 'resources', 'contacts', 'handbook_versions', 'handbook_pages', 'documents', 'poll_participations', 'poll_options', 'polls', 'pin_comments', 'pins', 'calendar_events', 'announcements', 'locations', 'categories', 'audience_groups'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** @param  array<string, string>  $checks */
    private function table(string $name, Closure $columns, array $checks = []): void
    {
        Schema::create($name, function (Blueprint $t) use ($columns): void {
            $t->uuid('id');
            // Vor den Fremdschlüsseln: PostgreSQL braucht den Schlüssel für Verweise auf dieselbe Tabelle
            $t->primary('id');
            $t->uuid('organization_id')->index();
            $columns($t);
            $t->integer('lock_version')->default(1);
            $t->timestamps();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
        });
        StrictSchema::harden($name, array_combine(array_map(fn (string $key): string => "{$name}_{$key}_check", array_keys($checks)), $checks));
    }

    private function category(Blueprint $t): void
    {
        $t->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
        $t->index('category_id');
    }

    private function location(Blueprint $t): void
    {
        $t->foreignUuid('location_id')->nullable()->constrained('locations')->nullOnDelete();
        $t->index('location_id');
    }
};
