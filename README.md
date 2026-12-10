# SQA_1AG1

## Purchase order module

The purchase order pages use PHP and MySQL. Configure the database connection in `db.php`, make sure the existing `supplier` table is installed, and run `purchase_order_schema.sql` against the `cake_shop_inventory` database to create the purchase order tables.

Open `admin_purchase_orders.php` through the local PHP web server to list, create, view, edit, and delete purchase orders. Suppliers are loaded from the shared `supplier` table; inactive suppliers are marked in the selection list.