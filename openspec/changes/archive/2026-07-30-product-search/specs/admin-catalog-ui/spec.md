# Delta for admin-catalog-ui

## ADDED Requirements

### Requirement: Product Search — Unified Input

The products index MUST provide a search input that filters records by name, internal code, and barcode using `LIKE %term%`. Searching MUST narrow visible records server-side without adding new routes.

#### Scenario: Search by name returns matching products

- GIVEN 10 products exist, 3 with "Coca" in their name
- WHEN the operator types "Coca" in the search input
- THEN only the 3 matching products MUST appear

#### Scenario: Search by internal code returns exact match

- GIVEN a product with internal code "PROD-001" exists
- WHEN the operator types "PROD-001" in the search input
- THEN only that product MUST appear

#### Scenario: Search by barcode returns exact match

- GIVEN a product with barcode "7501234567890" exists
- WHEN the operator types "7501234567890" in the search input
- THEN only that product MUST appear

#### Scenario: Search with no match shows empty state

- GIVEN no product matches the search term "zzznotexist"
- WHEN the search runs
- THEN the list MUST show the empty state
- AND the empty state MUST include a call-to-action

#### Scenario: Empty search input shows all records

- GIVEN 150 products exist
- WHEN the operator clears the search input and submits
- THEN all 150 products MUST appear (paginated)

### Requirement: Product Filter — Category

The products index MUST provide a `<select>` dropdown to filter by category. Selecting a category MUST only show products in that category. An "All categories" option MUST clear the filter.

#### Scenario: Category filter narrows results

- GIVEN products exist in categories "Bebidas" and "Snacks"
- WHEN the operator selects "Bebidas"
- THEN only products in "Bebidas" MUST appear

#### Scenario: "All categories" shows all

- GIVEN a category filter is active
- WHEN the operator selects "All categories"
- THEN products from all categories MUST appear

### Requirement: Product Filter — Status

The products index MUST provide a `<select>` to filter by active/inactive status based on the product's active field. An "All statuses" option MUST clear the filter.

#### Scenario: Status filter shows only active products

- GIVEN active and inactive products exist
- WHEN the operator selects "Active"
- THEN only active products MUST appear

#### Scenario: Status filter shows only inactive products

- GIVEN active and inactive products exist
- WHEN the operator selects "Inactive"
- THEN only inactive products MUST appear

### Requirement: Product Pagination

The products index MUST paginate results at 100 per page using `->paginate(100)`. Pagination links MUST use `$products->links()` with the query string preserved across pages.

#### Scenario: More than 100 products shows pagination links

- GIVEN 150 products exist
- WHEN the products index renders
- THEN the first page MUST show 100 products
- AND pagination links MUST be visible

#### Scenario: Query params persist across page navigation

- GIVEN the operator searched "Coca" and is on page 1
- WHEN they navigate to page 2
- THEN the search term "Coca" MUST be preserved in the query string
- AND the results MUST still be filtered by "Coca"

### Requirement: Combined Filters

When search, category, and status filters are used together, they MUST apply as intersection (AND logic).

#### Scenario: Combined search + category + status returns intersection

- GIVEN products exist across categories and statuses
- WHEN the operator searches "Coca" with category "Bebidas" and status "Active"
- THEN only active products in "Bebidas" whose name/code/barcode matches "Coca" MUST appear

## MODIFIED Requirements

### Requirement: Index Lists Records

The index view MUST render the module's records in a list or table, each row providing an edit control. For the products index specifically, the view MUST additionally render a search input, category filter, status filter, and pagination controls as specified in the ADDED requirements above.
(Previously: "The index view MUST render the module's records in a list or table, each row providing an edit control.")

#### Scenario: Index renders one entry per record

- GIVEN the module has 5 records
- WHEN the index renders
- THEN the page MUST show 5 entries
- AND each MUST include a control that navigates to the edit form

#### Scenario: Zero records shows empty state

- GIVEN the module has 0 records
- WHEN the index renders
- THEN the list MUST NOT crash
- AND the page MUST show an empty state with a call-to-action
