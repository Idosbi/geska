<?php

use App\Http\Controllers\Admin\AuthorityController as AdminAuthorityController;
use App\Http\Controllers\Admin\DeclarationController as AdminDeclarationController;
use App\Http\Controllers\Admin\DeletionController as AdminDeletionController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\RestitutionController as AdminRestitutionController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Citizen\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Public\BrowseController;
use App\Http\Controllers\Public\ConsultController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\VerifyController;
use App\Http\Controllers\Space\AccountController;
use App\Http\Controllers\Space\BrowseController as SpaceBrowseController;
use App\Http\Controllers\Space\DeclarationController;
use App\Http\Controllers\Space\DeclareController;
use App\Http\Controllers\Space\InboxController;
use App\Http\Controllers\Space\OverviewController;
use App\Http\Controllers\Space\RestitutionController;
use App\Http\Controllers\Space\SupportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Site public (docs/regles-et-parcours.md, section 13)
Route::get('/', HomeController::class)->name('home');
// 20 vérifications par minute : on ne doit pas pouvoir énumérer les numéros
Route::get('/verifier', VerifyController::class)->middleware('throttle:20,1')->name('verify');
Route::get('/parcourir', [BrowseController::class, 'index'])->name('browse');
// 5 messages par 10 minutes : "Contacter" ne doit pas servir à spammer les déclarants
Route::post('/parcourir/{declaration}/contacter', [BrowseController::class, 'contact'])->middleware('throttle:5,10')->name('browse.contact');
// Fiche d'un objet après vérification de son numéro (citoyen connecté, section 8)
Route::get('/objets/{declaration}/fiche', [ConsultController::class, 'show'])->middleware('auth')->name('consult');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/a-propos', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendContact'])->middleware('throttle:5,10')->name('contact.send');

// Lien générique "Mon espace" : renvoie vers l'espace du rôle connecté
Route::get('/tableau-de-bord', function (Request $request) {
    return redirect()->route($request->user()->homeRoute());
})->middleware('auth')->name('dashboard');

