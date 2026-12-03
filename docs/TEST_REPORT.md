# Test Report — Sales, Inventory & CRM ERP

**Date:** 2026-12-02  
**Project:** `crm-inventory`  
**Framework:** Laravel 13.22.0 · PHP 8.5.4 · MySQL 8.x · SQLite (tests)

---

## 1. Executive Summary

The documented features and business rules were verified with an automated test suite and a live HTTP end-to-end run.

| Area | Result |
|---|---|
| Automated suite (SQLite in-memory) | ✅ **24 tests, 113 assertions, 0 failures** |
| Automated suite (MySQL, production driver) | ✅ **24 tests, 113 assertions, 0 failures** |
| Live dashboard (`GET /`) | ✅ HTTP 200 |
| Live product API (`GET /api/v1/products`) | ✅ HTTP 200, valid JSON |
| Live sale flow (CSRF + session + form POST) | ✅ Stock deducted, sale created, KPI awarded, invoice logged |
| Live insufficient-stock flow | ✅ Rejected, transaction rolled back, no partial writes |
| Code style (`pint --test`) | ✅ Passed on changed files |

**Overall status: PASS** — the features described in the README work as documented after the fixes listed in §5.

---

## 2. Environment

| Item | Value |
|---|---|
| OS | Linux |
| PHP | 8.5.4 (CLI) |
| Laravel | 13.22.0 |
| Composer | 2.11.2 |
| Database (app) | MySQL `crm-inverntory` on `127.0.0.1:3306` |
| Database (tests) | SQLite `:memory:` (default) and MySQL `crm_inventory_test` |
| Mail (app) | `log` driver in `.env`; `array` driver in `phpunit.xml` |
| Test runner | PHPUnit 12.5.x |

### Environment issue found
`pdo_sqlite` was not installed, so the default test configuration could not run. It was installed with:

```bash
sudo apt-get install -y php8.5-sqlite3
```

This is an environment prerequisite, not an application defect. It is now documented in the README prerequisites.

---

## 3. Automated Test Coverage

The suite lives in `tests/` and uses `RefreshDatabase` for isolation.

| Test file | What it verifies | Result |
|---|---|---|
| `tests/Feature/SaleTest.php` | Sale creation, stock deduction, sale/sale-item totals, branch isolation, invoice email, KPI rules, insufficient/missing stock rollback, validation | ✅ 9 tests |
| `tests/Feature/ProductApiTest.php` | API status/shape, price, aggregate stock across branches, zero-stock product, empty catalog | ✅ 3 tests |
| `tests/Feature/DashboardTest.php` | Dashboard renders revenue, KPI leaderboard, lost-customer table, empty state | ✅ 2 tests |
| `tests/Feature/CustomerAssignmentTest.php` | Employee assignment, validation of `user_id`, unchanged state on failure | ✅ 3 tests |
| `tests/Feature/CustomerScopeTest.php` | 90-day inactive detection, `NULL` purchase history, configurable window, composability with other filters | ✅ 3 tests |
| `tests/Feature/SeederTest.php` | Seeded branches, users, products, inventories, customers, roles, assignment | ✅ 1 test |
| `tests/Feature/UserModelTest.php` | `role` and `kpi_score` mass assignment | ✅ 1 test |
| `tests/Feature/ExampleTest.php` | Home route responds successfully with migrations applied | ✅ 1 test |
| `tests/Unit/ExampleTest.php` | Base unit test | ✅ 1 test |

### Key assertions
- Selling 3 laptops at $1,200 deducts 3 units, creates a $3,600 sale and one sale item, updates `last_purchase_at`, and sends `InvoiceMail` to the customer.
- KPI is incremented by exactly **+10** only when the customer is inactive **and** assigned to an employee.
- Active customers, unassigned customers, and customers with a `NULL` history behave correctly.
- Insufficient stock and missing inventory rows produce an error, create no sale/sale-item, leave stock unchanged, and send no email.
- Stock changes are branch-isolated.
- The API sums inventory across branches and reports `0` for products with no inventory.
- The inactive scope composes correctly with `assigned_user_id` filters.

---

## 4. Live End-to-End Verification

A disposable database (`crm_inventory_e2e`) and a separate server (`127.0.0.1:8010`) were used so the main application data was not modified.

### Steps performed
1. Created `crm_inventory_e2e`.
2. Ran `php artisan migrate:fresh --seed --force` against it.
3. Started `php artisan serve --host=127.0.0.1 --port=8010`.
4. Loaded `/`, extracted the CSRF token from the sale form, and posted a sale through the real session/CSRF stack.
5. Repeated with an impossible quantity (`999`) to verify the failure path.
6. Stopped the server and dropped the database.

### Observed results

**Successful sale** (`customer_id=2`, `branch_id=1`, `product_id=1`, `quantity=1`, `user_id=1`):

