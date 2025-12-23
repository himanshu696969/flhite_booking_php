-- MySQL Database: my_db
CREATE DATABASE IF NOT EXISTS my_db;
USE my_db;

-- Table structure for table `user`
CREATE TABLE IF NOT EXISTS `user` (
  `full_name` VARCHAR(100) NOT NULL,
  `email_address` VARCHAR(150) NOT NULL UNIQUE,
  `phone_number` VARCHAR(15) NOT NULL,
  `age` INT(3) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `confirm_password` VARCHAR(255) NOT NULL
);

