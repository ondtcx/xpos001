<?php

namespace Tests\Feature;

use App\Models\BaseUnit;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryLot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalePresentation;
use App\Models\SalePrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PosV2ScannerTest extends TestCase
{
    use RefreshDatabase;

    private const VIEW_PATH = __DIR__.'/../../resources/views/pos/index.blade.php';

    private const STORE_JS = __DIR__.'/../../resources/js/pos-store.js';

    // --- Helpers ---

    private function renderPosView(): string
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        config()->set('pos.enabled', true);
        Customer::query()->create([
            'name' => 'Cliente General',
            'document' => '—',
            'is_default' => true,
            'is_active' => true,
        ]);

        $response = $this->get(route('pos.index'));
        $response->assertOk();

        return $response->getContent();
    }

    private function createProductWithBarcode(string $barcode, string $name, float $price): void
    {
        $category = Category::query()->firstOrCreate(['name' => 'Test'], ['is_active' => true]);
        $brand = Brand::query()->firstOrCreate(['name' => 'Test Brand'], ['is_active' => true]);
        $baseUnit = BaseUnit::query()->firstOrCreate(['symbol' => 'u'], ['name' => 'Unidad']);

        $product = Product::query()->create([
            'name' => $name,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'internal_code' => 'SCN-'.strtoupper(substr(md5($name), 0, 6)),
            'status' => 'active',
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'Unidad',
            'barcode' => $barcode,
            'base_unit_id' => $baseUnit->id,
            'tracks_expiration' => false,
            'is_returnable' => false,
            'is_active' => true,
        ]);

        $presentation = SalePresentation::query()->create([
            'product_variant_id' => $variant->id,
            'name' => 'Unidad',
            'conversion_factor' => 1,
            'is_default' => true,
            'is_active' => true,
        ]);

        SalePrice::query()->create([
            'sale_presentation_id' => $presentation->id,
            'price_amount' => (int) round($price * 100),
            'min_price_amount' => (int) round($price * 90),
            'starts_at' => now()->subDay(),
            'created_by' => $user->id ?? 1,
            'reason' => 'Test price',
        ]);

        InventoryLot::query()->create([
            'variant_id' => $variant->id,
            'purchase_item_id' => null,
            'origin_type' => 'test',
            'origin_id' => 999,
            'received_at' => now()->subDay(),
            'expiration_date' => null,
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'bonus_quantity' => 0,
            'unit_cost_final_amount' => 50,
            'suggested_sale_price_amount' => null,
            'is_estimated' => false,
            'status' => 'active',
        ]);
    }

    // --- Task 2.2: Scan exact barcode match auto-adds product to cart (qty 1) ---

    #[Test]
    public function pos_view_includes_barcode_scanner_component(): void
    {
        $content = $this->renderPosView();

        // The POS view must include the barcode-scanner component rendered
        // with x-data attribute containing barcodeScanner and onScan callback
        $this->assertStringContainsString(
            'barcodeScanner',
            $content,
            'POS view must initialize barcodeScanner Alpine data'
        );
        $this->assertStringContainsString(
            'onScan:',
            $content,
            'POS view must have onScan callback in barcodeScanner data'
        );
        $this->assertStringContainsString(
            'Escanear código de barras',
            $content,
            'POS view must include the scanner trigger button'
        );
    }

    #[Test]
    public function pos_view_scanner_on_scan_sets_busqueda_and_calls_agregar(): void
    {
        $content = $this->renderPosView();

        // The onScan callback must set busqueda
        $this->assertStringContainsString(
            'busqueda',
            $content,
            'onScan callback must reference busqueda to filter products'
        );

        // The onScan callback must call agregar for exact match
        $this->assertStringContainsString(
            'agregar',
            $content,
            'onScan callback must call agregar for exact barcode match'
        );

        // The scanner button must be near the search area
        $this->assertStringContainsString(
            'Escanear c',
            $content,
            'Scanner button must have scan-related title or text'
        );
    }

    #[Test]
    public function pos_view_scan_button_near_search_input(): void
    {
        $content = $this->renderPosView();

        // The search input bound to busqueda must exist
        $this->assertStringContainsString(
            'x-model="$store.posStore.busqueda"',
            $content,
            'Search input must be bound to posStore.busqueda'
        );

        // The scanner trigger (startScanner) must be accessible from the catalog section
        $this->assertStringContainsString(
            'startScanner',
            $content,
            'Scanner trigger must be in the POS view'
        );

        // The camera icon SVG must be present (Heroicon outline camera)
        $this->assertStringContainsString(
            'Escanear',
            $content,
            'Scanner button must have scan-related label'
        );
    }

    // --- Task 2.3: Repeat scan increments cart qty by 1 ---

    #[Test]
    public function store_agregar_handles_repeat_scan_increment(): void
    {
        $js = file_get_contents(self::STORE_JS);

        // The agregar method must find existing items by id
        $this->assertStringContainsString(
            'this.items.find((it) => it.id === producto.id)',
            $js,
            'agregar must look up existing items by id'
        );

        // The existing-item branch must increment cantidad by 1
        $this->assertStringContainsString(
            'existing.cantidad = Number(existing.cantidad) + 1',
            $js,
            'Repeat scan of same product must increment qty by 1'
        );

        // New items start with cantidad: 1
        $this->assertMatchesRegularExpression(
            '/cantidad:\s*1/',
            $js,
            'New cart items must start with cantidad 1'
        );
    }

    // --- Task 2.4: Non-existent barcode shows "Product not found" feedback ---

    #[Test]
    public function pos_view_shows_no_match_feedback_when_no_products_found(): void
    {
        $content = $this->renderPosView();

        // The view must have an empty-state message for no matching products
        $this->assertStringContainsString(
            'No se encontraron productos',
            $content,
            'POS view must show feedback when no products match the search'
        );

        // The empty state is conditionally shown when filteredProductos is empty
        $this->assertStringContainsString(
            'filteredProductos.length === 0',
            $content,
            'Empty state must be bound to filteredProductos length'
        );
    }

    // --- Task 2.5: Multiple barcode matches shows filtered product list ---

    #[Test]
    public function pos_view_uses_filtered_productos_for_display(): void
    {
        $content = $this->renderPosView();

        // The product grid must iterate over filteredProductos
        $this->assertStringContainsString(
            '$store.posStore.filteredProductos',
            $content,
            'Product grid must use filteredProductos getter'
        );

        // The store JS must implement the filtering logic
        $js = file_get_contents(self::STORE_JS);
        $this->assertStringContainsString(
            'get filteredProductos()',
            $js,
            'posStore must implement filteredProductos getter'
        );
        $this->assertStringContainsString(
            'haystack.includes(q)',
            $js,
            'filteredProductos must check haystack.includes(q)'
        );
    }

    // --- Continuous + sound wiring (design D1/D2/D4, task 3.3) ---

    #[Test]
    public function pos_view_renders_scanner_with_continuous_and_sound(): void
    {
        $content = $this->renderPosView();

        // POS opts into keep-alive scanning: camera stays open after each add
        $this->assertStringContainsString(
            'continuous: true',
            $content,
            'POS scanner must render continuous: true in the Alpine data payload'
        );

        // POS opts into the success beep
        $this->assertStringContainsString(
            'sound: true',
            $content,
            'POS scanner must render sound: true in the Alpine data payload'
        );
    }

    #[Test]
    public function pos_view_on_scan_returns_true_on_exact_match(): void
    {
        $content = $this->renderPosView();

        // Success contract: onScan MUST return truthy when the product is
        // auto-added so the component can beep/flash (design D1)
        $this->assertStringContainsString(
            'agregar(m[0]); return true',
            $content,
            'POS exact-match branch must agregar and return true'
        );
    }
}
