<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Citoyens, autorités et admin dans une seule table, distingués par
        // `role` (App\Enums\Role). Voir docs/regles-et-parcours.md, sections 2 et 11.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20)->default('citizen')->index();

            // Citoyen
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('city', 60)->nullable();
            // Téléphone : sert aussi d'identifiant de connexion pour un citoyen
            $table->string('phone', 30)->nullable()->unique();
            $table->boolean('phone_is_whatsapp')->default(false);
            $table->string('avatar_path')->nullable();
            $table->string('notify_channel', 20)->default('email'); // NotifyChannel

            // Autorité (compte créé par l'admin uniquement)
            $table->string('authority_name', 150)->nullable();
            $table->string('authority_code', 60)->nullable()->unique();

            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();

            // Demande de suppression du compte, en attente de validation par l'admin
            $table->timestamp('deletion_requested_at')->nullable();

            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
