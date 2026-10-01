<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contrôles de l'admin (docs/regles-et-parcours.md, section 14) :
 * - double authentification (code d'une application, TOTP) ;
 * - corbeille des déclarations supprimées par l'équipe (restaurables) ;
 * - signalement d'un message « Contacter » abusif ;
 * - journal des actions de l'équipe ;
 * - réglages modifiables depuis l'admin (villes, marques, délais, FAQ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('remember_token'); // chiffré
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
        });

        Schema::table('declarations', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('deletion_reason', 500)->nullable()->after('deleted_at');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable()->after('read_at');
            $table->string('report_reason', 500)->nullable()->after('reported_at');
            $table->timestamp('report_handled_at')->nullable()->after('report_reason');
            $table->index('reported_at');
        });

        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            // Conservé même si le compte admin est supprimé ensuite
            $table->string('admin_email', 190);
            $table->string('action', 60)->index();   // AdminAction::LABELS
            $table->string('subject', 255);          // sur qui / sur quoi
            $table->text('details')->nullable();     // motif, champs modifiés...
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();    // App\Support\Settings::KEYS
            $table->longText('value');               // JSON
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('admin_actions');

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex(['reported_at']);
            $table->dropColumn(['reported_at', 'report_reason', 'report_handled_at']);
        });

        Schema::table('declarations', function (Blueprint $table) {
            $table->dropColumn(['deleted_at', 'deletion_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_confirmed_at']);
        });
    }
};
