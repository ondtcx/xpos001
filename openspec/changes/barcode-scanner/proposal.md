# Proposal: Camera Barcode Scanner

## Intent

Add camera-based barcode scanning to the POS and catalog forms, removing hardware dependency for barcode capture in the minimarket. The search input already filters by barcode client-side — scanning just feeds that flow via camera instead of keyboard.

## Scope

### In Scope
- Reusable Alpine.js barcode scanner component wrapping `html5-qrcode`
- Scan button in POS search area with camera modal, auto-adds matching product to cart (qty increment on repeat scan)
- Scan button next to `barcode` input in variant forms (fills input on scan)
- Supports EAN-13, UPC-A, Code 128, Code 39

### Out of Scope
- Physical keyboard-wedge scanner (already works via existing input)
- 2D codes (QR, DataMatrix)
- Batch scanning or scan-from-image
- Admin product form barcode scan (variants managed separately)

## Capabilities

### New Capabilities
- `barcode-scanner`: Camera-based barcode reading integrated with POS product search/add flow and admin variant forms

### Modified Capabilities
- None — scanner triggers existing behaviors (search by barcode in `pos-v2-catalog`, add-to-cart in `pos-v2-catalog`, input filling in `admin-catalog-ui`). No spec-level requirement changes.

## Approach

Alpine.js wrapper around `html5-qrcode` npm library. A Blade component renders the camera viewfinder; an Alpine data component (`Alpine.data('barcodeScanner', ...)`) manages camera lifecycle and emits the decoded value via callback. In POS: scan → filter client-side product list → auto-add exact match. In forms: scan → fill input value.

| Area | Impact | Files |
|------|--------|-------|
| Scanner component | New | `backend/resources/js/barcode-scanner.js`, `backend/resources/views/components/barcode-scanner.blade.php` |
| POS integration | Modified | `backend/resources/js/pos-store.js`, `backend/resources/views/pos/index.blade.php` |
| Variant form | Modified | `backend/resources/views/catalog/variants/form.blade.php` |
| App bootstrap | Modified | `backend/resources/js/app.js`, `backend/package.json` |

## Risks

| Risk | Likelihood | Mitigation |
|------|------------|------------|
| Camera permission denied/absent | Med | Fallback to manual input; instructional text before camera activation |
| HTTPS required for getUserMedia | Low | Prod already HTTPS; localhost exempt |
| Poor scan accuracy in low light | Low | Visual feedback, manual retry, keyboard input always available |

## Rollback Plan

Revert `package.json`, `app.js`, `pos-store.js`, `pos/index.blade.php`, and variant form. Delete `barcode-scanner.js` and the Blade component.

## Dependencies

- `html5-qrcode` npm package (~50KB gzipped)

## Success Criteria

- [ ] SCAN: camera button visible in POS search area and variant barcode input
- [ ] ADD: scanning an existing barcode in POS adds product to cart; scanning same item again increments quantity
- [ ] FORM: scanning in variant form fills the barcode input value
- [ ] NO-MATCH: scanning a non-existent barcode in POS shows feedback without adding anything
- [ ] FALLBACK: POS and forms work normally with no camera available
