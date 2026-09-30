<?php

use App\Enums\DeclarationType;
use App\Http\Controllers\Citizen\AccountController;
use App\Http\Controllers\Citizen\DeclarationController;
use App\Http\Controllers\Citizen\DeclareController;
use App\Http\Controllers\Citizen\HistoryController;
use App\Http\Controllers\Citizen\MessageController;
use App\Http\Controllers\Citizen\OverviewController;
use App\Http\Controllers\Citizen\ProfileController;
use App\Http\Controllers\Citizen\RestitutionController;
use App\Http\Controllers\Citizen\SupportController;
use App\Http\Controllers\NotificationController;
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

    // Listes en cartes (une route par type, même contrôleur)
    Route::get('objets-perdus', [DeclarationController::class, 'index'])->defaults('type', DeclarationType::Lost->value)->name('lost');
    Route::get('objets-trouves', [DeclarationController::class, 'index'])->defaults('type', DeclarationType::Found->value)->name('found');
    Route::get('c-est-a-moi', [DeclarationController::class, 'index'])->defaults('type', DeclarationType::Mine->value)->name('mine');
    Route::delete('declarations/{declaration}', [DeclarationController::class, 'destroy'])->name('declarations.destroy');

    // Cycle de vie : correspondances, restitution, retrouvé / remis en recherche
    Route::post('declarations/{declaration}/correspondances/{found}/ecarter', [RestitutionController::class, 'dismiss'])->name('matches.dismiss');
    Route::post('declarations/{declaration}/correspondances/{found}/c-est-mon-objet', [RestitutionController::class, 'claim'])->name('matches.claim');
    Route::post('restitutions/{restitution}/confirmer', [RestitutionController::class, 'confirm'])->name('restitutions.confirm');
    Route::post('declarations/{declaration}/retrouve', [RestitutionController::class, 'markFound'])->name('declarations.mark-found');
    Route::post('declarations/{declaration}/remettre-en-recherche', [RestitutionController::class, 'reopen'])->name('declarations.reopen');

    // Nouvelle déclaration
    Route::get('declarer', [DeclareController::class, 'create'])->name('declare');
    Route::post('declarer', [DeclareController::class, 'store'])->name('declare.store');
    Route::get('declarer/fiche-a-moi', [DeclareController::class, 'lookupMine'])->name('declare.lookup-mine');

    // Historique et messages reçus
    Route::get('historique', HistoryController::class)->name('history');
    Route::get('messages', [MessageController::class, 'index'])->name('messages');
    Route::post('messages/{message}/lu', [MessageController::class, 'markRead'])->name('messages.read');

    // Mon profil (depuis "Voir mon profil" en bas de la sidebar)
    Route::get('profil', [ProfileController::class, 'show'])->name('profile');
    Route::get('profil/modifier', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profil/photo', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    // Paramètres : page d'accueil des rubriques, puis "Gérer mon compte"
    Route::view('parametres', 'citizen.settings')->name('settings');
    Route::get('compte', [AccountController::class, 'show'])->name('account');
    Route::patch('compte/email', [AccountController::class, 'updateEmail'])->name('account.email');
    Route::patch('compte/telephone', [AccountController::class, 'updatePhone'])->name('account.phone');
    Route::patch('compte/notifications', [AccountController::class, 'updateChannel'])->name('account.channel');

    // Mon avis, Aide et support, demande de suppression du compte
    Route::get('mon-avis', [SupportController::class, 'testimonials'])->name('testimonial');
    Route::post('mon-avis', [SupportController::class, 'storeTestimonial'])->name('testimonial.store');
    Route::get('aide', [SupportController::class, 'help'])->name('help');
    Route::post('aide', [SupportController::class, 'contactTeam'])->name('help.contact');
    Route::get('supprimer-mon-compte', [SupportController::class, 'deletion'])->name('account-deletion');
    Route::post('supprimer-mon-compte', [SupportController::class, 'requestDeletion'])->name('account-deletion.request');
    Route::delete('supprimer-mon-compte', [SupportController::class, 'cancelDeletion'])->name('account-deletion.cancel');
});

Route::middleware(['auth', 'role:authority'])->prefix('autorite')->name('authority.')->group(function () {
    Route::view('/', 'spaces.placeholder', ['space' => 'Espace autorité'])->name('home');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'spaces.placeholder', ['space' => 'Administration'])->name('home');
});

require __DIR__.'/auth.php';
