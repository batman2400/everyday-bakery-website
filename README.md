# Everyday Bakery and Cafe

Professional PHP + MySQL bakery e-commerce website with responsive storefront, secure cart/checkout flow, customer order history, and admin order/product management.

## Requirements

- XAMPP (Apache and MySQL)
- PHP enabled in XAMPP
- MySQL database access (phpMyAdmin)

## Setup Steps

1. Copy this project folder into your XAMPP htdocs directory.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open phpMyAdmin at http://localhost/phpmyadmin.
4. Create a new database import by selecting Import and choosing database.sql.
5. Open the app in browser:
   - `http://localhost:8080/index.php` (if using `php -S localhost:8080`)
   - or your XAMPP `htdocs` path URL.

## Default Admin Account

- Username: admin
- Password: admin123

## Main Pages

- `index.php`: professional storefront with search, category filters, sort, and improved product cards.
- `cart.php`: quantity stepper controls, pricing summary, and delivery/service fee breakdown.
- `checkout.php`: one-step checkout with delivery/pickup options, adaptive validations, and order placement.
- `account.php`: customer order history and delivery tracking details.
- `admin.php`: product management (price/category/stock/visibility) and order status updates.
- `login.php` / `register.php`: secure authentication screens.
- `logout.php`: CSRF-protected logout endpoint.

## Notes

- Database connection is in `db.php` using PDO.
- Shared helpers are in `includes/bootstrap.php`.
- Shared layout is in `header.php` and `footer.php`.
- Custom styles are in `assets/styles.css`.
- Cart data is stored in PHP session, while orders are persisted in MySQL (`orders`, `order_items`).
