# Phase 1 Delivery Report — Authentication, RBAC & Role-Aware Dashboards

**Date:** 2026-12-02  
**Status:** Complete and verified on SQLite (tests) and MySQL (migrated + seeded live database)

---

## 1. Scope Delivered

### Phase 0 — Foundation

- Installed frontend tooling: Alpine.js, ApexCharts, Inter variable font, `@tailwindcss/forms`.
- Built a Tailwind CSS 4 design system with brand tokens, card/table/sidebar utilities, and responsive layouts.
- Removed the Tailwind CDN dependency from the dashboard; all assets now build through Vite.
- Added a reusable Blade component library:
  - `x-ui.button`, `x-ui.card`, `x-ui.stat-card`, `x-ui.input`, `x-ui.select`,
    `x-ui.textarea`, `x-ui.checkbox`, `x-ui.badge`, `x-ui.alert`,
    `x-ui.page-header`, `x-ui.empty-state`
  - `x-icon` inline SVG icon set
- Added the app shell: sidebar, topbar, user menu, flash messages, mobile drawer, breadcrumbs/page headers.
- Added the auth shell with a split brand/form layout.

### Phase 1 — Authentication & RBAC

- Native role/permission implementation (Spatie packages do not yet support Laravel 13 in this environment).
- Expanded `users` with `phone`, `status`, `branch_id`, `employee_code`, `avatar_path`, `last_login_at`, `email_verified_at`, and soft deletes.
- Added `roles`, `permissions`, `role_user`, `permission_role`, and `activity_logs` tables.
- Linked customer portal accounts through `customers.user_id` (nullable, unique).
- Seeded five roles, fifteen permissions, and five demo accounts.
- Implemented:
  - Customer self-registration (always role `customer`).
  - Login with rate limiting and role-based redirects.
  - Logout with session invalidation.
  - Forgot/reset password.
  - Email verification notice and resend flow.
  - Profile and password updates.
  - Staff invitations with signed, 7-day links.
  - Admin staff management (invite, edit role/branch/status, resend, remove).
  - Activity logging for auth and staff actions.

---

## 2. Role Matrix

| Capability | Super Admin | Admin | Manager | Employee | Customer |
|---|---|---|---|---|---|
| Admin dashboard | ✅ | ✅ | ❌ | ❌ | ❌ |
| Manager dashboard | ✅ | ✅ | ✅ | ❌ | ❌ |
| Sales workspace | ✅ | ✅ | ✅ | ✅ | ❌ |
| Customer portal | ❌ | ❌ | ❌ | ❌ | ✅ |
| Manage users | ✅ | ✅ | ❌ | ❌ | ❌ |
| Assign customers | ✅ | ✅ | ✅ (own branch) | ❌ | ❌ |
| Record sales | ✅ | ✅ | ✅ (own branch) | ✅ (self only) | ❌ |
| View own profile | ✅ | ✅ | ✅ | ✅ | ✅ |

Middleware: `auth`, `active`, `role:...`, `permission:...`  
Policies: `UserPolicy`, `CustomerPolicy`, `SalePolicy`

---

## 3. Route Map

| Method | URI | Name | Access |
|---|---|---|---|
| GET | `/` | `dashboard` | Public (redirects authenticated users) |
| GET/POST | `/login` | `login` | Guest |
| GET/POST | `/register` | `register` | Guest |
| GET/POST | `/forgot-password` | `password.request` / `password.email` | Guest |
| GET/POST | `/reset-password/{token}` | `password.reset` / `password.store` | Guest |
| GET/POST | `/invitation/{user}` | `invitation.accept` / `invitation.store` | Signed URL |
| POST | `/logout` | `logout` | Authenticated |
| GET | `/admin/dashboard` | `admin.dashboard` | Super Admin, Admin |
| GET/POST/PUT/DELETE | `/admin/users/*` | `admin.users.*` | Super Admin, Admin |
| GET | `/manager/dashboard` | `manager.dashboard` | Super Admin, Admin, Manager |
| GET | `/staff/dashboard` | `staff.dashboard` | Super Admin, Admin, Manager, Employee |
| GET | `/customer/dashboard` | `customer.dashboard` | Customer |
| GET/PATCH/PUT | `/profile/*` | `profile.*` | Authenticated |
| POST | `/sales` | `sales.store` | Staff roles |
| POST | `/customers/{customer}/assign` | `customers.assign` | Super Admin, Admin, Manager |

---

## 4. Database Additions

```
users
  + email_verified_at, phone, status, branch_id, employee_code,
    avatar_path, last_login_at, deleted_at
  role changed from enum(admin, employee) to string

customers
  + user_id (nullable, unique, FK -> users)

roles               id, name, label, description, timestamps
permissions         id, name, label, group, timestamps
role_user           role_id, user_id
permission_role     permission_id, role_id
password_reset_tokens
activity_logs       user_id, action, subject_type, subject_id,
                    description, properties, ip_address, user_agent
```

All migrations are additive. Existing `users`, `customers`, `sales`, and inventory data were preserved.

---

## 5. Security Controls

- Password hashing via Laravel's `hashed` cast.
- Login throttling: 5 attempts per email + IP.
- CSRF protection on all web forms.
- Session regeneration on login and invalidation on logout.
- Suspended accounts are logged out on their next request.
- Public registration cannot assign staff roles.
- Staff accounts are invitation-only.
- Signed invitation URLs expire after 7 days.
- Record-level authorization through policies (own data, own branch, own sales).
- Role middleware on every protected route group.
- Explicit `$fillable` on all models.

---

## 6. Verification

### Automated tests

```bash
php artisan test
```

Result: **52 tests, 241 assertions, all passing.**

Coverage includes:

- Customer registration and linked CRM profile.
- Role-based login redirects for all five roles.
- Invalid credentials, suspended accounts, logout.
- Guest redirects and 403s for every role/area combination.
- Suspended-session invalidation.
- Employee denial on customer assignment.
- Admin staff invitations, signed acceptance, role/status updates, self-deletion protection.
- Admin, manager, staff, and customer dashboard rendering and data scoping.
- Existing sales, inventory, KPI, email, API, seeder, and scope tests.

### MySQL verification

- Created a disposable MySQL database and ran `migrate:fresh --seed`: all migrations and seeders succeeded.
- Started the app against MySQL and verified:
  - `GET /login` → 200
  - Guest `GET /admin/dashboard` → 302 to login
  - Admin login → 302 to `/admin/dashboard`, then 200
  - Customer login → `/customer/dashboard` 200
  - Employee login → `/staff/dashboard` 200; `/admin/dashboard` 403
  - Manager login → `/manager/dashboard` 200; `/admin/dashboard` 403
  - Admin team page → 200
- Ran the additive migrations and seeder against the live local database without deleting existing records.

### Frontend build

```bash
npm run build
```

Result: successful Vite build (CSS, JS, fonts, lazy-loaded ApexCharts chunk).

---

## 7. Known Limitations / Phase 2 Candidates

- Product, inventory, customer, sale, refund, report, and settings CRUD screens are not built yet; Phase 1 delivers auth, RBAC, dashboards, and staff management.
- Support tickets, loyalty points, and PDF invoice downloads are planned for later phases.
- `barryvdh/laravel-dompdf` could not be installed under the current Composer security policy; invoice email HTML is used for now.
- Spatie permission/activitylog packages were replaced with native implementations because they do not support Laravel 13 in this environment.
- The public landing page is still the default Laravel welcome view; it can be replaced with a branded marketing page in a later polish phase.
