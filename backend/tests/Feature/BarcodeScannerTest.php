<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BarcodeScannerTest extends TestCase
{
    // --- Task 1.2: Alpine.data component renders ---

    #[Test]
    public function it_renders_the_scanner_trigger_button(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-on:click="startScanner"', false);
        $view->assertSee('x-data="barcodeScanner', false);
    }

    // --- Task 1.3: Camera viewfinder modal ---

    #[Test]
    public function it_renders_the_camera_viewfinder_container(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-ref="scannerView"', false);
        $view->assertSee('x-show="open"', false);
    }

    // --- Task 1.4: App.js registration (verifiable by component working) ---

    #[Test]
    public function it_includes_alpine_data_attribute(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('barcodeScanner');
    }

    // --- Task 1.5: Error fallback messages ---

    #[Test]
    public function it_renders_error_message_container(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-show="error"', false);
        $view->assertSee('cámara');
    }

    #[Test]
    public function it_renders_modal_close_button(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-on:click="stopScanner"', false);
    }

    // --- Task 1.6: Timeout hint ---

    #[Test]
    public function it_renders_timeout_hint_element(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-show="timeoutHint"', false);
        $view->assertSee('10');
    }

    // --- Triangulation: component variations ---

    #[Test]
    public function it_renders_modal_title(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('Escanear código de barras');
    }

    #[Test]
    public function it_renders_trigger_icon(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('<svg', false);
    }

    #[Test]
    public function it_renders_error_with_xtext_binding(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-text="error"', false);
    }

    #[Test]
    public function it_renders_manual_entry_fallback_text(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('ingresar el código manualmente');
    }

    #[Test]
    public function it_renders_start_camera_button(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('Iniciar cámara');
    }

    #[Test]
    public function it_renders_close_button_in_error_section(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('Cerrar');
    }

    #[Test]
    public function it_renders_with_x_cloak_on_conditional_elements(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-cloak', false);
    }
}

