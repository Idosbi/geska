<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ville approximative d'une vérification (docs/regles-et-parcours.md, section 8),
 * déduite de l'adresse IP (App\Support\IpLocation) : indiquée au déclarant
 * (« vérifié depuis Bobo-Dioulasso »), sans rien révéler de la personne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declaration_consultations', function (Blueprint $table) {
            $table->string('city', 80)->nullable()->after('visitor_key');
        });
    }

    public function down(): void
    {
        Schema::table('declaration_consultations', function (Blueprint $table) {
            $table->dropColumn('city');
        });
    }
};
