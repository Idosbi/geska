{{-- Icône Lucide rendue côté serveur : <x-lucide name="search" class="w-5 h-5" />
     (pas <x-icon> : ce nom est déjà pris par le paquet blade-icons) --}}
@props(['name'])
{{ svg('lucide-'.$name, $attributes->get('class', 'w-5 h-5'), $attributes->except('class')->getAttributes()) }}
