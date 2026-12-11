# FeeTrack — Online School Fees Management

| | |
|---|---|
| **Student** | DENG MAYEN DENG AKOL |
| **Reg. No.** | 224015587 |
| **Group** | BIT Year 3 — Group 1 |
| **Repository** | `BIT-Y3-G1-224015587-SchoolFees` |
| **Project title** | Online School Fees Management |
| **Description** | Track student balances, payments and receipts. |
| **Demo video** | [Watch on Google Drive](https://drive.google.com/file/d/179VFI9x4u9mvYGhL7lrhcby9RKgJOayD/view?usp=sharing) |

FeeTrack is a web application a school bursar uses to register students, bill each student per term, record payments (Cash, Mobile Money, Bank Transfer or Card), print receipts and see outstanding balances in real time.

Built with **vanilla PHP 8 (MVC), MySQL/MariaDB (PDO), HTML5, CSS3 and JavaScript**, with no frameworks: no Laravel, React, Vue or Bootstrap.

---

## 1. Features

| Area | What it does |
|---|---|
| **Authentication** | Registration and login with `password_hash()` / `password_verify()`, session regeneration, a 30-minute idle timeout and a 5-attempt login lockout. |
| **Roles** | `admin`: everything, including user management. `bursar`: manages students, fees and payments. `viewer`: read-only; every self-registered account starts as a viewer. |
| **Students** | Full CRUD, live search (Fetch/JSON), class filter, and a profile page with that student's fees and payment history. |
| **Fees** | Full CRUD with one fee record per student per term. Filter by term or status (paid, partial, unpaid). The amount due can never drop below what is already paid. |
| **Payments** | Full CRUD. Each payment gets an auto-generated unique receipt number (`RCT-YYYYMMDD-XXXXXX`). Overpayment is blocked inside a locked DB transaction, and the balance is recalculated after every insert, update or delete. The receipt page is printable. |
| **Users** | Full CRUD for admins. The last remaining admin cannot be deleted or demoted, and admins cannot delete their own account. |
| **Dashboard** | Totals for billed, collected and outstanding, a collection-rate bar and recent payments. A Fetch call to the JSON API refreshes the figures every 60 seconds. |
| **Responsive UI** | Mobile-first CSS: hamburger nav, and tables that turn into stacked cards on phones. |

---

## 2. Rubric mapping

| Criterion | Where it is satisfied |
|---|---|
| **Database design (4 entities, PK/FK, 3NF)** | [database/schema.sql](database/schema.sql) has `users`, `students`, `fees` and `payments`. Each table has a PK and named constraints. `fees.student_id → students` and `payments.fee_id → fees` are foreign keys with `ON DELETE RESTRICT`. There are UNIQUE keys on reg_number, receipt_no, username, email and (student_id, term), plus CHECK constraints. See §5. |
| **PHP server-side logic + prepared statements** | MVC layout: `app/controllers`, `app/models`, `app/views`, with `public/index.php` as the front controller. All SQL goes through **PDO prepared statements** (`ATTR_EMULATE_PREPARES=false`). Payments run in transactions with `SELECT … FOR UPDATE`. |
| **Front-end (HTML/CSS/JS, responsive, validation)** | Semantic HTML5, [style.css](public/assets/css/style.css) (mobile-first, print styles), and [app.js](public/assets/js/app.js), which handles client-side validation (constraint API plus custom rules), the password-strength meter and delete confirmation. |
| **Async feature (Fetch/JSON API)** | Live student search, payment-form student autocomplete that loads that student's outstanding fees, and dashboard stats refresh. See §7. |
| **Security** | `htmlspecialchars` through `e()` on every output, a CSRF token checked on **every POST**, server-side `Validator`, `password_hash`, session hardening, role-based access, a CSP header with no inline JS/CSS, `X-Frame-Options`, and `.htaccess` blocking `app/` and `database/`. |
| **Working CRUD for all 4 entities** | Students, Fees, Payments and Users all have create, read, update and delete. |
| **Documentation, GitHub, demo, tests** | This README, [docs/TEST_PLAN.md](docs/TEST_PLAN.md) (36 test cases), and the automated script [tests/e2e_test.sh](tests/e2e_test.sh). |

---

## 3. Setup (XAMPP on Windows)

> The development PC runs XAMPP with **Apache on port 8080** and **MySQL on port 3307**, because Windows already uses port 3306. If your XAMPP uses the default ports (80 and 3306), drop `:8080` from the URLs and set the port in `config.php` to `3306`.

1. **Copy the project** into `C:\xampp\htdocs\BIT-Y3-G1-224015587-SchoolFees`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. **Create the database.** Either:
   * open <http://localhost:8080/phpmyadmin> → *Import* → `database/schema.sql`, then import `database/seed.sql`; **or**
   * from a terminal:
     ```bash
     C:\xampp\mysql\bin\mysql -u root -P 3307 -h 127.0.0.1 < database/schema.sql
     C:\xampp\mysql\bin\mysql -u root -P 3307 -h 127.0.0.1 < database/seed.sql
     ```
4. Check the DB credentials in [app/config/config.php](app/config/config.php). The defaults are below.
5. Open <http://localhost:8080/BIT-Y3-G1-224015587-SchoolFees/public/>. The project root also redirects there.

Alternative without Apache: run `php -S localhost:8000 -t public` and open <http://localhost:8000>.

### Database credentials (defaults)

| Setting | Value | Env override |
|---|---|---|
| Host | `127.0.0.1` | `DB_HOST` |
| Port | `3307` (XAMPP default is 3306) | `DB_PORT` |
| Database | `school_fees_db` | `DB_NAME` |
| User | `root` | `DB_USER` |
| Password | *(empty)* | `DB_PASS` |

Set `APP_DEBUG=1` to show error details while developing.

### Demo accounts (from `seed.sql`)

| Username | Password | Role |
|---|---|---|
| `admin` | `Admin@123` | admin |
| `bursar` | `Bursar@123` | bursar |
| `viewer` | `Viewer@123` | viewer (read-only) |

---

## 4. Project structure

```
BIT-Y3-G1-224015587-SchoolFees/
├── app/
│   ├── bootstrap.php          # autoloader, session hardening, security headers
│   ├── config/config.php      # DB + app settings
│   ├── core/                  # Database (PDO), Auth, Csrf, Validator, Controller, Model, helpers
│   ├── models/                # User, Student, Fee, Payment  (all SQL lives here)
│   ├── controllers/           # Auth, Dashboard, Student, Fee, Payment, User, Api
│   └── views/                 # layouts, auth, dashboard, students, fees, payments, users, errors
├── public/                    # web root
│   ├── index.php              # front controller + router + global CSRF check
│   └── assets/{css,js}/
├── database/schema.sql        # DDL
├── database/seed.sql          # demo data
├── docs/TEST_PLAN.md
├── tests/e2e_test.sh          # automated HTTP tests (curl)
└── README.md
```

---

## 5. Database design

```
users (user_id PK, username UQ, email UQ, password_hash, role, created_at)

students (student_id PK, reg_number UQ, full_name, class_level)
    1 ──< fees (fee_id PK, student_id FK, term, amount_due, amount_paid, balance*)   UQ(student_id, term)
              1 ──< payments (payment_id PK, fee_id FK, amount, payment_date, method, receipt_no UQ)
```

* **1NF:** every column is atomic; there are no repeating groups.
* **2NF:** every table has a single-column surrogate PK, so no partial dependencies are possible.
* **3NF:** non-key columns depend only on their own table's key. Student details live only in `students`, and fee details only in `fees`. A payment reaches its student through `fee_id → fees.student_id`, so there is no duplicated `student_id`.
* **`balance`** is a `STORED GENERATED` column (`amount_due - amount_paid`). The DBMS computes it, so it can never be inconsistent.
* **`amount_paid`** is required by the brief. It is a controlled, cached aggregate of `SUM(payments.amount)`. The app recalculates it in the **same transaction** as every payment insert, update or delete (`Fee::recalcPaid`), and a CHECK constraint keeps it between 0 and `amount_due`.
* `ON DELETE RESTRICT` prevents orphaned fees and payments. The app also shows a friendly message before attempting such a delete.

---

## 6. Routes

All routes go through `public/index.php?r=<route>`. Every POST requires a valid `csrf_token`.

| Method | Route | Access | Purpose |
|---|---|---|---|
| GET/POST | `login` | public | Show / process login |
| GET/POST | `register` | public | Show / process registration (role = viewer) |
| POST | `logout` | logged in | Destroy session |
| GET | `dashboard` | logged in | Totals + recent payments |
| GET | `students`, `students/show&id=` | logged in | List/search, profile |
| GET | `students/create`, `students/edit&id=` | admin, bursar | Forms |
| POST | `students/store`, `students/update`, `students/delete` | admin, bursar | Create / update / delete |
| GET | `fees`, `fees/create`, `fees/edit&id=` | list: all · forms: admin, bursar | Fee records |
| POST | `fees/store`, `fees/update`, `fees/delete` | admin, bursar | Fee CRUD |
| GET | `payments`, `payments/receipt&id=` | logged in | List/filter, printable receipt |
| GET | `payments/create`, `payments/edit&id=` | admin, bursar | Forms |
| POST | `payments/store`, `payments/update`, `payments/delete` | admin, bursar | Payment CRUD (transactional) |
| GET | `users`, `users/create`, `users/edit&id=` | admin | User management |
| POST | `users/store`, `users/update`, `users/delete` | admin | User CRUD |
| GET | `api/students/search` | logged in (JSON) | Live search |
| GET | `api/students/fees` | logged in (JSON) | Fees and balances of one student |
| GET | `api/stats` | logged in (JSON) | Dashboard totals |

---

## 7. JSON API

| Endpoint | Parameters | Example response |
|---|---|---|
| `index.php?r=api/students/search` | `q`, `class`, `limit` | `{"ok":true,"query":"achol","count":1,"data":[{"student_id":1,"reg_number":"STU-2026-0001","full_name":"Achol Deng Garang","class_level":"S3","total_due":500000,"total_paid":350000,"total_balance":150000}]}` |
| `index.php?r=api/students/fees` | `student_id`, `outstanding=1` | `{"ok":true,"student":{…},"data":[{"fee_id":2,"term":"2026 Term 2","amount_due":250000,"amount_paid":100000,"balance":150000,"status":"partial"}]}` |
| `index.php?r=api/stats` | – | `{"ok":true,"data":{"students":10,"total_due":2500000,"total_paid":1350000,"total_balance":1150000,"collection_pct":54,…}}` |

An unauthenticated call returns `401 {"ok":false,"error":"Unauthenticated"}`.

The JavaScript client in `app.js` builds the DOM with `textContent` and never uses `innerHTML`, so API data can't inject HTML.

**Live search response** (`api/students/search&q=achol`):

![JSON API response](docs/screenshots/12-api-json.png)

**Payment form:** typing a name calls the search API, and choosing a student loads their outstanding fees through `api/students/fees`.

![Payment form autocomplete](docs/screenshots/07-payment-autocomplete.png)

---

## 8. Security summary

| Threat | Mitigation |
|---|---|
| SQL injection | PDO prepared statements everywhere, with native prepares (no emulation). The few `LIMIT` values are integer-clamped. |
| XSS | `e()` (`htmlspecialchars`, `ENT_QUOTES`) on all output, a name whitelist regex, a CSP that forbids inline scripts, and `textContent` in JS. |
| CSRF | A per-session 256-bit token, checked with `hash_equals` in the front controller for **every** POST. It rotates on login. Logout is POST-only. |
| Session attacks | `session_regenerate_id(true)` on login. Cookies are HttpOnly, SameSite=Strict, and Secure on HTTPS. Strict mode and a 30-minute idle timeout are on. |
| Brute force | Login locks for 5 minutes after 5 failures. The error message is the same whether the username or the password is wrong. |
| Passwords | `password_hash(PASSWORD_DEFAULT)` (bcrypt), automatic rehash, and a policy of at least 8 characters with a letter and a digit. |
| Authorisation | Role checks run on the server for every action. The role is re-read from the DB on each request, so a demotion takes effect immediately. |
| Business rules | No overpayment (enforced with a row lock), no future payment dates, no duplicate term fee, and `amount_due ≥ amount_paid`. |

---

## 9. Test evidence

* The full manual test plan with 36 cases (happy and failure paths) is in [docs/TEST_PLAN.md](docs/TEST_PLAN.md).
* The automated end-to-end script runs every case over HTTP:

```bash
# fresh DB first (schema + seed), then:
BASE=http://localhost:8080/BIT-Y3-G1-224015587-SchoolFees/public/index.php bash tests/e2e_test.sh
```

Last run (PHP 8.2.12, MariaDB 10.4.32, XAMPP Apache):

```
== Result: 37 passed, 0 failed
```

**Validation failure paths (screenshots):**

| Client-side validation on registration | Overpayment blocked on the payment form |
|---|---|
| ![Register validation](docs/screenshots/02-register-validation.png) | ![Overpayment blocked](docs/screenshots/08-payment-overpayment-blocked.png) |

---

## 10. Demo video and script (2–3 minutes)

**Demo video:** <https://drive.google.com/file/d/179VFI9x4u9mvYGhL7lrhcby9RKgJOayD/view?usp=sharing>

The video covers these steps:

1. Register a new account and show that it is a **viewer** with no edit buttons.
2. Log in as **bursar**. On the dashboard, point out the totals and the collection rate.
3. **Students:** type in the search box and show the live results (DevTools → Network → JSON). Add a student, then edit them.
4. **Fees:** add a 2026 Term 3 fee for that student. Try adding the same term again and show the error.
5. **Payments:** search the student and show that their fees load asynchronously. Try to overpay and show the error. Save a valid payment and print the receipt.
6. Edit the payment and show the balance update. Delete it and show the balance restored.
7. Log in as **admin**, open **Users**, and promote the new user to bursar.
8. Shrink the browser to phone width to show the responsive layout.

---

## 11. Screenshots

### Login
![Login](docs/screenshots/01-login.png)

### Dashboard
Totals, collection rate and recent payments.

![Dashboard](docs/screenshots/03-dashboard.png)

### Students with live search
Results update as you type, without reloading the page.

![Students live search](docs/screenshots/04-students-live-search.png)

### Student profile
Fee records per term and payment history.

![Student profile](docs/screenshots/05-student-profile.png)

### Fees
![Fees](docs/screenshots/06-fees.png)

### Payments
![Payments](docs/screenshots/10-payments.png)

### Printable receipt
![Receipt](docs/screenshots/09-receipt.png)

### User management (admin only)
![Users](docs/screenshots/11-users.png)

### Mobile view

| Students on a phone | Navigation menu open |
|---|---|
| <img src="docs/screenshots/13-mobile-students.png" width="300" alt="Mobile students"> | <img src="docs/screenshots/14-mobile-menu.png" width="300" alt="Mobile menu"> |
