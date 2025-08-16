-- Create the database
CREATE DATABASE services;

-- Switch to the newly created database
USE services;

-- Create the table
CREATE TABLE service_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    author VARCHAR(100),
    short_description VARCHAR(255),
    long_description TEXT,
    link VARCHAR(255)
);