| Check | Before | After |
|---|---|---|
| Main Branch laptop stock | 10 | **9** |
| Employee 1 KPI | 0 | **10** |
| `sales` rows | 0 | **1** |
| `sale_items` rows | 0 | **1** |
| Inactive customer `last_purchase_at` | 120 days ago | **now** |
| Flash message | — | `Sale recorded successfully & Email Invoice sent via Mailtrap!` |
| Mail transport | `log` | Invoice entry written to `storage/logs/laravel.log` |

**Insufficient stock** (`quantity=999`):

| Check | Result |
|---|---|
| HTTP response | `302` redirect back |
| Flash message | `Stock error: Insufficient stock for this product at selected branch!` |
| Stock | **9** (unchanged) |
| Sales count | **1** (unchanged) |
| KPI | **10** (unchanged) |

This confirms the `DB::transaction()` + `lockForUpdate()` path rolls back cleanly.

### API smoke test
`GET http://127.0.0.1:8000/api/v1/products` with `Accept: application/json` returned:

```json
{
  "status": "success",
  "data": [
    { "sku": "LAP-001", "product_name": "Pro Laptop", "price": 1200, "available_stock": 14 },
    { "sku": "MOU-002", "product_name": "Wireless Mouse", "price": 25.5, "available_stock": 50 }
  ]
}
```

The aggregate stock matched the live database (15 seeded laptops minus 1 previously sold = 14).

---

## 5. Findings and Fixes

| # | Severity | Finding | Fix |
|---|---|---|---|
| 1 | High | `Branch` had no `$fillable`; strict mass-assignment checks rejected `Branch::create()` used by the seeder. | Added `$fillable = ['name', 'address']` in `app/Models/Branch.php`. |
| 2 | High | `User` was missing `role` and `kpi_score` from `#[Fillable]`; the seeder's values were silently discarded (worked only because defaults matched). | Added both attributes to `#[Fillable]` in `app/Models/User.php`. |
| 3 | Medium | `Customer::scopeInactive()` used an ungrouped `orWhereNull()`, so combining it with another `where()` could return unrelated rows. | Wrapped the date/`NULL` conditions in a nested `where()` closure. |
| 4 | Medium | The default `ExampleTest` queried the database without `RefreshDatabase`, so `php artisan test` failed with `no such table: sales`. | Added `RefreshDatabase` to `tests/Feature/ExampleTest.php`. |
| 5 | Low | README seed summary listed old names (John Doe/Sarah Smith, Dhaka/Chittagong, Alice/Bob) that no longer match `DatabaseSeeder`. | Updated the README to the actual seeded data. |
| 6 | Low | README used `MAIL_ENCRYPTION=tls`, which Laravel 13 no longer reads (`config/mail.php` uses `MAIL_SCHEME`). | Updated the README to `MAIL_SCHEME=null` for Mailtrap port 2525. |
| 7 | Low | README contained real-looking Mailtrap credentials. | Replaced with placeholders. |
| 8 | Low | README described email as "queued", but the controller sends synchronously. | Corrected the wording to describe the actual synchronous dispatch. |

### Files changed
- `app/Models/Branch.php`
- `app/Models/Customer.php`
- `app/Models/User.php`
- `tests/Feature/ExampleTest.php`
- `README.md`
- `.env.example`
- `docs/TEST_REPORT.md`, `docs/TESTING_PLAN.md`
- New tests under `tests/Feature/` and `tests/Concerns/BuildsErpData.php`

---

## 6. Known Limitations and Recommendations

These are **not test failures**; they are production-readiness observations.

1. **Concurrency is not stress-tested.** The code uses `lockForUpdate()` inside `DB::transaction()`, and rollback behavior is verified. A true race test needs parallel requests against MySQL (e.g. 20 concurrent checkouts for the last unit). Recommend adding a staging load test.
2. **Email is sent inside the database transaction.** A mail failure rolls back the sale. For production, consider `DB::afterCommit()` plus a queued job so checkout is not blocked by SMTP latency.
3. **No authentication/authorization.** All web routes are public. Add auth and admin/employee role middleware before exposing the app.
4. **`APP_DEBUG=true` in `.env`.** Set `APP_DEBUG=false` in production.
5. **Hard-coded 90-day window.** The dashboard passes `90` explicitly. Consider moving it to `config/crm.php` or an environment variable.
6. **No pagination.** The dashboard loads all customers/products and the API returns the full catalog. Add pagination for large datasets.
7. **Untracked files.** `database/migrations/2026_11_28_000000_create_sessions_table.php`, `package-lock.json`, and the modified `DatabaseSeeder.php` should be committed.
8. **`.env.example` now defaults to MySQL and the `log` mailer.** Switch `MAIL_MAILER` to `smtp` and add Mailtrap credentials to deliver real invoices (see README).

---

## 7. Reproduce This Report

```bash
# 1. Install dependencies
composer install
npm install

# 2. Run the automated suite (SQLite)
php artisan test

# 3. Run against MySQL
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS crm_inventory_test"
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
DB_DATABASE=crm_inventory_test DB_USERNAME=root DB_PASSWORD= \
php artisan test

# 4. Check style
vendor/bin/pint --test app tests
```

Expected: **24 passing tests / 113 assertions** in both database runs, and a clean Pint result.
