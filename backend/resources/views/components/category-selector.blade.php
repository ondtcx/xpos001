@props([
    'name' => 'category_id',
    'categories' => [],
    'selected' => '',
])

@php
    $icons = [
        'BEBIDAS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0 1 12 15a9.065 9.065 0 0 0-6.23.693L5 14.5m14.8.8 1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0 1 12 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" /></svg>',
        'ABARROTES' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" /></svg>',
        'VARIOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>',
        'CONFITERÍA' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" /></svg>',
        'LIMPIEZA' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" /></svg>',
        'CONDIMENTOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 0 0-2.455 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" /></svg>',
        'LÁCTEOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>',
        'SNACKS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 0 1-6.364 0M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75 9.168 9 9.375 9s.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75Zm-.375 0h.008v.015h-.008V9.75Z" /></svg>',
        'CARNES' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-4.5-7.5M15 18.75l-4.5-7.5M9 18.75l-4.5-7.5" /></svg>',
        'BEBIDAS ALCOHOLICAS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125 2.25 2.25m0 0 2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" /></svg>',
        'CUIDADO PERSONAL' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>',
        'HELADOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75v3m0 0v3m0-3h3m-3 0H9m4.5-4.5h-3A2.25 2.25 0 0 0 8.25 7.5v3.75A2.25 2.25 0 0 0 10.5 13.5h3a2.25 2.25 0 0 0 2.25-2.25V7.5a2.25 2.25 0 0 0-2.25-2.25Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 18.75 12 21l4.5-2.25v-3.75L12 17.25l-4.5-2.25v3.75Z" /></svg>',
        'GALLETAS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>',
        'CIGARRILLOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1 6 0v2.25ZM3 12a2.25 2.25 0 0 1 2.25-2.25H9a3 3 0 1 0-6 0v2.25ZM9 12a2.25 2.25 0 0 1 2.25-2.25h1.5a2.25 2.25 0 0 1 2.25 2.25v2.25H9V12Z" /></svg>',
        'FRUTAS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
        'PANADERÍA' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 11.25H9m0 0L6 9m3 2.25 3 3M12 3v3m0 0-3-3m3 3 3-3M3 12h3m0 0-3-3m3 3-3 3m15-3h3m0 0-3-3m3 3-3 3M9 18l3 3 3-3" /></svg>',
        'HUEVOS' => '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>',
    ];

    $defaultIcon = '<svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></svg>';

    $sorted = collect($categories)->sortByDesc(function ($c) {
        return (int) ($c->products_count ?? 0);
    })->values();

    $main = $sorted->take(10);
    $others = $sorted->skip(10);

    function iconFor($name, $icons, $defaultIcon): string {
        foreach ($icons as $key => $svg) {
            if (str_contains($name, $key)) {
                return $svg;
            }
        }
        return $defaultIcon;
    }
@endphp

<div
    x-data="{
        selected: '{{ $selected }}',
        showOthers: false,
        isOthersSelected(id) {
            let otherIds = [{{ $others->pluck('id')->map(fn($id) => "'$id'")->join(',') }}];
            return otherIds.includes(id);
        },
        selectFromOthers(id) {
            this.selected = id;
            this.showOthers = false;
        }
    }"
    class="space-y-4">
    <input type="hidden" name="{{ $name }}" x-model="selected">

    {{-- Main categories --}}
    <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Principales</p>
        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
            @foreach ($main as $category)
                <button type="button"
                        @click="showOthers = false; selected = '{{ $category->id }}'"
                        :class="selected === '{{ $category->id }}'
                            ? 'ring-2 ring-emerald-500 bg-emerald-50 border-emerald-200'
                            : 'ring-1 ring-gray-200 hover:ring-gray-300 hover:bg-gray-50 border-transparent'"
                        class="relative flex flex-col items-center gap-1.5 rounded-lg border p-3 text-center transition-all duration-150">
                    <span class="text-emerald-700">{!! iconFor($category->name, $icons, $defaultIcon) !!}</span>
                    <span class="text-xs font-medium leading-tight text-gray-800">{{ $category->name }}</span>
                    <div x-show="selected === '{{ $category->id }}'"
                         class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-xs text-white">
                        ✓
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Others — single card with dropdown --}}
    @if ($others->isNotEmpty())
        <div @click.outside="showOthers = false">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Otras categorías</p>

            @php
                $selectedOther = $others->firstWhere('id', $selected);
            @endphp

            <button type="button"
                    @click="showOthers = !showOthers"
                    :class="isOthersSelected(selected) ? 'ring-2 ring-emerald-500 bg-emerald-50 border-emerald-200' : 'ring-1 ring-gray-200 hover:ring-gray-300 hover:bg-gray-50 border-transparent'"
                    class="relative flex w-full items-center gap-3 rounded-lg border p-3 text-left transition-all duration-150">
                <span class="text-gray-400">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                </span>
                <div class="flex-1">
                    <span class="text-sm font-medium text-gray-700"
                          x-text="isOthersSelected(selected) ? '{{ $selectedOther?->name ?? '' }}' : 'Otras categorías'">
                        Otras categorías
                    </span>
                    <span class="ml-2 text-xs text-gray-400">({{ $others->count() }})</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-150"
                     :class="showOthers ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
                {{-- Check badge cuando está seleccionado --}}
                <div x-show="isOthersSelected(selected)"
                     class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-xs text-white">
                    ✓
                </div>
            </button>

            {{-- Dropdown --}}
            <div x-show="showOthers" x-cloak
                 class="mt-1 max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                @foreach ($others as $category)
                    <button type="button"
                            @click="selectFromOthers('{{ $category->id }}')"
                            :class="selected === '{{ $category->id }}' ? 'bg-emerald-50 text-emerald-800 font-medium' : 'text-gray-700 hover:bg-gray-50'"
                            class="w-full px-4 py-2.5 text-left text-sm transition-colors">
                        {{ $category->name }}
                    </button>
                    @if (! $loop->last)
                        <hr class="mx-3 border-gray-100">
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Clear --}}
    <div x-show="selected && selected !== ''" x-cloak class="flex items-center gap-2 text-xs">
        <span class="text-emerald-700">Categoría seleccionada</span>
        <button type="button" @click="selected = ''; showOthers = false" class="text-gray-400 hover:text-gray-600 underline">
            Limpiar
        </button>
    </div>
</div>
