<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique d'un objet : chaque changement de statut est enregistré avec sa
     * date (déclaré perdu, retrouvé, remis à perdu, restitution...). Affiché
     * dans la fenêtre de l'objet (docs/regles-et-parcours.md, section 5).
     */
    public function up(): void
    {
        Schema::create('declaration_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);                 // DeclarationEventType
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('data')->nullable();           // lieu, date, titre de l'objet trouvé...
            $table->timestamp('created_at')->useCurrent();

            $table->index(['declaration_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declaration_events');
    }
};
