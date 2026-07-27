<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$product->exists ? 'Editar producto' : 'Nuevo producto'" />
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

            {{-- Flash messages --}}
            @if (session('status'))
                <div class="mb-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    {!! session('warning') !!}
                </div>
            @endif

            {{-- Inline duplicates warning (edit view) --}}
            @if (!empty($duplicates) && count($duplicates) > 0)
                <div class="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <strong>⚠️ Productos similares ya registrados:</strong>
                    <ul class="ml-4 mt-1 list-disc">
                        @foreach ($duplicates as $dup)
                            <li>
                                <a href="{{ route('products.edit', $dup['id']) }}" class="text-amber-900 underline hover:text-amber-700">
                                    {{ $dup['name'] }}
                                </a>
                                @if ($dup['internal_code'])
                                    <span class="text-amber-600">({{ $dup['internal_code'] }})</span>
                                @endif
                                <span class="text-amber-500">— {{ round($dup['score']) }}% coincidencia</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-1 text-amber-600">Verifica si realmente es un producto nuevo o si ya existe.</p>
                </div>
            @endif

            <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
                  class="space-y-6 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                @csrf
                @if ($product->exists)
                    @method('PUT')
                @endif

                <div class="grid gap-6 md:grid-cols-2">
                    {{-- Name --}}
                    <div class="md:col-span-2">
                        <label for="name" class="block text-sm font-medium text-gray-700">Nombre</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                               required>
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Internal code --}}
                    <div>
                        <label for="internal_code" class="block text-sm font-medium text-gray-700">
                            Código interno
                            <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">auto</span>
                        </label>
                        <input id="internal_code" name="internal_code" type="text"
                               value="{{ old('internal_code', $product->internal_code) }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                               placeholder="Se genera automáticamente">
                        @error('internal_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-400">Déjalo vacío para generar uno automático, o ingresa uno manual.</p>
                    </div>

                    {{-- Status --}}
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">Estado</label>
                        <select id="status" name="status"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach (['active' => 'Activo', 'inactive' => 'Inactivo', 'discontinued' => 'Descontinuado'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Category --}}
                    <div>
                        <label for="category_id" class="block text-sm font-medium text-gray-700">Categoría</label>
                        <select id="category_id" name="category_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Sin categoría</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Brand --}}
                    <div>
                        <label for="brand_id" class="block text-sm font-medium text-gray-700">Marca</label>
                        <select id="brand_id" name="brand_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Sin marca</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product->brand_id) === (string) $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Notes --}}
                    <div class="md:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700">Notas</label>
                        <textarea id="notes" name="notes" rows="3"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('notes', $product->notes) }}</textarea>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-100 pt-4">
                    <div>
                        @if ($product->exists)
                            <a href="{{ route('products.variants.index', $product) }}"
                               class="text-sm text-emerald-700 hover:text-emerald-900">
                                Administrar variantes
                            </a>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('products.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                            Cancelar
                        </a>
                        <button class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-emerald-700 transition-colors">
                            {{ $product->exists ? 'Actualizar' : 'Guardar' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
