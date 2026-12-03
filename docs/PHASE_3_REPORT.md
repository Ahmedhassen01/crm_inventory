# Phase 3 Delivery Report — Branch Operations, Purchasing & Partial Payments

**Date:** 2026-12-03  
**Status:** Complete and verified on SQLite (tests) and MySQL (additive migrations + live smoke test)

---

## 1. Scope Delivered

### Branch management

- Branch directory at `/branches` with search, stat cards and staff/stock/sales counts.
- Create and edit branches with name, unique code, address, phone, email and active state.
- Safe deletion guard: branches with staff, inventory, sales, purchase orders or transfers cannot be deleted; they can be deactivated instead.
- Branch-level activity logging for create, update and delete.

### Operational settings

- Admin settings screen at `/settings` covering company name, support email, invoice footer, inactive-customer window, low-stock threshold, default reorder level and ticket notifications.
- Settings are stored in a key/value `settings` table with typed helpers on `App\Models\Setting`.
- Low-stock thresholds, inactive-customer windows and default reorder levels now flow into the admin/manager dashboards, product catalog, inventory screen, customer filters, staff sales form and new inventory rows.

### Supplier directory

- Supplier list at `/suppliers` with search, active/inactive filter and purchase-order counts.
- Create and edit supplier records with contact person, email, phone, address, notes and active state.
- Admins and branch managers can manage suppliers; employees cannot.
- Supplier deletion is admin-only and blocked when purchase orders exist.

### Purchase orders

- Purchase order workspace at `/purchase-orders` with status filters, stat cards and outstanding value.
- Create and edit draft orders with multiple product lines, quantities and unit costs.
- Lifecycle actions: mark as ordered, receive into stock, and cancel.
- Receiving runs in a transaction and creates or increments branch inventory, using the default reorder level for new rows.
- Managers are restricted to their own branch for creation and visibility; received and cancelled orders cannot be re-received.

### Stock transfers

- Transfer workspace at `/stock-transfers` with status filters and pending/completed counts.
- Create a transfer between two active branches for a product and quantity.
- Source stock is validated up front and re-checked with a row lock when the transfer is completed.
- Completing a transfer atomically decrements the source branch and increments the destination branch.
- Managers can only transfer out of their own branch and can view transfers touching their branch.

### Partial payments and payment ledger

- Sales accept an optional `amount_paid` at the point of sale; leaving it blank records the sale as paid in full.
- Added a `sale_payments` ledger with amount, method, reference, receiver, paid-at timestamp and notes.
- Sale detail pages show payment history, invoice total, amount paid, balance due and a record-payment form.
- New `sales.payments.store` endpoint records later payments against the outstanding balance with overpayment protection.
- Invoices, sales lists and the customer portal display paid / partially paid / unpaid / refunded states.
- Existing sales were backfilled with a ledger entry so historical paid invoices show a consistent payment history.

### Customer self-service profile

- Customers can view and update their name, phone, address and city at `/customer/profile`.
- Sign-in email is read-only and support contact is prompted for email changes.

### Ticket email notifications

- New customer tickets email the configured support address.
- Customer-visible staff replies email the customer; internal notes never send email.
- Customer replies notify the support address.
- The settings toggle disables all ticket notification email, and mail failures are reported without breaking the request.

---

## 2. Database Additions

All migrations are additive; existing data was preserved.

```
branches
  + code (unique, nullable)
  + phone
  + email
  + is_active (default true)

settings
  id, key (unique), value, timestamps

suppliers
  id, name, contact_name, email, phone, address, notes, is_active, timestamps

purchase_orders
  id, supplier_id, branch_id, user_id, reference (unique),
  status, total_amount, ordered_at, received_at, notes, timestamps

purchase_order_items
  id, purchase_order_id, product_id, quantity, unit_cost, subtotal, timestamps

stock_transfers
  id, from_branch_id, to_branch_id, product_id, quantity,
  status, created_by, completed_at, notes, timestamps

sales
  + amount_paid (default 0, backfilled to total_amount)

sale_payments
  id, sale_id, amount, method, reference, received_by,
  paid_at, notes, timestamps
```

Migrations:

- `2026_12_03_000005_add_branch_fields_and_settings_table.php`
- `2026_12_03_000006_create_suppliers_table.php`
- `2026_12_03_000007_create_purchase_orders_tables.php`
- `2026_12_03_000008_create_stock_transfers_table.php`
- `2026_12_03_000009_add_amount_paid_and_sale_payments_table.php`
- `2026_12_03_000010_backfill_sale_payments.php`

---

## 3. Authorization Matrix

| Capability | Super Admin | Admin | Manager | Employee | Customer |
|---|---|---|---|---|---|
| Branches CRUD | ✅ | ✅ | ❌ | ❌ | ❌ |
| System settings | ✅ | ✅ | ❌ | ❌ | ❌ |
| Supplier directory | ✅ | ✅ | ✅ | ❌ | ❌ |
| Supplier delete | ✅ | ✅ | ❌ | ❌ | ❌ |
| Purchase orders | ✅ | ✅ | ✅ (own branch) | ❌ | ❌ |
| Stock transfers | ✅ | ✅ | ✅ (own branch source) | ❌ | ❌ |
| Record sale payment | ✅ | ✅ | ✅ (branch) | ✅ (own sales) | ❌ |
| Customer profile | — | — | — | — | ✅ (own) |
| Ticket email notifications | ✅ | ✅ | n/a | n/a | receives staff replies |

