<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Kalender abonnieren: Hash der geheimen Adresse je Konto, leer = kein Abo. */
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::addColumns('users', function (Blueprint $t): void {
            $t->string('calendar_token_hash', 64)->nullable();
        });
        Schema::table('users', function (Blueprint $t): void {
            $t->unique('calendar_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t): void {
            $t->dropUnique(['calendar_token_hash']);
            $t->dropColumn('calendar_token_hash');
        });
    }
};
