CREATE DATABASE IF NOT EXISTS fpw_db;
USE fpw_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    email VARCHAR(255) NOT NULL UNIQUE,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    age INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    email VARCHAR(255),
    contact_number VARCHAR(20),
    event_name VARCHAR(255) NOT NULL,
    event_date VARCHAR(50) NOT NULL,
    seat_section VARCHAR(50) NOT NULL,
    seat_label VARCHAR(100) NOT NULL,
    ticket_type ENUM('PRIORITY','STANDARD') NOT NULL,
    ticket_qty INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'COD',
    receipt_number VARCHAR(30) NOT NULL UNIQUE,
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    item_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 1,
    ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS wrestlers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ring_name VARCHAR(150) NOT NULL,
    weight VARCHAR(50),
    division ENUM('Men''s','Women''s') NOT NULL DEFAULT 'Men''s',
    status ENUM('Active','Injured','Inactive','Retired') NOT NULL DEFAULT 'Active',
    total_matches INT NOT NULL DEFAULT 0,
    wins INT NOT NULL DEFAULT 0,
    losses INT NOT NULL DEFAULT 0,
    subtitle VARCHAR(255),
    image_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(255) NOT NULL,
    event_date VARCHAR(50) NOT NULL,
    venue VARCHAR(255),
    location VARCHAR(255),
    price_start DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('On Sale','Upcoming','Draft','Completed') NOT NULL DEFAULT 'Upcoming',
    poster_path VARCHAR(500),
    total_capacity INT NOT NULL DEFAULT 5000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS merchandise (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Apparel',
    description TEXT,
    size VARCHAR(50),
    color VARCHAR(100),
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    unisex ENUM('Yes','No') NOT NULL DEFAULT 'Yes',
    image_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    category ENUM('Announcement','Match Promo','Interview','Recap','General') NOT NULL DEFAULT 'General',
    status ENUM('Published','Draft') NOT NULL DEFAULT 'Draft',
    cover_image VARCHAR(500),
    content TEXT,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS homepage_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(100) NOT NULL UNIQUE,
    title VARCHAR(255),
    subtitle VARCHAR(500),
    image_path VARCHAR(500),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS merch_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    barangay VARCHAR(255),
    province VARCHAR(100),
    region VARCHAR(100),
    zip_code VARCHAR(10),
    payment_method VARCHAR(50) NOT NULL DEFAULT 'COD',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(11,8) DEFAULT NULL,
    status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    ordered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS merch_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    merch_id INT,
    item_name VARCHAR(255) NOT NULL,
    size VARCHAR(50),
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    FOREIGN KEY (order_id) REFERENCES merch_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (merch_id) REFERENCES merchandise(id) ON DELETE SET NULL
);

INSERT IGNORE INTO homepage_content (section_key, title, subtitle) VALUES
    ('hero_banner',  'FPW APRIL 1 MAIN EVENT BANNER', 'MAIN EVENT — CHAMPIONSHIP NIGHT'),
    ('featured_wrestler', 'Featured Wrestler', 'Highlighting FPW''s finest'),
    ('merch_promo', 'Merch Promo Banner', 'Official FPW Merchandise');

-- Philippine Location Tables
CREATE TABLE IF NOT EXISTS ph_regions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS ph_provinces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    region_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ph_cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    province_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    FOREIGN KEY (province_id) REFERENCES ph_provinces(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ph_barangays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    FOREIGN KEY (city_id) REFERENCES ph_cities(id) ON DELETE CASCADE
);

-- Add payment_method to bookings if it doesn't exist (for existing databases)
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NOT NULL DEFAULT 'COD' AFTER price;

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
