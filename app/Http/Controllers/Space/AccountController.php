<?php

namespace App\Http\Controllers\Space;

use App\Enums\NotifyChannel;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gérer mon compte (rubrique de Paramètres, docs/regles-et-parcours.md, sections 11 et 15).
 * Blocs indépendants, chacun avec ses propres erreurs (sac d'erreurs nommé) :
 * email (mot de passe exigé), téléphone, canal de notification ; pour une
 * autorité, en plus : logo et identité du service (en lecture seule).
 * Le mot de passe passe par Auth\PasswordController (route password.update).
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('space.account', ['user' => $request->user()]);
    }

    /**
     * Logo du service (autorité) : remplace l'ancien, supprimé du disque. Le nom
     * et le code du service ne sont modifiables que par l'admin (section 15).
     */
    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validateWithBag('updateLogo', [
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
        ]);

        $user = $request->user();
        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $request->file('logo')->store('avatars', 'public')])->save();

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('status', 'Logo du service mis à jour.');
    }

    /** L'email sert à se connecter : le mot de passe actuel est exigé */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('updateEmail', [
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $user->update(['email' => $data['email']]);

        return back()->with('status', 'Adresse email mise à jour.');
    }

    /**
     * Si le numéro n'est plus sur WhatsApp alors que les notifications partaient
     * par WhatsApp, elles repassent par email (sinon plus rien n'arriverait).
     */
    public function updatePhone(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validateWithBag('updatePhone', [
            // Citoyen : sert à se connecter, obligatoire. Autorité : simple contact du service, facultatif
            'phone' => [$user->isCitizen() ? 'required' : 'nullable', 'string', 'max:30', Rule::unique(User::class)->ignore($user->id)],
            'phone_is_whatsapp' => ['boolean'],
        ]);

        $isWhatsapp = $data['phone'] && ($data['phone_is_whatsapp'] ?? false);
        $channelSwitched = ! $isWhatsapp && $user->notify_channel === NotifyChannel::Whatsapp;

        $user->update([
            'phone' => $data['phone'],
            'phone_is_whatsapp' => $isWhatsapp,
            'notify_channel' => $channelSwitched ? NotifyChannel::Email : $user->notify_channel,
        ]);

        return back()->with('status', $channelSwitched
            ? 'Numéro mis à jour — vos notifications passeront désormais par email.'
            : 'Numéro de téléphone mis à jour.');
    }

    /** WhatsApp n'est choisissable que si le numéro est déclaré WhatsApp */
    public function updateChannel(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('updateChannel', [
            'notify_channel' => ['required', Rule::enum(NotifyChannel::class)],
        ]);

        $channel = NotifyChannel::from($data['notify_channel']);
        if ($channel === NotifyChannel::Whatsapp && ! $user->canUseWhatsapp()) {
            throw ValidationException::withMessages([
                'notify_channel' => 'Votre numéro doit être déclaré sur WhatsApp pour choisir ce canal.',
            ])->errorBag('updateChannel');
        }

        $user->update(['notify_channel' => $channel]);

        return back()->with('status', 'Moyen de notification enregistré.');
    }
}
