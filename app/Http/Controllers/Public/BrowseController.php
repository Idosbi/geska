<?php

namespace App\Http\Controllers\Public;

use App\Enums\Category;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Notifications\ContactMessageReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * « Parcourir » les objets perdus et trouvés, et « Contacter » un déclarant
 * (docs/regles-et-parcours.md, sections 9 et 13). Jamais de numéro ni de nom
 * de déclarant : on le contacte par un message relayé par GesKa.
 */
class BrowseController extends Controller
{
    public const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in([DeclarationType::Lost->value, DeclarationType::Found->value])],
            'category' => ['nullable', Rule::enum(Category::class)],
            'city' => ['nullable', Rule::in(config('geska.cities'))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $declarations = Declaration::query()
            ->browsable()
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['q'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like));
            })
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('public.browse', [
            'declarations' => $declarations,
            'filters' => $filters,
        ]);
    }

    /**
     * « Contacter » : le message est enregistré dans les Messages du déclarant
     * et relayé par email (Reply-To vers l'expéditeur). Limité en fréquence
     * (routes/web.php) contre le spam.
     */
    public function contact(Request $request, Declaration $declaration): RedirectResponse
    {
        abort_unless(Declaration::browsable()->whereKey($declaration->id)->exists(), 404);

        $user = $request->user();
        $data = $request->validateWithBag('contact', [
            // Connecté : nom et email du compte, jamais saisis
            'sender_name' => $user ? ['prohibited'] : ['required', 'string', 'max:150'],
            'sender_email' => $user ? ['prohibited'] : ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        if ($user && $declaration->user_id === $user->id) {
            return back()->withErrors(['message' => "C'est votre propre déclaration."], 'contact')->withInput();
        }

        $message = new ContactMessage([
            'sender_name' => $user?->name ?? $data['sender_name'],
            'sender_email' => $user?->email ?? $data['sender_email'],
            'message' => $data['message'],
        ]);
        $message->declaration()->associate($declaration);
        $message->sender()->associate($user);
        $message->save();

        $declaration->user->notify(new ContactMessageReceived($message));

        return back()->with('status', 'Votre message a été transmis. La personne vous répondra par email.');
    }
}
