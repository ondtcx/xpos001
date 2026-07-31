# Tasks: Product Search — Search, Filter & Pagination

## Review Workload Forecast

| Field | Value |
|-------|-------|
| Estimated changed lines | ~140–200 |
| 400-line budget risk | Low |
| Chained PRs recommended | Yes |
| Suggested split | PR 1 (backend) → PR 2 (view + tests) |
| Delivery strategy | force-chained |
| Chain strategy | feature-branch-chain |

Decision needed before apply: No
Chained PRs recommended: Yes
Chain strategy: feature-branch-chain
400-line budget risk: Low

### Suggested Work Units

| Unit | Goal | Likely PR | Notes |
|------|------|-----------|-------|
| 1 | `scopeSearch` + controller filter + paginate | PR 1 | base = `feature/product-search` tracker branch; backend functional |
| 2 | View (search form + pagination links) + feature tests | PR 2 | base = PR #1 branch; completes the feature with tests |

## Phase 1: Backend — Model Scope + Controller Filters

- [x] 1.1 Add `scopeSearch(Builder $query, string $term)` to `app/Models/Product.php` — LIKE on `name`, `internal_code`, `whereHas('variants', barcode LIKE)`
- [x] 1.2 Change `ProductController@index` signature to accept `Request $request`, inject `$categories` for the filter dropdown
- [x] 1.3 Apply `->when($request->q, ...)`, `->when($request->category_id, ...)`, `->when($request->status, ...)` conditionals in the query chain
- [x] 1.4 Replace `->get()` with `->paginate(100)->withQueryString()` in the controller
- [x] 1.5 Pass `$categories` (active only) and current `$request->query()` to the view

## Phase 2: Frontend — View + Pagination UI

- [x] 2.1 Add `<form method="GET">` above the table with search input (`q`), category `<select>`, status `<select>`, and "Limpiar" reset link
- [x] 2.2 Add `$products->links()` (Tailwind-styled pagination) below the table
- [x] 2.3 Wire existing `@forelse` / `@empty` to work with paginated `$products` collection

## Phase 3: Tests — Feature Test

- [x] 3.1 Create `tests/Feature/Catalog/ProductSearchTest.php` with `RefreshDatabase` and `actingAs` authenticated user
- [x] 3.2 Test: search by name (`q`) returns matching products only
- [x] 3.3 Test: search by internal_code returns matching products only
- [x] 3.4 Test: search by variant barcode returns parent product
- [x] 3.5 Test: category_id filter returns only products in that category
- [x] 3.6 Test: status filter returns only active/inactive/discontinued products
- [x] 3.7 Test: combined filters (q + category + status) apply AND logic
- [x] 3.8 Test: empty search term shows all products (no filter applied)
- [x] 3.9 Test: unmatched search shows empty state
- [x] 3.10 Test: pagination returns 100 per page, links rendered
