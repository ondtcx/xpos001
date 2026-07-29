# Design: Camera Barcode Scanner

## Technical Approach

Single `Alpine.data('barcodeScanner', ...)` wrapping `html5-qrcode`'s `Html5Qrcode` (low-level API). A Blade component renders trigger + camera modal; the Alpine component manages camera lifecycle and fires an `onScan` callback. POS integration uses existing store actions (`agregar`, `busqueda`). Variant form fills the input directly. Both use cases share ~90% logic — no duplication.

## Architecture Decisions

### Decision: Component Architecture

| Option | Tradeoff | Decision |
|--------|----------|----------|
| Two separate components (POS vs form) | Duplicated camera logic | Rejected |
| Single `Alpine.data()` + callback | One lifecycle, flexible | **Chosen** |

### Decision: Scanner UI — Inline Modal

| Option | Tradeoff | Decision |
|--------|----------|----------|
| Reuse `x-modal` component | Trigger timing issues with camera DOM | Rejected |
| Inline modal in component | Full lifecycle control via `$nextTick()` | **Chosen** |

### Decision: html5-qrcode API

| Option | Tradeoff | Decision |
|--------|----------|----------|
| `Html5QrcodeScanner` (high-level) | Built-in UI fights modal design | Rejected |
| `Html5Qrcode` (low-level) | Full control over start/stop and UI | **Chosen** |

### Decision: POS flow

| Option | Tradeoff | Decision |
|--------|----------|----------|
| New `scanResult` store action | Extra API surface | Rejected |
| Use existing `busqueda` + `agregar` | Already works for add/increment | **Chosen** |

## Data Flow

```
[Camera] ──video──→ Html5Qrcode ──decode──→ onScan(value)
                                                │
                    ┌───────────────────────────┤
                    │                           │
               POS context               Variant form
                    │                           │
          $store.posStore               document.getElementById
          .busqueda = value             ('barcode').value = value
          .productos.find()             modal.close()
          .agregar(match)
          modal.close()
```

**Lifecycle**: modal open → `$nextTick()` → `Html5Qrcode.start()` → scan success → `onScan()` → `Html5Qrcode.stop()` → modal close. On manual close → `stop()` → cleanup.

## File Changes

| File | Action | Description |
|------|--------|-------------|
| `backend/resources/js/barcode-scanner.js` | Create | Alpine.data — camera init, scan loop, modal state, cleanup |
| `backend/resources/views/components/barcode-scanner.blade.php` | Create | Trigger button + camera modal + error states |
| `backend/package.json` | Modify | Add `"html5-qrcode": "^2.3.8"` |
| `backend/resources/js/app.js` | Modify | Import and register `barcodeScanner` |
| `backend/resources/views/pos/index.blade.php` | Modify | Scan button next to search input + `<x-barcode-scanner>` with POS callback |
| `backend/resources/views/catalog/variants/form.blade.php` | Modify | Scan button next to `#barcode` input + `<x-barcode-scanner>` with form callback |

## Interfaces

```js
// Alpine.data signature
Alpine.data('barcodeScanner', (options = {}) => ({
  // options.onScan(string) => void
  // Reactive state
  open: false, scanning: false, error: null,
  timeoutHint: false, // after 10s idle
  // Actions
  startScanner() {},   // open modal + init camera
  stopScanner() {},    // close modal + stop camera
  handleScan(text) {}, // stop camera, close, call options.onScan(text)
}));
```

```html
<!-- Blade usage -->
<x-barcode-scanner 
  x-data="barcodeScanner({ onScan: (value) => { /* handler */ } })" 
/>
```

## Testing Strategy

| Layer | What | Approach |
|-------|------|----------|
| Unit | `barcodeScanner` transitions | JSDOM + Alpine harness — verify open/scanning/error/close states, `onScan` callback fires |
| Integration | POS scan flow | PHPUnit Feature — products with known barcodes, simulate scan action (sets busqueda → triggers filter → calls agregar). Test exact match, repeat scan increment, no-match |
| Integration | Variant form | PHPUnit Feature — verify scan button renders, barcode input exists |
| E2E | Not available | Skipped (no Dusk/Playwright) |

**Strict TDD**: `composer test` runs before commit. No JS test runner added in initial delivery — PHP Feature tests validate the integration contract.

## Migration / Rollout

No migration. Additive change only (npm dep + files).

## Open Questions

- [ ] Add Vitest for JS unit tests or rely on PHP Feature tests?
- [ ] Scan timeout threshold — 10s is a guess; adjust?
