-- Database: `rocell_inventory`

CREATE DATABASE IF NOT EXISTS `rocell_inventory`;
USE `rocell_inventory`;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'staff') DEFAULT 'staff',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories Table (Types of tiles: Floor, Wall, Bathroom, etc.)
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table (Tiles)
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(50) UNIQUE NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `category_id` INT,
    `price` DECIMAL(10, 2) NOT NULL,
    `stock_quantity` INT DEFAULT 0,
    `image` VARCHAR(255),
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
);

-- Transactions/Movements
CREATE TABLE IF NOT EXISTS `transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `type` ENUM('in', 'out') NOT NULL, -- 'in' for restocking, 'out' for sales
    `quantity` INT NOT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
);

-- Insert Default Admin User (password: admin123)
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `users` (`username`, `password`, `role`) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert Dummy Categories
INSERT INTO `categories` (`name`, `description`) VALUES 
('Floor Tiles', 'Durable tiles for flooring'),
('Wall Tiles', 'Decorative tiles for walls'),
('Bathroom', 'Anti-slip and moisture resistant'),
('Outdoor', 'Heavy duty outdoor tiles');

-- Insert Dummy Products
INSERT INTO `products` (`sku`, `name`, `category_id`, `price`, `stock_quantity`, `description`) VALUES 
('ROC-001', 'Marble White 60x60', 1, 1200.00, 500, 'Premium white marble finish floor tile'),
('ROC-002', 'Rustic Earth 30x30', 4, 850.00, 300, 'Natural earth tone outdoor tile'),
('ROC-003', 'Glossy Blue', 3, 950.00, 200, 'High gloss blue bathroom tile');
