# Unified IT Helpdesk, Customer Support & Payment Management System

An enterprise-grade, dual-scope IT support operations and billing platform built with **Laravel 13**, **MySQL**, **Sanctum**, **Vue 3**, **Tailwind CSS v4**, and **Pinia**. Designed to handle both **free internal employee IT tickets** and **paid external customer support** with strict upfront payment gating, skill-based technician dispatch, phone call diagnosis, onsite appointment scheduling, and auditable analytics.

---

## Key Capabilities

- **Dual Ticket Scopes (`internal` vs. `external`)**
  - **Internal Employees** submit free IT support tickets tied to their department and bypass quotation/payment gates.
  - **External Individual & Corporate Customers** (`customer_organizations`) are subject to itemized service quotations and verified upfront payment before ticket resolution.
- **Role-Based Access Control & Security**
  - Sanctum Bearer token authentication with strict `role` (`admin`, `agent`, `requester`), `user_type` (`internal`, `external`), and active account (`is_active`) middleware.
  - IDOR protection enforced via `TicketPolicy` across tickets, call logs, comments, attachments, work logs, quotations, and payments.
  - Rate-limited authentication & password reset endpoints (`5 attempts / minute`), anti-enumeration password reset emails targeting the Vue 3 SPA, and automatic revocation of stale Sanctum tokens on password reset or account deactivation.
- **Skill-Based Smart Agent Matching**
  - Agents maintain `agent_profiles` (specialization title, junior/mid/senior level, `max_active_tickets`, availability) linked many-to-many to problem categories (`agent_category`).
  - Admin dispatch (`GET /api/v1/admin/agents/matching`) highlights category-matched active/available specialists sorted by lowest current active ticket workload, recording every assignment in `ticket_assignments` and `ticket_histories`.
- **Phone Diagnosis, Remote/Physical Triage & Appointments**
  - Agents log customer phone calls (`call_logs`), record diagnosis decisions (`remote` vs. `physical`) transitioning tickets from `assigned` to `in_progress`, and schedule onsite visits (`appointments`) against customer-saved `service_locations` (`waiting_for_visit`), with confirmation/reschedule/cancel tracking.
- **Quotation Approval & Upfront Payment Gate**
  - Agents build itemized ETB quotations (`service_quotations` + `quotation_items`) with server-side math calculation (`subtotal`, `discount`, `total_amount`).
  - **Two-Step Approval:** Admin reviews/adjusts discount and approves (`pending_admin` -> `pending_customer`), then the Customer approves (`approved`), generating an `unpaid` payment record.
  - Customers upload Telebirr, Bank Transfer, Cash, or Online payment proofs (`storage/app/private/payment_proofs`), moving status to `pending_verification`. Only Admin verification marks payments `paid` and unlocks external ticket resolution.
- **Collaboration, Internal Notes Isolation & Lifecycle Closure**
  - Public replies vs. **Internal Notes** (`is_internal = true`), strictly hidden from Requesters in API responses and excluded from customer notifications.
  - Private-disk file attachments (`pdf`, `jpg`, `jpeg`, `png`, `txt` up to `5MB`), internal technical `work_logs` with cumulative time tracking, resolution/close/reopen workflows, and in-app + email notifications (`NotificationService`).
- **Role-Based Dashboards, Admin CRUDs & CSV Reporting**
  - KPI dashboards and interactive charts for Admins, Agents, and Requesters.
  - Soft-toggle Admin CRUD management (`is_active`) for Users, Agents, Categories, Departments, and Customer Organizations.
  - Combined ticket search/filtering (`ticket_number`, `title`, `description`, `contact_phone`, scope, status, payment status, priority, category, date range, unassigned) and streaming CSV exports (`tickets`, `agents`, `revenue`).

---

## Tech Stack & Architecture

| Layer | Technology |
| --- | --- |
| **Backend API** | PHP 8.2+, Laravel 13, Laravel Sanctum, Form Requests, API Resources, Eloquent Policies |
| **Database** | MySQL (`helpdesk_db` via XAMPP) + In-memory SQLite (`phpunit.xml`) for isolated tests |
| **Frontend SPA** | Vue 3 (Composition API `<script setup>`), Vite 8, Vue Router, Pinia, Axios, Tailwind CSS v4 |
| **Testing** | PHPUnit Feature & Authorization Suites |

```text
D:\IT Helpdesk\
├── backend/                 # Laravel 13 REST API (/api/v1)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   ├── Middleware/
│   │   │   ├── Requests/
│   │   │   └── Resources/
│   │   ├── Models/          # 20 Eloquent models with casts, relationships, SoftDeletes
│   │   ├── Notifications/
│   │   ├── Policies/        # TicketPolicy (IDOR & ownership guards)
│   │   └── Services/        # NotificationService, PaymentGateService
│   ├── config/cors.php      # Frontend SPA origin & Content-Disposition header exposure
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/      # Ordered parent-to-child schema + performance index migration
│   │   └── seeders/         # Departments, Categories, Organizations, Users & Sample Workflow
│   ├── routes/api.php       # 81 versioned /api/v1 endpoints
│   └── tests/Feature/       # Isolated PHPUnit integration & security test suites
└── frontend/                # Vue 3 + Tailwind CSS Enterprise SaaS SPA
    └── src/
        ├── components/      # AppShell, AppHeader, SearchFilter, badges, modals, comments/attachments
        ├── router/          # Role-guarded navigation
        ├── services/api.js  # Axios client + 401/403/422 global response interceptors
        ├── stores/          # Pinia stores (auth, tickets, notifications, dashboards, admin CRUDs, reports)
        └── views/           # Auth, Admin, Agent, and Requester workspaces
```

