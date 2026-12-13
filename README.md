📄 [Project Report (PDF)](Project_Report.pdf)

# Budget Smart Home Inventory Manager

Core PHP + MySQL project. Track home items, rooms, categories, expenses, monthly budgets and a shopping list.

## Requirements
- XAMPP (use **Apache only**)
- MySQL80 service already running on port 3306 (MySQL Workbench)
- PHP 8+ (comes with current XAMPP)

## Installation
1. Copy this whole folder to `C:\xampp\htdocs\budget_smart_home`
2. Start **Apache** in the XAMPP Control Panel. Do **not** start XAMPP's MySQL (MySQL80 already uses port 3306).
3. Open MySQL Workbench -> connect to **MySQL80** -> File -> Open SQL Script -> choose `database/schema.sql`
   -> make sure nothing is selected -> click the first lightning bolt (execute all).
4. Verify the tables:
   ```sql
   USE budget_smart_home;
   SHOW TABLES;
   ```
   You must see 7 tables: budgets, categories, expenses, inventory_items, rooms, shopping_list, users.
5. Open `config/db.php` and put your MySQL root password in `DB_PASS` (same password you use in Workbench).
6. Open http://localhost/budget_smart_home/register.php, create an account, then log in.

## Features
Register/Login (password_hash + sessions), Dashboard, Inventory add/view/edit/delete (with photo upload, search, filters),
Rooms, Categories, Expenses, Monthly Budgets (spent vs limit), Shopping List (with "add all low-stock items").

## Security
PDO prepared statements, password_hash / password_verify, session login, CSRF tokens on every form,
output escaping, validated image uploads, every query is limited to the logged-in user's data.

## Troubleshooting
- "Database connection failed": check password in `config/db.php`, and that MySQL80 is running.
- Image upload fails: make sure the `uploads/` folder exists and is writable.
- Blank page / errors: check `C:\xampp\apache\logs\error.log`.
