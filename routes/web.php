<?php

use App\Http\Controllers\Admin\AdministratorController as AdminAdministratorController;
use App\Http\Controllers\Admin\AuthorityController as AdminAuthorityController;
use App\Http\Controllers\Admin\DeclarationController as AdminDeclarationController;
use App\Http\Controllers\Admin\DeletionController as AdminDeletionController;
use App\Http\Controllers\Admin\DuplicateController as AdminDuplicateController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\RestitutionController as AdminRestitutionController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\TwoFactorController as AdminTwoFactorController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Citizen\OnboardingController;
use App\Http\Controllers\Citizen\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Public\ConversationController;
use App\Http\Controllers\Public\DeclarantContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\VerifyController;
use App\Http\Controllers\Space\AccountController;
use App\Http\Controllers\Space\BrowseController as SpaceBrowseController;
use App\Http\Controllers\Space\DeclarationController;
use App\Http\Controllers\Space\DeclareController;
use App\Http\Controllers\Space\InboxController;
use App\Http\Controllers\Space\OverviewController;
use App\Http\Controllers\Space\OwnershipTransferController;
use App\Http\Controllers\Space\RestitutionController;
use App\Http\Controllers\Space\SupportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Limites de fréquence : chaque `throttle:max,minutes,nom` a son propre compteur.
| Sans nom, toutes les limites d'un même utilisateur partageraient un seul compteur
| (vérifier un numéro plusieurs fois empêcherait ensuite d'écrire au déclarant).
*/

// Site public (docs/regles-et-parcours.md, section 13)
Route::get('/', HomeController::class)->name('home');
// 20 vérifications par minute (AppServiceProvider) : on ne doit pas pouvoir énumérer les numéros
Route::get('/verifier', VerifyController::class)->middleware('throttle:verify')->name('verify');
// « Laisser un message » au déclarant, après avoir vérifié le numéro exact de son objet.
// 5 messages par 10 minutes : on ne doit pas pouvoir spammer les déclarants
Route::post('/declarations/{declaration}/contacter', DeclarantContactController::class)->middleware('throttle:5,10,contact-declarant')->name('declarations.contact');
// Conversation d'un visiteur sans compte : lien signé reçu par email, valable pour ce fil seulement
Route::get('/conversation/{message}', [ConversationController::class, 'show'])->middleware('signed')->name('conversation.show');
Route::post('/conversation/{message}', [ConversationController::class, 'reply'])->middleware(['signed', 'throttle:5,10,conversation'])->name('conversation.reply');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/a-propos', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendContact'])->middleware('throttle:5,10,contact-team')->name('contact.send');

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
    // La vue d'ensemble vérifie aussi un numéro : même limite que /verifier
    Route::get('/', OverviewController::class)->middleware('throttle:verify')->name('home');

    // Listes en cartes (une route par liste, même contrôleur)
    Route::get('objets-perdus', [DeclarationController::class, 'index'])->defaults('list', 'lost')->name('lost');
    Route::get('objets-trouves', [DeclarationController::class, 'index'])->defaults('list', 'found')->name('found');
    Route::get('objets-restitues', [DeclarationController::class, 'index'])->defaults('list', 'returned')->name('returned');
    Route::get('objets/{declaration}', [DeclarationController::class, 'show'])->name('declarations.show');
    Route::delete('declarations/{declaration}', [DeclarationController::class, 'destroy'])->name('declarations.destroy');

    // Cycle de vie : correspondances, restitution, "Je l'ai retrouvé"
    Route::post('declarations/{declaration}/correspondances/{found}/ecarter', [RestitutionController::class, 'dismiss'])->name('matches.dismiss');
    Route::post('declarations/{declaration}/correspondances/{found}/c-est-mon-objet', [RestitutionController::class, 'claim'])->name('matches.claim');
    Route::post('declarations/{declaration}/correspondances/{found}/recupere', [RestitutionController::class, 'recover'])->name('matches.recover');
    Route::post('restitutions/{restitution}/confirmer', [RestitutionController::class, 'confirm'])->name('restitutions.confirm');
    Route::post('declarations/{declaration}/retrouve', [RestitutionController::class, 'markFound'])->name('declarations.mark-found');

    // Nouvelle déclaration
    Route::get('declarer', [DeclareController::class, 'create'])->name('declare');
    Route::post('declarer', [DeclareController::class, 'store'])->name('declare.store');
    // Numéro déjà revendiqué par un autre compte ? Vérifié dès la saisie (20 par minute, comme /verifier)
    Route::get('declarer/numero', [DeclareController::class, 'checkNumber'])->middleware('throttle:20,1,check-number')->name('declare.check-number');

    // Boîte de réception : notifications + messages reçus via "Contacter"
    Route::get('boite-de-reception', [InboxController::class, 'index'])->name('inbox');
    Route::post('messages/{message}/lu', [InboxController::class, 'markMessageRead'])->name('messages.read');
    Route::post('messages/{message}/signaler', [InboxController::class, 'reportMessage'])->name('messages.report');
    // Répondre dans une conversation, sans quitter GesKa (20 réponses par 10 minutes)
    Route::post('messages/{message}/repondre', [InboxController::class, 'reply'])->middleware('throttle:20,10,reply')->name('messages.reply');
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

    // Cession d'un objet C'est à moi à un autre compte, qui accepte (section 5 bis).
    // 10 propositions par 10 minutes : on ne doit pas pouvoir sonder les comptes existants
    Route::post('declarations/{declaration}/ceder', [OwnershipTransferController::class, 'store'])->middleware('throttle:10,10,transfer')->name('transfers.store');
    Route::get('cessions/{transfer}', [OwnershipTransferController::class, 'show'])->name('transfers.show');
    Route::post('cessions/{transfer}/accepter', [OwnershipTransferController::class, 'accept'])->name('transfers.accept');
    Route::post('cessions/{transfer}/refuser', [OwnershipTransferController::class, 'decline'])->name('transfers.decline');
    Route::post('cessions/{transfer}/annuler', [OwnershipTransferController::class, 'cancel'])->name('transfers.cancel');

    // Présentation de bienvenue du nouvel inscrit : terminée ou passée, elle ne revient plus
    Route::post('presentation/vue', OnboardingController::class)->name('onboarding.done');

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

    // Toutes les déclarations : consulter, exporter, corriger, supprimer (avec motif)
    Route::get('declarations', [AdminDeclarationController::class, 'index'])->name('declarations');
    Route::get('declarations/export', [AdminDeclarationController::class, 'export'])->name('declarations.export');

    // Corbeille : déclarations supprimées par l'équipe, restaurables
    Route::get('corbeille', [AdminDeclarationController::class, 'trash'])->name('trash');
    Route::post('corbeille/{declaration}/restaurer', [AdminDeclarationController::class, 'restore'])->withTrashed()->name('trash.restore');
    Route::delete('corbeille/{declaration}', [AdminDeclarationController::class, 'forceDestroy'])->withTrashed()->name('trash.destroy');

    // Numéros enregistrés dans C'est à moi par plusieurs comptes
    Route::get('numeros-en-double', AdminDuplicateController::class)->name('duplicates');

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

    // Messages « Contacter » signalés par leur destinataire : classer ou supprimer
    Route::get('signalements', [AdminReportController::class, 'index'])->name('reports');
    Route::post('signalements/{message}/traiter', [AdminReportController::class, 'handle'])->name('reports.handle');
    Route::delete('signalements/{message}', [AdminReportController::class, 'destroy'])->name('reports.destroy');

    // Suspendre / réactiver vaut aussi pour un compte autorité
    Route::get('utilisateurs', [AdminUserController::class, 'index'])->name('users');
    Route::get('utilisateurs/export', [AdminUserController::class, 'export'])->name('users.export');
    Route::get('utilisateurs/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('utilisateurs/{user}/suspendre', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('utilisateurs/{user}/reactiver', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

    // Mon compte : email et mot de passe (même traitement que les autres espaces)
    Route::view('compte', 'admin.account')->name('account');
    Route::patch('compte/email', [AccountController::class, 'updateEmail'])->name('account.email');
    // Double authentification : clé créée, confirmée par un premier code, ou retirée
    Route::post('compte/double-authentification', [AdminTwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('compte/double-authentification/confirmer', [AdminTwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('compte/double-authentification', [AdminTwoFactorController::class, 'disable'])->name('two-factor.disable');

    Route::get('autorites', [AdminAuthorityController::class, 'index'])->name('authorities');
    Route::post('autorites', [AdminAuthorityController::class, 'store'])->name('authorities.store');
    Route::patch('autorites/{user}', [AdminAuthorityController::class, 'update'])->name('authorities.update');
    Route::patch('autorites/{user}/mot-de-passe', [AdminAuthorityController::class, 'resetPassword'])->name('authorities.password');
    Route::delete('autorites/{user}', [AdminAuthorityController::class, 'destroy'])->name('authorities.destroy');

    Route::get('administrateurs', [AdminAdministratorController::class, 'index'])->name('administrators');
    Route::post('administrateurs', [AdminAdministratorController::class, 'store'])->name('administrators.store');
    Route::delete('administrateurs/{user}', [AdminAdministratorController::class, 'destroy'])->name('administrators.destroy');
    Route::delete('administrateurs/{user}/double-authentification', [AdminAdministratorController::class, 'resetTwoFactor'])->name('administrators.two-factor');

    // Journal des actions de l'équipe, réglages du site
    Route::get('journal', AdminLogController::class)->name('log');
    Route::get('reglages', [AdminSettingsController::class, 'edit'])->name('settings');
    Route::put('reglages', [AdminSettingsController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';

// Adresse inconnue : la page 404 passe par le groupe web (session), pour que sa
// navbar reconnaisse un utilisateur connecté (resources/views/errors/404.blade.php)
Route::fallback(fn () => abort(404));
