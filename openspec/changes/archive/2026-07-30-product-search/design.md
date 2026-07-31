# Design: Product Search — Search, Filter & Pagination for Products Index

## Technical Approach

Server-side query params via existing `GET /products` route. `ProductController@index` reads `q`, `category_id`, `status`, `page` from the request and applies filters using Laravel's `when()` conditionals. A `scopeSearch` on the Product model centralizes the 3-column LIKE search (name, internal_code, barcode via variants). Pagination uses `->paginate(100)->withQueryString()`. The Blade view adds a `<form method="GET">` above the table and `$products->links()` below.

## Architecture Decisions

| Option | Tradeoffs | Decision |
|--------|-----------|----------|
| `LIKE %term%` vs `MATCH AGAINST` | LIKE is simpler, no schema changes; fulltext faster at scale but adds migration/index | `LIKE %term%` — no migration, matches existing codebase pattern |
| `scopeSearch` on model vs inline in controller | Scope is reusable and testable in isolation; inline keeps it local but adds controller logic | `scopeSearch($query, $term)` on Product — keeps controller lean |
| `whereHas` variants for barcode | Only viable approach since barcode lives on `ProductVariant`, not Product; no alternative | `whereHas('variants', fn($q) => $q->where('barcode', 'LIKE', ...))` |
| Paginate vs simplePaginate | `paginate(100)` includes total count for link generation; `simplePaginate` skips count for speed | `paginate(100)` — total count needed for proper pagination UI |
| `withQueryString()` | Preserves `q`, `category_id`, `status` across page navigation — required by spec | `->appends(request()->query())` via `withQueryString()` on the paginator |
| Form method GET vs POST | GET keeps filters bookmarkable and matches REST semantics for read-only filtering | GET — filters are read-only query params |

## Data Flow

```
Browser (GET /products?q=term&category_id=5&status=active&page=2)
    │
    ▼
web.php → ProductController@index(Request $request)
    │
    ├─ Product::query()
    │   ├─ ->with(['category', 'brand', 'variants'])
    │   ├─ ->when($request->q, scopeSearch)           ← name OR code OR barcode
    │   ├─ ->when($request->category_id, where clause) ← exact category match
    │   ├─ ->when($request->status, where clause)      ← exact status match
    │   ├─ ->orderBy('name')
    │   └─ ->paginate(100)->withQueryString()
    │
    ▼
index.blade.php
    ├─ <form> with q, category_id, status selects/inputs
    ├─ @forelse($products as $product) → table rows
    ├─ @empty → empty state
    └─ $products->links() → pagination
```

## File Changes

| File | Action | Description |
|------|--------|-------------|
| `app/Http/Controllers/ProductController.php` | Modify | Accept `Request` in `index()`, apply `when()` filters, change `->get()` to `->paginate(100)`. Inject `Category` list for the filter dropdown. |
| `app/Models/Product.php` | Modify | Add `scopeSearch(Builder $query, string $term)` — LIKE on `name`, `internal_code`, and `whereHas('variants', barcode LIKE)`. |
| `resources/views/catalog/products/index.blade.php` | Modify | Add GET form with search input, category `<select>`, status `<select>`, "Limpiar" button. Add `$products->links()` below the table. |
| `tests/Feature/Catalog/ProductSearchTest.php` | Create | Feature test covering all search, filter, pagination, and combination scenarios. |

## Interfaces / Contracts

### Product Model — Scope

```php
use Illuminate\Database\Eloquent\Builder;

public function scopeSearch(Builder $query, string $term): Builder
{
    return $query->where(function (Builder $q) use ($term) {
        $q->where('name', 'LIKE', "%{$term}%")
          ->orWhere('internal_code', 'LIKE', "%{$term}%")
          ->orWhereHas('variants', fn (Builder $v) =>
              $v->where('barcode', 'LIKE', "%{$term}%")
          );
    });
}
```

### Controller Signature Change

```php
// Before:
public function index(): View

// After:
public function index(Request $request): View
```

### Query Contract

| Param | Type | Source | Behavior |
|-------|------|--------|----------|
| `q` | `string|null` | Search input | LIKE %term% on name, internal_code, barcode |
| `category_id` | `int\|string\|null` | Category select | `where('category_id', $value)` |
| `status` | `string|null` | Status select | `where('status', $value)` |
| `page` | `int` | Pagination link | Built-in paginator param |
| Empty params | — | Initial load | Shows ALL products (current behavior) |

## Testing Strategy

| Layer | What | Approach |
|-------|------|----------|
| Unit | `scopeSearch` isolated | Directly call scope on query with known data, assert SQL bindings or result set (optional — covered by feature test) |
| Feature | Search by name/code/barcode | Create 10+ products with distinct names/codes/barcodes, assert only matches return |
| Feature | Category filter | Create products in 2 categories, assert filtering by each category works |
| Feature | Status filter | Create active + inactive + discontinued products, assert each status filter works |
| Feature | Combined filters | Search + category + status → assert intersection (AND logic) |
| Feature | Pagination | Create 150 products, assert page 1 has 100, page 2 has 50, links rendered |
| Feature | Empty search | Search term with no match shows empty state |
| Feature | No params (initial load) | Assert all products load when no query params sent |

All tests use `RefreshDatabase`, SQLite in-memory, authenticated user via `$this->actingAs(User::factory()->create())`.

## Migration / Rollout

No migration required. No feature flags. No data changes. Deploy as part of regular PR.

## Open Questions

- [ ] **Category dropdown**: show only active categories (`is_active = true`) or all? Spec says "All categories" plus specific categories — aligning with `create()` view which already filters `where('is_active', true)`.
