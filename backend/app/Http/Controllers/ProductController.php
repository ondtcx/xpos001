<?php

namespace App\Http\Controllers;

use App\Models\BaseUnit;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SalePresentation;
use App\Models\SalePrice;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'brand', 'variants'])
            ->when($request->q, fn ($query, $term) => $query->search($term))
            ->when($request->category_id, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(100)
            ->withQueryString();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('catalog.products.index', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('catalog.products.form', [
            'product' => new Product([
                'status' => 'active',
                'internal_code' => $this->generateInternalCode(),
            ]),
            'categories' => Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get(),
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
            'categories' => Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get(),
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

    public function quickCreate(): View
    {
        return view('catalog.products.quick-form', [
            'product' => new Product([
                'status' => 'active',
                'internal_code' => $this->generateInternalCode(),
            ]),
            'categories' => Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'baseUnits' => BaseUnit::query()->orderBy('name')->get(),
        ]);
    }

    public function quickStore(Request $request): RedirectResponse
    {
        if (! $request->filled('internal_code')) {
            $request->merge(['internal_code' => $this->generateInternalCode()]);
        }

        $validated = $request->validate([
            // Product fields
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'internal_code' => ['nullable', 'string', 'max:255', Rule::unique('products', 'internal_code')],
            'status' => ['required', Rule::in(['active', 'inactive', 'discontinued'])],
            'product_notes' => ['nullable', 'string', 'max:65535'],

            // Variant fields
            'variant_name' => ['nullable', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('product_variants', 'sku')],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('product_variants', 'barcode')],
            'base_unit_id' => ['required', 'exists:base_units,id'],
            'tracks_expiration' => ['nullable', 'boolean'],

            // Presentation fields
            'presentation_name' => ['nullable', 'string', 'max:255'],
            'conversion_factor' => ['nullable', 'numeric', 'gt:0'],

            // Price fields
            'price' => ['required', 'numeric', 'gt:0'],
            'min_price' => ['nullable', 'numeric', 'gte:0'],
            'suggested_margin_percent' => ['nullable', 'numeric', 'gte:0'],
        ]);

        $duplicates = $this->findDuplicates($validated['name']);

        $product = DB::transaction(function () use ($validated, $request) {
            // 1. Create product
            $product = Product::query()->create([
                'name' => $validated['name'],
                'category_id' => $validated['category_id'] ?? null,
                'brand_id' => $validated['brand_id'] ?? null,
                'internal_code' => $validated['internal_code'],
                'status' => $validated['status'],
                'notes' => $validated['product_notes'] ?? null,
            ]);

            // 2. Create variant
            $variant = ProductVariant::query()->create([
                'product_id' => $product->id,
                'name' => $validated['variant_name'] ?? $validated['name'],
                'sku' => $validated['sku'] ?? null,
                'barcode' => $validated['barcode'] ?? null,
                'base_unit_id' => $validated['base_unit_id'],
                'tracks_expiration' => (bool) ($validated['tracks_expiration'] ?? false),
                'is_returnable' => false,
                'is_active' => true,
            ]);

            // 3. Create presentation
            $presentation = SalePresentation::query()->create([
                'product_variant_id' => $variant->id,
                'name' => $validated['presentation_name'] ?? 'Unidad',
                'conversion_factor' => $validated['conversion_factor'] ?? 1,
                'is_default' => true,
                'is_active' => true,
            ]);

            // 4. Create price (close any existing — none yet, but keeps consistency)
            $presentation->prices()
                ->whereNull('ends_at')
                ->update(['ends_at' => now()]);

            SalePrice::query()->create([
                'sale_presentation_id' => $presentation->id,
                'price_amount' => Money::dollarsToCents($validated['price']),
                'min_price_amount' => filled($validated['min_price'] ?? null)
                    ? Money::dollarsToCents($validated['min_price'])
                    : null,
                'suggested_margin_percent' => $validated['suggested_margin_percent'] ?? null,
                'starts_at' => now(),
                'ends_at' => null,
                'created_by' => $request->user()->id,
                'reason' => 'Creación rápida de producto',
            ]);

            return $product;
        });

        $redirect = redirect()->route('products.edit', $product)
            ->with('status', 'Producto creado con variante, presentación y precio.');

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
