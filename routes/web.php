<?php

use App\Http\Controllers\Citizen\OverviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Lien générique "Mon espace" : renvoie vers l'espace du rôle connecté
Route::get('/tableau-de-bord', function (Request $request) {
    return redirect()->route($request->user()->homeRoute());
})->middleware('auth')->name('dashboard');

// Cloche de notifications (tous les espaces)
Route::middleware('auth')->group(function () {
    Route::post('/notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/tout-lu', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

// Espace citoyen (docs/regles-et-parcours.md, section 12)
Route::middleware(['auth', 'role:citizen'])->prefix('citoyen')->name('citizen.')->group(function () {
    Route::get('/', OverviewController::class)->name('home');

    // Pages construites aux étapes suivantes : "bientôt disponible" en attendant,
    // pour que le menu soit déjà entièrement navigable
    foreach ([
        'lost' => ['objets-perdus', 'Objets perdus'],
        'found' => ['objets-trouves', 'Objets trouvés'],
        'mine' => ['c-est-a-moi', "C'est à moi"],
        'history' => ['historique', 'Historique'],
        'messages' => ['messages', 'Messages'],
        'settings' => ['parametres', 'Paramètres'],
        'testimonial' => ['mon-avis', 'Mon avis'],
        'profile' => ['profil', 'Mon profil'],
    ] as $key => [$uri, $title]) {
        Route::view($uri, 'citizen.coming-soon', ['active' => $key, 'title' => $title])->name($key);
    }
    Route::view('declarer', 'citizen.coming-soon', ['active' => null, 'title' => 'Nouvelle déclaration'])->name('declare');
});

Route::middleware(['auth', 'role:authority'])->prefix('autorite')->name('authority.')->group(function () {
    Route::view('/', 'spaces.placeholder', ['space' => 'Espace autorité'])->name('home');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'spaces.placeholder', ['space' => 'Administration'])->name('home');
});

// Profil Breeze provisoire (remplacé par Mon profil / Gérer mon compte de l'espace citoyen)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
