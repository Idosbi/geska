<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Restitution (docs/regles-et-parcours.md, section 7) : terminée dès que le
     * propriétaire de la perte confirme avoir récupéré son objet. À l'origine il
     * fallait les deux confirmations : `found_confirmed_at` ne sert plus.
     * Correspondances écartées : "Ce n'est pas mon objet".
     */
    public function up(): void
    {
        Schema::create('restitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_declaration_id')->constrained('declarations')->cascadeOnDelete();
            $table->foreignId('found_declaration_id')->constrained('declarations')->cascadeOnDelete();
            $table->foreignId('initiated_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // RestitutionStatus
            $table->timestamp('lost_confirmed_at')->nullable();
            $table->timestamp('found_confirmed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // Le propriétaire d'une perte a répondu "Ce n'est pas mon objet" à une
        // correspondance : elle ne doit plus lui être proposée.
        Schema::create('dismissed_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_declaration_id')->constrained('declarations')->cascadeOnDelete();
            $table->foreignId('found_declaration_id')->constrained('declarations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lost_declaration_id', 'found_declaration_id'], 'dismissed_matches_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dismissed_matches');
        Schema::dropIfExists('restitutions');
    }
};
