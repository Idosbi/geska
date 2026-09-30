{{--
    Admin : fiche d'un citoyen (docs/regles-et-parcours.md, section 14) — profil,
    chiffres, déclarations, avis ; suspendre (motif, prévenu par email) ou réactiver.
--}}
@php $suspendErrors = $errors->getBag('suspend'); @endphp

<x-space-layout :title="$user->name" active="users">
    <div x-data="{ suspendOpen: @js($suspendErrors->any()) }">
        <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Utilisateurs
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mb-8">
            {{-- Profil --}}
            <section class="lg:col-span-2 bg-white rounded-2xl shadow-lg p-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                    <x-avatar :user="$user" class="w-20 h-20 text-2xl" />
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-bold text-gray-800">{{ $user->name }}</h2>
                            @if ($user->isSuspended())
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700" data-suspended>Suspendu</span>
                            @elseif ($user->deletion_requested_at)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Suppression demandée</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-500 mt-1">Membre depuis {{ $user->created_at->isoFormat('D MMMM YYYY') }} · {{ $user->city }}</p>
                    </div>
                </div>

                <dl class="mt-6 grid sm:grid-cols-2 gap-x-6 text-sm divide-y sm:divide-y-0 divide-gray-100">
                    <div class="flex justify-between gap-4 py-2 border-b border-gray-100"><dt class="text-gray-500">Email</dt><dd class="text-gray-800 truncate"><a href="mailto:{{ $user->email }}" class="hover:text-brand-600">{{ $user->email }}</a></dd></div>
                    <div class="flex justify-between gap-4 py-2 border-b border-gray-100"><dt class="text-gray-500">Téléphone</dt><dd class="text-gray-800">{{ $user->phone }}{{ $user->phone_is_whatsapp ? ' (WhatsApp)' : '' }}</dd></div>
                    <div class="flex justify-between gap-4 py-2 border-b border-gray-100"><dt class="text-gray-500">Notifications</dt><dd class="text-gray-800">{{ $user->notify_channel->value === 'whatsapp' ? 'WhatsApp' : 'Email' }}</dd></div>
                    <div class="flex justify-between gap-4 py-2 border-b border-gray-100"><dt class="text-gray-500">Restitutions terminées</dt><dd class="text-gray-800">{{ $restitutions }}</dd></div>
                </dl>

                @if ($user->isSuspended())
                    <div class="mt-5 rounded-xl bg-red-50 border border-red-100 p-4 text-sm text-red-800">
                        <p class="font-semibold">Suspendu le {{ $user->suspended_at->isoFormat('D MMMM YYYY') }}</p>
                        <p class="mt-1">Motif : {{ $user->suspension_reason }}</p>
                    </div>
                @endif

                {{-- Suspendre / réactiver --}}
                <div class="mt-6 pt-5 border-t border-gray-100 flex flex-wrap gap-3" data-actions>
                    @if ($user->isSuspended())
                        <form method="POST" action="{{ route('admin.users.reactivate', $user) }}"
                              @submit.prevent="$store.confirm.submit($el, { title: 'Réactiver ce compte ?', message: 'Il pourra de nouveau se connecter, et ses déclarations redeviendront visibles.', confirmLabel: 'Réactiver' })">
                            @csrf
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                                <x-lucide name="user-check" class="w-4 h-4" /> Réactiver le compte
                            </button>
                        </form>
                    @else
                        <button type="button" @click="suspendOpen = true" class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 text-sm font-semibold inline-flex items-center gap-1.5 hover:bg-red-50">
                            <x-lucide name="user-x" class="w-4 h-4" /> Suspendre le compte
                        </button>
                    @endif
                </div>
            </section>

            {{-- Chiffres --}}
            <section class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-4">Déclarations</h3>
                <dl class="space-y-3 text-sm">
                    @foreach ($byType as $label => $count)
                        <div class="flex justify-between"><dt class="text-gray-600">{{ $label }}</dt><dd class="font-semibold text-gray-900 tabular-nums">{{ $count }}</dd></div>
                    @endforeach
                </dl>
                <a href="{{ route('admin.declarations', ['declarant' => $user->email]) }}" class="mt-5 inline-flex items-center gap-1 text-sm text-brand-600 hover:underline">
                    Voir dans Déclarations <x-lucide name="arrow-right" class="w-4 h-4" />
                </a>
            </section>
        </div>

        <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Ses déclarations</h3>
        @if ($declarations->isEmpty())
            <p class="text-sm text-gray-400 mb-8">Aucune déclaration.</p>
        @else
            <x-declarations-table :declarations="$declarations" admin />
            <x-pagination :paginator="$declarations" />
        @endif

        @if ($testimonials->isNotEmpty())
            <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mt-8 mb-3">Ses avis</h3>
            <div class="space-y-3">
                @foreach ($testimonials as $testimonial)
                    <div class="bg-white rounded-2xl shadow p-4 text-sm">
                        <p class="text-gray-700">« {{ $testimonial->message }} »</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $testimonial->rating }}/5 · {{ $testimonial->created_at->isoFormat('D MMM YYYY') }} · {{ $testimonial->status->value === 'hidden' ? 'masqué' : 'publié' }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Fenêtre « Suspendre » : motif envoyé par email --}}
        @unless ($user->isSuspended())
            <div x-show="suspendOpen" x-transition.opacity style="display: none" @keydown.escape.window="suspendOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="suspendOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="bg-white rounded-2xl shadow-2xl max-w-md w-full"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Suspendre ce compte ?',
                          message: 'Il ne pourra plus se connecter, et ses déclarations disparaîtront de Parcourir et des rapprochements jusqu\'à la réactivation.',
                          confirmLabel: 'Suspendre',
                          danger: true,
                      })">
                    @csrf
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-800">Suspendre le compte</h2>
                        <p class="text-sm text-gray-500 mt-0.5">de {{ $user->name }}</p>
                    </div>
                    <div class="p-6">
                        <x-input-label for="reason" value="Motif (envoyé par email) *" />
                        <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="500" required
                                  class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                                  placeholder="Ex : déclarations frauduleuses répétées...">{{ old('reason') }}</textarea>
                        <x-input-error :messages="$suspendErrors->get('reason')" class="mt-2" />
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="suspendOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700">Suspendre</button>
                    </div>
                </form>
            </div>
        @endunless
    </div>
</x-space-layout>
