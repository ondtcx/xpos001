<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('catalog.products.index', [
            'products' => Product::query()
                ->with(['category', 'brand', 'variants'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('catalog.products.form', [
            'product' => new Product([
                'status' => 'active',
                'internal_code' => $this->generateInternalCode(),
            ]),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'duplicates' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->filled('internal_code')) {
            $request->merge(['internal_code' => $this->generateInternalCode()]);
        }

        $validated = $this->validateProduct($request);

        $duplicates = $this->findDuplicates($validated['name']);

        $product = Product::query()->create($validated);

        $redirect = redirect()->route('products.edit', $product)
            ->with('status', 'Producto creado. Ahora puedes agregar variantes.');

        if ($duplicates->isNotEmpty()) {
            $redirect->with('warning', $this->duplicateMessage($duplicates));
        }

        return $redirect;
    }

    public function edit(Product $product): View
    {
        return view('catalog.products.form', [
            'product' => $product,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'duplicates' => $this->findDuplicates($product->name, $product->id),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product);

        $product->update($validated);

        $duplicates = $this->findDuplicates($validated['name'], $product->id);

        $redirect = redirect()->route('products.index')
            ->with('status', 'Producto actualizado correctamente.');

        if ($duplicates->isNotEmpty()) {
            $redirect->with('warning', $this->duplicateMessage($duplicates));
        }

        return $redirect;
    }

    private function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'internal_code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'internal_code')->ignore($product?->id),
            ],
            'status' => ['required', Rule::in(['active', 'inactive', 'discontinued'])],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function generateInternalCode(): string
    {
        $max = Product::whereNotNull('internal_code')
            ->where('internal_code', '!=', '')
            ->pluck('internal_code')
            ->map(fn (string $code): int => (int) preg_replace('/[^0-9]/', '', $code))
            ->max();

        return 'AUTO-' . str_pad(($max ?: 0) + 1, 5, '0', STR_PAD_LEFT);
    }

    private function findDuplicates(string $name, ?int $excludeId = null)
    {
        $normalized = $this->normalizeName($name);

        $products = Product::where('id', '!=', $excludeId ?? 0)
            ->select('id', 'name', 'internal_code')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'internal_code' => $p->internal_code,
                'score' => $this->similarity($this->normalizeName($p->name), $normalized),
            ]);

        return $products
            ->filter(fn (array $item): bool => $item['score'] > 70)
            ->sortByDesc('score')
            ->take(5)
            ->values();
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = str_replace(['-', ',', '.', '(', ')', '/', '\\'], ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        return trim($name);
    }

    private function similarity(string $a, string $b): float
    {
        similar_text($a, $b, $percent);

        return $percent;
    }

    private function duplicateMessage($duplicates): string
    {
        $list = $duplicates->take(3)->pluck('name')->map(
            fn (string $n) => "'{$n}'"
        )->implode(', ');

        $msg = "⚠️ Productos similares encontrados: {$list}.";
        if ($duplicates->count() > 3) {
            $msg .= ' Revisa antes de continuar.';
        }

        return $msg;
    }
}
