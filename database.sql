CREATE DATABASE IF NOT EXISTS time_attendance_db;
USE time_attendance_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('employee', 'admin') DEFAULT 'employee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_lat DECIMAL(10, 8) NOT NULL,
    company_lng DECIMAL(11, 8) NOT NULL,
    allowed_radius_meters INT DEFAULT 100
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    check_in_time DATETIME,
    check_out_time DATETIME,
    check_in_lat DECIMAL(10, 8),
    check_in_lng DECIMAL(11, 8),
    check_in_image VARCHAR(255),
    status ENUM('present', 'late', 'absent') DEFAULT 'present',
    date DATE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS leaves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    leave_type ENUM('sick', 'personal', 'vacation') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default admin and a test user
-- Password is 'password' (hashed using password_hash in PHP, but for simplicity here we might need a script to generate it or just insert raw for now and handle hashing in code)
-- For this example, let's assume we will use password_hash in PHP. 
-- INSERT INTO users (username, password, full_name, role) VALUES ('admin', '$2y$10$ExampleHash...', 'Admin User', 'admin');
-- INSERT INTO settings (company_lat, company_lng, allowed_radius_meters) VALUES (13.7563, 100.5018, 500); -- Example: Bangkok
