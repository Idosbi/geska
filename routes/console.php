<?php

use App\Models\Declaration;
use App\Services\RestitutionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Corbeille de l'admin : déclarations effacées pour de bon après `geska.trash_days` jours
Schedule::command('model:prune', ['--model' => [Declaration::class]])->daily();

// Restitution en cours : rappel au propriétaire de confirmer qu'il a récupéré son objet
// (lui seul confirme ; jours de rappel dans `geska.restitution_reminder_days`)
Artisan::command('geska:remind-restitutions', function (RestitutionService $restitutions) {
    $this->info($restitutions->remindOwners().' rappel(s) envoyé(s).');
})->purpose('Rappelle aux propriétaires de confirmer une restitution en cours');

Schedule::command('geska:remind-restitutions')->dailyAt('09:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
