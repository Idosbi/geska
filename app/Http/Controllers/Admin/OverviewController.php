<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TestimonialStatus;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\AdminStats;
use App\Support\SpaceMenu;
use Illuminate\View\View;

/**
 * Vue d'ensemble de l'admin (docs/regles-et-parcours.md, section 14) : ce qui
 * attend une action, puis les statistiques (chiffres clés, 30 derniers jours,
 * répartition par ville et par catégorie).
 */
class OverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.overview', [
            'counts' => SpaceMenu::adminCounts(),
            'hiddenTestimonials' => Testimonial::where('status', TestimonialStatus::Hidden)->count(),
            'totals' => AdminStats::totals(),
            'daily' => AdminStats::daily(),
            'byCity' => AdminStats::byCity(),
            'byCategory' => AdminStats::byCategory(),
        ]);
    }
}
