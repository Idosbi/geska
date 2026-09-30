<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vérifications par un visiteur non connecté (docs/regles-et-parcours.md,
 * section 8) : plus forcément de compte ; le consultant est identifié par une
 * clé (compte, ou empreinte de l'adresse IP) pour la limite de 24 h.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaration_consultations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('visitor_key', 80)->nullable()->after('user_id');
            $table->index(['declaration_id', 'visitor_key', 'created_at'], 'consultations_visitor_index');
        });
    }

    public function down(): void
    {
        Schema::table('declaration_consultations', function (Blueprint $table) {
            $table->dropIndex('consultations_visitor_index');
            $table->dropColumn('visitor_key');
        });
    }
};
