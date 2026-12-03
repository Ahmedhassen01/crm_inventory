# Phase 2 Delivery Report — Operations, Payments, Reporting & Customer Portal

**Date:** 2026-12-03  
**Status:** Complete and verified on SQLite (tests) and MySQL (additive migration + live smoke test)

---

## 1. Scope Delivered

### Product catalog

- Searchable/filterable catalog at `/products` (name, SKU, category, active state).
- Create, edit, activate/deactivate and delete products.
- SKU uniqueness and price validation.
- Deletion guard: products referenced by sale lines cannot be deleted.
- Aggregate available stock across branches on the catalog list.

### Branch inventory

- Per-branch stock dashboard at `/inventory`.
- Inline stock-quantity and reorder-level editing with `updateOrCreate` semantics.
- Filters for low stock and out of stock.
- Stat cards for units on hand, tracked products, low stock and out of stock.
- Manager access is restricted to their own branch; admins can switch branches.

### Customer management

- Directory at `/customers` with search, engagement and assignment filters.
- Create/edit profiles with phone, address, city and internal notes.
- Customer detail page with spend, purchase count, engagement state, assignment form, invoice history and recent support.
- Admins see all customers, managers see their branch plus unassigned customers, employees see only assigned customers.
- Customers with sales or support history cannot be deleted.

### Sales, invoices and manual payments

- Sales ledger at `/sales` with search, date range, status, payment method and branch filters.
- Payment method capture: cash, card, bank transfer, mobile money, plus an optional reference.
- Printable invoice view shared by staff and the customer portal.
- Full refunds by admins only: restores branch stock, records refund amount/time and marks the invoice refunded.
- Duplicate refunds are rejected.

### Reporting

- `/reports` with date-range and branch filters.
- Revenue, transaction count, units sold, average sale and refunded amount.
- Daily revenue chart, top products, payment mix, employee performance and branch contribution.
- CSV export at `/reports/export` respecting the same filters and role scoping.

### Support tickets

- Customer portal ticket list, creation form, conversation view, replies and close/reopen.
- Staff support desk at `/support/tickets` with status/priority filters and stat cards.
- Staff can reply, add internal notes (admins), change status/priority and assign owners.
- Managers only see tickets for their branch customers or tickets assigned to them.
- Customers only see their own tickets and never see internal notes.

### Customer portal

- `/customer/purchases` and `/customer/purchases/{sale}` for purchase history and printable invoices.
- `/customer/tickets/*` for support conversations.
- Dashboard and sidebar links updated for the new portal areas.

---

## 2. Database Additions

All migrations are additive; existing data was preserved.

```
products
  + description, category, is_active

inventories
  + reorder_level (default 5)

customers
  + address, city, notes

sales
  + payment_method (default cash)
  + payment_reference
  + status (completed | refunded)
  + refund_amount (default 0)
  + refunded_at
  + notes

support_tickets
  id, customer_id, created_by, assigned_to, subject, body,
  status, priority, resolved_at, timestamps

support_ticket_replies
  id, support_ticket_id, user_id, body, is_internal, timestamps
```

Migrations:

- `2026_12_03_000001_add_catalog_fields_to_products_and_inventories.php`
- `2026_12_03_000002_add_payment_and_status_fields_to_sales_table.php`
- `2026_12_03_000003_add_profile_fields_to_customers_table.php`
- `2026_12_03_000004_create_support_tickets_tables.php`

---

## 3. Authorization Matrix

| Capability | Super Admin | Admin | Manager | Employee | Customer |
|---|---|---|---|---|---|
| Products CRUD | ✅ | ✅ | ✅ | ❌ | ❌ |
| Inventory management | ✅ | ✅ | ✅ (own branch) | ❌ | ❌ |
| Customer directory | ✅ | ✅ | ✅ (branch + unassigned) | ✅ (assigned only) | ❌ |
| Customer create/edit/delete | ✅ | ✅ | ✅ (scoped) | ❌ | ❌ |
| Sales ledger | ✅ | ✅ | ✅ (branch) | ✅ (own) | ❌ |
| Refund sale | ✅ | ✅ | ❌ | ❌ | ❌ |
| Reports / CSV | ✅ | ✅ | ✅ (branch) | ❌ | ❌ |
| Support desk | ✅ | ✅ | ✅ (branch) | ❌ | ❌ |
| Customer purchases | — | — | — | — | ✅ (own) |
| Customer tickets | — | — | — | — | ✅ (own) |

New policies: `ProductPolicy`, `InventoryPolicy`, `SupportTicketPolicy` (auto-discovered by Laravel). Existing `CustomerPolicy` and `SalePolicy` were extended for branch scoping and refunds.

