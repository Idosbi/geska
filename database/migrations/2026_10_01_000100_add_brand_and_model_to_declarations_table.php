<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Téléphone / ordinateur : le nom de l'objet est décomposé en marque ("Apple",
 * "Dell") et modèle ("iPhone 14 Pro", "Latitude E7470"). Le titre reste stocké
 * (marque + modèle) pour l'affichage et le rapprochement par le nom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('declarations', function (Blueprint $table) {
            $table->string('brand', 60)->nullable()->after('title');
            $table->string('model', 100)->nullable()->after('brand'); // facultatif pour un objet trouvé
        });
    }

    public function down(): void
    {
        Schema::table('declarations', function (Blueprint $table) {
            $table->dropColumn(['brand', 'model']);
        });
    }
};
