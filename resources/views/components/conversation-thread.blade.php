{{--
    Messages d'une conversation, en bulles (docs/regles-et-parcours.md, section 9) :
    les miens à droite, ceux de l'autre participant à gauche.

    <x-conversation-thread :root="$root" side="declarant" counterpart="Paul Kaboré" reportable />
    - root        : premier message du fil (ses réponses chargées)
    - side        : qui regarde — "declarant" (déclarant de l'objet) ou "initiator" (la personne qui l'a contacté)
    - counterpart : nom affiché pour l'autre participant
    - reportable  : bouton « Signaler » sous les messages reçus ; le parent Alpine porte `reportId`
--}}
@props(['root', 'side', 'counterpart', 'reportable' => false])

<div {{ $attributes->class(['space-y-4']) }} data-thread="{{ $root->id }}">
    @foreach ($root->thread() as $message)
        @php $mine = $message->isFromDeclarant($root) === ($side === 'declarant'); @endphp
        <div @class(['flex', 'justify-end' => $mine, 'justify-start' => ! $mine]) data-bubble="{{ $mine ? 'mine' : 'theirs' }}">
            <div class="max-w-[85%] min-w-0">
                <p @class(['text-xs mb-1', 'text-right text-gray-400' => $mine, 'text-gray-500' => ! $mine])>
                    <span class="font-medium">{{ $mine ? 'Vous' : ucfirst($counterpart) }}</span> · {{ $message->created_at->isoFormat('D MMM [à] HH[h]mm') }}
                </p>
                <p @class(['px-4 py-3 rounded-2xl text-sm whitespace-pre-line leading-relaxed break-words',
                           'bg-gradient-to-br from-brand-500 to-brand-600 text-white rounded-br-md' => $mine,
                           'bg-gray-100 text-gray-800 rounded-bl-md' => ! $mine])>{{ $message->message }}</p>
                @if ($reportable && ! $mine)
                    @if ($message->reported_at)
                        <p class="text-xs text-red-600 mt-1 inline-flex items-center gap-1" data-reported><x-lucide name="flag" class="w-3 h-3" /> Signalé à l'équipe</p>
                    @else
                        <button type="button" @click="reportId = reportId === {{ $message->id }} ? null : {{ $message->id }}" data-report="{{ $message->id }}"
                                class="text-xs text-gray-400 hover:text-red-600 mt-1 inline-flex items-center gap-1">
                            <x-lucide name="flag" class="w-3 h-3" /> Signaler
                        </button>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
</div>
