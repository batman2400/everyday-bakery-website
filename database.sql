CREATE DATABASE IF NOT EXISTS colombo_bakery;
USE colombo_bakery;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    category VARCHAR(50) NULL,
    stock_quantity INT NOT NULL DEFAULT 30,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER description;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS category VARCHAR(50) NULL AFTER image_path;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS stock_quantity INT NOT NULL DEFAULT 30 AFTER category;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER stock_quantity;

ALTER TABLE products
    ADD INDEX idx_products_active_stock_category (is_active, stock_quantity, category);

ALTER TABLE products
    ADD INDEX idx_products_name (name);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    customer_name VARCHAR(120) NULL,
    customer_email VARCHAR(160) NULL,
    customer_phone VARCHAR(30) NULL,
    address_line VARCHAR(255) NULL,
    city VARCHAR(80) NULL,
    delivery_method VARCHAR(20) NOT NULL DEFAULT 'delivery',
    delivery_estimate VARCHAR(50) NULL,
    notes TEXT NULL,
    payment_method VARCHAR(20) NOT NULL DEFAULT 'cod',
    card_last4 CHAR(4) NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'placed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE orders
    MODIFY COLUMN user_id INT NULL;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS customer_name VARCHAR(120) NULL AFTER user_id;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS customer_email VARCHAR(160) NULL AFTER customer_name;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS customer_phone VARCHAR(30) NULL AFTER customer_email;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS address_line VARCHAR(255) NULL AFTER customer_phone;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS city VARCHAR(80) NULL AFTER address_line;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS delivery_method VARCHAR(20) NOT NULL DEFAULT 'delivery' AFTER city;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS delivery_estimate VARCHAR(50) NULL AFTER delivery_method;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER delivery_estimate;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) NOT NULL DEFAULT 'cod' AFTER notes;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS card_last4 CHAR(4) NULL AFTER payment_method;

ALTER TABLE orders
    ADD INDEX idx_orders_user_created (user_id, created_at);

ALTER TABLE orders
    ADD INDEX idx_orders_status_created (status, created_at);

ALTER TABLE orders
    ADD INDEX idx_orders_created (created_at);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_id (order_id)
);

ALTER TABLE order_items
    ADD INDEX idx_order_items_product (product_id);

INSERT INTO users (username, password, role)
VALUES ('admin', '$2y$10$0wuMfhfeiJTwe41E2r96uupHHA0PcIeMRR8t2Ui/qGr7pKzKfT40a', 'admin')
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = VALUES(role);

INSERT INTO products (name, description, image_path, category, stock_quantity, is_active, price)
SELECT seed.name, seed.description, seed.image_path, seed.category, seed.stock_quantity, seed.is_active, seed.price
FROM (
    SELECT 'Butter Croissant' AS name, 'Flaky pastry layered with rich butter, baked fresh every morning.' AS description, '' AS image_path, 'Pastries' AS category, 48 AS stock_quantity, 1 AS is_active, 320.00 AS price
    UNION ALL
    SELECT 'Cinnamon Bun', 'Soft swirls with cinnamon sugar and a light glaze for tea-time comfort.', '', 'Bread', 36, 1, 380.00
    UNION ALL
    SELECT 'Chocolate Fudge Cake Slice', 'Moist chocolate sponge with silky fudge frosting and cocoa crumbs.', '', 'Cakes', 22, 1, 490.00
    UNION ALL
    SELECT 'Chicken Puff', 'Golden baked puff pastry filled with gently spiced chicken and onion.', '', 'Pastries', 32, 1, 350.00
    UNION ALL
    SELECT 'Vanilla Cream Donut', 'Classic donut with smooth vanilla cream filling and sugar dusting.', '', 'Pastries', 44, 1, 290.00
    UNION ALL
    SELECT 'Brioche Burger Bun Pack', 'Freshly baked soft brioche buns, perfect for homemade burgers.', '', 'Bread', 18, 1, 640.00
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM products);