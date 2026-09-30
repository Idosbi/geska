<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\PublicStats;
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
            'stats' => PublicStats::all(),
            'testimonials' => Testimonial::published()->with('user')->latest()->limit(3)->get(),
        ]);
    }
}
