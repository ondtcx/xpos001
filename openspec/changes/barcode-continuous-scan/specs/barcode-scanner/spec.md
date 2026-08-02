# Delta for Barcode Scanner

## ADDED Requirements

### Requirement: Scan Success Sound

The scanner MUST play a short beep only when a scan yields a successful action: POS exact-match auto-add, or variant-form input fill. A scan that does neither MUST NOT beep. The beep SHALL be a brief (~120 ms) ~1000 Hz tone with a fast gain envelope, synthesized with Web Audio. The AudioContext MUST be created/resumed inside the user gesture that opens the scanner.
(Why: audio confirms each add without leaving the camera view.)

#### Scenario: POS exact match beeps

- GIVEN the POS scanner is in continuous mode with `sound` enabled
- WHEN a barcode matching exactly one product is scanned
- THEN the product is added exactly once
- AND a single beep plays

#### Scenario: Variant form fill beeps

- GIVEN the variant form scanner is open with `sound` enabled
- WHEN a supported barcode is decoded
- THEN the barcode input is populated
- AND a single beep plays

#### Scenario: POS non-match does not beep

- GIVEN the POS scanner is in continuous mode with `sound` enabled
- WHEN a scanned barcode matches no product
- THEN no beep plays
- AND nothing is added to the cart

### Requirement: Continuous Scan Success Flash

In continuous mode, the scanner MUST show a brief (~300 ms) visual confirmation inside the modal whenever a product is auto-added.
(Why: beeps are easily missed in a noisy store.)

#### Scenario: Flash on auto-add

- GIVEN the POS scanner is open in continuous mode
- WHEN an exact-match barcode auto-adds a product
- THEN a brief visual flash appears inside the modal
- AND it disappears automatically

#### Scenario: No flash on non-add

- GIVEN the POS scanner is open in continuous mode
- WHEN a scanned barcode does not add a product
- THEN no flash is shown

### Requirement: Non-Match Keep-Scanning

In continuous mode, a scan that does not auto-add MUST NOT stop or pause the camera. The search filter SHALL update with the scanned value while scanning continues.
(Why: the next item scans immediately, without reopening.)

#### Scenario: Non-match keeps camera alive

- GIVEN the POS scanner is open in continuous mode
- WHEN a barcode matching no product is scanned
- THEN the camera keeps scanning without pause
- AND the search filter updates with the scanned value

## MODIFIED Requirements

### Requirement: Scanner Component

An Alpine.js component wrapping `html5-qrcode` MUST request camera permission, render a viewfinder modal, decode supported barcodes, fire a callback with the decoded value, and release camera resources on close. The component SHALL accept `continuous` and `sound` props, both defaulting to `false`. With `continuous=false` the modal MUST close after each decode; with `continuous=true` the modal MUST stay open and keep scanning.
(Previously: single close-after-scan behavior, no props.)

#### Scenario: Default mode — modal closes after decode

- GIVEN the scanner modal is open and camera permission is granted
- WHEN a supported barcode is decoded
- THEN the component fires the callback
- AND the modal closes

#### Scenario: Continuous mode — modal stays open

- GIVEN the scanner modal is open with `continuous=true`
- WHEN a supported barcode is decoded
- THEN the component fires the callback
- AND the modal stays open with the camera active

#### Scenario: Camera unavailable

- GIVEN the scanner modal is open
- WHEN the device has no camera or getUserMedia fails
- THEN the component SHALL display an error message
- AND manual entry remains available

#### Scenario: Permission denied

- GIVEN the scanner modal is open
- WHEN the user blocks camera permission
- THEN the component SHALL show a permission-denied message
- AND a retry/close button is available

#### Scenario: Scan timeout — no barcode detected

- GIVEN the scanner modal is open and the camera is active
- WHEN no barcode is detected after several seconds
- THEN the component SHOULD display a "keep trying" hint
- AND the modal stays open

### Requirement: POS Checkout Integration

The POS checkout MUST render the scanner with `continuous=true` and `sound=true`. On scan, the decoded value SHALL be fed into the existing product search. An exact single match MUST auto-add to cart exactly once, then the scanner MUST enter a cooldown (~1s) before accepting the next decode. A repeat scan of the same barcode MUST increment cart quantity.
(Previously: default close-after-scan, no continuous/sound options.)

#### Scenario: Exact single match — auto-add and keep scanning

- GIVEN the POS checkout is open and the cart is empty
- WHEN the user scans a barcode matching exactly one product
- THEN the product is added to the cart with quantity 1
- AND the search input shows the scanned barcode
- AND the scanner pauses briefly, then resumes with the modal open
- AND a beep and flash confirm the add

#### Scenario: Repeat scan increments quantity

- GIVEN the product is already in the cart with quantity 1
- WHEN the user scans the same barcode again after the cooldown
- THEN the cart quantity for that product increments by 1
- AND the modal stays open

#### Scenario: No match in catalog

- GIVEN the POS checkout is open
- WHEN the user scans a barcode matching no product
- THEN the system SHALL display "Product not found" feedback
- AND nothing is added to the cart

#### Scenario: Multiple products match the same barcode

- GIVEN the POS checkout is open
- WHEN the user scans a barcode matching more than one product
- THEN the system SHALL show the filtered product list
- AND the user selects which product to add manually

#### Scenario: No camera available

- GIVEN the POS checkout is open on a device without a camera
- WHEN the page loads
- THEN the scanner button SHOULD indicate the scanner is unavailable
- AND manual barcode entry continues to work

### Requirement: Variant Form Integration

The admin variant form MUST render the scanner with `sound=true` and without `continuous` (default `false`), so the modal MUST close after a successful scan. On successful scan, the decoded value MUST populate the barcode input field.
(Previously: no sound; close-after-scan implicit via default behavior.)

#### Scenario: Scan populates barcode field and closes

- GIVEN the admin is creating or editing a product variant
- WHEN the user scans a barcode via the scanner button next to the barcode input
- THEN the barcode input is populated with the decoded value
- AND a beep plays
- AND the modal closes

#### Scenario: Scanner dismissed without scan

- GIVEN the variant form is open with an empty barcode input
- WHEN the user opens the scanner and closes the modal without scanning
- THEN the barcode input remains unchanged
- AND the form stays in its previous state

## Testing Notes

JS camera/audio behavior is not unit-testable (no JS test runner); PHPUnit covers static plumbing only (props in x-data payload, POS has `continuous: true`, form does not, cooldown/pause symbols in JS). A manual device checklist (Android, iOS Safari, desktop) is a verify-phase deliverable: multi-scan without reopening, one add per decode, beep on success only, flash on add, teardown on close.
