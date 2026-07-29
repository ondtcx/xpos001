# Tasks: Camera Barcode Scanner

## Review Workload Forecast

| Field | Value |
|-------|-------|
| Estimated changed lines | 250–350 |
| 400-line budget risk | Medium |
| Chained PRs recommended | Yes |
| Suggested split | PR 1 (Core) → PR 2 (POS) → PR 3 (Form) |
| Delivery strategy | force-chained |
| Chain strategy | feature-branch-chain |

Decision needed before apply: Yes
Chained PRs recommended: Yes
Chain strategy: feature-branch-chain
400-line budget risk: Medium

### Suggested Work Units

| Unit | Goal | Likely PR | Notes |
|------|------|-----------|-------|
| 1 | Core scanner component | PR 1 | npm dep, Alpine.data, Blade component, app.js registration, error handling |
| 2 | POS checkout integration | PR 2 | Scan button in POS, callback wiring via `busqueda` + `agregar`, PHP Feature tests |
| 3 | Variant form integration | PR 3 | Scan button next to barcode input, callback populates input, PHP Feature tests |

## Phase 1: Foundation (PR 1)

- [x] 1.1 Add `"html5-qrcode": "^2.3.8"` to `backend/package.json`; run `npm install`
- [x] 1.2 Create `backend/resources/js/barcode-scanner.js` with `Alpine.data('barcodeScanner', ...)` — reactive `open`, `scanning`, `error` state; `startScanner()`, `stopScanner()`, `handleScan(text)` actions
- [x] 1.3 Create `backend/resources/views/components/barcode-scanner.blade.php` — trigger button + camera viewfinder modal + error message slots
- [x] 1.4 Import `barcodeScanner` from `./barcode-scanner` and register via `Alpine.data()` in `backend/resources/js/app.js`
- [x] 1.5 Add camera-unavailable and permission-denied fallback messages in `barcode-scanner.js`
- [x] 1.6 Implement 10s scan timeout hint (`timeoutHint` state flips after idle; resets on scan)

## Phase 2: POS Integration (PR 2)

- [ ] 2.1 Add scanner trigger button next to search input in `pos/index.blade.php`; include `<x-barcode-scanner>` with `onScan` callback that sets `$store.posStore.busqueda`, filters products, calls `agregar` on exact match
- [ ] 2.2 Write PHPUnit Feature test: scan of exact barcode match auto-adds product to cart (qty 1)
- [ ] 2.3 Write PHPUnit Feature test: repeat scan of same barcode increments cart quantity by 1
- [ ] 2.4 Write PHPUnit Feature test: scan of non-existent barcode shows "Product not found" feedback, nothing added
- [ ] 2.5 Write PHPUnit Feature test: scan with multiple barcode matches shows filtered product list for manual selection

## Phase 3: Form Integration (PR 3)

- [ ] 3.1 Add scanner trigger button next to `#barcode` input in `catalog/variants/form.blade.php`; include `<x-barcode-scanner>` with `onScan` callback that populates the input value
- [ ] 3.2 Write PHPUnit Feature test: scan button renders on variant form page
- [ ] 3.3 Write PHPUnit Feature test: scanned barcode populates the barcode input field on the variant form
- [ ] 3.4 Write PHPUnit Feature test: modal dismissed without scan leaves barcode input unchanged

## Phase 4: Cleanup & Verify

- [ ] 4.1 Run `cd backend && composer test` — all existing + new tests pass
- [ ] 4.2 Run `npm run build` — no Vite errors from new JS imports
- [ ] 4.3 Remove any `console.log` debug statements from `barcode-scanner.js`
