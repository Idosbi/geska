<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Conversations (docs/regles-et-parcours.md, section 9) : on répond à un message
 *   « Contacter » sur GesKa, sans échanger d'adresse email. Une réponse est un
 *   message rattaché au premier du fil (`parent_id`).
 * - Rappels au propriétaire qui n'a pas confirmé avoir récupéré son objet
 *   (section 7) : nombre de rappels déjà envoyés pour une restitution.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('declaration_id')->constrained('contact_messages')->cascadeOnDelete();
        });

        Schema::table('restitutions', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminders_sent')->default(0)->after('found_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('restitutions', function (Blueprint $table) {
            $table->dropColumn('reminders_sent');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
