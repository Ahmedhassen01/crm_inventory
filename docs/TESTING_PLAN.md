# Step-by-Step Testing Plan

Use this plan to verify the complete Sales, Inventory & CRM ERP project from a clean checkout. Each phase has a command and an expected result.

> ⚠️ **Never run `migrate:fresh` against a database that contains real data.** Phases 6–8 use a disposable database.

---

## Phase 0 — Preflight

**Goal:** confirm the machine can run the application and the test suite.

1. Verify PHP and extensions:
   ```bash
   php -v
   php -m | grep -E 'pdo_mysql|pdo_sqlite|mbstring|openssl'
   ```
   Expected: PHP **8.3+** and all four extensions listed. If `pdo_sqlite` is missing:
   ```bash
   sudo apt-get install -y php8.5-sqlite3   # adjust the version to your PHP
   ```

2. Verify Composer, Node, and MySQL:
   ```bash
   composer --version
   node -v && npm -v
   mysqladmin -uroot ping
   ```
   Expected: commands succeed and MySQL reports `mysqld is alive`.

3. Install dependencies if needed:
   ```bash
   composer install
   npm install
   ```

---

## Phase 1 — Static Verification

**Goal:** catch syntax, routing, and style problems before running tests.

1. Validate Composer metadata:
   ```bash
   composer validate --no-check-publish
   ```

2. Lint PHP files:
   ```bash
   find app routes database tests -name '*.php' -print0 | xargs -0 -n1 php -l
   ```
   Expected: no `Parse error` output.

3. Confirm routes are registered:
   ```bash
   php artisan route:list
   ```
   Expected routes include:
   - `GET /`
   - `POST /sales`
   - `POST /customers/{customer}/assign`
   - `GET /api/v1/products`

4. Check code style:
   ```bash
   vendor/bin/pint --test app tests
   ```
   Expected: `passed`.

---

## Phase 2 — Database Preparation

**Goal:** prepare a disposable test database (do not touch production data).

1. Create the test database:
   ```bash
   mysql -uroot -e "CREATE DATABASE IF NOT EXISTS crm_inventory_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```

2. Confirm the application database is reachable (read-only check):
   ```bash
   php artisan migrate:status
   ```
   Expected: all migrations show `Ran`.

3. (Optional) Refresh a **local/demo** database only:
   ```bash
   php artisan migrate:fresh --seed
   ```

---

## Phase 3 — Automated Tests on SQLite (default)

**Goal:** run the fast, isolated suite.

1. Run:
   ```bash
   php artisan test
   ```
   Expected:
   ```
   Tests:    24 passed
   Assertions: 113
   ```

2. If a test fails, inspect the first failure only:
   ```bash
   php artisan test --stop-on-failure
   ```

---

## Phase 4 — Automated Tests on MySQL (production driver)

**Goal:** verify MySQL-specific behavior, including `lockForUpdate()`.

1. Run with environment overrides:
   ```bash
   DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
   DB_DATABASE=crm_inventory_test DB_USERNAME=root DB_PASSWORD= \
   php artisan test
   ```
   Expected: **24 passed / 113 assertions** again.

2. Why this matters: SQLite ignores row locks. MySQL executes the real `SELECT ... FOR UPDATE` used by `SaleController`.

---

## Phase 5 — Seeder Verification

**Goal:** confirm the demo dataset matches the README.

1. Seed a disposable database:
   ```bash
   mysql -uroot -e "CREATE DATABASE IF NOT EXISTS crm_inventory_seed"
   DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=crm_inventory_seed \
   DB_USERNAME=root DB_PASSWORD= php artisan migrate:fresh --seed --force
   ```

2. Inspect the data:
   ```bash
   DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=crm_inventory_seed \
   DB_USERNAME=root DB_PASSWORD= php artisan tinker --execute="
     echo 'branches=' . App\Models\Branch::count() . PHP_EOL;
     echo 'users=' . App\Models\User::count() . PHP_EOL;
     echo 'products=' . App\Models\Product::count() . PHP_EOL;
     echo 'inventories=' . App\Models\Inventory::count() . PHP_EOL;
     echo 'customers=' . App\Models\Customer::count() . PHP_EOL;
   "
   ```
   Expected: `branches=2`, `users=2`, `products=2`, `inventories=3`, `customers=2`.

3. Drop the disposable database:
   ```bash
   mysql -uroot -e "DROP DATABASE crm_inventory_seed"
   ```

---

## Phase 6 — REST API Smoke Test

**Goal:** confirm the third-party catalog endpoint.

1. Start the app (or use an already-running server):
   ```bash
   php artisan serve
   ```

2. Call the endpoint:
   ```bash
   curl -s http://127.0.0.1:8000/api/v1/products \
     -H "Accept: application/json" | python3 -m json.tool
   ```
   Expected shape:
   ```json
   {
     "status": "success",
     "data": [
       {
         "sku": "LAP-001",
         "product_name": "Pro Laptop",
         "price": 1200,
         "available_stock": 14
       }
     ]
   }
   ```

3. Verify aggregate stock manually:
   ```bash
   php artisan tinker --execute="
     \$p = App\Models\Product::where('sku', 'LAP-001')->first();
     echo \$p->inventories()->sum('stock_quantity') . PHP_EOL;
   "
   ```
   Expected: the same value as `available_stock`.

---

## Phase 7 — Web End-to-End Test (disposable database)

**Goal:** exercise the real browser flow: CSRF, session, form submit, stock deduction, KPI, and email.

