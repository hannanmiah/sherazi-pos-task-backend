# Solution Procedure & Reasoning

## 1) Baseline first (measure before changing)

I started by reading the required endpoints and mapping them to controllers/routes.  
Then I ran baseline checks and captured API metrics (query count + response time) using a small internal benchmark script against seeded data (`500` products, `200` orders).

Reasoning:

- Performance fixes should be validated with measurements, not assumptions.
- Baseline numbers make before/after comparisons objective.

## 2) Fix N+1 and payload size issues

### `GET /api/products`

- Replaced `Product::all()` + per-row relation access with eager loading: `with('category:id,name')`.
- Added pagination (`15` per page).
- Kept response mapping explicit to avoid leaking unnecessary fields.

Reasoning:

- Eager loading collapses hundreds of relation queries into one relation query.
- Pagination prevents unbounded response memory/time growth.

### `GET /api/orders`

- Replaced lazy relation access with eager-loaded customer + `withCount('items')`.
- Added pagination (`15` per page).

Reasoning:

- Avoids `customer` and `items` N+1 patterns.
- `withCount` delegates counting to SQL and avoids loading item collections per order.

### `GET /api/products/sales-report`

- Switched to `OrderItem`-driven query with eager-loaded `product`, `order`, and `order.customer`.
- Added pagination (`15` per page).

Reasoning:

- This removes nested N+1 traversal (`order -> items -> product`) and keeps report generation set-based.

## 3) Add cache with explicit invalidation

- Added `App\Cache\ApiCache` to centralize cache key strategy.
- Cached:
  - product index pages (`api:products:index:v{version}:page:{n}`)
  - dashboard payload (`api:products:dashboard`)
- Invalidation:
  - on `POST /api/products`
  - on `POST /api/orders`

Reasoning:

- Versioned page keys avoid costly wildcard cache clears (works with non-tag drivers like database cache).
- Explicit invalidation keeps reads fast while preserving correctness after writes.

## 4) Improve transaction safety and data integrity

### `POST /api/orders`

- Wrapped order creation in `DB::transaction(...)`.
- Used `lockForUpdate()` on product rows during stock checks.
- If any item is invalid/insufficient, request fails with validation error and transaction rolls back.
- Updated `sold_count` during successful item processing.

Reasoning:

- Prevents partial writes and race-condition overselling under concurrent requests.

## 5) Remove SQL injection risk

### `GET /api/orders/filter`

- Replaced raw SQL interpolation with validated status + Eloquent `where`.
- Kept pagination.

Reasoning:

- Validation + parameterized query builder removes injection vector while preserving behavior.

## 6) Move aggregates/sorting to DB

### Dashboard

- Replaced in-memory table loads (`all()->count()`, in-memory sort) with:
  - `count()`
  - `sum('total_amount')`
  - `orderByDesc('sold_count')->limit(5)`

Reasoning:

- Databases are optimized for aggregate/sort operations; this reduces memory pressure and query time.

## 7) Add missing indexes

Added migration `2026_03_14_000006_add_performance_indexes.php` for:

- `products.name`
- `products.sold_count`
- `orders.status`

Reasoning:

- Targets query patterns used by search/filter/sort endpoints.

## 8) Bonus features

### Sanctum protected route

- Installed Sanctum and published migration/config.
- Added token endpoints:
  - `POST /api/auth/token`
  - `DELETE /api/auth/token`
- Added protected route:
  - `GET /api/auth/me` with `auth:sanctum`
- Enabled token support via `HasApiTokens` on `User`.

Reasoning:

- Demonstrates token issuance, authenticated access, and token revocation with minimal surface area.

### API rate limiting

- Added named limiters in `AppServiceProvider`:
  - `api`: 120/min (authenticated), 60/min (guest)
  - `auth-token`: 10/min by IP
- Applied `throttle:api` to product/order routes.

Reasoning:

- Protects high-traffic routes and token endpoint from abuse while allowing higher limits for authenticated clients.

### Horizon

- Installed Horizon and scaffolded provider/config.
- Registered Horizon provider; dashboard routes available at `/horizon`.

Reasoning:

- Adds first-party queue observability and operational tooling.
- Note: running workers/monitoring in practice requires Redis-backed queue connection.

## 9) Verification performed

- `php artisan migrate:fresh --seed`
- Benchmarks captured (before, after cold, after warm cache)
- `php artisan route:list` checks for:
  - `api/auth/*`
  - `horizon*`
  - throttled product/order routes
- Sanctum flow smoke test:
  - token issuance success
  - protected route unauthorized without token
  - protected route success with Bearer token
- Formatting: `pint` on changed PHP files

Note:

- `php artisan test` currently fails because the repository has no `tests/` directory.  
  This is a pre-existing project baseline limitation, not introduced by these changes.
