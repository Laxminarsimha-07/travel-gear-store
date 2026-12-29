-- Creates the database, the tables and the sample products.
-- Prices are stored in paise (1 rupee = 100 paise) as whole numbers.

CREATE DATABASE IF NOT EXISTS travel_gear_store CHARACTER SET utf8mb4;
USE travel_gear_store;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(40) NOT NULL,
    description VARCHAR(500) NOT NULL,
    price_paise INT NOT NULL,
    INDEX idx_category_price (category, price_paise)
);

-- Each colour of a product has its own stock.
CREATE TABLE variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    colour VARCHAR(40) NOT NULL,
    hex CHAR(7) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products (id),
    UNIQUE KEY uq_product_colour (product_id, colour),
    CHECK (stock >= 0)
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token CHAR(32) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    phone CHAR(10) NOT NULL,
    address VARCHAR(300) NOT NULL,
    pincode CHAR(6) NOT NULL,
    payment_method ENUM('cod', 'online') NOT NULL,
    status ENUM('placed', 'pending', 'paid', 'cancelled', 'refund_due') NOT NULL,
    shipping_paise INT NOT NULL,
    total_paise INT NOT NULL,
    razorpay_order_id VARCHAR(40) NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_created (status, created_at)
);

-- The price is copied here, so old orders stay correct when a price changes.
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    variant_id INT NOT NULL,
    quantity INT NOT NULL,
    price_paise INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders (id),
    FOREIGN KEY (variant_id) REFERENCES variants (id)
);

-- Remembers which webhook events were handled, so a repeat does nothing.
CREATE TABLE webhook_events (
    event_id VARCHAR(64) PRIMARY KEY,
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (id, slug, name, category, description, price_paise) VALUES
(1, 'ridge-backpack',   'Ridge Backpack',   'Backpacks',  'A 26 litre roll-top backpack with a padded laptop sleeve and two side pockets for bottles.', 189900),
(2, 'metro-backpack',   'Metro Backpack',   'Backpacks',  'A slim 20 litre backpack for college and office, with a front pocket for small things.', 149900),
(3, 'weekend-duffel',   'Weekend Duffel',   'Duffels',    'A 30 litre duffel for two-night trips. Carry it by hand or use the shoulder strap.', 179900),
(4, 'station-duffel',   'Station Duffel',   'Duffels',    'A 40 litre duffel with a wide opening, made for long train journeys.', 219900),
(5, 'loop-sling',       'Loop Sling',       'Slings',     'A small sling for your phone, passport and wallet when you walk around a new city.', 79900),
(6, 'cable-organiser',  'Cable Organiser',  'Organisers', 'Keeps chargers, cables and earphones in one flat case.', 49900);

INSERT INTO variants (product_id, colour, hex, stock) VALUES
(1, 'Forest', '#2F5D50', 8), (1, 'Charcoal', '#3A3F47', 5),
(2, 'Indigo', '#34477A', 10), (2, 'Rust', '#A8512F', 1),
(3, 'Charcoal', '#3A3F47', 6), (3, 'Mustard', '#B9862B', 4),
(4, 'Forest', '#2F5D50', 3),
(5, 'Rust', '#A8512F', 12), (5, 'Indigo', '#34477A', 0),
(6, 'Mustard', '#B9862B', 20);