New policies: `BranchPolicy`, `SupplierPolicy`, `PurchaseOrderPolicy`, `StockTransferPolicy`. `SalePolicy` gained `recordPayment`. Policies are auto-discovered by Laravel.

---

## 4. Route Map (Phase 3)

| Method | URI | Name | Access |
|---|---|---|---|
| GET/POST/PUT/DELETE | `/branches/*` | `branches.*` | Admin |
| GET/PUT | `/settings` | `settings.edit/update` | Admin |
| GET/POST/PUT/DELETE | `/suppliers/*` | `suppliers.*` | Admin, Manager |
| GET/POST/PUT | `/purchase-orders/*` | `purchase-orders.*` | Admin, Manager (branch-scoped) |
| POST | `/purchase-orders/{order}/order` | `purchase-orders.order` | Admin, Manager (draft) |
| POST | `/purchase-orders/{order}/receive` | `purchase-orders.receive` | Admin, Manager (draft/ordered) |
| POST | `/purchase-orders/{order}/cancel` | `purchase-orders.cancel` | Admin, Manager (not received) |
| GET/POST | `/stock-transfers/*` | `stock-transfers.*` | Admin, Manager (branch-scoped) |
| POST | `/stock-transfers/{transfer}/complete` | `stock-transfers.complete` | Admin, Manager (source branch) |
| POST | `/stock-transfers/{transfer}/cancel` | `stock-transfers.cancel` | Admin, Manager (source branch) |
| POST | `/sales/{sale}/payments` | `sales.payments.store` | Admin, Manager, Employee (policy-scoped) |
| GET/PUT | `/customer/profile` | `customer.profile.edit/update` | Customer |

---

## 5. Security & Data Integrity

- Branch and supplier deletion guards preserve referential integrity and transaction history.
- Purchase order receiving and stock transfer completion run inside database transactions with row locks.
- Transfer requests validate source stock both on creation and completion, so concurrent activity cannot move more stock than exists.
- Managers cannot create purchase orders for, or transfer stock out of, another branch.
- Purchase order and transfer visibility is branch-scoped for managers.
- Employees and customers cannot access purchasing or transfer routes at all.
- `amount_paid` is validated server-side and cannot exceed the sale total; later payments cannot exceed the balance.
- Refunded sales reject new payments, and refunds continue to restore stock.
- Ticket notification mail failures are caught and reported; they never break the customer or staff request.
- Internal ticket notes never generate customer email.
- All new write actions are recorded in `activity_logs`.
- Invoice footers and company name on documents come from settings rather than hard-coded strings.

---

## 6. Verification

### Automated tests

```bash
php artisan test
```

Result: **97 tests, 511 assertions, all passing.**

New coverage in `PhaseThreeOperationsTest`:

- Admin branch CRUD; manager denied; branch-with-history deletion guard.
- Admin settings update and manager denial; settings values reflected in helpers.
- Manager supplier CRUD; employee denial.
- Purchase order create → order → receive adds branch stock; duplicate receive rejected.
- Manager purchase-order branch scoping and foreign-order visibility denial.
- Stock transfer create → complete moves stock; insufficient source stock rejected; manager source restriction.
- Partial payment at sale time creates a ledger row and balance; later payment completes the balance; overpayment rejected.
- Sale defaults to paid in full when no amount is supplied.
- Customer profile update.
- Ticket emails to support and customer; internal notes do not email; settings toggle disables notifications.

All Phase 1 and Phase 2 tests remain green.

### Frontend build

```bash
npm run build
```

Result: successful Vite build; no Tailwind CDN.

### MySQL verification

- Ran all six Phase 3 migrations against the live local MySQL database without dropping existing data.
- Ran the idempotent seeder: 7 users, 2 branches, 1 supplier, 1 draft purchase order and 7 settings rows.
- Backfilled the existing paid sale into the new payment ledger.
- Started the app against MySQL and verified HTTP responses:

| Role | Branches | Settings | Suppliers | Purchase orders | Stock transfers | Customer profile |
|---|---|---|---|---|---|---|
| Admin | 200 | 200 | 200 | 200 | 200 | 403 |
| Manager | 403 | 403 | 200 | 200 | 200 | 403 |
| Employee | 403 | 403 | 403 | 403 | 403 | 403 |
| Customer | 403 | 403 | 403 | 403 | 403 | 200 |

- Confirmed the admin purchase-order list renders the seeded `PO-000001`, settings render the seeded company name, the admin dashboard renders the new operations widgets, and the sale invoice shows amount paid, balance due and payment history.

### Code style

```bash
./vendor/bin/pint --dirty
```

Result: clean.

---

## 7. Known Limitations / Next Candidates

- Invoices remain printable HTML; PDF generation is still deferred because `barryvdh/laravel-dompdf` does not resolve under the current Laravel 13 dependency set.
- Partial refunds and line-level refunds are not implemented; refunds remain full-invoice only.
- Purchase orders have no approval workflow, partial receiving or supplier invoices/payables.
- Stock transfers move one product per record; bulk/multi-line transfers are not modeled.
- Email delivery is synchronous; a queue worker would improve resilience under SMTP latency.
- Product images, variants, barcodes, tax rates and saved report presets remain future work.
