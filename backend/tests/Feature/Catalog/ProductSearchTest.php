<?php

namespace Tests\Feature\Catalog;

use App\Models\BaseUnit;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $categoryBebidas;
    private Category $categorySnacks;

    private Brand $brand;
    private BaseUnit $baseUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->categoryBebidas = Category::query()->create([
            'name' => 'Bebidas',
            'is_active' => true,
        ]);

        $this->categorySnacks = Category::query()->create([
            'name' => 'Snacks',
            'is_active' => true,
        ]);

        $this->brand = Brand::query()->create([
            'name' => 'Test Brand',
            'is_active' => true,
        ]);

        $this->baseUnit = BaseUnit::query()->create([
            'name' => 'Unidad',
            'symbol' => 'u',
        ]);
    }

    // ─── Task 3.2: Search by name ───────────────────────────────────

    #[Test]
    public function search_by_name_returns_matching_products_only(): void
    {
        Product::query()->create([
            'name' => 'Coca-Cola 500ml',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-500',
        ]);
        Product::query()->create([
            'name' => 'Coca-Cola 2L',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-2L',
        ]);
        Product::query()->create([
            'name' => 'Papas Fritas',
            'category_id' => $this->categorySnacks->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'PF-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['q' => 'Coca']));

        $response->assertOk();
        $response->assertSee('Coca-Cola 500ml', false);
        $response->assertSee('Coca-Cola 2L', false);
        $response->assertDontSee('Papas Fritas', false);
    }

    // ─── Task 3.3: Search by internal_code ──────────────────────────

    #[Test]
    public function search_by_internal_code_returns_matching_products_only(): void
    {
        Product::query()->create([
            'name' => 'Coca-Cola 500ml',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-500',
        ]);
        Product::query()->create([
            'name' => 'Sprite 500ml',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'SP-500',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['q' => 'CC-500']));

        $response->assertOk();
        $response->assertSee('Coca-Cola 500ml', false);
        $response->assertDontSee('Sprite 500ml', false);
    }

    // ─── Task 3.4: Search by variant barcode ────────────────────────

    #[Test]
    public function search_by_variant_barcode_returns_parent_product(): void
    {
        $product = Product::query()->create([
            'name' => 'Leche Entera 1L',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'LE-001',
        ]);
        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'Leche Entera 1L',
            'barcode' => '7501234567890',
            'base_unit_id' => $this->baseUnit->id,
            'is_active' => true,
        ]);

        Product::query()->create([
            'name' => 'Arroz 1kg',
            'category_id' => $this->categorySnacks->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'AR-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['q' => '7501234567890']));

        $response->assertOk();
        $response->assertSee('Leche Entera 1L', false);
        $response->assertDontSee('Arroz 1kg', false);
    }

    // ─── Task 3.5: Category filter ──────────────────────────────────

    #[Test]
    public function category_id_filter_returns_only_products_in_that_category(): void
    {
        Product::query()->create([
            'name' => 'Coca-Cola',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-001',
        ]);
        Product::query()->create([
            'name' => 'Papas Fritas',
            'category_id' => $this->categorySnacks->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'PF-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['category_id' => $this->categoryBebidas->id]));

        $response->assertOk();
        $response->assertSee('Coca-Cola', false);
        $response->assertDontSee('Papas Fritas', false);
    }

    // ─── Task 3.6: Status filter ────────────────────────────────────

    #[Test]
    public function status_filter_returns_only_active_products(): void
    {
        Product::query()->create([
            'name' => 'Producto Activo',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'ACT-001',
        ]);
        Product::query()->create([
            'name' => 'Producto Inactivo',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'inactive',
            'internal_code' => 'INA-001',
        ]);
        Product::query()->create([
            'name' => 'Producto Descontinuado',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'discontinued',
            'internal_code' => 'DIS-001',
        ]);

        $this->actingAs($this->user);

        $response = $this->get(route('products.index', ['status' => 'active']));
        $response->assertOk();
        $response->assertSee('Producto Activo', false);
        $response->assertDontSee('Producto Inactivo', false);
        $response->assertDontSee('Producto Descontinuado', false);
    }

    #[Test]
    public function status_filter_returns_only_inactive_products(): void
    {
        Product::query()->create([
            'name' => 'Producto Activo',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'ACT-001',
        ]);
        Product::query()->create([
            'name' => 'Producto Inactivo',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'inactive',
            'internal_code' => 'INA-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['status' => 'inactive']));

        $response->assertOk();
        $response->assertDontSee('Producto Activo', false);
        $response->assertSee('Producto Inactivo', false);
    }

    #[Test]
    public function status_filter_returns_only_discontinued_products(): void
    {
        Product::query()->create([
            'name' => 'Producto Activo',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'ACT-001',
        ]);
        Product::query()->create([
            'name' => 'Producto Descontinuado',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'discontinued',
            'internal_code' => 'DIS-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['status' => 'discontinued']));

        $response->assertOk();
        $response->assertDontSee('Producto Activo', false);
        $response->assertSee('Producto Descontinuado', false);
    }

    // ─── Task 3.7: Combined filters ─────────────────────────────────

    #[Test]
    public function combined_filters_apply_and_logic(): void
    {
        // Products in Bebidas
        Product::query()->create([
            'name' => 'Coca-Cola',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-001',
        ]);
        Product::query()->create([
            'name' => 'Fanta Inactiva',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'inactive',
            'internal_code' => 'FT-001',
        ]);

        // Products in Snacks
        Product::query()->create([
            'name' => 'Papas Fritas',
            'category_id' => $this->categorySnacks->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'PF-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', [
            'q' => 'Coca',
            'category_id' => $this->categoryBebidas->id,
            'status' => 'active',
        ]));

        $response->assertOk();
        $response->assertSee('Coca-Cola', false);       // matches all 3 filters
        $response->assertDontSee('Fanta Inactiva', false); // matches category but NOT status
        $response->assertDontSee('Papas Fritas', false); // matches status but NOT category/q
    }

    // ─── Task 3.8: Empty search term shows all ───────────────────────

    #[Test]
    public function empty_search_term_shows_all_products(): void
    {
        Product::query()->create([
            'name' => 'Producto A',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'PA-001',
        ]);
        Product::query()->create([
            'name' => 'Producto B',
            'category_id' => $this->categorySnacks->id,
            'brand_id' => $this->brand->id,
            'status' => 'inactive',
            'internal_code' => 'PB-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['q' => '']));

        $response->assertOk();
        $response->assertSee('Producto A', false);
        $response->assertSee('Producto B', false);
    }

    // ─── Task 3.9: Unmatched search shows empty state ────────────────

    #[Test]
    public function unmatched_search_shows_empty_state(): void
    {
        Product::query()->create([
            'name' => 'Coca-Cola',
            'category_id' => $this->categoryBebidas->id,
            'brand_id' => $this->brand->id,
            'status' => 'active',
            'internal_code' => 'CC-001',
        ]);

        $this->actingAs($this->user);
        $response = $this->get(route('products.index', ['q' => 'zzznotexist']));

        $response->assertOk();
        $response->assertSee('Aún no hay productos registrados.', false);
    }

    // ─── Task 3.10: Pagination ──────────────────────────────────────

    #[Test]
    public function pagination_returns_100_per_page(): void
    {
        // Create 150 products with zero-padded names (lexicographic order = numeric order)
        for ($i = 1; $i <= 150; $i++) {
            Product::query()->create([
                'name' => 'Producto ' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'category_id' => $this->categoryBebidas->id,
                'brand_id' => $this->brand->id,
                'status' => 'active',
                'internal_code' => 'PROD-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $this->actingAs($this->user);

        // Page 1 should have 100 products (names Producto 0001 through Producto 0100)
        $response = $this->get(route('products.index', ['page' => 1]));
        $response->assertOk();
        $response->assertSee('Producto 0001', false);
        $response->assertSee('Producto 0100', false);
        $response->assertDontSee('Producto 0101', false);
        // Should show 100 results summary
        $response->assertSee('Showing', false);
        $response->assertSee('100', false);

        // Page 2 should have 50 products (names Producto 0101 through Producto 0150)
        $response = $this->get(route('products.index', ['page' => 2]));
        $response->assertOk();
        $response->assertDontSee('Producto 0100', false);
        $response->assertSee('Producto 0101', false);
        $response->assertSee('Producto 0150', false);
    }

    #[Test]
    public function pagination_links_are_rendered(): void
    {
        for ($i = 1; $i <= 101; $i++) {
            Product::query()->create([
                'name' => 'Producto ' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'category_id' => $this->categoryBebidas->id,
                'brand_id' => $this->brand->id,
                'status' => 'active',
                'internal_code' => 'PROD-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $this->actingAs($this->user);
        $response = $this->get(route('products.index'));

        $response->assertOk();
        // Pagination links rendered: page 2 link
        $response->assertSee('page=2', false);
    }
}
