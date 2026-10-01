{{--
    Conseils de sécurité quand un objet perdu ou volé vient d'être vérifié : quelqu'un
    l'a peut-être en main (docs/regles-et-parcours.md, section 8). Affichés dans
    l'alerte urgente et sur la page de l'objet. Mêmes conseils dans l'email
    (App\Notifications\ObjectConsulted::ADVICE).
--}}
@use('App\Notifications\ObjectConsulted')

<div {{ $attributes->class(['rounded-xl bg-amber-50 border border-amber-200 p-4']) }} data-safety-advice>
    <p class="font-semibold text-amber-900 flex items-center gap-2">
        <x-lucide name="shield-alert" class="w-4 h-4 flex-shrink-0" /> Que faire maintenant ?
    </p>
    <ul class="mt-2 space-y-1.5 text-sm text-amber-900">
        @foreach (ObjectConsulted::ADVICE as $advice)
            <li class="flex items-start gap-2">
                <x-lucide name="check" class="w-4 h-4 mt-0.5 flex-shrink-0 text-amber-600" />
                <span>{{ $advice }}</span>
            </li>
        @endforeach
    </ul>
</div>
