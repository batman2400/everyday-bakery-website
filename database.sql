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
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

INSERT INTO users (username, password, role)
VALUES ('admin', '$2y$05$xG5bgkAX.uqCE2Zh6A5DE.AongLx.EgGfA.h3gQ51ZfAFIg8dEc12', 'admin')
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = VALUES(role);

INSERT INTO products (name, description, price)
SELECT seed.name, seed.description, seed.price
FROM (
    SELECT 'Butter Croissant' AS name, 'Flaky pastry layered with rich butter, baked fresh every morning.' AS description, 320.00 AS price
    UNION ALL
    SELECT 'Cinnamon Bun', 'Soft swirls with cinnamon sugar and a light glaze for tea-time comfort.', 380.00
    UNION ALL
    SELECT 'Chocolate Fudge Cake Slice', 'Moist chocolate sponge with silky fudge frosting and cocoa crumbs.', 490.00
    UNION ALL
    SELECT 'Chicken Puff', 'Golden baked puff pastry filled with gently spiced chicken and onion.', 350.00
    UNION ALL
    SELECT 'Vanilla Cream Donut', 'Classic donut with smooth vanilla cream filling and sugar dusting.', 290.00
    UNION ALL
    SELECT 'Brioche Burger Bun Pack', 'Freshly baked soft brioche buns, perfect for homemade burgers.', 640.00
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM products);