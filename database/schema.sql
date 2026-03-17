-- Luxury Salon Management System Database Schema
-- Clean, scalable structure with proper relationships

CREATE DATABASE IF NOT EXISTS luxury_salon;
USE luxury_salon;

-- Users table for staff (admin, stylists, receptionists)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'stylist', 'receptionist') NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(100),
    bio TEXT,
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Customers table for public booking
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    date_of_birth DATE,
    preferences TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table with image upload capability
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category ENUM('hair', 'spa', 'nails', 'makeup', 'other') NOT NULL,
    duration INT NOT NULL, -- in minutes
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255), -- For service image upload
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments table
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    service_id INT NOT NULL,
    stylist_id INT,
    date DATE NOT NULL,
    time TIME NOT NULL,
    duration INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'no-show') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (stylist_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Stylist availability table
CREATE TABLE stylist_availability (
    id INT PRIMARY KEY AUTO_INCREMENT,
    stylist_id INT NOT NULL,
    day_of_week INT NOT NULL, -- 0=Sunday, 1=Monday, etc.
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (stylist_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Service images table for multiple images per service
CREATE TABLE service_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    service_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Testimonials table for public website
CREATE TABLE testimonials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    customer_image VARCHAR(255),
    content TEXT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Blog/news table
CREATE TABLE blog_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    excerpt VARCHAR(300),
    author_id INT,
    image VARCHAR(255),
    is_published BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert sample admin user (password: admin123)
INSERT INTO users (name, email, password, role, phone) VALUES
('Admin User', 'admin@salon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+1234567890');

-- Insert sample stylist (password: stylist123)
INSERT INTO users (name, email, password, role, phone, specialization, bio, profile_image) VALUES
('Sarah Johnson', 'stylist@salon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'stylist', '+1234567891', 'Hair Coloring & Styling', 'With over 10 years of experience in luxury salons, Sarah specializes in color correction, balayage, and luxury hair treatments. Certified in Keratin treatments and Brazilian blowouts.', 'stylist1.jpg');

-- Insert sample receptionist (password: reception123)
INSERT INTO users (name, email, password, role, phone) VALUES
('Emily Davis', 'reception@salon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'receptionist', '+1234567892');

-- Insert sample services
INSERT INTO services (name, description, category, duration, price, image) VALUES
('Luxury Haircut & Style', 'Professional haircut with personalized consultation, shampoo, blow-dry, and styling. Includes scalp massage.', 'hair', 60, 85.00, 'haircut-service.jpg'),
('Premium Hair Coloring', 'Full head color with premium ammonia-free color. Includes consultation, color application, and finishing treatment.', 'hair', 120, 150.00, 'hair-color.jpg'),
('Spa Facial Treatment', 'Deep cleansing facial with customized mask, exfoliation, and massage. Using premium skincare products.', 'spa', 90, 120.00, 'facial-service.jpg'),
('Full Set Gel Nails', 'Full set of gel nails with shaping, cuticle care, and your choice of color or design.', 'nails', 75, 65.00, 'nails-service.jpg'),
('Bridal Makeup Package', 'Complete bridal makeup trial and day-of service with airbrush foundation and waterproof products.', 'makeup', 120, 200.00, 'makeup-service.jpg');

-- Insert sample customers
INSERT INTO customers (name, email, phone, date_of_birth) VALUES
('Jennifer Smith', 'jennifer@email.com', '+1234567893', '1985-04-15'),
('Robert Johnson', 'robert@email.com', '+1234567894', '1990-08-22');

-- Insert sample appointments
INSERT INTO appointments (customer_id, service_id, stylist_id, date, time, duration, price, status) VALUES
(1, 1, 2, CURDATE() + INTERVAL 2 DAY, '14:00:00', 60, 85.00, 'confirmed'),
(2, 3, 2, CURDATE() + INTERVAL 3 DAY, '16:30:00', 90, 120.00, 'pending');

-- Insert sample testimonials
INSERT INTO testimonials (customer_name, content, rating, is_approved) VALUES
('Amanda Wilson', 'Absolutely amazing experience! The staff is professional and the results exceeded my expectations. Luxury Salon is now my go-to place!', 5, TRUE),
('Michael Brown', 'Best salon experience I''ve ever had. Attention to detail is impeccable and the ambiance is so relaxing. Highly recommend!', 5, TRUE);