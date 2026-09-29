<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Déclarations : objets perdus, trouvés et fiches "C'est à moi".
     * Types, catégories et statuts sont des Enums (App\Enums), stockés en texte.
     * Pas de coordonnées ici : elles viennent toujours du compte de l'auteur
     * (docs/regles-et-parcours.md, section 4).
     */
    public function up(): void
    {
        Schema::create('declarations', function (Blueprint $table) {
            $table->id();
            // Suppression du compte (validée par l'admin) => ses déclarations aussi
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('type', 20);                 // DeclarationType
            $table->string('category', 20);             // Category
            $table->string('id_document_type', 30)->nullable(); // IdDocumentType, pièce d'identité seulement
            $table->string('status', 20);               // DeclarationStatus

            $table->string('title', 190);               // pièce d'identité : type de pièce ("CNIB"...)
            // IMEI / adresse MAC / numéro de pièce, toujours normalisé (App\Support\Identifier).
            // Figé après la déclaration (anti-fraude).
            $table->string('identifier', 64)->nullable();
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();

            $table->string('city', 60)->nullable();
            $table->string('location', 190)->nullable();
            $table->date('event_date')->nullable();     // date de la perte ou de la découverte

            // Signalement officiel : déclaration d'une autorité (jamais fourni par le client)
            $table->boolean('is_official')->default(false);

            // Perte déclarée depuis une fiche "C'est à moi" (bouton "Je l'ai perdu"
            // ou même numéro) : lien explicite vers la fiche
            $table->foreignId('mine_declaration_id')->nullable()->constrained('declarations')->nullOnDelete();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['user_id', 'type']);
            $table->index(['category', 'identifier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declarations');
    }
};
