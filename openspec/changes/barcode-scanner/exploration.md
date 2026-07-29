## Exploration: Camera Barcode Scanner for POS

### Current State

**Barcode field**: The `barcode` field already exists on `product_variants` (nullable, unique, `string` max 255). The `Product` model has `internal_code` but no barcode field — barcodes live at the variant level, which is correct for products with multiple presentations (e.g., 500ml vs 1L).

**Where barcode is inputted today**:
- `catalog/variants/form.blade.php` — has a `<input id="barcode">` field (manual entry)
- `catalog/products/quick-form.blade.php` — has a `barcode` field under the variant section
- `catalog/products/form.blade.php` — does NOT have a barcode field (it's the product-level form; variants are managed separately)

**POS product search**:
- The POS loads ALL active presentations client-side into Alpine.js store via `window.__POS_INITIAL_V2__`
- Search is entirely **client-side**: the `filteredProductos` getter in `pos-store.js` filters on `nombre`, `codigo`, `barcode`, `categoria`
- Products are added by clicking a card button (no auto-add on Enter for barcode hits yet)
- Docs confirm: "búsqueda POS en vivo por nombre, código interno y barcode" and "autoselección en coincidencias exactas por código/barcode" are already implemented

**Server-side product lookup**: `SaleController@search` provides an AJAX endpoint that searches by name, internal_code, and barcode — but this is used by the full sales form, not the POS. The POS uses client-side data only.

**Lector físico note**: Docs explicitly state "lector físico de código de barras" is NOT in iteration 1 (see `14-plan-iteraciones.md` line 74). The existing input field was already prepared for "scanner tipo teclado" (keyboard wedge scanner).

**JS dependencies**: No camera/barcode library currently installed. Stack is Alpine.js 3 + Axios + Tailwind CSS, bundled via Vite.

### Affected Areas

| File | Why Affected |
|------|-------------|
| `backend/resources/js/pos-store.js` | Add barcode scanning action method and integrate decoded barcode into search/add flow |
| `backend/resources/views/pos/index.blade.php` | Add scanner button near search input; add scanner UI component (modal/overlay with camera viewfinder) |
| `backend/resources/js/app.js` | Import and register barcode scanner Alpine component |
| `backend/resources/views/catalog/variants/form.blade.php` | Add scanner button next to barcode input field |
| `backend/resources/views/catalog/products/quick-form.blade.php` | Optional: add scanner button next to barcode input in quick-create form |
| `backend/package.json` | Add html5-qrcode dependency |
| `backend/vite.config.js` (or similar) | May need to mark html5-qrcode as external or configure Vite for it |

### Approaches

#### 1. html5-qrcode Library with Alpine Component

Use the [`html5-qrcode`](https://www.npmjs.com/package/html5-qrcode) npm package to create a reusable Alpine.js barcode scanner component.

**How it works**:
- Create a thin Alpine component wrapper (`Alpine.data('barcodeScanner', ...)`) that manages camera lifecycle
- Provide a `<x-barcode-scanner>` Blade component or inline Alpine template
- On scan, fire a callback that populates the target input or triggers the POS add action

**Integration points**:
- **POS checkout**: Add a camera icon button next to the search input. When clicked, show a modal with the camera viewfinder. On successful scan, auto-search the scanned barcode against the client-side product list and add matching product to cart (or show ambiguous results).
- **Variant form**: Add a camera icon button next to the barcode input. On scan, set the input value. Simple and non-disruptive.

| Pros | Cons | Effort |
|------|------|--------|
| Most popular, well-maintained library | ~50KB gzipped added to bundle | **Medium** |
| Supports both 1D (EAN-13/UPC) and 2D codes | Camera access requires HTTPS or localhost | (2-3 days) |
| Simple API: `Html5Qrcode({ formatsToSupport: [...] })` with `start()`/`stop()` | Some users may need to grant camera permission | |
| Works on mobile and desktop browsers | Not all barcode types may scan perfectly in low light | |
| Easy to integrate as Alpine component | | |
| EAN-13 (standard for Latin American minimarkets) supported | | |

#### 2. Quagga2 Library

Use [`Quagga2`](https://www.npmjs.com/package/@ericblade/quagga2), the maintained fork of QuaggaJS, focused on 1D barcode decoding.

| Pros | Cons | Effort |
|------|------|--------|
| Superior 1D barcode decoding accuracy (~2x faster than html5-qrcode for linear codes) | Does NOT support 2D codes (QR, DataMatrix) | **Medium-High** |
| Optimized for EAN-13, Code 128, UPC | More complex API and configuration | (3-4 days) |
| Better in low-light / partial blur conditions | Less popular, smaller community | |
| Can process from camera or image | May need manual camera resolution tuning | |

#### 3. Keyboard Wedge Scanner Only (No Camera)

This is the "do nothing new" approach. The docs already say "preparar el input para uso futuro con scanner tipo teclado." Many physical barcode scanners emulate a keyboard — they type the barcode number followed by Enter.

| Pros | Cons | Effort |
|------|------|--------|
| Zero code changes for the POS search flow | No camera support — separate hardware required | **Low** |
| Already works with current search input | Hardware cost ($50-200 per scanner) | (0-1 day) |
| More reliable than camera scanning | Less flexible for mobile/tablet POS | |
| No browser compatibility concerns | Can't scan from webcam on existing devices | |

#### 4. Native Barcode Detection API

Use the browser's built-in `BarcodeDetector` API (Shape Detection API).

| Pros | Cons | Effort |
|------|------|--------|
| No library needed, native performance | Chrome-only (no Firefox/Safari support) | **Medium** |
| Very fast | Still experimental, API can change | |
| | No fallback for unsupported browsers | |
| | Insufficient for production POS requiring broad browser support | |

### Recommendation

**Approach 1 (html5-qrcode + Alpine component)** is recommended.

**Why**: For a minimarket POS, the primary barcode format is EAN-13 (standard in Latin America). `html5-qrcode` supports it well, has the largest community, and is the simplest to integrate with Alpine.js. The library works on both desktop (webcam) and mobile (phone camera), which matters if the POS is ever used from a tablet or phone.

**Implementation strategy**:
1. Add `html5-qrcode` as an npm dependency via Vite
2. Create `backend/resources/js/barcode-scanner.js` as a reusable Alpine component:
   - Expose `Alpine.data('barcodeScanner', ...)` with `start()`, `stop()`, and an `onScan` callback
   - Handle camera lifecycle (start/stop/cleanup)
   - Emit the decoded barcode string
3. Create a Blade component `resources/views/components/barcode-scanner.blade.php` that wraps the camera viewfinder and buttons
4. Integrate into POS checkout:
   - Add a **scan button** next to the search input (camera icon)
   - On click: show a modal with the camera viewfinder
   - On scan: close the modal, filter `$store.posStore.productos` by the barcode, auto-add if exact match, show results if ambiguous
5. Integrate into variant forms:
   - Add a small camera icon button next to the barcode `<input>`
   - On click: show a compact inline camera viewfinder
   - On scan: fill the input value and stop the camera

### Risks

| Risk | Severity | Mitigation |
|------|----------|------------|
| **Camera permissions**: First-time users may be confused by browser permission prompts | Medium | Show clear instructional text before activating camera; explain why camera access is needed |
| **HTTPS requirement**: `getUserMedia` only works on HTTPS (except localhost) | Medium | Ensure the production deployment uses HTTPS; local dev works on localhost |
| **Browser compatibility**: Safari on iOS has limited camera API support | Low-Medium | Test on iOS Safari; html5-qrcode handles most cases; fall back to manual input on failure |
| **Light conditions**: Minimarket lighting may affect scan accuracy | Low | Provide visual feedback in the viewfinder; allow manual retry; user can still type the barcode |
| **Mobile/tablet use**: Front camera vs back camera confusion | Low | Default to rear camera on mobile; let user toggle if needed |
| **Barcode format limitations**: Some products may use Code 128 or other formats | Low | html5-qrcode supports multiple formats; configure to scan all common POS formats |
| **Performance**: Camera streaming + real-time decoding may lag on slower devices | Low | Stop camera immediately after successful scan; destroy stream on modal close |
| **Barcode unique constraint**: Scanning existing barcode in variant form would fail validation | Low | Handle gracefully with error message (server already returns 422) |

### Ready for Proposal

**Yes** — the exploration is complete. The orchestrator can proceed to `sdd-propose`.

**Clarification needed from user before proposal**:
1. **Desktop-first or also mobile?** — Determines whether to optimize for back camera on phones. The current POS is desktop-only but tablet/mobile is mentioned as a future concern.
2. **Any specific barcode formats needed?** — EAN-13 covers most Latin American products, but some imported goods use UPC-A or Code 128.
3. **Scan button placement preference?** — Inline icon vs floating button vs modal trigger for both POS and forms?
4. **Physical scanner already in use?** — If they already have keyboard wedge scanners, the camera feature is additive, not the primary scan method. If not, camera is the only software-based option.
