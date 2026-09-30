<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TestimonialStatus;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\SpaceMenu;
use Illuminate\View\View;

/**
 * Vue d'ensemble du mini-admin (docs/regles-et-parcours.md, section 14) :
 * ce qui attend une action, en un coup d'œil.
 */
class OverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.overview', [
            'counts' => SpaceMenu::adminCounts(),
            'hiddenTestimonials' => Testimonial::where('status', TestimonialStatus::Hidden)->count(),
        ]);
    }
}
