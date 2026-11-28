-- =====================================================================
-- SkyGo — Hệ thống website bán vé máy bay (Nhóm 8)
-- Script tạo cơ sở dữ liệu skygo_db và dữ liệu mẫu
-- Khớp với thiết kế CSDL ở Chương 3 báo cáo (7 bảng, đầy đủ khóa ngoại)
-- =====================================================================

SET NAMES utf8mb4;
DROP DATABASE IF EXISTS skygo_db;
CREATE DATABASE skygo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skygo_db;

-- ---------------------------------------------------------------------
-- Tài khoản MySQL dùng cho website (khớp DB_USER / DB_PASS trong config.php)
-- Cần chạy script bằng tài khoản có quyền tạo user (ví dụ root trong XAMPP)
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'skygo_app'@'localhost' IDENTIFIED BY 'skygo_pass';
GRANT ALL PRIVILEGES ON skygo_db.* TO 'skygo_app'@'localhost';
FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------
-- 1) users — phụ trách: Nguyễn Kiều Trang
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id        INT(11) AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    phone          VARCHAR(15)  NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) airports — phụ trách: Trương Thị Kim Ngọc
-- ---------------------------------------------------------------------
CREATE TABLE airports (
    airport_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    code       VARCHAR(5)   NOT NULL UNIQUE,
    name       VARCHAR(100) NOT NULL,
    city       VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) airlines — phụ trách: Phạm Thị Yến Vi
-- ---------------------------------------------------------------------
CREATE TABLE airlines (
    airline_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(50) NOT NULL,
    code       VARCHAR(10) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) flights — phụ trách: Trương Thị Kim Ngọc
