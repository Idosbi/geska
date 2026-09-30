<?php

namespace App\Http\Controllers\Public;

use App\Enums\Category;
use App\Http\Controllers\Controller;
use App\Services\IdentifierVerification;
use App\Services\ObjectConsultation;
use App\Support\Identifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vérifier un numéro, ouvert à tous (docs/regles-et-parcours.md, section 8) :
 * numéro exact uniquement, jamais d'information personnelle sur le déclarant.
 * Limité en fréquence (routes/web.php) contre l'énumération des numéros.
 */
class VerifyController extends Controller
{
    public function __invoke(Request $request, IdentifierVerification $verification, ObjectConsultation $consultation): View
    {
        $result = null;

        if ($request->filled('identifier')) {
            $data = $request->validate([
                'category' => ['required', Rule::enum(Category::class)],
                'identifier' => ['required', 'string', 'max:64'],
            ]);
            $category = Category::from($data['category']);

            if ($error = Identifier::error($category, $data['identifier'])) {
                return view('public.verify', ['result' => null])->withErrors(['identifier' => $error]);
            }

            $result = $verification->verify($category, $data['identifier'], $request->user());
            $consultation->afterVerification($request->user(), $result, (string) $request->ip()); // déclarant prévenu, message possible
        }

        return view('public.verify', ['result' => $result]);
    }
}
