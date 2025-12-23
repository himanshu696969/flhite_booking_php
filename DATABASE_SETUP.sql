-- MySQL Database: my_db
CREATE DATABASE IF NOT EXISTS my_db;
USE my_db;

-- Table structure for table user
CREATE TABLE IF NOT EXISTS user (
  id INT PRIMARY KEY AUTO_INCREMENT,
  full_name VARCHAR(100) NOT NULL,
  email_address VARCHAR(150) NOT NULL UNIQUE,
  phone_number VARCHAR(15) NOT NULL,
  age INT(3) NOT NULL,
  gender ENUM('Male', 'Female', 'Other') NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table structure for table flights
CREATE TABLE IF NOT EXISTS flights (
  id INT PRIMARY KEY AUTO_INCREMENT,
  airline VARCHAR(100) NOT NULL,
  departure_city VARCHAR(100) NOT NULL,
  arrival_city VARCHAR(100) NOT NULL,
  departure_date DATE NOT NULL,
  departure_time TIME NOT NULL,
  arrival_time TIME NOT NULL,
  price INT NOT NULL,
  available_seats INT NOT NULL,
  total_seats INT NOT NULL,
  status ENUM('active', 'cancelled') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

