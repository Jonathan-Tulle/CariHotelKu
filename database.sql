-- ============================================================
-- database.sql
-- CariHotelKu - Booking Hotel Sulawesi Utara
-- ============================================================

-- Membuat database
CREATE DATABASE IF NOT EXISTS carihotelku;
USE carihotelku;

-- ============================================================
-- TABEL users (dengan 3 role: admin, staff, customer)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABEL hotels (dengan soft delete)
-- ============================================================
CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(100) NOT NULL,
    rating DECIMAL(2,1) DEFAULT 4.0,
    price INT NOT NULL,
    icon VARCHAR(10) DEFAULT '🏨',
    description TEXT,
    amenities TEXT,   -- JSON string
    deleted_at TIMESTAMP NULL DEFAULT NULL  -- Soft delete
);

-- ============================================================
-- TABEL bookings
-- ============================================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    room_name VARCHAR(50),
    nights INT,
    checkin DATE,
    checkout DATE,
    total_price INT,
    phone VARCHAR(20),
    status ENUM('confirmed', 'cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id)
);

-- ============================================================
-- TABEL team_members
-- ============================================================
CREATE TABLE IF NOT EXISTS team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    role VARCHAR(100),
    icon VARCHAR(10),
    email VARCHAR(100)
);

-- ============================================================
-- TABEL reviews (Rating & Komentar)
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Users (password: "password" sudah di-hash bcrypt)
INSERT INTO users (name, email, password, role) VALUES
('Admin Hotel', 'admin@CariHotelKu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Budi Santoso', 'customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- Data Hotels
INSERT INTO hotels (name, location, rating, price, icon, description, amenities, deleted_at) VALUES
('Grand Whiz Megamas Manado', 'Manado', 4.8, 650000, '🏨', 'Hotel bintang 4 dengan pemandangan laut, kolam renang infinity.', '["Kolam Renang","Spa","Restoran","WiFi","Parkir"]', NULL),
('Sintesa Peninsula Hotel', 'Manado', 4.9, 850000, '🏨', 'Hotel ikonik 5 bintang dengan pemandangan Teluk Manado.', '["Sea View","Rooftop Bar","Fitness","Spa"]', NULL),
('Murex Dive Resort', 'Likupang', 4.9, 1200000, '🏖️', 'Resort tepi pantai dengan spot diving terbaik.', '["Private Beach","Diving","Restaurant"]', NULL),
('Onong Resort & Spa', 'Likupang', 4.8, 950000, '🏝️', 'Resort mewah dengan private pool villa.', '["Private Pool","Spa","Beach Club"]', NULL),
('Tomohon Highland Resort', 'Tomohon', 4.7, 680000, '⛰️', 'Resort di dataran tinggi dengan pemandian air panas.', '["Hot Spring","Mountain View","Restaurant"]', NULL),
('Tangkoko Jungle Resort', 'Bitung', 4.6, 780000, '🌿', 'Eco-resort di dalam hutan dekat Cagar Alam.', '["Trekking","Local Guide","Campfire"]', NULL);

-- Data Team Members
INSERT INTO team_members (name, nim, role, icon, email) VALUES
('Andi Setiawan', '20240001', 'Project Manager & Backend', '👨‍💻', 'andi@example.com'),
('Budi Prasetyo', '20240002', 'Frontend Developer', '🎨', 'budi@example.com'),
('Citra Dewi', '20240003', 'Database Engineer', '🗄️', 'citra@example.com'),
('Dedi Kurniawan', '20240004', 'UI/UX Designer', '🖌️', 'dedi@example.com'),
('Eka Fitriani', '20240005', 'Quality Assurance', '✅', 'eka@example.com');

-- ============================================================
-- DATA BOOKING CONTOH (untuk testing review)
-- ============================================================

INSERT INTO bookings (code, user_id, hotel_id, room_name, nights, checkin, checkout, total_price, phone, status) VALUES
('BK2024001', 2, 1, 'Deluxe Room', 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 1300000, '08123456789', 'confirmed'),
('BK2024002', 2, 2, 'Executive Suite', 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2550000, '08123456789', 'confirmed'),
('BK2024003', 2, 3, 'Family Room', 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 2400000, '08123456789', 'confirmed');

-- ============================================================
-- DATA REVIEW CONTOH (untuk testing)
-- ============================================================

INSERT INTO reviews (booking_id, user_id, hotel_id, rating, comment) VALUES
(1, 2, 1, 5, 'Hotel sangat bagus! Kolam renangnya infinity pool keren. Pemandangan lautnya indah. Pelayanan ramah. Recommended!'),
(2, 2, 2, 4, 'Kamar nyaman dan bersih. Sarapan enak. Lokasi strategis di pusat kota. Harga sedikit mahal tapi sebanding.'),
(3, 2, 3, 5, 'Pantainya cantik banget! Snorkelingnya seru. Pengalaman menginap tak terlupakan. Pasti balik lagi kesini!');

-- ============================================================
-- UPDATE RATING HOTEL BERDASARKAN REVIEW
-- ============================================================

UPDATE hotels SET rating = (SELECT AVG(rating) FROM reviews WHERE hotel_id = 1) WHERE id = 1;
UPDATE hotels SET rating = (SELECT AVG(rating) FROM reviews WHERE hotel_id = 2) WHERE id = 2;
UPDATE hotels SET rating = (SELECT AVG(rating) FROM reviews WHERE hotel_id = 3) WHERE id = 3;

-- ============================================================
-- UPDATE ADMIN ROLE (pastikan admin@CariHotelKu.com adalah admin)
-- ============================================================

UPDATE users SET role = 'admin' WHERE email = 'admin@CariHotelKu.com';

-- ============================================================
-- UPDATE DATABASE
-- ============================================================

-- Tambah kolom cancel ke tabel bookings
ALTER TABLE bookings 
    MODIFY COLUMN status ENUM('confirmed', 'cancel_requested', 'cancelled') DEFAULT 'confirmed',
    ADD COLUMN cancel_reason TEXT NULL,
    ADD COLUMN cancel_request_reason TEXT NULL;

-- Tambah kolom gambar ke tabel hotels
ALTER TABLE hotels 
    ADD COLUMN image_path VARCHAR(255) NULL;

-- ============================================================
-- SELESAI
-- ============================================================
