<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cession d'un objet (docs/regles-et-parcours.md, section 5 bis) : le propriétaire
 * d'une fiche C'est à moi la cède à un autre compte citoyen, qui doit accepter. La
 * fiche change de propriétaire et garde son historique ; cette table garde la chaîne
 * des propriétaires, avec leurs noms (conservés même si un compte est supprimé), et la
 * preuve de possession de l'ancien propriétaire, que le nouveau ne voit pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ownership_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->constrained('declarations')->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_name', 150);
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('to_name', 150);
            $table->string('status', 20)->default('pending'); // TransferStatus
            // Preuve de possession de l'ancien propriétaire, retirée de la fiche à la cession
            $table->string('previous_photo_path', 255)->nullable();
            $table->text('previous_description')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['declaration_id', 'status']);
            $table->index(['to_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownership_transfers');
    }
};
