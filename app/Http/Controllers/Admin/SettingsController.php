<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Support\Faq;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Réglages du site (docs/regles-et-parcours.md, section 14) : villes, marques
 * proposées, délais, email de contact, FAQ. Enregistrés en base, ils remplacent
 * les valeurs par défaut de config/geska.php (App\Support\Settings).
 */
class SettingsController extends Controller
{
    /** Libellés des réglages, pour le journal */
    private const LABELS = [
        'cities' => 'villes', 'brands.phone' => 'marques de téléphone', 'brands.computer' => "marques d'ordinateur",
        'restitution_stale_days' => 'délai des restitutions bloquées', 'trash_days' => 'durée de la corbeille',
        'contact.email' => 'email de contact', 'faq' => 'FAQ',
    ];

    public function edit(): View
    {
        return view('admin.settings', ['faq' => Faq::items()]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Listes saisies une valeur par ligne
        $request->merge(collect(['cities', 'brands_phone', 'brands_computer'])
            ->mapWithKeys(fn (string $field) => [$field => self::lines((string) $request->input($field))])
            ->all());

        $data = $request->validate([
            'cities' => ['required', 'array', 'min:1', 'max:60'],
            'cities.*' => ['string', 'max:60', 'distinct:ignore_case'],
            'brands_phone' => ['required', 'array', 'min:1', 'max:40'],
            'brands_phone.*' => ['string', 'max:60', 'distinct:ignore_case'],
            'brands_computer' => ['required', 'array', 'min:1', 'max:40'],
            'brands_computer.*' => ['string', 'max:60', 'distinct:ignore_case'],
            'restitution_stale_days' => ['required', 'integer', 'min:1', 'max:365'],
            'trash_days' => ['required', 'integer', 'min:1', 'max:365'],
            'contact_email' => ['required', 'email', 'max:190'],
            'faq' => ['required', 'array', 'min:1', 'max:40'],
            'faq.*.q' => ['required', 'string', 'max:200'],
            'faq.*.a' => ['required', 'string', 'max:2000'],
        ], [], [
            'cities' => 'villes', 'cities.*' => 'ville', 'brands_phone' => 'marques de téléphone', 'brands_phone.*' => 'marque',
            'brands_computer' => "marques d'ordinateur", 'brands_computer.*' => 'marque',
            'restitution_stale_days' => 'délai', 'trash_days' => 'durée de la corbeille', 'contact_email' => 'email de contact',
            'faq.*.q' => 'question', 'faq.*.a' => 'réponse',
        ]);

        $values = [
            'cities' => $data['cities'],
            'brands.phone' => $data['brands_phone'],
            'brands.computer' => $data['brands_computer'],
            'restitution_stale_days' => (int) $data['restitution_stale_days'],
            'trash_days' => (int) $data['trash_days'],
            'contact.email' => $data['contact_email'],
            'faq' => array_values(array_map(fn (array $item) => ['q' => $item['q'], 'a' => $item['a']], $data['faq'])),
        ];
        $current = ['faq' => Faq::items()];
        $changed = array_keys(array_filter($values, fn ($value, string $key) => $value != ($current[$key] ?? config('geska.'.$key)), ARRAY_FILTER_USE_BOTH));
        if (! $changed) {
            return back()->with('status', 'Aucune modification.');
        }

        Settings::save(array_intersect_key($values, array_flip($changed)));
        AdminAction::record('settings.updated', implode(', ', array_map(fn (string $key) => self::LABELS[$key], $changed)));

        return back()->with('status', 'Réglages enregistrés.');
    }

    /**
     * @return list<string> lignes non vides, sans espaces autour
     */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn (string $line) => $line !== ''));
    }
}
