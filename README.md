# AutoFlow – Automobile Service & Workshop Enterprise Management System

> **Semester Project** by **Muhammad Usman** (INFT231102087) · BS IT, Section INFT 7C · KFUEIT

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white) ![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white) ![License](https://img.shields.io/badge/license-MIT-green)

📘 **[Installation & Setup Guide](INSTALLATION.md)** · 📄 **[Full Project Documentation](docs/DOCUMENTATION.md)** · 👤 **[Author](AUTHOR.md)**

ERP-style web application for a vehicle repair workshop: customers, vehicles, service orders, mechanics,
spare-parts inventory, suppliers, purchasing, billing/payments, reports, users and settings.

**Stack:** PHP 8+, MySQL (PDO), HTML5/CSS3/JS, Bootstrap 5, Bootstrap Icons, Chart.js (all loaded from a CDN, so the browser needs internet access).

## Installation (Windows + XAMPP)
1. Install XAMPP (PHP 8+). Copy the **AutoFlow** folder to `C:\xampp\htdocs\` so you have `C:\xampp\htdocs\AutoFlow\index.php`.
2. Open the XAMPP Control Panel and click **Start** next to **Apache** and **MySQL**.
3. Open http://localhost/phpmyadmin
4. Click the **Import** tab, choose `database/autoflow.sql`, click **Import**. This creates the `autoflow` database, tables and demo data.
5. Database settings are in `config/database.php` (defaults: host `localhost`, user `root`, empty password, db `autoflow`). If you renamed the folder, change `BASE_URL` there too.
6. Open http://localhost/AutoFlow/ and log in.

## Demo accounts
| Role | Username | Password |
|---|---|---|
| Administrator | admin | Admin@123 |
| Manager | manager | Manager@123 |
| Receptionist | reception | Reception@123 |
| Mechanic (linked to mechanic "Ahmed Raza") | mechanic | Mechanic@123 |

(The demo hashes are SHA-512 crypt hashes, which PHP's `password_verify()` accepts. They are automatically upgraded to bcrypt on first login. New and reset passwords use `password_hash()`.)

## Role permissions
| Module | Admin | Manager | Receptionist | Mechanic |
|---|---|---|---|---|
| Dashboard | all stats | all stats | all stats | own jobs only |
| Customers, Vehicles | full | full | add/edit (no delete) | – |
| Service orders | full | full | create/edit/status/invoice | own assigned jobs: progress, notes, parts |
| Mechanics, Inventory, Suppliers, Purchases, Reports | full | full | – | – |
| Invoices, Payments | full | full | create invoices, record payments | – |
| Users, Settings | full | – | – | – |

## Business workflow (for your presentation)
Customer → Vehicle → **Service order** (auto number SO-YYYY-####) → mechanic assigned → mechanic updates status/notes and adds parts
(stock is checked and deducted in a transaction, movement logged) → order Completed → **Invoice** generated (labor + parts snapshot, INV-YYYY-####)
→ **Payments** (multiple, partial allowed; balance and status Unpaid/Partially Paid/Paid recalculated) → **Reports/Dashboard**.
Purchasing: **Purchase order** → *Mark as received* → stock increases and is logged. Receiving is guarded by a row lock + status check, so stock can never be added twice.

## Database (autoflow.sql)
Tables: settings, mechanics, users, customers, vehicles, suppliers, spare_parts, service_orders, service_order_parts, stock_movements,
purchases, purchase_items, invoices, invoice_items, payments. Primary/foreign keys, unique numbers (order_no, invoice_no, ref_no, sku, reg_no, username), indexes and timestamps included.
Roles are an ENUM column on `users` (simpler than a separate roles table).

## Design notes / assumptions
- "Pending orders" on the dashboard = all open jobs (Pending, Diagnosing, In Progress, Waiting for Parts). "Completed" = Completed + Delivered.
- Revenue = sum of payments received. Outstanding = sum of invoice totals minus payments.
- Parts and labor cannot be changed once an invoice exists or the order is cancelled. Removing a part from an open order returns it to stock.
- Cancelling an order does not auto-return parts; remove them first if they should go back to stock.
- Security: PDO prepared statements, CSRF tokens on all forms, output escaping, session regeneration at login, login throttling (5 failures → 1-minute lock), 60-minute idle timeout, server-side validation, role checks on every page.

## Troubleshooting
- **"Database connection failed"** – MySQL not started, or `autoflow.sql` not imported, or wrong credentials in `config/database.php`.
- **404 / blank page at localhost/AutoFlow** – folder must be directly inside `htdocs` and named `AutoFlow` (or update `BASE_URL`).
- **Page has no styling/icons/charts** – the CDN could not load; check your internet connection.
- **Import error about max size/timeouts** – the file is small; make sure you pick `autoflow.sql`, not the folder.
- **Port 80 in use** – stop Skype/IIS or change Apache's port in XAMPP and use `http://localhost:8080/AutoFlow/` (and keep BASE_URL as `/AutoFlow`).
- **Logged out unexpectedly** – session idle timeout is 60 minutes.

## Testing checklist (run these yourself in the browser)
| # | Test | Expected result |
|---|---|---|
| 1 | Open `/AutoFlow/`, log in as admin | Dashboard shows populated cards, 2 charts, recent orders, low-stock list |
| 2 | Wrong password 5 times | Error each time, then "Too many failed attempts" message |
| 3 | Logout, open `/AutoFlow/dashboard.php` | Redirected to login |
| 4 | Log in as mechanic, open `/AutoFlow/modules/users/index.php` | "Access denied" page; sidebar shows only Dashboard + My Jobs |
| 5 | Mechanic opens job SO-2026-0006, adds note, changes status to Completed | Saved; cannot choose Delivered/Cancelled |
| 6 | Mechanic opens another mechanic's order by URL (e.g. `view.php?id=2`) | Access denied |
| 7 | Add / edit / delete a customer without vehicles | Works with success alerts; delete asks for confirmation |
| 8 | Delete customer "Muhammad Asif" (has vehicle/orders) | Friendly error, record kept |
| 9 | Add vehicle with duplicate registration `BLN-1001` | "already exists" error |
| 10 | New service order: pick customer, vehicle list filters to owner's cars | Order number auto-generated |
| 11 | On an open order add 1 "Wiper Blade Pair" | Stock −1; movement OUT appears in Stock Movements |
| 12 | Try adding more of a part than in stock (e.g. 99 Brake Disc Rotor) | Rejected "Insufficient stock"; stock unchanged |
| 13 | Remove that part | Stock +1 returned; movement IN logged |
| 14 | Mark order Completed → Generate invoice | Invoice created with labor + parts lines; parts now locked |
| 15 | Record payment larger than balance | Rejected |
| 16 | Record partial payment, then the rest | Status Unpaid → Partially Paid → Paid; balance 0 |
| 17 | Apply discount larger than subtotal | Rejected; valid discount updates total |
| 18 | Print invoice | Printable sheet with logo, customer, vehicle, items, totals, status stamp |
| 19 | Inventory: Adjust stock-in 10 / stock-out more than available | In works and is logged; out-of-range rejected |
| 20 | Inventory filter "Low stock" | Lists Tyre, Coolant, Timing Belt, Brake Disc, etc. |
| 21 | Purchases: create PO with 2 lines, open it, Mark as received | Stock increases once; status Received; pressing again is impossible/rejected |
| 22 | Reports: change date range, search, Export CSV, Print | Data changes; CSV downloads; print hides menus |
| 23 | Admin: create user, deactivate, reset password via Edit | New user can/cannot log in accordingly; you cannot delete or deactivate yourself |
| 24 | Settings: change workshop name/currency | Reflected in footer, money values and printed invoice |
| 25 | Resize browser / phone view | Sidebar collapses; use the ☰ button |

## Folder structure
```
AutoFlow/
├── index.php  login.php  logout.php  dashboard.php
├── config/database.php
├── includes/ (functions, auth, permissions, crud engine, header, sidebar, navbar, footer)
├── modules/  customers vehicles services mechanics inventory suppliers purchases invoices payments reports users settings
├── assets/   css/style.css  js/app.js
├── database/autoflow.sql
└── README.md
```
`includes/crud.php` is a reusable list/add/edit/delete engine (search, filters, pagination, modal form, CSRF, validation) used by customers, vehicles, mechanics, suppliers, inventory, users and the list screens of the other modules.

## Password recovery
- **Reset link:** Login → "Forgot your password?" → one-time link (30 min). Shown on screen in demo mode (Settings), emailed if mail is configured.
- **Security question:** Login → Forgot password → "Reset using my security question". Each user sets a question/answer under profile menu → *My Profile & Security*. Answers are stored hashed; 5 wrong answers lock the account's reset for 15 minutes.
- Demo users all have question 1 (first school) with answer **quetta**.
- Dark/light mode: moon/sun button in the top bar.

---

## Author

**Muhammad Usman** – BS Information Technology, KFUEIT
Registration No. INFT231102087 · GitHub [@Mohammadusman789](https://github.com/Mohammadusman789)

**Signature:** _Muhammad Usman_

Licensed under the [MIT License](LICENSE).
