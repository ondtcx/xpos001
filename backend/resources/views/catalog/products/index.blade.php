<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Productos" description="Administra los productos del catálogo.">
            <x-slot name="action">
                <a href="{{ route('products.quick-create') }}"
                   class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-emerald-700 transition-colors">
                    + Rápido
                </a>
                <a href="{{ route('products.create') }}"
                   class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50 transition-colors">
                    Nuevo producto
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">{!! session('warning') !!}</div>
            @endif

            {{-- Search & Filter Form --}}
            <form method="GET" action="{{ route('products.index') }}" class="mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="w-full sm:min-w-0 sm:flex-1">
                    <label for="q" class="block text-xs font-medium text-gray-500 mb-1">Buscar</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}"
                           placeholder="Nombre, código o código de barras..."
                           class="block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <div class="w-full sm:w-auto">
                    <label for="category_id" class="block text-xs font-medium text-gray-500 mb-1">Categoría</label>
                    <select name="category_id" id="category_id"
                            class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Todas las categorías</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-auto">
                    <label for="status" class="block text-xs font-medium text-gray-500 mb-1">Estado</label>
                    <select name="status" id="status"
                            class="w-full sm:w-auto rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Todos los estados</option>
                        <option value="active" @selected(request('status') === 'active')>Activo</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactivo</option>
                        <option value="discontinued" @selected(request('status') === 'discontinued')>Descontinuado</option>
                    </select>
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <button type="submit"
                            class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-emerald-700 transition-colors">
                        Filtrar
                    </button>
                    @if (request()->anyFilled(['q', 'category_id', 'status']))
                        <a href="{{ route('products.index') }}"
                           class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50 transition-colors">
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>

            <div class="rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Producto</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Categoría</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Marca</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Estado</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Variantes</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $product->name }}</div>
                                    @if ($product->internal_code)
                                        <div class="text-xs text-gray-500">Código: {{ $product->internal_code }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $product->brand?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ ucfirst($product->status) }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $product->variants->count() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-4">
                                        <a href="{{ route('products.variants.index', $product) }}" class="text-emerald-700 hover:text-emerald-900">Variantes</a>
                                        <a href="{{ route('products.edit', $product) }}" class="text-emerald-700 hover:text-emerald-900">Editar</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Aún no hay productos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    </table>
                </div>

                @if ($products->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