-- ---------------------------------------------------------------------
CREATE TABLE flights (
    flight_id      INT(11) AUTO_INCREMENT PRIMARY KEY,
    flight_no      VARCHAR(10) NOT NULL,
    airline_id     INT(11) NOT NULL,
    origin_id      INT(11) NOT NULL,
    destination_id INT(11) NOT NULL,
    depart_time    DATETIME NOT NULL,
    arrive_time    DATETIME NOT NULL,
    price          DECIMAL(10,2) NOT NULL,
    seats_left     INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_flights_airline     FOREIGN KEY (airline_id)     REFERENCES airlines(airline_id),
    CONSTRAINT fk_flights_origin      FOREIGN KEY (origin_id)      REFERENCES airports(airport_id),
    CONSTRAINT fk_flights_destination FOREIGN KEY (destination_id) REFERENCES airports(airport_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5) bookings — phụ trách: Lương Trần Thanh Thảo
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    booking_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id    INT(11) NOT NULL,
    flight_id  INT(11) NOT NULL,
    status     ENUM('confirmed','pending','cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user   FOREIGN KEY (user_id)   REFERENCES users(user_id),
    CONSTRAINT fk_bookings_flight FOREIGN KEY (flight_id) REFERENCES flights(flight_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6) passengers — phụ trách: Trịnh Đắc Thắng
-- ---------------------------------------------------------------------
CREATE TABLE passengers (
    passenger_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    booking_id   INT(11) NOT NULL,
    full_name    VARCHAR(100) NOT NULL,
    document_no  VARCHAR(20) NULL,
    dob          DATE NULL,
    CONSTRAINT fk_passengers_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7) payments — phụ trách: Lương Trần Thanh Thảo
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    payment_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    booking_id INT(11) NOT NULL,
    method     VARCHAR(30) NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    paid_at    DATETIME NULL,
    status     ENUM('paid','unpaid') NOT NULL DEFAULT 'unpaid',
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DỮ LIỆU MẪU
-- =====================================================================

-- Tài khoản mẫu: mật khẩu đã hash bằng password_hash() (PASSWORD_DEFAULT)
--   admin@skygo.vn   / mật khẩu: admin123
--   các khách hàng   / mật khẩu: password123
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Admin SkyGo',      'admin@skygo.vn',  '0900000000', '$2y$10$qVFARTKwdZoSjgPmn.msieqr0upMzTDm1jm3z0mcITWOInnsABBpy', 'admin'),
('Nguyễn Văn A',      'vana@email.com',  '0909123456', '$2y$10$EDKNgQ/RQ3tIRmDdH2nOw..Fh1u6R7tTkO4lqMtoMUdktcfK9TQ82', 'customer'),
('Trần Thị B',        'tranb@email.com', '0912555888', '$2y$10$EDKNgQ/RQ3tIRmDdH2nOw..Fh1u6R7tTkO4lqMtoMUdktcfK9TQ82', 'customer'),
('Lê Văn C',          'levanc@email.com','0987222111', '$2y$10$EDKNgQ/RQ3tIRmDdH2nOw..Fh1u6R7tTkO4lqMtoMUdktcfK9TQ82', 'customer'),
('Phạm Thị D',        'phamd@email.com', '0978333444', '$2y$10$EDKNgQ/RQ3tIRmDdH2nOw..Fh1u6R7tTkO4lqMtoMUdktcfK9TQ82', 'customer');

INSERT INTO airports (code, name, city) VALUES
('SGN', 'Sân bay Tân Sơn Nhất',     'TP. Hồ Chí Minh'),
('HAN', 'Sân bay Nội Bài',          'Hà Nội'),
('DAD', 'Sân bay Đà Nẵng',          'Đà Nẵng'),
('CXR', 'Sân bay Cam Ranh',         'Nha Trang'),
('PQC', 'Sân bay Phú Quốc',         'Phú Quốc'),
('HUI', 'Sân bay Phú Bài',          'Huế');

INSERT INTO airlines (name, code) VALUES
('Vietnam Airlines', 'HVN'),
('Vietjet Air',       'VJC'),
('Bamboo Airways',    'QH');

-- Chuyến bay: xuất phát chủ yếu từ SGN (TP.HCM) đi các điểm đến còn lại và chiều ngược lại
INSERT INTO flights (flight_no, airline_id, origin_id, destination_id, depart_time, arrive_time, price, seats_left) VALUES
('VN204', 1, 1, 2, '2026-11-20 06:00:00', '2026-11-20 08:10:00', 1890000, 42),
('VJ114', 2, 1, 2, '2026-11-20 09:15:00', '2026-11-20 11:20:00', 1290000, 18),
('QH202', 3, 1, 2, '2026-11-20 14:30:00', '2026-11-20 16:40:00', 1590000, 0),
('VN207', 1, 2, 1, '2026-11-21 07:20:00', '2026-11-21 09:30:00', 1950000, 36),
('VJ902', 2, 1, 3, '2026-11-20 06:45:00', '2026-11-20 08:05:00', 990000,  55),
('QH306', 3, 1, 3, '2026-11-20 12:00:00', '2026-11-20 13:20:00', 1150000, 7),
('VN408', 1, 1, 4, '2026-11-20 08:30:00', '2026-11-20 09:40:00', 1050000, 29),
('VJ412', 2, 1, 4, '2026-11-20 17:50:00', '2026-11-20 19:00:00', 850000,  3),
('VN520', 1, 1, 5, '2026-11-20 10:10:00', '2026-11-20 11:25:00', 1750000, 24),
('QH510', 3, 1, 5, '2026-11-20 15:40:00', '2026-11-20 16:55:00', 1690000, 0),
('VN611', 1, 1, 6, '2026-11-20 13:05:00', '2026-11-20 14:20:00', 1390000, 31),
('VJ118', 2, 2, 3, '2026-11-20 07:00:00', '2026-11-20 08:45:00', 1450000, 20),
('VN205', 1, 3, 1, '2026-11-20 18:20:00', '2026-11-20 19:40:00', 980000,  47),
('QH207', 3, 4, 1, '2026-11-20 19:10:00', '2026-11-20 20:25:00', 1050000, 15),
('VN409', 1, 5, 1, '2026-11-20 20:00:00', '2026-11-20 21:15:00', 1700000, 33);

INSERT INTO bookings (user_id, flight_id, status, created_at) VALUES
(2, 1, 'confirmed', '2026-11-05 10:12:00'),
(3, 5, 'confirmed', '2026-11-06 09:03:00'),
(4, 7, 'pending',   '2026-11-07 15:40:00'),
(2, 9, 'cancelled', '2026-11-08 11:20:00'),
(5, 11,'confirmed', '2026-11-09 08:55:00');

INSERT INTO passengers (booking_id, full_name, document_no, dob) VALUES
(1, 'Nguyễn Văn A',    '079123456789', '1995-03-12'),
(2, 'Trần Thị B',      '079234567890', '1998-07-21'),
(3, 'Phạm Thị D',      '079345678901', '2000-01-30'),
(4, 'Nguyễn Văn A',    '079123456789', '1995-03-12'),
(5, 'Hoàng Văn E',     '079456789012', '1990-11-05');

INSERT INTO payments (booking_id, method, amount, paid_at, status) VALUES
(1, 'Thẻ tín dụng',     1890000, '2026-11-05 10:15:00', 'paid'),
(2, 'Ví điện tử',        990000, '2026-11-06 09:05:00', 'paid'),
(3, 'Chuyển khoản',     1050000, NULL,                   'unpaid'),
(4, 'Thẻ tín dụng',     1750000, '2026-11-08 11:22:00', 'paid'),
(5, 'Ví điện tử',       1390000, '2026-11-09 08:57:00', 'paid');
