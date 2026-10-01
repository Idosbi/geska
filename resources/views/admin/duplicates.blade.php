{{--
    Numéros enregistrés dans "C'est à moi" par plusieurs comptes (App\Support\DuplicateIdentifiers) :
    un objet n'a qu'un propriétaire, donc l'un des comptes se trompe ou fraude.
--}}
<x-space-layout title="Numéros en double" active="duplicates">
    <p class="text-gray-500 mb-6">
        Le même numéro est enregistré dans « C'est à moi » par plusieurs comptes. Un nouvel enregistrement en double est désormais refusé ;
        ceux-ci existaient déjà. Vérifiez qui est le vrai propriétaire (preuve de possession), puis supprimez la fiche de trop ou suspendez le compte.
        À la vérification d'un numéro, c'est le premier enregistrement qui fait foi.
    </p>

    <div class="space-y-6">
        @forelse ($groups as $records)
            @php $first = $records->first(); @endphp
            <section class="bg-white rounded-2xl shadow-lg overflow-hidden" data-duplicate="{{ $first->identifier }}">
                <header class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <x-lucide name="copy" class="w-5 h-5 text-red-500" />
                    <h2 class="font-semibold text-gray-800">{{ $first->identifierLabel() }} <span class="font-mono">{{ $first->identifier }}</span></h2>
                    <span class="text-sm text-gray-500">{{ $records->unique('user_id')->count() }} comptes</span>
                </header>
                <ul class="divide-y divide-gray-100">
                    @foreach ($records as $record)
                        <li class="px-5 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-gray-800">
                                    @if ($record->user->isCitizen())
                                        <a href="{{ route('admin.users.show', $record->user) }}" class="font-medium hover:text-brand-600">{{ $record->user->name }}</a>
                                    @else
                                        <span class="font-medium">{{ $record->user->name }}</span>
                                    @endif
                                    <span class="text-sm text-gray-500">· {{ $record->user->email }}</span>
                                    @if ($loop->first)
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Premier enregistrement</span>
                                    @endif
                                    @if ($record->user->isSuspended())
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">Suspendu</span>
                                    @endif
                                </p>
                                <p class="text-sm text-gray-500">
                                    « {{ $record->title }} » · enregistré le {{ $record->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm') }} · {{ $record->statusLabel() }}
                                </p>
                            </div>
                            <a href="{{ route('admin.declarations.show', $record) }}" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50 inline-flex items-center gap-1.5 flex-shrink-0">
                                Voir la fiche <x-lucide name="arrow-right" class="w-4 h-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="badge-check" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>Aucun numéro en double</p>
            </div>
        @endforelse
    </div>
</x-space-layout>
