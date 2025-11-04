-- Init SQL for SISTEM PENJUALAN KOPI BERBASIS POS
-- Create database and tables

CREATE DATABASE IF NOT EXISTS sis_penjualan_kopi DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sis_penjualan_kopi;

-- users table
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  name VARCHAR(100) DEFAULT NULL,
  role VARCHAR(20) DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- categories
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

-- products
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category_id INT DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  stock INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- sales (header)
CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  total DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Tunai',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- sale_items (detail)
CREATE TABLE IF NOT EXISTS sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- sample categories and products
INSERT INTO categories (name) VALUES ('Espresso'), ('Milk Based'), ('Cold Brew');

INSERT INTO products (name, category_id, price, stock) VALUES
('Espresso Single', 1, 12000.00, 50),
('Double Espresso', 1, 16000.00, 40),
('Cappuccino', 2, 20000.00, 30),
('Latte', 2, 22000.00, 30),
('Iced Coffee', 3, 18000.00, 25);
