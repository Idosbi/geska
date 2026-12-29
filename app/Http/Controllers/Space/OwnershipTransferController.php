<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Models\OwnershipTransfer;
use App\Services\OwnershipTransferService;
use App\Support\Space;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cession d'un objet C'est à moi (docs/regles-et-parcours.md, section 5 bis) : le
 * propriétaire la propose depuis la page de sa fiche, le nouveau détenteur l'accepte
 * ou la refuse depuis la page de la cession. Les règles sont dans OwnershipTransferService.
 */
class OwnershipTransferController extends Controller
{
    /** « J'ai cédé cet objet » */
    public function store(Request $request, Declaration $declaration, OwnershipTransferService $service): RedirectResponse
    {
        $data = $request->validateWithBag('transfer', [
            'recipient' => ['required', 'string', 'max:190'],
        ], ['recipient.required' => "Indiquez l'email ou le numéro de téléphone du compte GesKa du nouveau détenteur."]);

        $transfer = $service->offer($request->user(), $declaration, $data['recipient']);

        return back()->with('status', "Cession proposée à {$transfer->recipientShortName()} : l'objet passera à son nom dès qu'il aura accepté.");
    }

    public function cancel(Request $request, OwnershipTransfer $transfer, OwnershipTransferService $service): RedirectResponse
    {
        $service->cancel($request->user(), $transfer);

        return back()->with('status', "Cession annulée : l'objet reste à vous.");
    }

    /** Page du nouveau détenteur : l'objet cédé, son numéro à vérifier, accepter ou refuser */
    public function show(Request $request, OwnershipTransfer $transfer): View
    {
        // Seul le compte désigné y accède (section 16 : sinon, introuvable)
        abort_unless($transfer->to_user_id === $request->user()->id, 404);

        return view('space.transfers.show', [
            'transfer' => $transfer->load('declaration'),
        ]);
    }

    public function accept(Request $request, OwnershipTransfer $transfer, OwnershipTransferService $service): RedirectResponse
    {
        abort_unless($transfer->to_user_id === $request->user()->id, 404);

        $data = $request->validateWithBag('acceptTransfer', [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $service->accept($request->user(), $transfer, $request->file('photo'), $data['description'] ?? null);

        return redirect(Space::route('declarations.show', $record))
            ->with('status', "Cession acceptée : l'objet est maintenant dans votre C'est à moi, avec son historique.");
    }

    public function decline(Request $request, OwnershipTransfer $transfer, OwnershipTransferService $service): RedirectResponse
    {
        $service->decline($request->user(), $transfer);

        return redirect(Space::route('mine'))->with('status', 'Cession refusée : la personne qui vous la proposait est prévenue.');
    }
}
