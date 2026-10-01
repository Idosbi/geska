<?php

use App\Models\Declaration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Corbeille de l'admin : déclarations effacées pour de bon après `geska.trash_days` jours
Schedule::command('model:prune', ['--model' => [Declaration::class]])->daily();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
