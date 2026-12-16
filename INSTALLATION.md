# AutoFlow – Installation & Setup Guide

**Author:** Muhammad Usman (INFT231102087) – BS IT, KFUEIT

This guide shows how to run AutoFlow on your own computer. It takes about 10 minutes.

---

## 1. Requirements

| Item | Version |
|---|---|
| XAMPP (Apache + MySQL/MariaDB + PHP) | PHP 8.0 or newer |
| Web browser | Chrome, Edge or Firefox |
| Internet connection | Needed for Bootstrap, icons and charts (loaded from CDN) |

Download XAMPP from https://www.apachefriends.org

---

## 2. Get the code

**Option A – Download ZIP**
1. Open the repository on GitHub.
2. Click **Code → Download ZIP**.
3. Extract it.

**Option B – Git clone**
```bash
git clone https://github.com/Mohammadusman789/AutoFlow.git
```

---

## 3. Put the project in `htdocs`

Copy the **AutoFlow** folder (the one that contains `index.php`) into:

```
C:\xampp\htdocs\AutoFlow\
```

You should now have `C:\xampp\htdocs\AutoFlow\index.php`.

> If the ZIP extracts as `AutoFlow-main`, rename the folder to `AutoFlow`.

---

## 4. Start the servers

1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

Both should turn green.

---

## 5. Create the database

1. Open http://localhost/phpmyadmin
2. Click the **Import** tab.
3. Click **Choose File** and select `AutoFlow/database/autoflow.sql`.
4. Click **Import** (bottom of the page).

This creates the `autoflow` database with 16 tables and demo data.

> The files `upgrade_forgot_password.sql` and `upgrade_security_question.sql` are only for an **old** database you want to keep. For a fresh install, you do **not** need them.

---

## 6. Check the configuration

Open `config/database.php`. The defaults match XAMPP:

```php
define('BASE_URL', '/AutoFlow');   // change if your folder has another name
define('DB_HOST', 'localhost');
define('DB_NAME', 'autoflow');
define('DB_USER', 'root');
define('DB_PASS', '');             // XAMPP root password is empty by default
```

Change these only if your MySQL user/password or folder name is different.

---

## 7. Open the application

Go to: **http://localhost/AutoFlow/**

Log in with a demo account:

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `Admin@123` |
| Manager | `manager` | `Manager@123` |
| Receptionist | `reception` | `Reception@123` |
| Mechanic | `mechanic` | `Mechanic@123` |

Security question answer for all demo users: **quetta**

> Change the demo passwords before using the system for real work.

---

## 8. Running without XAMPP (Linux / macOS)

```bash
# 1. Import the database
mysql -u root -p < database/autoflow.sql

# 2. Edit config/database.php with your MySQL user/password

# 3. From the folder that CONTAINS AutoFlow/, start PHP's built-in server
php -S localhost:8000

# 4. Open http://localhost:8000/AutoFlow/
```

The PHP `pdo_mysql` extension must be enabled.

---

## 9. Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection failed" | Start MySQL in XAMPP, import `autoflow.sql`, check `config/database.php`. |
| 404 / blank page | Folder must be `htdocs/AutoFlow` (or update `BASE_URL`). |
| No styling, icons or charts | The CDN could not load – check internet. |
| Port 80 already in use | Stop Skype/IIS, or change Apache's port and open `http://localhost:8080/AutoFlow/`. |
| Logged out suddenly | Session idle timeout is 60 minutes. |
| "Too many failed attempts" | Wait 1 minute after 5 wrong passwords. |
