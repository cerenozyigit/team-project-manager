-- Tandem - login database
-- Creates the database and the users table with sample users.
-- Demo login stays disabled until sql/set_demo_password.php is run locally.

CREATE DATABASE IF NOT EXISTS tandem_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tandem_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('manager','member') NOT NULL DEFAULT 'member',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Ahmet Baran Kahraman', 'ahmet@tandem.test', '!', 'manager'),
(2, 'Fatma Talia Çamurlu', 'fatma@tandem.test', '!', 'manager'),
(3, 'Ceren Özyiğit', 'ceren@tandem.test', '!', 'member'),
(4, 'Rana Ezgisu Alır', 'rana@tandem.test', '!', 'member'),
(5, 'Murat Alp Yardım', 'murat@tandem.test', '!', 'member'),
(6, 'Deniz Yılmaz', 'deniz@tandem.test', '!', 'member');
