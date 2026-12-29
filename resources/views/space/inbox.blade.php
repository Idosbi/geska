{{--
    Boîte de réception : notifications du site et conversations (« Contacter »,
    App\Support\Inbox), présentées comme une messagerie. À gauche, une liste compacte
    (une ligne par élément) ; à droite, l'élément ouvert (?ouvrir=), lu sans quitter la
    boîte. Une notification propose « Voir l'objet » ; une conversation se poursuit ici
    (aucun des deux ne voit l'email de l'autre) et un message reçu peut être signalé.
    Sur téléphone : la liste seule, puis l'élément ouvert en plein écran avec un retour.
--}}
@use('App\Models\ContactMessage')
@use('App\Support\Inbox')

@php
    $viewer = auth()->user();
    $totalUnread = array_sum($unread);
    $selectedKey = $selected ? Inbox::key($selected) : null;
    $listUrl = request()->fullUrlWithQuery(['ouvrir' => null]);
@endphp

<x-space-layout title="Boîte de réception" active="inbox">
    <div class="max-w-6xl">
        <div @class(['flex-wrap items-center justify-between gap-3 mb-6', 'hidden lg:flex' => $selected, 'flex' => ! $selected])>
            {{-- Onglets --}}
            <nav class="flex flex-wrap gap-2" aria-label="Onglets de la boîte de réception">
                @foreach (Inbox::TABS as $key => $label)
                    @php
                        $isActive = $tab === $key;
                        $count = $key === 'tout' ? $totalUnread : $unread[$key];
                    @endphp
                    <a href="{{ space_route('inbox', $key === 'tout' ? [] : ['onglet' => $key]) }}" data-tab="{{ $key }}"
                       @if ($isActive) aria-current="page" @endif
                       @class(['px-4 py-2 rounded-xl text-sm font-medium inline-flex items-center gap-2',
                               'bg-brand-500 text-white' => $isActive,
                               'bg-white text-gray-600 hover:bg-gray-100 shadow-sm' => ! $isActive])>
                        {{ $label }}
                        @if ($count)
                            <span @class(['min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold inline-flex items-center justify-center',
                                          'bg-white/25 text-white' => $isActive, 'bg-brand-100 text-brand-700' => ! $isActive])>{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($totalUnread)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-sm text-brand-600 hover:underline">Tout marquer comme lu</button>
                </form>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ match ($tab) { 'notifications' => 'Aucune notification', 'messages' => 'Aucun message reçu pour le moment', default => 'Votre boîte de réception est vide' } }}</p>
            </div>
        @else
            {{-- grid-cols-1 + min-w-0 : sur téléphone, les lignes tronquées ne débordent pas de l'écran --}}
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
                {{-- ===================== Liste (masquée sur téléphone quand un élément est ouvert) ===================== --}}
                <div @class(['min-w-0 lg:col-span-2', 'hidden lg:block' => $selected]) data-inbox-list>
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden divide-y divide-gray-100">
                        @foreach ($items as $item)
                            @php
                                $isMessage = $item instanceof ContactMessage;
                                $key = Inbox::key($item);
                                $isOpen = $key === $selectedKey;
                                $isUnread = Inbox::isUnread($item, $viewer);
                                $urgent = ! $isMessage && ! empty($item->data['urgent']);
                                // Conversation : l'autre participant et l'objet ; extrait = dernier message
                                $last = $isMessage ? $item->thread()->last() : null;
                                $title = $isMessage ? ucfirst(Inbox::counterpart($item, $viewer)).' — '.$item->declaration->title : ($item->data['title'] ?? '');
                                $excerpt = $isMessage ? ($last->sender_id === $viewer->id ? 'Vous : ' : '').$last->message : ($item->data['message'] ?? '');
                            @endphp
                            <a href="{{ request()->fullUrlWithQuery(['ouvrir' => $key]) }}"
                               @if ($isMessage) data-message="{{ $item->id }}" @else data-notification="{{ $item->id }}" @endif
                               @if ($isUnread) data-unread @endif @if ($urgent) data-urgent @endif @if ($isOpen) aria-current="true" @endif
                               @class(['flex items-start gap-3 px-4 py-3.5 border-l-4 transition-colors',
                                       'border-brand-500 bg-brand-50' => $isOpen,
                                       'border-transparent hover:bg-gray-50' => ! $isOpen && ! ($urgent && $isUnread),
                                       'border-red-400 bg-red-50 hover:bg-red-100' => ! $isOpen && $urgent && $isUnread])>
                                <span @class(['w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0',
                                              'bg-blue-100 text-blue-600' => $isMessage,
                                              'bg-red-100 text-red-600' => $urgent,
                                              'bg-brand-100 text-brand-600' => ! $isMessage && ! $urgent])>
                                    <x-lucide :name="$isMessage ? 'mail' : Inbox::icon($item)" class="w-4 h-4" />
                                </span>
                                <span class="flex-1 min-w-0">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span @class(['truncate text-sm', 'font-semibold text-gray-900' => $isUnread, 'font-medium text-gray-600' => ! $isUnread])>{{ $title }}</span>
                                        <span class="text-xs text-gray-400 flex-shrink-0">{{ Inbox::date($item)->isoFormat('D MMM') }}</span>
                                    </span>
                                    <span class="flex items-center gap-2 mt-0.5">
                                        <span class="truncate text-xs text-gray-500 flex-1">{{ $excerpt }}</span>
                                        @if ($isUnread)
                                            <span @class(['w-2 h-2 rounded-full flex-shrink-0', 'bg-red-500' => $urgent, 'bg-brand-500' => ! $urgent]) aria-label="Non lu"></span>
                                        @endif
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <x-pagination :paginator="$items" class="!mt-4" />
                </div>

                {{-- ===================== Élément ouvert ===================== --}}
                <div @class(['min-w-0 lg:col-span-3 lg:sticky lg:top-0', 'hidden lg:block' => ! $selected])>
                    @if (! $selected)
                        <div class="bg-white rounded-2xl shadow-lg text-center py-20 px-6 text-gray-400">
                            <x-lucide name="mail-open" class="w-14 h-14 mx-auto mb-4 opacity-50" />
                            <p>Sélectionnez un élément pour le lire</p>
                        </div>
                    @else
                        <a href="{{ $listUrl }}" data-back class="lg:hidden inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
                            <x-lucide name="chevron-left" class="w-4 h-4" /> Boîte de réception
                        </a>

                        @if ($selected instanceof ContactMessage)
                            {{-- Conversation : on la lit et on y répond ici, sans échanger d'adresse email --}}
                            @php
                                $isDeclarant = $selected->declaration->user_id === $viewer->id;
                                $counterpart = Inbox::counterpart($selected, $viewer);
                                $replyErrors = $errors->getBag('reply');
                                // Signalement refusé : son formulaire se rouvre sur le bon message
                                $reported = $selected->thread()->first(fn ($m) => $errors->getBag('report'.$m->id)->any());
                                $reportErrors = $reported ? $errors->getBag('report'.$reported->id) : $errors->getBag('report');
                            @endphp
                            <article class="bg-white rounded-2xl shadow-lg" data-open="{{ $selectedKey }}"
                                     x-data="{ reportId: @js($reported?->id), reportAction: @js(space_route('messages.report', '__ID__')) }">
                                <div class="flex items-start gap-4 p-6 border-b border-gray-100">
                                    <span class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                                        <x-lucide name="messages-square" class="w-6 h-6" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-lg font-bold text-gray-800">Conversation avec {{ $counterpart }}</h2>
                                        <p class="text-sm text-gray-500 mt-0.5">
                                            À propos de
                                            @if ($isDeclarant)
                                                <a href="{{ space_route('declarations.show', $selected->declaration) }}" class="font-medium text-brand-600 hover:underline">« {{ $selected->declaration->title }} »</a>
                                            @else
                                                <span class="font-medium text-gray-700">« {{ $selected->declaration->title }} »</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <x-conversation-thread :root="$selected" :side="$isDeclarant ? 'declarant' : 'initiator'" :counterpart="$counterpart" reportable class="p-6" />

                                {{-- Signaler un message reçu à l'équipe GesKa (arnaque, harcèlement...) --}}
                                <form method="POST" :action="reportAction.replace('__ID__', reportId)" x-show="reportId" style="display: none" class="mx-6 mb-6 rounded-xl bg-red-50 border border-red-100 p-4"
                                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, { title: 'Signaler ce message ?', message: 'L\'équipe GesKa lira ce message et son motif. Ne répondez pas à son expéditeur.', confirmLabel: 'Signaler', danger: true })">
                                    @csrf
                                    <label for="report-reason" class="block text-sm font-medium text-red-800">Pourquoi signalez-vous ce message ?</label>
                                    <textarea id="report-reason" name="reason" rows="2" minlength="10" maxlength="500" required
                                              class="block mt-1 w-full border-red-200 rounded-xl shadow-sm focus:border-red-400 focus:ring-red-400 text-sm resize-none"
                                              placeholder="Ex : demande d'argent avant de rendre l'objet, menaces, insultes...">{{ $reported ? old('reason') : '' }}</textarea>
                                    <x-input-error :messages="$reportErrors->get('reason')" class="mt-2" />
                                    <div class="flex items-center gap-3 mt-3">
                                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700">Signaler à l'équipe</button>
                                        <button type="button" @click="reportId = null" class="text-sm text-gray-500 hover:text-gray-700">Annuler</button>
                                    </div>
                                </form>

                                {{-- Répondre : le message part dans la boîte de l'autre participant (par email, relayé, pour un visiteur sans compte) --}}
                                <form method="POST" action="{{ space_route('messages.reply', $selected) }}" class="p-6 border-t border-gray-100 bg-gray-50 rounded-b-2xl" data-reply-form>
                                    @csrf
                                    <label for="reply-message" class="sr-only">Votre réponse</label>
                                    <textarea id="reply-message" name="message" rows="3" minlength="2" maxlength="2000" required
                                              class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm resize-none"
                                              placeholder="Écrivez votre réponse...">{{ $replyErrors->any() ? old('message') : '' }}</textarea>
                                    <x-input-error :messages="$replyErrors->get('message')" class="mt-2" />
                                    <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                                        <p class="text-xs text-gray-500 flex items-center gap-1.5">
                                            <x-lucide name="shield" class="w-3.5 h-3.5 flex-shrink-0" /> Votre email et votre téléphone ne sont pas communiqués.
                                        </p>
                                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                                            <x-lucide name="send" class="w-4 h-4" /> Envoyer
                                        </button>
                                    </div>
                                </form>
                            </article>
                        @else
                            {{-- Notification : on la lit ici, puis on choisit d'aller sur l'objet --}}
                            @php
                                $urgent = ! empty($selected->data['urgent']);
                                $link = $selected->data['link'] ?? null;
                            @endphp
                            <article @class(['bg-white rounded-2xl shadow-lg p-6', 'ring-2 ring-red-200' => $urgent]) data-open="{{ $selectedKey }}">
                                <div class="flex items-start gap-4">
                                    <span @class(['w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0',
                                                  'bg-red-100 text-red-600' => $urgent, 'bg-brand-100 text-brand-600' => ! $urgent])>
                                        <x-lucide :name="Inbox::icon($selected)" class="w-6 h-6" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        @if ($urgent)
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 mb-1">Alerte urgente</span>
                                        @endif
                                        <h2 class="text-lg font-bold text-gray-800">{{ $selected->data['title'] ?? '' }}</h2>
                                        <p class="text-xs text-gray-400 mt-1">{{ $selected->created_at->isoFormat('dddd D MMMM YYYY [à] HH[h]mm') }}</p>
                                    </div>
                                </div>

                                @if (! empty($selected->data['message']))
                                    <p class="text-gray-700 leading-relaxed mt-6 pt-6 border-t border-gray-100">{{ $selected->data['message'] }}</p>
                                @endif

                                {{-- Objet perdu ou volé vérifié : quoi faire, sans se mettre en danger --}}
                                @if ($urgent && class_basename($selected->type) === 'ObjectConsulted')
                                    <x-safety-advice class="mt-5" />
                                @endif

                                @if ($link)
                                    <div class="mt-6 pt-5 border-t border-gray-100">
                                        <a href="{{ $link }}" data-open-link
                                           class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                                            {{ match (true) {
                                                str_contains($link, '/objets/') => "Voir l'objet",
                                                str_contains($link, 'boite-de-reception') => 'Voir le message',
                                                str_contains($link, '/cessions/') => 'Voir la cession',
                                                default => 'Ouvrir',
                                            } }}
                                            <x-lucide name="arrow-right" class="w-4 h-4" />
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @endif
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-space-layout>
