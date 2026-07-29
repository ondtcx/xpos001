# Barcode Scanner Specification

## Purpose

Camera-based barcode reader for POS checkout (product search/add-to-cart) and admin variant forms (barcode input). Decodes EAN-13, UPC-A, Code 128, Code 39 via `html5-qrcode`. Scanning feeds values into existing client-side search — manual entry unchanged.

## Requirements

### Requirement: Scanner Component

An Alpine.js component wrapping `html5-qrcode` MUST request camera permission, render a viewfinder modal, decode supported barcodes, fire a callback with the decoded value, and release camera resources on close.

#### Scenario: Happy path — scan decodes successfully

- GIVEN the scanner modal is open and camera permission is granted
- WHEN a supported barcode is held in front of the camera
- THEN the component decodes the value and fires the callback
- AND the modal closes

#### Scenario: Camera unavailable

- GIVEN the scanner modal is open
- WHEN the device has no camera or getUserMedia fails
- THEN the component SHALL display an error message
- AND the user can manually enter the barcode

#### Scenario: Permission denied

- GIVEN the scanner modal is open
- WHEN the user blocks camera permission
- THEN the component SHALL show a permission-denied message
- AND a retry/close button is available

#### Scenario: Scan timeout — no barcode detected

- GIVEN the scanner modal is open and camera is active
- WHEN no barcode is detected after several seconds
- THEN the component SHOULD display a "keep trying" hint
- AND the modal stays open

### Requirement: POS Checkout Integration

The POS checkout MUST provide a camera button near the search input that opens the scanner. On scan, the decoded value SHALL be fed into the existing product search. An exact single match MUST auto-add to cart. A repeat scan of the same barcode MUST increment cart quantity.

#### Scenario: Exact single match — auto-adds to cart

- GIVEN the POS checkout is open and the cart is empty
- WHEN the user scans a barcode that matches exactly one product
- THEN the product is added to the cart with quantity 1
- AND the search input shows the scanned barcode

#### Scenario: Repeat scan increments quantity

- GIVEN the product is already in the cart with quantity 1
- WHEN the user scans the same barcode again
- THEN the cart quantity for that product increments by 1

#### Scenario: No match in catalog

- GIVEN the POS checkout is open
- WHEN the user scans a barcode that matches no product
- THEN the system SHALL display "Product not found" feedback
- AND nothing is added to the cart

#### Scenario: Multiple products match the same barcode

- GIVEN the POS checkout is open
- WHEN the user scans a barcode that matches more than one product
- THEN the system SHALL show the filtered product list
- AND the user selects which product to add manually

#### Scenario: No camera available

- GIVEN the POS checkout is open on a device without a camera
- WHEN the page loads
- THEN the scanner button SHOULD indicate the scanner is unavailable
- AND manual barcode entry continues to work normally

### Requirement: Variant Form Integration

The admin variant form MUST provide a camera button next to the barcode input that opens the scanner. On successful scan, the decoded value MUST populate the barcode input field.

#### Scenario: Scan populates barcode field

- GIVEN the admin is creating or editing a product variant
- WHEN the user scans a barcode via the scanner button next to the barcode input
- THEN the barcode input is populated with the decoded value
- AND the modal closes

#### Scenario: Scanner dismissed without scan

- GIVEN the variant form is open with an empty barcode input
- WHEN the user opens the scanner and closes the modal without scanning
- THEN the barcode input remains unchanged
- AND the form stays in its previous state
