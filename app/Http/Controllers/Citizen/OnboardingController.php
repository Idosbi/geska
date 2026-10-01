<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Présentation de bienvenue (docs/regles-et-parcours.md, section 12) : terminée
 * ou passée, elle ne s'affiche plus — mémorisé sur le compte, donc valable sur
 * tous ses appareils. Elle reste consultable depuis « Aide et support ».
 */
class OnboardingController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        if (! $user->onboarded_at) {
            $user->forceFill(['onboarded_at' => now()])->save();
        }

        return response()->noContent();
    }
}
