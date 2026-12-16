# AutoFlow – Project Documentation

**Automobile Service & Workshop Enterprise Management System**

| | |
|---|---|
| **Developer** | Muhammad Usman |
| **Registration No.** | INFT231102087 |
| **Program / Section** | BS Information Technology – INFT 7C |
| **University** | Khwaja Fareed University of Engineering & Information Technology (KFUEIT) |
| **Type** | Semester Project |

---

## 1. Introduction

AutoFlow is a web-based ERP system for a vehicle repair workshop. It replaces paper registers and spreadsheets with one system that tracks customers, their vehicles, repair jobs, mechanics, spare parts, suppliers, purchases, invoices and payments.

### Problem
Small workshops usually keep job cards on paper. This causes lost records, wrong stock counts, missed payments and no clear view of daily business.

### Solution
AutoFlow gives every staff member a role-based login. Each job moves through a clear workflow – from the customer's arrival to the final payment – and stock and money are updated automatically at every step.

---

## 2. Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8 (procedural, PDO) |
| Database | MySQL / MariaDB (InnoDB, foreign keys, transactions) |
| Frontend | HTML5, CSS3, JavaScript |
| UI framework | Bootstrap 5.3, Bootstrap Icons |
| Charts | Chart.js |
| Server | Apache (XAMPP) |

---

## 3. User Roles

| Role | What they can do |
|---|---|
| **Administrator** | Everything, including users and system settings |
| **Manager** | All business modules (no user/settings management) |
| **Receptionist** | Customers, vehicles, service orders, invoices, payments |
| **Mechanic** | Sees only own assigned jobs; updates progress, notes and parts |

Every page checks the user's role on the server, so typing a URL directly cannot bypass permissions.

---

## 4. Modules and Features

### 4.1 Login & Security
- Username/password login with hashed passwords (bcrypt; old hashes upgraded automatically).
- 5 wrong attempts → 1-minute lock.
- 60-minute idle timeout.
- **Forgot password:** one-time reset link valid for 30 minutes.
- **Security question:** reset using a hashed security answer (5 wrong answers → 15-minute lock).
- My Profile page to change own password and security question.

### 4.2 Dashboard
- Cards: total customers, vehicles, open orders, completed orders, revenue, outstanding balance.
- Two charts (Chart.js) for business trends.
- Recent service orders and low-stock parts list.
- Mechanics see only their own jobs.

### 4.3 Customers
- Add, edit, search, delete customers.
- A customer with vehicles or orders cannot be deleted (data protection).
- Customer detail page shows vehicles and service history.

### 4.4 Vehicles
- Register vehicles against a customer (make, model, year, color, type).
- Registration number must be unique.

### 4.5 Service Orders (core module)
- Auto order number: `SO-YYYY-####`.
- Select customer → vehicle list filters to that customer's cars.
- Assign mechanic, record complaint, labor charge.
- Status flow: Pending → Diagnosing → In Progress → Waiting for Parts → Completed → Delivered (or Cancelled).
- Add spare parts: stock is checked and deducted inside a database transaction; every movement is logged.
- Removing a part returns it to stock.
- Parts are locked once the invoice is created.

### 4.6 Mechanics
- Mechanic records with specialization and status (Active / On Leave / Inactive).
- Detail page shows each mechanic's jobs.

### 4.7 Inventory (Spare Parts)
- Parts with SKU, price, quantity and reorder level.
- "Low stock" filter.
- Manual stock adjustments (in / out) with validation.
- **Stock Movements** log of every IN/OUT with reason.

### 4.8 Suppliers & Purchases
- Supplier records.
- Purchase orders with multiple lines.
- **Mark as received** adds stock once only (row lock + status check prevents double receiving).

### 4.9 Invoices
- Generated from a completed order: auto number `INV-YYYY-####`.
- Labor + parts lines saved as a snapshot.
- Discount (cannot exceed subtotal).
- Printable invoice with workshop details and paid/unpaid stamp.

