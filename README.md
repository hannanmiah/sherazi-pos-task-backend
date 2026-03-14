# 🧪 Sherazi IT — Senior Laravel Developer Interview Task

## ⏱ Time Limit: 2 Hours

---

## 📌 Task Overview

This Laravel project is a simplified **POS (Point of Sale) backend** for Sherazi IT.

The codebase has been **intentionally written with performance problems**.
Your job is to **identify all issues**, **fix them**, and **explain your decisions**.

---

## ⚙️ Setup Instructions

```bash
# 1. Clone / extract the project
cd sherazi-pos-task

# 2. Install dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate app key
php artisan key:generate

# 5. Configure your DB in .env
DB_DATABASE=sherazi_pos
DB_USERNAME=root
DB_PASSWORD=

# 6. Run migrations & seed (seeds 500 products, 200 orders — intentionally large)
php artisan migrate --seed

# 7. Make sure Redis is running
# Update .env: CACHE_DRIVER=redis, QUEUE_CONNECTION=redis

# 8. Start server
php artisan serve
```

---

## ✅ What You Must Fix

### 1. N+1 Query Problems
- `GET /api/products` — category loaded per product in a loop
- `GET /api/orders` — customer & items loaded per order in a loop
- `GET /api/products/sales-report` — nested N+1 (order → items → product)

### 2. Missing Caching
- `GET /api/products/dashboard` hits DB every request
- `GET /api/products` no cache layer
- Cache must **invalidate** when data changes

### 3. No Pagination
- `/api/products`, `/api/orders`, `/api/products/sales-report` return ALL records
- Add proper pagination (15 per page)

### 4. Database Indexing
- `products.name` — missing index (used in LIKE search)
- `orders.status` — missing index (used in WHERE filter)
- `products.sold_count` — missing index (used in ORDER BY)

### 5. No DB Transaction in Order Creation
- `POST /api/orders` — if one item fails, partial data is saved
- Wrap in `DB::transaction()`

### 6. SQL Injection Risk
- `GET /api/orders/filter?status=` — raw query with direct variable
- Fix using query bindings or Eloquent

### 7. Inefficient Counting & Aggregation
- `Product::all()->count()` — loads all rows into memory just to count
- Use `Product::count()` and `DB::` aggregates instead

---

## 📦 Deliverables

1. **GitHub repo** with clean, meaningful commits (not one giant commit)
2. **Before vs After** screenshot — show query count & response time using Laravel Debugbar or Telescope
3. **Short README section** — explain what you fixed and why

---

## 🎁 Bonus (If Time Allows)

- Add **Laravel Sanctum** authentication to protect routes
- Add **Redis-based session handling**
- Setup **Laravel Horizon** for queue monitoring
- Add **API rate limiting** per user

---

## 🎤 After Submission

You will have a **15-minute live Q&A** where you will be asked:
- Why did you choose this approach over alternatives?
- How would this scale to 100k+ products?
- What would you do differently if you had more time?

> ⚠️ **Screen recording (face + screen) of your full work session is mandatory.**
> Edited or paused recordings will not be accepted.

---

Good luck! 💪
— Sherazi IT Team

---

## ✅ Completed Optimization Summary

### What was fixed

- Removed N+1 queries:
  - `/api/products` now uses eager loading (`category`) + pagination.
  - `/api/orders` now uses eager loading (`customer`) + `withCount(items)` + pagination.
  - `/api/products/sales-report` now queries from `order_items` with eager-loaded `order.customer` and `product`, then paginates.
- Added caching:
  - `/api/products` page results are cached with versioned keys.
  - `/api/products/dashboard` response is cached.
  - Cache invalidation is wired on `POST /api/products` and `POST /api/orders`.
- Added pagination (`15` per page) to:
  - `/api/products`
  - `/api/orders`
  - `/api/products/sales-report`
- Added DB transaction safety:
  - `POST /api/orders` now runs inside `DB::transaction()`, with row-level product locking and validation failure rollback.
- Fixed SQL injection risk:
  - `/api/orders/filter` now validates status and uses Eloquent query builder (no raw string interpolation).
- Fixed aggregation inefficiency:
  - Dashboard now uses DB-level `count()`, `sum()`, and `orderByDesc()->limit()` instead of loading whole tables.
- Added missing indexes:
  - `products.name`
  - `products.sold_count`
  - `orders.status`

### Before vs After benchmark (SQLite + database cache driver)

Measured with an internal benchmark script against seeded data (500 products, 200 orders).

| Endpoint | Before (queries / ms) | After cold (queries / ms) | After warm (queries / ms) |
|---|---:|---:|---:|
| `/api/products` | `501 / 36.22` | `7 / 25.98` | `2 / 7.90` |
| `/api/orders` | `401 / 29.93` | `3 / 2.16` | `3 / 4.60` |
| `/api/products/sales-report` | `968 / 59.67` | `5 / 0.81` | `5 / 0.96` |
| `/api/products/dashboard` | `5 / 5.87` | `7 / 1.72` | `1 / 1.06` |

> Note: with `CACHE_STORE=database`, warm cache requests still do a lightweight cache table lookup, but avoid the expensive product/order/category aggregate queries.

### Bonus additions implemented

- **Laravel Sanctum**
  - Installed package and published config/migration.
  - Added token endpoints:
    - `POST /api/auth/token` (issues token, throttled by `auth-token`)
    - `DELETE /api/auth/token` (revokes current token)
  - Added protected route:
    - `GET /api/auth/me` with `auth:sanctum`
- **API rate limiting**
  - Added named limiters in `AppServiceProvider`:
    - `api`: `120/min` for authenticated users, `60/min` for guests (keyed by user id / IP)
    - `auth-token`: `10/min` by IP
  - Applied `throttle:api` to product/order API routes.
- **Laravel Horizon**
  - Installed package and scaffolded:
    - `app/Providers/HorizonServiceProvider.php`
    - `config/horizon.php`
  - Horizon routes are now registered (`/horizon` and `/horizon/api/*`).

#### How to use Sanctum token auth

```bash
curl -X POST http://127.0.0.1:8000/api/auth/token \
  -H "Accept: application/json" \
  -d "email=sanctum-demo@example.com&password=password123&device_name=cli"
```

Then call protected route:

```bash
curl http://127.0.0.1:8000/api/auth/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

#### Horizon note

Horizon requires a Redis-backed queue connection (`QUEUE_CONNECTION=redis`) to run workers/monitoring effectively.  
Start with:

```bash
php artisan horizon
```