---

## 4. Route Map (Phase 2)

| Method | URI | Name | Access |
|---|---|---|---|
| GET/POST/PUT/DELETE | `/products/*` | `products.*` | Admin, Manager |
| GET/POST | `/inventory` | `inventory.index/update` | Admin, Manager (branch-scoped) |
| GET | `/customers` | `customers.index` | Admin, Manager, Employee |
| GET | `/customers/{customer}` | `customers.show` | Admin, Manager, Employee (policy-scoped) |
| GET/POST/PUT/DELETE | `/customers/create`, `/customers/{customer}/edit`, `/customers` | `customers.create/store/update/destroy` | Admin, Manager |
| POST | `/customers/{customer}/assign` | `customers.assign` | Admin, Manager |
| GET | `/sales`, `/sales/{sale}` | `sales.index/show` | Admin, Manager, Employee (policy-scoped) |
| POST | `/sales` | `sales.store` | Admin, Manager, Employee |
| POST | `/sales/{sale}/refund` | `sales.refund` | Admin |
| GET | `/reports`, `/reports/export` | `reports.index/export` | Admin, Manager |
| GET | `/support/tickets`, `/support/tickets/{ticket}` | `tickets.index/show` | Admin, Manager |
| POST | `/support/tickets/{ticket}/reply` | `tickets.reply` | Admin, Manager |
| PUT | `/support/tickets/{ticket}` | `tickets.update` | Admin, Manager |
| GET | `/customer/purchases`, `/customer/purchases/{sale}` | `customer.purchases.*` | Customer |
| GET/POST | `/customer/tickets/*` | `customer.tickets.*` | Customer |

---

## 5. Security & Data Integrity

- Manual payments only; no gateway or card data is stored.
- Refunds run in a transaction and restore stock at the original branch.
- Sale totals come from server-side product prices, never from request input.
- Stock checks use `lockForUpdate()` inside the existing sale transaction.
- Managers cannot read or write another branch's inventory, sales, customers or tickets.
- Employees can only view their own sales and assigned customers.
- Customers cannot access staff pages, other customers' purchases or other tickets.
- Internal ticket notes are filtered out of the customer conversation view.
- Product/customer deletion guards preserve referential integrity.
- All new write actions are recorded in `activity_logs`.
- Print CSS hides navigation and controls from invoices.

---

## 6. Verification

### Automated tests

```bash
php artisan test
```

Result: **83 tests, 405 assertions, all passing.**

New coverage:

- `ProductManagementTest` — CRUD, manager access, validation, deletion guard.
- `InventoryManagementTest` — admin adjustment, manager branch restriction, employee denial, low/out filters.
- `CustomerManagementTest` — CRUD, manager/employee scoping, portal denial, deletion guard.
- `SaleManagementTest` — payment capture, ledger scoping, invoice access, refund + stock restoration, admin-only refunds.
- `ReportsTest` — role access, period totals, CSV export.
- `SupportTicketTest` — customer creation, ownership isolation, staff triage/replies, internal notes, branch scoping, reopen.
- `CustomerPortalTest` — purchase isolation, invoice rendering, ticket pages and replies.

### Frontend build

```bash
npm run build
```

Result: successful Vite build; no Tailwind CDN.

### MySQL verification

- Ran the four additive migrations against the live local database without dropping existing records.
- Seeded demo data and roles/permissions remained intact.
- Started the app against MySQL and verified HTTP responses:

| Role | Pages checked | Result |
|---|---|---|
| Admin | dashboard, products, product create, inventory, customers, sales, invoice, reports, support, users | all 200 |
| Manager | dashboard, products, inventory, customers, sales, reports, support | all 200; admin area 403 |
| Employee | workspace, customers, sales | 200; products/reports/support 403 |
| Customer | dashboard, purchases, tickets, new ticket | all 200; staff pages 403 |

- Created a live demo support ticket through the customer portal, replied as admin, and confirmed the reply appears in the customer view.

### Code style

```bash
./vendor/bin/pint app tests database
```

Result: clean.

---

## 7. Known Limitations / Phase 3 Candidates

- Payments are recorded as paid-in-full; partial payments, refunds of individual lines and payment receipts are not implemented.
- Invoices are printable HTML; PDF generation is still deferred because `barryvdh/laravel-dompdf` does not resolve under the current Laravel 13 dependency set.
- Reports aggregate in PHP/SQL but have no scheduled email delivery or saved report presets.
- Inventory has no purchase-order, stock-transfer or supplier module yet.
- Customer portal support has no email notifications on ticket replies yet.
- Product images, variants, barcodes and tax rates are not modeled.
- Branch CRUD and system settings remain Phase 3 work.
