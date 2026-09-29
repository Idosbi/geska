<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Messages de contact :
        // - avec declaration_id : "Contacter" un déclarant (relayé par GesKa,
        //   l'expéditeur ne voit jamais l'email du déclarant) — page Messages ;
        // - sans declaration_id : message à l'équipe GesKa (Aide et support, contact public).
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('declaration_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 150);
            $table->string('sender_email', 190);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Avis citoyens : publiés immédiatement, masquables par l'admin
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 à 5
            $table->text('message');
            $table->string('status', 20)->default('published'); // TestimonialStatus
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('contact_messages');
    }
};
