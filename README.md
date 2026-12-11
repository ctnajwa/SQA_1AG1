<<<<<<< HEAD
# SQA_1AG1

## Purchase order module

The purchase order pages use PHP and MySQL. Configure the database connection in `db.php`, make sure the existing `supplier` table is installed, and run `purchase_order_schema.sql` against the `cake_shop_inventory` database to create the purchase order tables.

Open `admin_purchase_orders.php` through the local PHP web server to list, create, view, edit, and delete purchase orders. Suppliers are loaded from the shared `supplier` table; inactive suppliers are marked in the selection list.
=======
# SQA_1AG1 — SweetBites

Malay setup and login steps: `SETUP_LOGIN_MS.txt`.

- Database: `cake_shop_inventory.sql`
- Login: `login.php`
- Ingredient inventory connected to MySQL: `admin_ingredient.php` (also accessible via `admin_ingredients.php`)
- Demo accounts: `admin / Admin123` (Admin), `user / User123` (User)
- Database tables: `users`, `ingredients`, `supplier`, `purchase_orders`, `purchase_order_items`, `products`
- Dashboard totals are derived from module data; a separate dashboard table is not needed.
>>>>>>> origin/main
