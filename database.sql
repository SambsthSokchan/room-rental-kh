-- Create Database
CREATE DATABASE IF NOT EXISTS room_rental CHARACTER SET utf8 COLLATE utf8_general_ci;
USE room_rental;

-- Users Table
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name  VARCHAR(50) NOT NULL,
    email      VARCHAR(100) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20),
    university VARCHAR(100),
    profile_image VARCHAR(255),
    role       ENUM('student','landlord','admin') DEFAULT 'student',
    landlord_request ENUM('none','pending') DEFAULT 'none',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms Table
CREATE TABLE rooms (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    landlord_id INT NOT NULL,
    title       VARCHAR(150) NOT NULL,
    description TEXT,
    price       DECIMAL(8,2) NOT NULL,
    type        ENUM('single','double','studio','apartment','shared'),
    district    VARCHAR(100),
    address     VARCHAR(255),
    status      ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Room Images Table
CREATE TABLE room_images (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Messages Table
CREATE TABLE messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    room_id     INT NOT NULL,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id)     REFERENCES rooms(id),
    FOREIGN KEY (sender_id)   REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);

-- Saved Rooms Table
CREATE TABLE saved_rooms (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id    INT NOT NULL,
    saved_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (room_id)    REFERENCES rooms(id)
);

-- Sample Admin Account (password: admin123)
INSERT INTO users (first_name, last_name, email, password, role)
VALUES ('Admin1', 'RoomKH', 'admin@roomkh1.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Sample Landlord (password: test123)
INSERT INTO users (first_name, last_name, email, password, role)
VALUES ('Dara', 'Sok', 'landlord@test.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'landlord');

-- Sample Rooms (approved for testing Module B)
INSERT INTO rooms (landlord_id, title, description, price, type, district, address, status) VALUES
(2, 'Cozy Studio Near RUPP', 'Clean studio room near RUPP campus. WiFi included.', 120, 'studio', 'Toul Kork', 'St. 289, Toul Kork', 'approved'),
(2, 'Single Room BKK1', 'Quiet single room in BKK1 area. Near cafes and markets.', 85, 'single', 'Chamkarmon', 'BKK1, Chamkarmon', 'approved'),
(2, 'Modern Apartment near ITC', '1BR modern apartment. Kitchen and parking included.', 250, 'apartment', 'Sen Sok', 'St. 118, Sen Sok', 'approved'),
(2, 'Budget Room for Students', 'Affordable shared room near PPIT university.', 55, 'shared', 'Meanchey', 'Meanchey District', 'approved');
