<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TestimonialStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Modération des avis (docs/regles-et-parcours.md, sections 11 et 14) : publiés
 * immédiatement par les citoyens, l'admin les masque ou les republie.
 */
class TestimonialController extends Controller
{
    public function index(Request $request): View
    {
        $status = TestimonialStatus::tryFrom((string) $request->query('statut'));

        return view('admin.testimonials', [
            'status' => $status,
            'testimonials' => Testimonial::with('user')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(TestimonialStatus::class)],
        ]);

        $testimonial->forceFill(['status' => $data['status']])->save();
        AdminAction::record(
            $testimonial->status === TestimonialStatus::Hidden ? 'testimonial.hidden' : 'testimonial.published',
            'Avis de '.($testimonial->user?->name ?? 'compte supprimé'),
            mb_substr($testimonial->message, 0, 200),
        );

        return back()->with('status', $testimonial->status === TestimonialStatus::Hidden
            ? 'Avis masqué : il n\'apparaît plus sur le site.'
            : 'Avis republié.');
    }
}
