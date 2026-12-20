CREATE DATABASE IF NOT EXISTS laundry CHARACTER SET utf8mb4;
USE laundry;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(15) NOT NULL UNIQUE,   -- satu nomor HP = satu pelanggan
  address VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (name)
);
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  weight_kg DECIMAL(5,2) NOT NULL,
  paket ENUM('reguler','kilat') NOT NULL,
  notes TEXT,
  category ENUM('biasa','noda','rawan_luntur') NOT NULL DEFAULT 'biasa',
  ai_tip VARCHAR(255),
  status ENUM('diterima','dicuci','disetrika','siap','diambil','batal') NOT NULL DEFAULT 'diterima',
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  INDEX (status, paket, created_at)
);
