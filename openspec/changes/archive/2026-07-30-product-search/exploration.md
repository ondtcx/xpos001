# Exploration: Product Search for /products Page

## Current State

The `/products` page (`catalog/products/index.blade.php`) is a **static server-rendered table** with no search, filtering, or pagination:

- **Controller** (`ProductController@index`): Runs `Product::with(['category', 'brand', 'variants'])->orderBy('name')->get()` — loads **ALL** products into memory with eager-loaded relationships, no filtering, no pagination.
- **View**: Plain Blade `@forelse` loop rendering a table with columns: Producto, Categoría, Marca, Estado, Variantes, Acciones (editar/variantes links).
- **Table columns**: Product name + internal code, category name, brand name, status, variant count, action links.
- **No Alpine.js** on this page currently — it's pure Blade + Tailwind.
- **No search bar, no category filter, no status filter, no pagination.**

The catalogs page exists under a `catalog/` view namespace, suggesting it's part of a wider catalog section alongside the POS's product catalog.

## Existing Search Patterns in the Codebase

The project has **three existing search patterns**:

1. **POS client-side filtering** (`pos-store.js` → `filteredProductos` getter): Filters pre-loaded product array by `nombre`, `codigo`, `barcode`, `categoria` using `String.includes()`. All data is serialized into `window.__POS_INITIAL_V2__` on page load. Works well for moderate catalog sizes (~hundreds).

2. **Sales server-side AJAX search** (`SaleController@search`): Receives `?q=`, queries via `LIKE %term%` on variant name, barcode, product name, internal_code. Returns JSON with `auto_select` boolean for exact barcode/code matches. Debounced from the sales create view.

3. **Customer server-side AJAX search** (`PosController@searchCustomers`): Receives `?q=`, queries via `LIKE %term%` on name/phone/document. Returns JSON results. Used by the POS checkout panel with debounced fetch.

## Affected Areas

| File | Why affected |
|------|-------------|
| `backend/app/Http/Controllers/ProductController.php` | `index()` method needs to accept and apply search/filter/pagination params |
| `backend/resources/views/catalog/products/index.blade.php` | Needs search bar, category dropdown, status filter UI, and pagination links |
| `backend/app/Models/Product.php` | May need a `scopeSearch()` or `scopeFilter()` for clean query building |
| `backend/routes/web.php` | Possibly needs a dedicated search JSON route (depends on approach) |
| `backend/resources/js/app.js` | Only if adding Alpine.js interaction to the products page |
| `backend/tests/Feature/` | Need new test(s) for product search/filter behavior |
| `openspec/specs/catalog/spec.md` | May need delta spec for the new requirement |

## Approaches

### 1. Server-side Search with Query Params (Recommended)

Add a search input, category select, and status select to the view. `ProductController@index` reads query params and applies WHERE clauses. Add pagination.

```
GET /products?q=coca&category_id=3&status=active&page=2
```

**Changes needed:**
- View: add form with inputs that submit via GET to the same route
- Controller: apply `where('name', 'LIKE', '%'.$q.'%')` (or internal_code), `where('category_id', $categoryId)`, `where('status', $status)`
- Switch from `->get()` to `->paginate(20)`
- View: add `$products->links()` for pagination
- Optionally add Alpine to clear filters or auto-submit, but NOT required

**Pros:**
- Simplest implementation, pure Laravel patterns
- URL state = search state (bookmarkable, shareable)
- Works without JavaScript
- Scales well to any catalog size via pagination
- Follows existing Laravel resource controller patterns
- No new routes or endpoints needed

**Cons:**
- Page reload on every filter change
- No instant search/live filtering without JS enhancement

**Effort: Low** (2-3 files, well-understood pattern)

### 2. Hybrid Alpine + AJAX Search

Add Alpine.js to the products page. Add a JSON search endpoint (or reuse the controller). Filters trigger debounced AJAX calls, results replace the table body.

