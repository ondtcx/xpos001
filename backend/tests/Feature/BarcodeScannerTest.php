<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BarcodeScannerTest extends TestCase
{
    private const SCANNER_JS = __DIR__.'/../../resources/js/barcode-scanner.js';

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

    // --- Continuous + sound props (design D1/D2) ---

    #[Test]
    public function it_renders_continuous_and_sound_defaults_as_false(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('continuous: false', false);
        $view->assertSee('sound: false', false);
    }

    #[Test]
    public function it_renders_continuous_and_sound_when_passed_true(): void
    {
        $view = $this->blade('<x-barcode-scanner :continuous="true" :sound="true" />');

        $view->assertSee('continuous: true', false);
        $view->assertSee('sound: true', false);
    }

    #[Test]
    public function it_renders_success_flash_overlay(): void
    {
        $view = $this->blade('<x-barcode-scanner />');

        $view->assertSee('x-show="flash"', false);
    }

    // --- Keep-alive cooldown + dedup symbols (design D2, task 2.1) ---

    #[Test]
    public function scanner_js_defines_cooldown_and_dedup_constants(): void
    {
        $js = file_get_contents(self::SCANNER_JS);

        $this->assertStringContainsString(
            'COOLDOWN_MS',
            $js,
            'barcode-scanner.js must define the cooldown duration constant'
        );
        $this->assertStringContainsString(
            'DEDUP_MS',
            $js,
            'barcode-scanner.js must define the duplicate-decode lock duration'
        );
    }

    #[Test]
    public function scanner_js_uses_pause_and_resume_for_cooldown(): void
    {
        $js = file_get_contents(self::SCANNER_JS);

        $this->assertStringContainsString(
            'pause(true)',
            $js,
            'Cooldown must freeze the video and stop decodes via pause(true)'
        );
        $this->assertStringContainsString(
            'resume()',
            $js,
            'Cooldown must resume scanning after the cooldown period'
        );
    }

    // --- Success beep via Web Audio (design D4, task 3.2) ---

    #[Test]
    public function scanner_js_synthesizes_success_beep_with_web_audio(): void
    {
        $js = file_get_contents(self::SCANNER_JS);

        $this->assertStringContainsString(
            'createOscillator',
            $js,
            'barcode-scanner.js must synthesize the beep with an OscillatorNode'
        );
    }
}