// Cloche de notifications (tous les espaces)
Route::middleware('auth')->group(function () {
    Route::post('/notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/tout-lu', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

/*
| Espaces connectés citoyen et autorité (docs/regles-et-parcours.md, sections 12 et 15) :
| l'autorité, c'est « l'espace citoyen avec des options en plus ». Les routes
| communes sont déclarées une seule fois, pour /citoyen (citizen.*) et
| /autorite (authority.*) ; les liens des vues passent par space_route().
*/
$sharedSpaceRoutes = function () {
    Route::get('/', OverviewController::class)->name('home');

    // Listes en cartes (une route par liste, même contrôleur)
    Route::get('objets-perdus', [DeclarationController::class, 'index'])->defaults('list', 'lost')->name('lost');
    Route::get('objets-trouves', [DeclarationController::class, 'index'])->defaults('list', 'found')->name('found');
    Route::get('objets-restitues', [DeclarationController::class, 'index'])->defaults('list', 'returned')->name('returned');
    Route::get('objets/{declaration}', [DeclarationController::class, 'show'])->name('declarations.show');
    Route::delete('declarations/{declaration}', [DeclarationController::class, 'destroy'])->name('declarations.destroy');

    // Cycle de vie : correspondances, restitution, "Je l'ai retrouvé"
    Route::post('declarations/{declaration}/correspondances/{found}/ecarter', [RestitutionController::class, 'dismiss'])->name('matches.dismiss');
    Route::post('declarations/{declaration}/correspondances/{found}/c-est-mon-objet', [RestitutionController::class, 'claim'])->name('matches.claim');
    Route::post('restitutions/{restitution}/confirmer', [RestitutionController::class, 'confirm'])->name('restitutions.confirm');
    Route::post('declarations/{declaration}/retrouve', [RestitutionController::class, 'markFound'])->name('declarations.mark-found');

    // Nouvelle déclaration
    Route::get('declarer', [DeclareController::class, 'create'])->name('declare');
    Route::post('declarer', [DeclareController::class, 'store'])->name('declare.store');

    // Boîte de réception : notifications + messages reçus via "Contacter"
    Route::get('boite-de-reception', [InboxController::class, 'index'])->name('inbox');
    Route::post('messages/{message}/lu', [InboxController::class, 'markMessageRead'])->name('messages.read');
    Route::get('messages', fn () => redirect(space_route('inbox', ['onglet' => 'messages']), 301)); // anciens liens

    // Paramètres : page d'accueil des rubriques, puis "Gérer mon compte"
    Route::view('parametres', 'space.settings')->name('settings');
    Route::get('compte', [AccountController::class, 'show'])->name('account');
    Route::patch('compte/email', [AccountController::class, 'updateEmail'])->name('account.email');
    Route::patch('compte/telephone', [AccountController::class, 'updatePhone'])->name('account.phone');
    Route::patch('compte/notifications', [AccountController::class, 'updateChannel'])->name('account.channel');

    // Aide et support
    Route::get('aide', [SupportController::class, 'help'])->name('help');
    Route::post('aide', [SupportController::class, 'contactTeam'])->name('help.contact');
};

// Espace citoyen : routes communes + C'est à moi, Mon profil, Mon avis, suppression du compte
Route::middleware(['auth', 'role:citizen'])->prefix('citoyen')->name('citizen.')->group(function () use ($sharedSpaceRoutes) {
    $sharedSpaceRoutes();

    Route::get('c-est-a-moi', [DeclarationController::class, 'index'])->defaults('list', 'mine')->name('mine');
    Route::post('declarations/{declaration}/perdu', [RestitutionController::class, 'loseAgain'])->name('declarations.lose-again');
    Route::get('declarer/fiche-a-moi', [DeclareController::class, 'lookupMine'])->name('declare.lookup-mine');

    // Mon profil (depuis "Voir mon profil" en bas de la sidebar)
    Route::get('profil', [ProfileController::class, 'show'])->name('profile');
    Route::get('profil/modifier', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profil/photo', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    // Mon avis, demande de suppression du compte (un compte autorité est supprimé par l'admin)
    Route::get('mon-avis', [SupportController::class, 'testimonials'])->name('testimonial');
    Route::post('mon-avis', [SupportController::class, 'storeTestimonial'])->name('testimonial.store');
    Route::get('supprimer-mon-compte', [SupportController::class, 'deletion'])->name('account-deletion');
    Route::post('supprimer-mon-compte', [SupportController::class, 'requestDeletion'])->name('account-deletion.request');
    Route::delete('supprimer-mon-compte', [SupportController::class, 'cancelDeletion'])->name('account-deletion.cancel');
});

// Espace autorité (police, gendarmerie) : routes communes + Parcourir intégré
Route::middleware(['auth', 'role:authority'])->prefix('autorite')->name('authority.')->group(function () use ($sharedSpaceRoutes) {
    $sharedSpaceRoutes();

    Route::get('parcourir', [SpaceBrowseController::class, 'index'])->name('browse');
    Route::post('compte/logo', [AccountController::class, 'updateLogo'])->name('account.logo');
});

// Mini-admin (docs/regles-et-parcours.md, section 14)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminOverviewController::class)->name('home');

    // Toutes les déclarations : consulter, corriger, supprimer (avec motif)
    Route::get('declarations', [AdminDeclarationController::class, 'index'])->name('declarations');
    Route::get('declarations/{declaration}', [AdminDeclarationController::class, 'show'])->name('declarations.show');
    Route::get('declarations/{declaration}/modifier', [AdminDeclarationController::class, 'edit'])->name('declarations.edit');
    Route::patch('declarations/{declaration}', [AdminDeclarationController::class, 'update'])->name('declarations.update');
    Route::delete('declarations/{declaration}', [AdminDeclarationController::class, 'destroy'])->name('declarations.destroy');

    // Restitutions bloquées : annuler ou clôturer (motif)
    Route::get('restitutions', [AdminRestitutionController::class, 'index'])->name('restitutions');
    Route::post('restitutions/{restitution}/annuler', [AdminRestitutionController::class, 'cancel'])->name('restitutions.cancel');
    Route::post('restitutions/{restitution}/cloturer', [AdminRestitutionController::class, 'close'])->name('restitutions.close');

    Route::get('suppressions', [AdminDeletionController::class, 'index'])->name('deletions');
    Route::post('suppressions/{user}/valider', [AdminDeletionController::class, 'approve'])->name('deletions.approve');
    Route::post('suppressions/{user}/refuser', [AdminDeletionController::class, 'refuse'])->name('deletions.refuse');

    Route::get('avis', [AdminTestimonialController::class, 'index'])->name('testimonials');
    Route::patch('avis/{testimonial}', [AdminTestimonialController::class, 'update'])->name('testimonials.update');

    Route::get('messages', [AdminMessageController::class, 'index'])->name('messages');
    Route::post('messages/{message}/lu', [AdminMessageController::class, 'markRead'])->name('messages.read');

    Route::get('utilisateurs', [AdminUserController::class, 'index'])->name('users');
    Route::get('utilisateurs/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('utilisateurs/{user}/suspendre', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('utilisateurs/{user}/reactiver', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

    // Mon compte : email et mot de passe (même traitement que les autres espaces)
    Route::view('compte', 'admin.account')->name('account');
    Route::patch('compte/email', [AccountController::class, 'updateEmail'])->name('account.email');

    Route::get('autorites', [AdminAuthorityController::class, 'index'])->name('authorities');
    Route::post('autorites', [AdminAuthorityController::class, 'store'])->name('authorities.store');
    Route::patch('autorites/{user}', [AdminAuthorityController::class, 'update'])->name('authorities.update');
    Route::delete('autorites/{user}', [AdminAuthorityController::class, 'destroy'])->name('authorities.destroy');
});

require __DIR__.'/auth.php';
