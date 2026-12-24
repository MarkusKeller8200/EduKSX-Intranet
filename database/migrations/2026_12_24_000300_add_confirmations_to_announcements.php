<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Weisungen (#34): Mitteilungen, deren Kenntnisnahme die angesprochenen Personen mit einem Klick bestätigen. */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::addColumns('announcements', function (Blueprint $t): void {
            $t->boolean('needs_confirmation')->default(false);
        });
        Schema::create('announcement_confirmations', function (Blueprint $t): void {
            $t->uuid('id');
            $t->primary('id');
            $t->uuid('organization_id')->index();
            $t->foreignUuid('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $t->uuid('user_id');
            $t->integer('lock_version')->default(1);
            $t->timestamps();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->unique(['announcement_id', 'user_id']);
            $t->index('user_id');
        });
        StrictSchema::harden('announcement_confirmations', []);
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_confirmations');
        Schema::table('announcements', function (Blueprint $t): void {
            $t->dropColumn('needs_confirmation');
        });
    }
};