**Changes needed:**
- New endpoint: `GET /products/search?q=&category_id=&status=` returning JSON
- Alpine component on the view with `x-data`, watch for input changes, `fetch` results
- Controller stays mostly the same, or split into `search()` method

**Pros:**
- No page reload, instant filter feedback
- Scales well (server-side filtering)
- Proven pattern in the codebase (sales search, customer search)

**Cons:**
- More complexity (new endpoint + JS glue)
- Two code paths for the same data (HTML page + JSON endpoint)
- Pagination more complex with AJAX

**Effort: Medium**

### 3. Client-side Alpine Filter (Like POS)

Embed all products as JSON in the page, use Alpine `x-data` with a reactive search/filter model and `x-for` to render the filtered table.

**Changes needed:**
- Add `window.__PRODUCTS_INITIAL__` JSON dump in the view
- Wrap the table in Alpine `x-data` with `search`, `categoryId`, `status` state
- Replace `@forelse` with `<template x-for="p in filteredProducts">`
- Computed `filteredProducts` getter in Alpine

**Pros:**
- Instant filtering, no page reload
- Consistent with POS pattern (same devs already know it)
- No server changes to index() method

**Cons:**
- ALL products loaded on every page visit (even if not shown)
- No pagination possible (client-side only)
- Doesn't scale well past ~500 products (DOM has all rows)
- Lo longer works without JS
- Need to duplicate POS filtering logic

**Effort: Low-Medium**

### 4. Livewire Component

Create a Livewire component for the products table with built-in search, filtering, and pagination. The project has Livewire 4 installed but not yet used.

**Changes needed:**
- New Livewire component: `php artisan make:livewire ProductTable`
- Inline component in the view
- Properties: `$search`, `$categoryId`, `$status`
- Render method with query builder + pagination

**Pros:**
- Stateful, no page reload
- Built-in pagination
- Real-time search (with `$this->resetPage()` on property change)
- Would be the first Livewire component, establishing a new pattern

**Cons:**
- First use of Livewire in the project — introduces a new paradigm
- Livewire 4 is less familiar than plain Laravel/Alpine
- More cognitive overhead for such a simple feature
- No immediate benefit over server-side for this use case

**Effort: Medium**

## Recommendation

**Approach 1: Server-side Search with Query Params** — it's the simplest, most maintainable, and highest-impact change for this page.

Rationale:
- The /products page is a **management table**, not a real-time selection widget. A page reload on filter is perfectly acceptable UX.
- It enables pagination, which the page critically lacks today.
- It uses pure Laravel patterns — no new paradigms, no duplicate code paths.
- The URL reflects state, enabling bookmarking and browser back/forward.
- It follows the resource controller contract (`index` is already a GET endpoint that naturally accepts query params).
- If the user later wants instant filtering, it's trivial to add Alpine on top of the same server-side endpoint (hybrid evolution).

## Risks

- **No existing product tests**: The project has 31 feature tests but none for products. We'll need to create test coverage for the search/filter behavior. This is a gap, not a blocker.
- **LIKE %term% performance**: With very large catalogs (10k+), `LIKE %search%` without a full-text index will slow down. For a minimarket POS this is unlikely, but worth noting. Could add a fulltext index later if needed.
- **Category/brand filter alignment**: The existing `category-selector` component in the rest of the app is an Alpine-powered visual selector (used in forms). We should use a simpler `<select>` for the index filter to keep it simple and consistent with the search form.

## Ready for Proposal

**Yes** — the exploration is complete, the approach is clear, and the scope is well-defined. Proceed to `sdd-propose` with **Approach 1 (server-side query params + pagination)**.

The proposal should include:
- Which searchable fields (name, internal_code)
- Which filterable dimensions (category, status, brand)
- Pagination size decision
- Whether to use `simplePaginate` vs `paginate`
- Testing strategy for the new search/filter behavior
