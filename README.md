# 🛒 Sales, Inventory & CRM ERP System

A robust, enterprise-grade Sales, Inventory Management, and Customer Relationship Management (CRM) platform built with **Laravel 13**, **MySQL**, and **Mailtrap SMTP**. Designed for multi-branch retail businesses to automate inventory control, track employee sales performance/KPIs, detect lost customers, and enable re-engagement workflows.

---

## 📋 Table of Contents
- [Features Checklist](#-features-checklist)
- [System Architecture & Database Schema](#-system-architecture--database-schema)
- [Technology Stack](#-technology-stack)
- [Prerequisites](#-prerequisites)
- [Installation & Setup Guide](#-installation--setup-guide)
- [Database Seeding](#-database-seeding)
- [Running the Application](#-running-the-application)
- [Testing & Verification](#-testing--verification)
- [E-Commerce Integration REST API](#-e-commerce-integration-rest-api)
- [Business Logic & Architectural Decisions](#-business-logic--architectural-decisions)
- [License](#-license)

---

## ✅ Features Checklist

### 1. Sales & Inventory Management
- [x] **Product Management:** Complete catalog management (Name, SKU, Price).
- [x] **Multi-Branch Inventory Control:** Track branch-specific stock quantities.
- [x] **Race-Condition-Safe Sales Processing:** Utilizes database pessimistic locking (`lockForUpdate()`) and atomic DB transactions to prevent stock overselling under high concurrency.
- [x] **Automated Stock Deduction:** Automatically deducts sold item quantities from the specific branch inventory upon completed sales.

### 2. Customer Relationship Management (CRM)
- [x] **Customer Purchase History:** Maintains purchase records and tracks `last_purchase_at` dates.
- [x] **Lost Customer Detection:** Identifies inactive customers who have not made a purchase within a configurable window (default: 90 days).
- [x] **Employee Assignment Workflow:** Allows administrators to assign inactive ("lost") customers to specific sales staff/employees for follow-up.
- [x] **Employee KPI Tracking:** When an assigned lost customer is re-engaged and completes a new purchase, the assigned employee's KPI score is automatically incremented (+10 points).

### 3. Bonus Features
- [x] **Multi-Branch Support:** Store locations and branch-isolated inventories.
- [x] **Email Notifications & Invoices:** Sends a branded invoice email to the customer when a sale is completed. Dispatch is synchronous through the configured mailer (Mailtrap SMTP, `log`, or `array` during tests).
- [x] **E-Commerce REST API:** Standardized JSON endpoint exposing product details and aggregate available stock across all branches for third-party platforms.

### 4. Authentication, Roles & Dashboards (Phase 1)
- [x] **Single Login Identity:** One `users` table powers staff and customer logins; customer accounts are linked to a CRM profile through `customers.user_id`.
- [x] **Role-Based Access Control:** Five roles — Super Admin, Administrator, Branch Manager, Sales Employee, and Customer — enforced by `role`, `permission`, and `active` middleware plus record-level policies.
- [x] **Public Customer Registration:** Customers can self-register; staff accounts are invitation-only and created by an administrator.
- [x] **Authentication Flows:** Login, logout, remember me, forgot/reset password, email verification, profile updates, password changes, and login rate limiting.
- [x] **Staff Invitations:** Admins invite staff by email with a signed, 7-day activation link.
- [x] **Role-Aware Dashboards:** Separate admin, branch-manager, sales-workspace, and customer-portal dashboards.
- [x] **Activity Log:** Authentication and staff-management actions are recorded in `activity_logs`.
- [x] **Professional UI System:** Blade component library, Tailwind CSS 4 via Vite, Alpine.js interactions, ApexCharts dashboards, and Inter typography.

### 5. Operations, Payments & Customer Portal (Phase 2)
- [x] **Product Catalog CRUD:** Search, filter, create, edit, activate/deactivate and safely delete products. Products with sales history are protected from deletion.
- [x] **Branch Inventory Management:** Per-branch stock levels with reorder thresholds, low/out-of-stock filters, and inline stock adjustments. Managers are restricted to their own branch.
- [x] **Customer Management:** Directory with engagement filters, branch-scoped visibility for managers, assignment-only visibility for employees, profiles, notes, assignment, and guarded deletion.
- [x] **Sales History & Invoices:** Searchable sales ledger, printable invoices, payment method/reference capture (cash, card, bank transfer, mobile money), and full refunds that restore stock.
- [x] **Reporting & CSV Export:** Date-range revenue, transactions, units sold, averages, refunds, payment mix, top products, employee performance, branch contribution, and CSV export.
- [x] **Support Tickets:** Customers open tickets and reply; admins/managers triage priority, status, ownership, internal notes, and customer-visible responses.
- [x] **Customer Portal:** Self-service purchase history, printable invoices and support conversations.

### 6. Branch Operations, Purchasing & Partial Payments (Phase 3)
- [x] **Branch Management:** Create, edit, deactivate and safely delete branches, with contact details, unique codes, and guards against deleting branches that still hold staff, stock or transaction history.
- [x] **Operational Settings:** Admin-managed company name, support email, invoice footer, inactive-customer window, low-stock threshold, default reorder level and ticket-notification toggle.
- [x] **Supplier Directory:** Searchable/filterable supplier records with contact details, notes, active state and purchase-order history protection.
- [x] **Purchase Orders:** Draft, order, receive and cancel replenishment orders; receiving a purchase order adds stock to the destination branch inside a transaction.
- [x] **Stock Transfers:** Request stock movements between branches and complete them to move inventory atomically; insufficient source stock is rejected.
- [x] **Partial Payments:** Record an amount paid at the point of sale and later payments against the balance, backed by a `sale_payments` ledger. Invoices show paid, partially paid, unpaid and refunded states.
- [x] **Customer Self-Service Profile:** Customers can maintain their own name, phone, address and city from the portal.
- [x] **Ticket Email Notifications:** New customer tickets notify the configured support address; staff replies notify the customer. Internal notes never trigger email and the toggle can disable notifications.
- [x] **Settings-Aware Dashboards:** Low-stock thresholds, inactive-customer windows and default reorder levels now flow from settings into dashboards, product, inventory and customer screens.

#### Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Super Admin | `superadmin@example.com` |
| Administrator | `admin@example.com` |
| Branch Manager | `manager@example.com` |
| Sales Employee | `employee@example.com` |
| Customer | `customer@example.com` |

#### Route map

| Area | Prefix | Allowed roles |
|---|---|---|
| Admin | `/admin/*` | Super Admin, Administrator |
| Manager | `/manager/*` | Super Admin, Administrator, Branch Manager |
| Sales workspace | `/staff/*` | Super Admin, Administrator, Branch Manager, Sales Employee |
| Catalog & inventory | `/products/*`, `/inventory` | Super Admin, Administrator, Branch Manager |
| Customers & sales | `/customers/*`, `/sales/*` | Staff (employees see only their own records; managers their branch) |
| Reports | `/reports`, `/reports/export` | Super Admin, Administrator, Branch Manager |
| Support desk | `/support/tickets/*` | Super Admin, Administrator, Branch Manager |
| Branches | `/branches/*` | Super Admin, Administrator |
| Settings | `/settings` | Super Admin, Administrator |
| Suppliers | `/suppliers/*` | Super Admin, Administrator, Branch Manager |
| Purchase orders | `/purchase-orders/*` | Super Admin, Administrator, Branch Manager (own branch) |
| Stock transfers | `/stock-transfers/*` | Super Admin, Administrator, Branch Manager (own branch as source) |
| Sale payments | `/sales/{sale}/payments` | Super Admin, Administrator, Branch Manager, Sales Employee (policy-scoped) |
| Customer portal | `/customer/*` | Customer |
| Shared auth | `/login`, `/register`, `/profile` | Guests / authenticated users |

---

## 🏗 System Architecture & Database Schema

```
+------------------+       +-------------------+       +------------------+
|      users       |       |     branches      |       |    customers     |
+------------------+       +-------------------+       +------------------+
| id               |       | id                |       | id               |
| name             |       | name              |       | name             |
| email            |       | address           |       | email            |
| role (5 roles)   |       +-------------------+       | phone            |
| status, branch   |                 |                 | last_purchase_at |
| kpi_score        |                 |                 | assigned_to_user |
+------------------+                 |                 | user_id (portal) |
         |                           |                 +------------------+
         |                           |                          |
         +-------------+   +---------+                          |
                       |   |                                    |
                       v   v                                    v
              +------------------+                     +------------------+
              |    inventories   |                     |      sales       |
              +------------------+                     +------------------+
              | id               |                     | id               |
              | branch_id        |                     | customer_id      |
              | product_id       |                     | user_id (seller) |
              | stock_quantity   |                     | branch_id        |
              +------------------+                     | total_amount     |
                       ^                               | status           |
                       |                               +------------------+
              +------------------+                              |
              |     products     |                              v
              +------------------+                     +------------------+
              | id               |                     |    sale_items    |
              | sku (UNIQUE)     |                     +------------------+
              | name             |                     | id               |
              | price            |                     | sale_id          |
              +------------------+                     | product_id       |
                                                       | quantity         |
                                                       | unit_price       |
                                                       +------------------+
```

---

## 🛠 Technology Stack

- **Backend:** Laravel 13 (PHP 8.3+)
- **Database:** MySQL 8.0+
- **Frontend:** Blade + Tailwind CSS 4 + Vite, Alpine.js, ApexCharts, Inter font
- **Authentication:** Laravel session auth, custom Blade controllers, native role/permission tables
- **Email Service:** Mailtrap SMTP (or `log` / `array`)
- **API Architecture:** RESTful JSON Endpoints (Laravel Sanctum available)

---

## ⚙️ Prerequisites

Before installing the project, make sure you have the following installed on your machine:
- [PHP >= 8.3](https://www.php.net/) (with `pdo_mysql`, `mbstring`, `openssl`; add `pdo_sqlite` to run the test suite)
- [Composer](https://getcomposer.org/)
- [MySQL Server](https://www.mysql.com/) or XAMPP / Laragon
- [Node.js & NPM](https://nodejs.org/)

---

## 🚀 Installation & Setup Guide

Follow these step-by-step instructions to set up the project locally:

### Step 1: Clone the Repository
```bash
git clone https://github.com/ahmedhassen01/crm-inventory
cd crm-inventory
```

### Step 2: Install PHP Dependencies
```bash
composer install
```

### Step 3: Configure Environment File
Create a copy of the `.env.example` file and name it `.env`:
```bash
cp .env.example .env
php artisan key:generate
```

### Step 4: Configure Database & Mailtrap in `.env`
Open your `.env` file and update your MySQL database connection parameters and Mailtrap credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_inventory_db
DB_USERNAME=root
DB_PASSWORD=your_password_here

MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=<your-mailtrap-username>
MAIL_PASSWORD=<your-mailtrap-password>
MAIL_SCHEME=null
```
*(Note: Create an empty database named `crm_inventory_db` in MySQL/phpMyAdmin before migrating).*

---

## 🗄 Database Seeding

Run database migrations along with the pre-configured seeders to populate realistic initial data (products, branches, employees, active & lost customers, and branch inventories):

```bash
php artisan migrate:fresh --seed
```

### Seeded Data Summary:
- **Roles:** Super Admin, Administrator, Branch Manager, Sales Employee, Customer.
- **Permissions:** 15 granular permissions grouped by dashboard, users, catalog, inventory, customers, sales, reports, settings, audit, and support.
- **Branches:** Main Branch (Jimma City), Westside Branch (Addis Ababa City)
- **Staff:** Ahmed Hassen (`ahmed@example.com`), Mossa Mohamed (`mossa@example.com`), plus the five demo accounts listed above.
- **Products:** Pro Laptop (`LAP-001`, $1,200.00), Wireless Mouse (`MOU-002`, $25.50)
- **Inventory:** 10 laptops + 50 mice at Main Branch, 5 laptops at Westside Branch
- **Customers:**
  - *Abdullahi Hassen:* Recent purchase (10 days ago)
  - *Said Ahmed (Inactive):* Inactive (> 120 days ago), assigned to employee **Ahmed Hassen** for re-engagement/KPI testing.
  - *Demo Customer:* Linked to the `customer@example.com` portal login.

---

## 💻 Running the Application

### 1. Build Frontend Assets
```bash
npm install
npm run build
```

For live asset recompilation during development, run `npm run dev` in a second terminal.

### 2. Start Local Development Server
```bash
php artisan serve
```
Access the application web interface at: **`http://127.0.0.1:8000`**. You will be redirected to `/login`; use one of the demo accounts above or register a new customer account.

### 3. Enable API Routes (Laravel 13 Setup)
If setting up API routes in Laravel 13 for the first time:
```bash
php artisan install:api
```

---

## 🧪 Testing & Verification

The project ships with an automated test suite covering the documented sales, inventory, CRM, KPI, email, and API behavior.

### Run the suite (SQLite in-memory, default)
```bash
php artisan test
```

Expected result: **83 tests, 405 assertions, all passing**.

### Run against MySQL (production driver)
Create a dedicated test database, then run the suite with environment overrides:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS crm_inventory_test"
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
DB_DATABASE=crm_inventory_test DB_USERNAME=root DB_PASSWORD= \
php artisan test
```

The suite uses `RefreshDatabase`, so the test database is migrated and reset automatically.

### What is covered
- Sale creation: stock deduction, sale/sale-item records, totals, branch isolation.
- Insufficient/missing stock: rejection, transaction rollback, no partial writes.
- CRM: inactive-customer detection (90-day window, `NULL` history), employee assignment, `last_purchase_at` updates.
- KPI escalation: +10 points only for inactive customers that are assigned to an employee.
- Invoice email: sent to the customer after a successful sale.
- REST API: aggregate stock across branches, prices, zero-stock products, empty catalog.
- Dashboard: revenue, KPI leaderboard, lost-customer table, empty-state rendering.
- Authentication: customer registration, role-based login redirects, suspended accounts, logout.
- RBAC: every role against protected routes, guest redirects, suspended-session handling, employee assignment denial.
- Staff management: admin invitations, signed invitation acceptance, role/status updates, self-deletion protection.
- Catalog and inventory: product CRUD, validation, deletion guards, stock adjustment, branch restrictions and low/out filters.
- Customers: CRUD, manager/employee scoping, portal-record access, deletion guards.
- Sales: payment capture, role-scoped ledger and invoice access, refunds with stock restoration, admin-only refunds.
- Reports: role access, period totals, payment mix and CSV export.
- Support: customer ticket creation, ownership isolation, staff triage/replies, internal notes, branch scoping and reopening.
- Customer portal: purchase isolation, printable invoices and ticket pages.
- Seeder and model integrity (mass assignment, composable inactive scope).

Full results and reproduction steps: [`docs/TEST_REPORT.md`](docs/TEST_REPORT.md) and [`docs/TESTING_PLAN.md`](docs/TESTING_PLAN.md).

---

## 🔌 E-Commerce Integration REST API

The system provides a RESTful API for third-party e-commerce platforms to fetch available inventory and pricing.

### Get Product Catalog & Stock
- **Endpoint:** `GET /api/v1/products`
- **Method:** `GET`
- **Header:** `Accept: application/json`

#### Example Response:
```json
{
  "status": "success",
  "data": [
    {
      "sku": "LAP-001",
      "product_name": "Pro Laptop",
      "price": 1200,
      "available_stock": 15
    },
    {
      "sku": "MOU-002",
      "product_name": "Wireless Mouse",
      "price": 25.5,
      "available_stock": 50
    }
  ]
}
```

---

## 🧠 Business Logic & Architectural Decisions

1. **Race-Condition & Concurrency Safety:**
   During sales transactions, inventory records are locked using `lockForUpdate()` within an atomic `DB::transaction()`. This guarantees that simultaneous checkout attempts for limited stock items will never produce negative inventory values.
2. **Automated KPI Escalation:**
   When a sale is recorded, the system checks whether the customer was classified as inactive (`last_purchase_at` > 90 days ago or `NULL`). If an inactive customer was assigned to an employee and makes a new purchase, the assigned staff member receives **+10 KPI score points** instantly.
3. **Flexible Date Casting:**
   The `Customer` model explicitly casts `last_purchase_at` to `datetime`, enabling seamless Carbon date formatting and `diffForHumans()` human-readable time elapsed calculations.
4. **Composable Inactive Scope:**
   `Customer::inactive()` wraps its date and `NULL` conditions in a nested `where()` group, so it can be safely combined with other filters (for example, "inactive customers assigned to employee X") without leaking unrelated rows.
5. **Explicit Mass Assignment:**
   Every model declares its `$fillable` attributes. This keeps seeders and tests working under strict mass-assignment checks and prevents unintended attribute writes.

---

## 📄 License

This project is open-source software licensed under the [MIT license](HTTPS://opensource.org/licenses/MIT).
