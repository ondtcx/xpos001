<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Creación rápida de producto" />
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

            <form method="POST" action="{{ route('products.quick-store') }}"
                  class="space-y-6 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
                @csrf

                {{-- Section 1: Información del producto --}}
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">1. Información del producto</h3>
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="name" class="block text-sm font-medium text-gray-700">Nombre *</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   required>
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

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
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Estado</label>
                            <select id="status" name="status"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach (['active' => 'Activo', 'inactive' => 'Inactivo', 'discontinued' => 'Descontinuado'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $product->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700">Categoría</label>
                            <select id="category_id" name="category_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Sin categoría</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="brand_id" class="block text-sm font-medium text-gray-700">Marca</label>
                            <select id="brand_id" name="brand_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Sin marca</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}" @selected(old('brand_id') == $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label for="product_notes" class="block text-sm font-medium text-gray-700">Notas del producto</label>
                            <textarea id="product_notes" name="product_notes" rows="2"
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('product_notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-200">

                {{-- Section 2: Variante (única) --}}
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">2. Variante</h3>
                    <p class="mt-1 text-xs text-gray-500">Se crea una variante única. Si después necesitas más (distintos tamaños), puedes agregarlas desde la edición del producto.</p>
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="variant_name" class="block text-sm font-medium text-gray-700">
                                Nombre de variante
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">opcional</span>
                            </label>
                            <input id="variant_name" name="variant_name" type="text" value="{{ old('variant_name') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Se usa el nombre del producto">
                            @error('variant_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="base_unit_id" class="block text-sm font-medium text-gray-700">Unidad base *</label>
                            <select id="base_unit_id" name="base_unit_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" required>
                                <option value="">Selecciona una unidad</option>
                                @foreach ($baseUnits as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('base_unit_id') == $unit->id)>{{ $unit->name }} ({{ $unit->symbol }})</option>
                                @endforeach
                            </select>
                            @error('base_unit_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="sku" class="block text-sm font-medium text-gray-700">SKU</label>
                            <input id="sku" name="sku" type="text" value="{{ old('sku') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label for="barcode" class="block text-sm font-medium text-gray-700">Código de barras</label>
                            <input id="barcode" name="barcode" type="text" value="{{ old('barcode') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div class="md:col-span-2">
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="tracks_expiration" value="1" @checked(old('tracks_expiration'))>
                                Controla vencimiento
                            </label>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-200">

                {{-- Section 3: Presentación --}}
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">3. Presentación de venta</h3>
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="presentation_name" class="block text-sm font-medium text-gray-700">
                                Nombre
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">opcional</span>
                            </label>
                            <input id="presentation_name" name="presentation_name" type="text" value="{{ old('presentation_name', 'Unidad') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Unidad">
                            <p class="mt-1 text-xs text-gray-400">Ej: "Unidad", "Pack x6", "Docena"</p>
                        </div>

                        <div>
                            <label for="conversion_factor" class="block text-sm font-medium text-gray-700">
                                Factor de conversión
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">opcional</span>
                            </label>
                            <input id="conversion_factor" name="conversion_factor" type="number" step="any" min="0.01"
                                   value="{{ old('conversion_factor', 1) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="mt-1 text-xs text-gray-400">1 = unidad, 6 = pack x6, 12 = docena</p>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-200">

                {{-- Section 4: Precio --}}
                <div>
                    <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">4. Precio de venta</h3>
                    <div class="mt-3 grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700">Precio de venta *</label>
                            <div class="relative mt-1">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500">$</span>
                                <input id="price" name="price" type="number" step="0.01" min="0.01"
                                       value="{{ old('price') }}"
                                       class="block w-full rounded-md border-gray-300 pl-7 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                       required>
                            </div>
                            @error('price') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="min_price" class="block text-sm font-medium text-gray-700">
                                Precio mínimo
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">opcional</span>
                            </label>
                            <div class="relative mt-1">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500">$</span>
                                <input id="min_price" name="min_price" type="number" step="0.01" min="0"
                                       value="{{ old('min_price') }}"
                                       class="block w-full rounded-md border-gray-300 pl-7 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div>
                            <label for="suggested_margin_percent" class="block text-sm font-medium text-gray-700">
                                Margen sugerido %
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">opcional</span>
                            </label>
                            <input id="suggested_margin_percent" name="suggested_margin_percent" type="number" step="0.01" min="0"
                                   value="{{ old('suggested_margin_percent') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-between border-t border-gray-100 pt-4">
                    <a href="{{ route('products.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                        Cancelar
                    </a>
                    <button class="rounded-md bg-emerald-600 px-6 py-2 text-sm font-medium text-gray-900 hover:bg-emerald-700 transition-colors">
                        Crear producto completo
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
