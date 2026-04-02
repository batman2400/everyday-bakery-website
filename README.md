# Everyday Bakery and Cafe

Simple procedural PHP and MySQL e-commerce assignment project with Tailwind CSS via CDN.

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
   - http://localhost/Eveyday%20Bakery%20and%20Cafe%20%20e-commerce%20webiste/index.php

## Default Admin Account

- Username: admin
- Password: admin123

## Main Pages

- index.php: storefront with product list and add to cart.
- login.php: login page.
- register.php: customer registration page.
- admin.php: admin dashboard to add products.
- cart.php: session-based shopping cart.
- checkout.php: checkout placeholder page.
- logout.php: logout and session clear.

## Notes

- Database connection is in db.php using PDO.
- Tailwind CSS is loaded from CDN in each page.
- Cart data is stored in PHP session.