### 4.10 Payments
- Multiple partial payments per invoice.
- Payment cannot exceed the remaining balance.
- Status updates automatically: Unpaid → Partially Paid → Paid.

### 4.11 Reports
- Date-range and search filters.
- Export to CSV and print-friendly view.

### 4.12 Users & Settings (Admin)
- Create, edit, deactivate users and reset passwords (admin cannot delete/deactivate self).
- Workshop name, address, phone, currency – used across the app and on invoices.
- Dark / light theme toggle.

---

## 5. Business Workflow

```
Customer ─► Vehicle ─► Service Order ─► Mechanic assigned
                              │
                              ├─► Parts added (stock OUT, logged)
                              ▼
                         Completed ─► Invoice ─► Payment(s) ─► Reports / Dashboard

Supplier ─► Purchase Order ─► Mark as Received (stock IN, logged)
```

---

## 6. Database Design

Database name: `autoflow` (16 tables)

| Table | Purpose |
|---|---|
| `settings` | Workshop name, currency, etc. (key/value) |
| `users` | Login accounts, role, security question |
| `password_resets` | One-time reset tokens |
| `mechanics` | Mechanic staff |
| `customers` | Customer details |
| `vehicles` | Vehicles linked to customers |
| `suppliers` | Parts suppliers |
| `spare_parts` | Inventory items |
| `service_orders` | Repair jobs |
| `service_order_parts` | Parts used in each job |
| `stock_movements` | Every stock IN/OUT |
| `purchases` | Purchase orders |
| `purchase_items` | Lines of each purchase order |
| `invoices` | Invoices |
| `invoice_items` | Invoice lines (snapshot) |
| `payments` | Payments against invoices |

Relationships use foreign keys (e.g. `vehicles.customer_id → customers.id`, `service_orders.vehicle_id → vehicles.id`, `payments.invoice_id → invoices.id`). Unique keys protect order numbers, invoice numbers, SKUs, registration numbers and usernames.

---

## 7. Security Measures

- PDO **prepared statements** on every query (SQL injection protection).
- **CSRF tokens** on all forms.
- **Output escaping** (XSS protection).
- Session ID regenerated at login.
- Login throttling and idle timeout.
- Server-side validation of all inputs.
- Role check on every page and action.

---

## 8. Project Structure

```
AutoFlow/
├── index.php, login.php, logout.php, dashboard.php, profile.php
├── forgot_password.php, reset_password.php, forgot_security.php
├── config/database.php          → DB connection + BASE_URL
├── includes/
│   ├── functions.php            → helpers (escaping, money, settings, CSRF)
│   ├── auth.php                 → login/session checks
│   ├── permissions.php          → role rules
│   ├── crud.php                 → reusable list/add/edit/delete engine
│   └── header / sidebar / navbar / footer
├── modules/
│   ├── customers  vehicles  services  mechanics  inventory
│   ├── suppliers  purchases  invoices  payments  reports
│   └── users  settings
├── assets/ (css, js, images)
├── database/autoflow.sql
└── docs/DOCUMENTATION.md
```

`includes/crud.php` is a reusable engine (search, filters, pagination, modal form, validation, CSRF) shared by most list screens, which keeps the code short and consistent.

---

## 9. Testing

The full 25-step manual test checklist is in [README.md](../README.md#testing-checklist-run-these-yourself-in-the-browser). Key checks: login lock after 5 failures, mechanic cannot open other mechanics' jobs, stock cannot go negative, payment cannot exceed balance, purchase cannot be received twice.

---

## 10. Future Improvements

- SMS / WhatsApp notification when a vehicle is ready.
- Customer self-service portal to track job status.
- Barcode scanning for spare parts.
- Multi-branch support.

---

## Declaration & Signature

I, **Muhammad Usman** (INFT231102087), declare that this project was developed by me as my semester project at KFUEIT.

**Signature:** _Muhammad Usman_
**Date:** December 2026
