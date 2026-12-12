-- Drop existing tables if any
DROP TABLE IF EXISTS attendance_details;
DROP TABLE IF EXISTS participant_details;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS participants;
DROP TABLE IF EXISTS form_fields;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS users;

-- Create tables without foreign keys first
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    gender ENUM('Laki-laki', 'Perempuan') NULL,
    institution VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    event_number VARCHAR(100),
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    location VARCHAR(255),
    image_path VARCHAR(255),
    status ENUM('upcoming', 'active', 'past') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE form_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NULL,
    field_label VARCHAR(255) NOT NULL,
    field_type ENUM('text', 'number', 'select', 'textarea', 'date', 'email') DEFAULT 'text',
    field_options TEXT,
    is_required BOOLEAN DEFAULT TRUE,
    order_position INT DEFAULT 0,
    form_type ENUM('attendance', 'participant') DEFAULT 'attendance',
    INDEX idx_event_id (event_id),
    INDEX idx_form_type (form_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    certificate_code VARCHAR(100) UNIQUE,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_event_id (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE participant_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT NOT NULL,
    form_field_id INT NOT NULL,
    field_value TEXT,
    INDEX idx_participant_id (participant_id),
    INDEX idx_form_field_id (form_field_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_id (event_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attendance_id INT NOT NULL,
    form_field_id INT NOT NULL,
    field_value TEXT,
    INDEX idx_attendance_id (attendance_id),
    INDEX idx_form_field_id (form_field_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin
INSERT INTO users (fullname, username, password, role) VALUES 
('Administrator', 'admin', 'GANTI_DENGAN_HASH_BARU', 'admin');
