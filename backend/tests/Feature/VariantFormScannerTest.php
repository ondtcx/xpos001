<?php

namespace Tests\Feature;

use App\Models\BaseUnit;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VariantFormScannerTest extends TestCase
{
    use RefreshDatabase;

    // --- Helpers ---

    private function createProductWithVariant(string $barcode = ''): Product
    {
        $category = Category::query()->firstOrCreate(['name' => 'Test'], ['is_active' => true]);
        $brand = Brand::query()->firstOrCreate(['name' => 'Test Brand'], ['is_active' => true]);
        $baseUnit = BaseUnit::query()->firstOrCreate(['symbol' => 'u'], ['name' => 'Unidad']);

        $product = Product::query()->create([
            'name' => 'Test Product',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'internal_code' => 'TST-001',
            'status' => 'active',
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'Unidad',
            'barcode' => $barcode,
            'base_unit_id' => $baseUnit->id,
            'tracks_expiration' => false,
            'is_returnable' => false,
            'is_active' => true,
        ]);

        return $product;
    }

    private function renderCreateForm(Product $product): string
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Customer::query()->create([
            'name' => 'Cliente General',
            'document' => '—',
            'is_default' => true,
            'is_active' => true,
        ]);

        $response = $this->get(route('products.variants.create', $product));
        $response->assertOk();

        return $response->getContent();
    }

    // --- Task 3.2: scan button renders on variant form page ---

    #[Test]
    public function variant_form_has_barcode_input(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        $this->assertStringContainsString(
            'id="barcode"',
            $content,
            'Variant form must have a barcode input field'
        );

        $this->assertStringContainsString(
            'name="barcode"',
            $content,
            'Variant form barcode input must have name="barcode"'
        );
    }

    #[Test]
    public function variant_form_includes_barcode_scanner_component(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // The form must include the barcodeScanner Alpine data initialization
        $this->assertStringContainsString(
            'barcodeScanner',
            $content,
            'Variant form must initialize barcodeScanner Alpine data'
        );

        // The onScan callback must be present in the form
        $this->assertStringContainsString(
            'onScan:',
            $content,
            'Variant form must have onScan callback in barcodeScanner data'
        );
    }

    #[Test]
    public function variant_form_has_scanner_trigger_button(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // The scanner trigger button must be rendered
        $this->assertStringContainsString(
            'Escanear código de barras',
            $content,
            'Variant form must include the scanner trigger button title'
        );

        // The startScanner action must be available
        $this->assertStringContainsString(
            'startScanner',
            $content,
            'Variant form must have startScanner action available'
        );
    }

    // --- Task 3.3: scanned barcode populates the barcode input field ---

    #[Test]
    public function variant_form_on_scan_populates_barcode_input(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // The onScan callback must reference the barcode input by id
        // Note: Blade HTML-encodes single quotes as &#039; inside attribute values
        $this->assertStringContainsString(
            'getElementById(&#039;barcode&#039;)',
            $content,
            'onScan callback must reference document.getElementById(\'barcode\')'
        );

        // The onScan callback must set the value of the barcode input
        $this->assertStringContainsString(
            '.value = ',
            $content,
            'onScan callback must set value on the barcode input'
        );
    }

    #[Test]
    public function variant_form_barcode_input_can_hold_scanned_value(): void
    {
        $product = $this->createProductWithVariant('7891234567890');
        $content = $this->renderCreateForm($product);

        // The barcode input must render with the existing variant barcode value
        // for edit forms; for create forms it starts empty
        $this->assertStringContainsString(
            'barcode',
            $content,
            'Barcode input field must be present in the form'
        );

        // Verify the scanner component has an onScan callback wired to the form input
        $this->assertStringContainsString(
            'onScan:',
            $content,
            'x-barcode-scanner component must have onScan callback in Alpine data'
        );
    }

    // --- Task 3.4: modal dismissed without scan leaves barcode input unchanged ---

    #[Test]
    public function variant_form_barcode_input_empty_by_default_on_create(): void
    {
        $product = $this->createProductWithVariant('');
        $content = $this->renderCreateForm($product);

        // On the create form, the barcode input defaults to empty
        $this->assertStringContainsString(
            'value=""',
            $content,
            'Create variant form barcode input must start empty'
        );

        // The stopScanner action must exist to close the modal without scanning
        $this->assertStringContainsString(
            'stopScanner',
            $content,
            'Variant form must have stopScanner action for dismissing modal'
        );
    }

    #[Test]
    public function variant_form_has_close_button_in_scanner_modal(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // The close button should be present in the scanner modal
        $this->assertStringContainsString(
            'stopScanner',
            $content,
            'Scanner modal must have a stopScanner action to dismiss'
        );

        // The scanner overlay must close on click-outside
        $this->assertStringContainsString(
            'x-on:click.self="stopScanner"',
            $content,
            'Scanner modal overlay must close on click outside'
        );
    }

    // --- Sound wiring + regression guard (design D1/D4, task 3.4) ---

    #[Test]
    public function variant_form_renders_scanner_with_sound_but_not_continuous(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // The form opts into the success beep
        $this->assertStringContainsString(
            'sound: true',
            $content,
            'Variant form scanner must render sound: true in the Alpine data payload'
        );

        // Regression guard: the form must NOT opt into continuous mode —
        // close-after-scan stays its default behavior (spec: default false)
        $this->assertStringNotContainsString(
            'continuous: true',
            $content,
            'Variant form scanner must NOT render continuous: true'
        );
    }

    #[Test]
    public function variant_form_on_scan_returns_true_after_fill(): void
    {
        $product = $this->createProductWithVariant();
        $content = $this->renderCreateForm($product);

        // Success contract: onScan MUST return truthy after filling the
        // barcode input so the component can beep (design D1)
        $this->assertStringContainsString(
            'return true',
            $content,
            'Variant form onScan must return true after filling the barcode input'
        );
    }
}
