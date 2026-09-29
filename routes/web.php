<?php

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

// Espaces par rôle — contenu construit aux étapes suivantes
Route::middleware(['auth', 'role:citizen'])->prefix('citoyen')->name('citizen.')->group(function () {
    Route::view('/', 'spaces.placeholder', ['space' => 'Espace citoyen'])->name('home');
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
