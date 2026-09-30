<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\NotifyChannel;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gérer mon compte (rubrique de Paramètres, docs/regles-et-parcours.md, section 11).
 * Quatre blocs indépendants, chacun avec ses propres erreurs (sac d'erreurs
 * nommé) : email (mot de passe exigé), téléphone, canal de notification.
 * Le mot de passe passe par Auth\PasswordController (route password.update).
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('citizen.account', ['user' => $request->user()]);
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
            'phone' => ['required', 'string', 'max:30', Rule::unique(User::class)->ignore($user->id)],
            'phone_is_whatsapp' => ['boolean'],
        ]);

        $isWhatsapp = (bool) ($data['phone_is_whatsapp'] ?? false);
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
