<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consultations de la fiche d'un objet après vérification de son numéro
 * (docs/regles-et-parcours.md, section 8) : sert à ne prévenir le déclarant
 * qu'une fois par 24 h pour un même consultant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declaration_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['declaration_id', 'user_id', 'created_at'], 'consultations_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declaration_consultations');
    }
};
