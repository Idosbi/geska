{{--
    Messages « Contacter » signalés par leur destinataire (docs/regles-et-parcours.md,
    sections 9 et 14). L'équipe ne lit que ceux-là. Classer le signalement, supprimer
    le message, ou ouvrir la fiche de l'expéditeur pour suspendre son compte.
--}}
<x-space-layout title="Messages signalés" active="reports">
    <p class="text-gray-500 mb-6">
        Messages qu'un utilisateur a signalés comme abusifs (arnaque, harcèlement, demande d'argent...).
        Vous ne voyez que les messages signalés, jamais les autres échanges.
    </p>

    <nav class="flex flex-wrap gap-2 mb-6" aria-label="Onglets">
        @foreach (['' => 'À traiter', 'tous' => 'Tous les signalements'] as $key => $label)
            @php $isActive = $all === ($key === 'tous'); @endphp
            <a href="{{ route('admin.reports', $key ? ['onglet' => $key] : []) }}" @if ($isActive) aria-current="page" @endif
               @class(['px-4 py-2 rounded-xl text-sm font-medium inline-flex items-center gap-2',
                       'bg-brand-500 text-white' => $isActive,
                       'bg-white text-gray-600 hover:bg-gray-100 shadow-sm' => ! $isActive])>
                {{ $label }}
                @if (! $key && $pendingCount)
                    <span @class(['min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold inline-flex items-center justify-center',
                                  'bg-white/25 text-white' => $isActive, 'bg-brand-100 text-brand-700' => ! $isActive])>{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="space-y-4">
        @forelse ($messages as $message)
            @php
                // Destinataire : le déclarant, ou — pour une réponse du déclarant — la personne qui avait ouvert la conversation
                $root = $message->parent ?? $message;
                $fromDeclarant = $message->declaration && $message->isFromDeclarant($message); // même déclaration que le premier message du fil
                $recipientName = $fromDeclarant ? $root->sender_name : $message->declaration?->user?->name;
                $pending = ! $message->report_handled_at;
            @endphp
            <article @class(['bg-white rounded-2xl shadow-lg p-6', 'ring-2 ring-red-200' => $pending]) data-report="{{ $message->id }}">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-800">
                            Message de {{ $message->sender_name }}
                            @unless ($pending)
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">Traité</span>
                            @endunless
                        </p>
                        <p class="text-sm text-gray-500 break-all">
                            {{ $message->sender_email }}
                            @if ($message->sender?->isCitizen())
                                · <a href="{{ route('admin.users.show', $message->sender) }}" class="text-brand-600 hover:underline">voir sa fiche</a>
                            @elseif (! $message->sender)
                                <span class="text-xs text-gray-400">(visiteur sans compte)</span>
                            @endif
                        </p>
                        <p class="text-sm text-gray-500 mt-1">
                            Envoyé à {{ $recipientName ?? 'un compte supprimé' }}
                            au sujet de « {{ $message->declaration?->title ?? 'déclaration supprimée' }} »
                            le {{ $message->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm') }}
                        </p>
                    </div>
                    <p class="text-xs text-gray-400 flex-shrink-0">Signalé le {{ $message->reported_at->isoFormat('D MMM YYYY') }}</p>
                </div>

                <p class="text-gray-700 whitespace-pre-line bg-gray-50 border border-gray-100 rounded-xl p-4">{{ $message->message }}</p>
                <p class="text-sm text-red-700 mt-3"><span class="font-semibold">Motif du signalement :</span> {{ $message->report_reason }}</p>

                <div class="flex flex-wrap gap-2 mt-4">
                    @if ($pending)
                        <form method="POST" action="{{ route('admin.reports.handle', $message) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50 inline-flex items-center gap-1.5">
                                <x-lucide name="check" class="w-4 h-4" /> Classer le signalement
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.reports.destroy', $message) }}"
                          @submit.prevent="$store.confirm.submit($el, { title: 'Supprimer ce message ?', message: 'Il disparaîtra de la boîte de réception de son destinataire. Son contenu est conservé dans le journal.', confirmLabel: 'Supprimer', danger: true })">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 inline-flex items-center gap-1.5">
                            <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer le message
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="flag" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ $all ? 'Aucun message signalé' : 'Aucun signalement à traiter' }}</p>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$messages" />
</x-space-layout>