1. Create and seed a disposable database:
   ```bash
   mysql -uroot -e "DROP DATABASE IF EXISTS crm_inventory_e2e; CREATE DATABASE crm_inventory_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=crm_inventory_e2e \
   DB_USERNAME=root DB_PASSWORD= php artisan migrate:fresh --seed --force
   ```

2. Start a separate server on port `8010`:
   ```bash
   DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=crm_inventory_e2e \
   DB_USERNAME=root DB_PASSWORD= php artisan serve --host=127.0.0.1 --port=8010
   ```

3. In another terminal, submit a sale with a CSRF token:
   ```bash
   cd /tmp
   rm -f cookies.txt
   TOKEN=$(curl -s -c cookies.txt http://127.0.0.1:8010/ \
     | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')

   curl -s -b cookies.txt -c cookies.txt -o /dev/null \
     -w "POST %{http_code} -> %{redirect_url}\n" \
     -X POST http://127.0.0.1:8010/sales \
     --data-urlencode "_token=$TOKEN" \
     --data-urlencode "customer_id=2" \
     --data-urlencode "branch_id=1" \
     --data-urlencode "product_id=1" \
     --data-urlencode "quantity=1" \
     --data-urlencode "user_id=1"

   curl -s -b cookies.txt http://127.0.0.1:8010/ \
     | grep -o 'Sale recorded successfully[^<]*'
   ```

4. Verify the database:
   ```bash
   php -r '
   $p = new PDO("mysql:host=127.0.0.1;dbname=crm_inventory_e2e", "root", "");
   echo "stock=" . $p->query("SELECT stock_quantity FROM inventories WHERE branch_id=1 AND product_id=1")->fetchColumn() . PHP_EOL;
   echo "kpi="   . $p->query("SELECT kpi_score FROM users WHERE id=1")->fetchColumn() . PHP_EOL;
   echo "sales=" . $p->query("SELECT COUNT(*) FROM sales")->fetchColumn() . PHP_EOL;
   '
   ```
   Expected:
   - `stock=9` (was 10)
   - `kpi=10` (was 0)
   - `sales=1`

5. Verify the invoice was logged:
   ```bash
   grep -i "invoice" storage/logs/laravel.log | tail -5
   ```
   Expected: an invoice entry from `crm-inverntory <hello@example.com>`.

6. Test the insufficient-stock path with `quantity=999`:
   ```bash
   TOKEN=$(curl -s -b cookies.txt -c cookies.txt http://127.0.0.1:8010/ \
     | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')

   curl -s -b cookies.txt -c cookies.txt -o /dev/null \
     -X POST http://127.0.0.1:8010/sales \
     --data-urlencode "_token=$TOKEN" \
     --data-urlencode "customer_id=2" \
     --data-urlencode "branch_id=1" \
     --data-urlencode "product_id=1" \
     --data-urlencode "quantity=999" \
     --data-urlencode "user_id=1"

   curl -s -b cookies.txt http://127.0.0.1:8010/ | grep -o 'Stock error[^<]*'
   ```
   Expected: `Stock error: Insufficient stock for this product at selected branch!` and no change to stock/sales/KPI.

7. Clean up:
   ```bash
   # stop the 8010 server (Ctrl+C in its terminal)
   mysql -uroot -e "DROP DATABASE crm_inventory_e2e"
   ```

---

## Phase 8 — Concurrency / Race-Condition Test (recommended)

**Goal:** prove the last unit cannot be oversold under parallel load.

1. Use a disposable MySQL database seeded with **one** unit of a product.
2. Fire 10–20 concurrent sale requests for that product (for example with `xargs -P` + `curl`, or `ab`/`k6`).
3. Expected:
   - Exactly **one** sale succeeds.
   - Stock ends at **0**, never negative.
   - The remaining requests return the stock error.

This is the strongest validation of the README's `lockForUpdate()` claim. It requires MySQL because SQLite serializes writes and ignores row locks.

---

## Phase 9 — Documentation & Cleanup

1. Update `docs/TEST_REPORT.md` with the date, environment, and results.
2. Confirm the README matches reality:
   - Seed names/branches/products.
   - Mailtrap environment variables (`MAIL_SCHEME`, not `MAIL_ENCRYPTION`).
   - Testing commands and expected counts.
3. Remove disposable databases:
   ```bash
   mysql -uroot -e "DROP DATABASE IF EXISTS crm_inventory_test; DROP DATABASE IF EXISTS crm_inventory_e2e"
   ```
4. Review and commit the working tree:
   ```bash
   git status
   git add app tests README.md docs database
   git commit -m "Add ERP test suite, fix mass-assignment/scope bugs, document verification"
   ```

---

## Sign-off Checklist

- [ ] PHP extensions present (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`)
- [ ] `composer install` and `npm install` complete
- [ ] `php -l` clean
- [ ] `php artisan route:list` shows all four application routes
- [ ] `vendor/bin/pint --test app tests` passes
- [ ] `php artisan test` → 24 passed / 113 assertions
- [ ] MySQL test run → 24 passed / 113 assertions
- [ ] Seeder counts match the README
- [ ] API returns `status: success` and correct aggregate stock
- [ ] E2E sale deducts stock, awards +10 KPI, sends/logs invoice
- [ ] E2E insufficient stock rolls back cleanly
- [ ] Concurrency test confirms no overselling (recommended)
- [ ] README and docs updated
- [ ] Disposable databases removed
- [ ] Changes committed
