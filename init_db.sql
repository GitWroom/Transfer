-- Initialization Script for Database

-- Create tables if they don't exist
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100),
    price DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert test data
INSERT INTO users (name, email, created_at) VALUES 
('Test User 1', 'testuser1@example.com', '2026-01-23 18:28:24'),
('Test User 2', 'testuser2@example.com', '2026-01-23 18:28:24');

INSERT INTO products (name, price, created_at) VALUES 
('Test Product 1', 19.99, '2026-01-23 18:28:24'),
('Test Product 2', 29.99, '2026-01-23 18:28:24');