---

## Database Overview (20 Core Tables)

1. `departments` — Internal employee & agent organizational units.
2. `customer_organizations` — External corporate client accounts and contact details.
3. `categories` — IT support domains (`Network`, `Internet`, `Hardware`, `Software`, `Printer`, `Email & Account`).
4. `users` — Unified identity table (`role`: `admin|agent|requester`, `user_type`: `internal|external`, `is_active`, soft deletes).
5. `agent_profiles` — Specialist metadata (`specialization_title`, `skill_level`, `max_active_tickets`, `is_available`).
6. `agent_category` — Pivot table mapping agent expertise to problem categories.
7. `service_locations` — Saved customer addresses (`city`, `sub_city`, `woreda`, `house_number`, `address`).
8. `tickets` — Core ticket ledger (`ticket_number`, scope, priority, lifecycle `status`, diagnosis `support_method`, resolution details).
9. `ticket_assignments` — Historical log of agent assignments & unassignments (`assigned_at`, `unassigned_at`).
10. `ticket_histories` — Immutable audit log of ticket status transitions and notes.
11. `appointments` — Scheduled onsite visits linked to tickets and `service_locations`.
12. `work_logs` — Internal technician labor records (`remote`, `physical`, `investigation`, `time_spent_minutes`).
13. `comments` — Public replies and restricted internal staff notes (`is_internal`).
14. `attachments` — Metadata for private-disk ticket file uploads.
15. `call_logs` — Outbound/inbound support call records (`call_purpose`, `call_summary`, `called_at`).
16. `notifications` — In-app notification inbox entries tied to users and tickets.
17. `service_quotations` — ETB price quotes (`subtotal`, `discount`, `total_amount`, two-step approval workflow status).
18. `quotation_items` — Line items belonging to a `service_quotation`.
19. `payments` — Payment state & verification ledger (`unpaid`, `pending_verification`, `paid`, `rejected`, `refunded`).
20. `payment_transactions` — Submitted payment references and private proof file paths per payment attempt.

---

## Local Installation & Setup (XAMPP + Laravel + Vue 3)

### Prerequisites
- PHP >= 8.2, Composer
- Node.js >= 20 & npm
- XAMPP (Apache + MySQL running on `127.0.0.1:3306`)

### 1. Database Setup (phpMyAdmin / MySQL)
Create an empty MySQL database named `helpdesk_db` (UTF-8 / `utf8mb4_unicode_ci`).

### 2. Backend Setup (`backend/`)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure database, frontend URL, and local mail logging in `backend/.env`:
```env
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173,localhost,127.0.0.1

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk_db
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=log
```

Run migrations & seeders, then start the Laravel server:
```bash
php artisan migrate --seed
php artisan serve
```
API health check: `http://127.0.0.1:8000/api/v1/health`

*(Note: With `MAIL_MAILER=log`, password reset links targeting `http://localhost:5173/reset-password` and ticket notification emails are written to `backend/storage/logs/laravel.log`.)*

### 3. Frontend Setup (`frontend/`)
```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```
Open the application at `http://localhost:5173`.

---

## Seeded Demo Accounts

All seeded demo users share the default password **`password`**:

| Role | Scope | Name | Email | Specialty / Context |
| --- | --- | --- | --- | --- |
| **Admin** | Internal | System Administrator | `admin@helpdesk.local` | Full platform, dispatch, approval & finance control |
| **Agent** | Internal | Dawit Bekele | `dawit.net@helpdesk.local` | Network Technician (`senior`, Network / Internet) |
| **Agent** | Internal | Sara Tadesse | `sara.hw@helpdesk.local` | Hardware & Printer Specialist (`mid`, Hardware / Printer) |
| **Agent** | Internal | Abel Girma | `abel.sw@helpdesk.local` | Software & Account Support (`junior`, Software / Email & Account) |
| **Requester** | Internal | Mekdes Alemu | `employee@helpdesk.local` | Finance & Accounting employee (free internal tickets) |
| **Requester** | External | Yohannes Kebede | `individual@customer.local` | Individual customer (Bole saved location) |
| **Requester** | External | Hanna Tesfaye | `company@abyssinia.local` | Abyssinia Trading PLC corporate contact |

---

## Testing & Production Build

### Automated Backend Feature Tests (Isolated SQLite `:memory:`)
`backend/phpunit.xml` runs against in-memory SQLite so your local MySQL `helpdesk_db` data is never modified or wiped:
```bash
cd backend
php artisan test
```

### Route Inspection
```bash
cd backend
php artisan route:list --path=api/v1
```

### Frontend Production Build
```bash
cd frontend
npm run build
```
The compiled static assets are output to `frontend/dist/`.
