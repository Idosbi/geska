{{-- Journal des actions de l'équipe : qui a fait quoi, sur qui, quand (lecture seule) --}}
@use('App\Models\AdminAction')

@php $select = 'block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm'; @endphp

<x-space-layout title="Journal des actions" active="log">
    <form method="GET" action="{{ route('admin.log') }}" class="bg-white rounded-2xl shadow-lg p-4 grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
        <div class="relative md:col-span-2">
            <label for="q" class="sr-only">Rechercher</label>
            <x-lucide name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Personne, objet, motif, administrateur..." class="{{ $select }} pl-9">
        </div>
        <select name="action" class="{{ $select }}" onchange="this.form.submit()" aria-label="Action">
            <option value="">Toutes les actions</option>
            @foreach (AdminAction::LABELS as $value => $label)
                <option value="{{ $value }}" @selected(($filters['action'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>

    <p class="text-sm text-gray-500 mb-3" data-total="{{ $actions->total() }}">{{ number_format($actions->total(), 0, ',', ' ') }} {{ $actions->total() > 1 ? 'actions' : 'action' }}</p>

    @if ($actions->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <x-lucide name="scroll-text" class="w-16 h-16 mx-auto mb-4 opacity-50" />
            <p>Aucune action enregistrée.</p>
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <table class="w-full text-sm" data-table>
                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Sur</th>
                        <th class="px-4 py-3 hidden lg:table-cell">Administrateur</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($actions as $action)
                        <tr data-action="{{ $action->action }}" class="align-top">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $action->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $action->label() }}</td>
                            <td class="px-4 py-3 text-gray-700">
                                <span class="break-words">{{ $action->subject }}</span>
                                @if ($action->details)
                                    <span class="block text-xs text-gray-500 mt-0.5 break-words">{{ $action->details }}</span>
                                @endif
                                <span class="block text-xs text-gray-400 mt-0.5 lg:hidden break-all">{{ $action->admin_email }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 hidden lg:table-cell break-all">{{ $action->admin_email }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-pagination :paginator="$actions" />
</x-space-layout>
