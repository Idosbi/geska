<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mon profil (docs/regles-et-parcours.md, section 11) : carte du profil,
 * photo, et "Modifier mon profil" limité au nom, prénom et ville. L'email
 * et le téléphone se changent dans "Gérer mon compte" (AccountController).
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('citizen.profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('citizen.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'city' => ['required', Rule::in(config('geska.cities'))],
        ]);

        $request->user()->update($data);

        return redirect()->route('citizen.profile')->with('status', 'Profil mis à jour.');
    }

    /** Photo de profil : remplace l'ancienne, qui est supprimée du disque */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
        ]);

        $user = $request->user();
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('avatar')->store('avatars', 'public')])->save();

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('status', 'Photo de profil mise à jour.');
    }
}
