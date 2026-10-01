{{-- Admin : utilisateurs (citoyens), recherche et état du compte (docs/regles-et-parcours.md, section 14) --}}
@use('App\Http\Controllers\Admin\UserController')

@php $select = 'block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm'; @endphp

<x-space-layout title="Utilisateurs" active="users">
    <form method="GET" action="{{ route('admin.users') }}" class="bg-white rounded-2xl shadow-lg p-4 grid grid-cols-1 md:grid-cols-4 gap-3 mb-6">
        <div class="relative md:col-span-2">
            <label for="q" class="sr-only">Rechercher</label>
            <x-lucide name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Nom, email ou téléphone..." class="{{ $select }} pl-9">
        </div>
        <select name="etat" class="{{ $select }}" onchange="this.form.submit()" aria-label="État du compte">
            <option value="">Tous les comptes</option>
            @foreach (UserController::STATES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['etat'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="city" class="{{ $select }}" onchange="this.form.submit()" aria-label="Ville">
            <option value="">Toutes les villes</option>
            @foreach (config('geska.cities') as $city)
                <option value="{{ $city }}" @selected(($filters['city'] ?? null) === $city)>{{ $city }}</option>
            @endforeach
        </select>
    </form>

    <div class="flex items-center justify-between mb-3 text-sm text-gray-500">
        <p data-total="{{ $users->total() }}">{{ number_format($users->total(), 0, ',', ' ') }} {{ $users->total() > 1 ? 'citoyens' : 'citoyen' }}</p>
        @unless ($users->isEmpty())
            {{-- Export des citoyens affichés par les filtres (inscrit au journal) --}}
            <a href="{{ route('admin.users.export', array_filter($filters)) }}" data-export class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 inline-flex items-center gap-1.5">
                <x-lucide name="download" class="w-4 h-4" /> Exporter (CSV)
            </a>
        @endunless
    </div>

    @if ($users->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <x-lucide name="users" class="w-16 h-16 mx-auto mb-4 opacity-50" />
            <p>Aucun citoyen ne correspond.</p>
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <table class="w-full text-sm" data-table>
                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Citoyen</th>
                        <th class="px-4 py-3 hidden md:table-cell">Téléphone</th>
                        <th class="px-4 py-3 hidden lg:table-cell">Ville</th>
                        <th class="px-4 py-3 hidden sm:table-cell">Déclarations</th>
                        <th class="px-4 py-3 hidden lg:table-cell">Inscrit le</th>
                        <th class="px-4 py-3">État</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($users as $user)
                        @php $link = route('admin.users.show', $user); @endphp
                        <tr data-user="{{ $user->id }}" @click="window.location = @js($link)" class="cursor-pointer hover:bg-brand-50/40">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-avatar :user="$user" class="w-9 h-9 text-xs" />
                                    <div class="min-w-0">
                                        <a href="{{ $link }}" class="font-medium text-gray-800 hover:text-brand-600 block truncate">{{ $user->name }}</a>
                                        <span class="text-xs text-gray-400 block truncate">{{ $user->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600 hidden md:table-cell whitespace-nowrap">{{ $user->phone }}</td>
                            <td class="px-4 py-3 text-gray-600 hidden lg:table-cell">{{ $user->city }}</td>
                            <td class="px-4 py-3 text-gray-600 hidden sm:table-cell">{{ $user->declarations_count }}</td>
                            <td class="px-4 py-3 text-gray-600 hidden lg:table-cell whitespace-nowrap">{{ $user->created_at->isoFormat('D MMM YYYY') }}</td>
                            <td class="px-4 py-3">
                                @if ($user->isSuspended())
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700">Suspendu</span>
                                @elseif ($user->deletion_requested_at)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Suppression demandée</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">Actif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-pagination :paginator="$users" />
</x-space-layout>
