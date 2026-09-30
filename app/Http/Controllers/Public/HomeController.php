<?php

namespace App\Http\Controllers\Public;

use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\View\View;

/**
 * Accueil du site public (docs/regles-et-parcours.md, section 13) : hero avec
 * vérification rapide, aide IMEI / MAC, statistiques, 3 derniers avis publiés.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('public.home', [
            'stats' => [
                ['value' => Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found])->count(), 'label' => 'Objets déclarés'],
                ['value' => Restitution::where('status', RestitutionStatus::Completed)->count(), 'label' => 'Objets restitués'],
                ['value' => User::where('role', Role::Citizen)->count(), 'label' => 'Citoyens inscrits'],
                ['value' => count(config('geska.cities')), 'label' => 'Villes couvertes'],
            ],
            'testimonials' => Testimonial::published()->with('user')->latest()->limit(3)->get(),
        ]);
    }
}
