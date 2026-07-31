# Propuesta: product-search

## Intent

Agregar búsqueda, filtrado y paginación a la página de productos del panel de administración. Hoy carga TODOS los productos sin filtros — no escala y dificulta encontrar productos específicos en catálogos medianos.

## Scope

### In Scope
- Input de búsqueda unificada por nombre, código interno y código de barras
- Select de filtro por categoría (dropdown `<select>`)
- Select de filtro por estado (activo / inactivo)
- Paginación a 100 productos por página con `$products->links()`
- Comportamiento inicial: muestra TODOS los productos al cargar
- Enfoque server-side via query params: `GET /products?q=&category_id=&status=&page=`

### Out of Scope
- Filtrado instantáneo Alpine (innecesario en tabla de gestión)
- Exportación CSV, acciones masivas, edición inline
- Filtros por marca, proveedor, rango de precio (diferidos)
- Livewire (nuevo paradigma no justificado para este cambio)

## Capabilities

### New Capabilities
None — la funcionalidad modifica el index existente de productos, no requiere una capability nueva.

### Modified Capabilities
- `admin-catalog-ui`: el index del módulo productos agrega búsqueda (nombre, código interno, barcode), filtro por categoría/estado y paginación de 100 registros. El spec actual solo describe "el index renderiza registros en tabla" sin mecanismos de filtrado. Se requiere delta spec.

## Approach

1. `ProductController@index`: recibir query params `q`, `category_id`, `status`; aplicar `when()` condicionales para cada filtro; cambiar `->get()` por `->paginate(100)`
2. `Product` model: agregar `scopeSearch($query, $q)` para centralizar lógica LIKE sobre 3 columnas
3. `index.blade.php`: formulario GET sobre la misma ruta con search input, category select, status select + botón "Limpiar" + `$products->links()`
4. Tests: Feature test con SQLite in-memory cubriendo search, filter, combinaciones y paginación

## Affected Areas

| Area | Impact | Files |
|------|--------|-------|
| ProductController | Modified | `app/Http/Controllers/ProductController.php` |
| Products index view | Modified | `resources/views/catalog/products/index.blade.php` |
| Product model | Modified | `app/Models/Product.php` (scope) |
| Tests | New | `tests/Feature/ProductSearchTest.php` |

## Risks

| Risk | Likelihood | Mitigation |
|------|------------|------------|
| Sin tests previos de productos | Medium | TDD: escribir test antes que implementación |
| LIKE %term% lento en catálogos grandes | Low | Fulltext index si escala; no blocker inicial |
| Categorías huérfanas si se eliminan | Low | `LEFT JOIN` o `whereNull`; clarificar en spec |

## Rollback Plan

Revertir cambios en `ProductController.php`, `index.blade.php`, `Product.php`. Eliminar `ProductSearchTest.php`.

## Dependencies

Ninguna. Sin nuevas dependencias npm, Composer ni rutas.

## Success Criteria

- [ ] Feature: búsqueda por nombre retorna coincidencias y excluye no coincidencias
- [ ] Feature: búsqueda por código interno y barcode retorna match exacto
- [ ] Feature: filtro por categoría y estado funciona individualmente
- [ ] Feature: combinación search + filtros funciona como intersección
- [ ] Feature: paginación retorna 100 productos + links de navegación
- [ ] Feature: sin parámetros muestra todos los productos (carga inicial)
