-- База платформы для владельцев хостелов Бишкека
-- Открыть в phpMyAdmin (XAMPP) или выполнить: mysql -u root < database.sql
-- Кодировка utf8mb4 нужна для русского и кыргызского языков.

CREATE DATABASE IF NOT EXISTS hostel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hostel;

-- Администраторы платформы
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Владельцы хостелов
CREATE TABLE owners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Документы владельцев на проверку
CREATE TABLE owner_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    document_path VARCHAR(255) NOT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    admin_comment VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Гости с аккаунтом
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Коды подтверждения email (для привязки проживания к аккаунту)
CREATE TABLE email_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Хостелы
CREATE TABLE hostels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    phone VARCHAR(30) NULL,
    description TEXT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Настройки хостела: оплата, отмена, тихие часы, заселение 24/7
CREATE TABLE hostel_settings (
    hostel_id INT PRIMARY KEY,
    accepts_online TINYINT(1) NOT NULL DEFAULT 1,
    accepts_onsite TINYINT(1) NOT NULL DEFAULT 1,
    free_cancel_hours INT NOT NULL DEFAULT 24,
    cancel_fee_percent INT NOT NULL DEFAULT 100,
    quiet_from TIME NULL,
    quiet_to TIME NULL,
    check_in_24_7 TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Фото хостела (проверки администратором нет, есть жалобы)
CREATE TABLE hostel_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    caption VARCHAR(200) NULL,
    -- is_hidden ставит администратор по жалобе: гостям фото не показывается,
    -- но сама запись и решение по жалобе сохраняются
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Жалобы гостей на фото
CREATE TABLE photo_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    photo_id INT NOT NULL,
    reporter_user_id INT NOT NULL,
    reason VARCHAR(500) NOT NULL,
    status ENUM('open','resolved') NOT NULL DEFAULT 'open',
    admin_decision VARCHAR(500) NULL,
    admin_action ENUM('hidden','kept') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (photo_id) REFERENCES hostel_photos(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Комнаты
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    number VARCHAR(20) NOT NULL,
    type ENUM('dorm','private','suite') NOT NULL DEFAULT 'dorm',
    beds INT NOT NULL,
    gender ENUM('mixed','female','male') NOT NULL DEFAULT 'mixed',
    non_smoking TINYINT(1) NOT NULL DEFAULT 1,
    pets_allowed TINYINT(1) NOT NULL DEFAULT 0,
    wheelchair_access TINYINT(1) NOT NULL DEFAULT 0,
    amenities VARCHAR(255) NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    UNIQUE KEY uniq_room (hostel_id, number),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Гости без аккаунта (заселяет владелец)
CREATE TABLE guests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    document_no VARCHAR(60) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Брони гостей
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    payment_method ENUM('online','onsite') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CHECK (check_out > check_in)
) ENGINE=InnoDB;

-- Проживания (заселение владельцем)
CREATE TABLE stays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    room_id INT NOT NULL,
    guest_id INT NULL,
    user_id INT NULL,
    booking_id INT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    status ENUM('active','closed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    CHECK (check_out > check_in)
) ENGINE=InnoDB;

-- Платежи (онлайн-заглушка или оплата на месте)
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stay_id INT NULL,
    booking_id INT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('online','onsite') NOT NULL,
    status ENUM('paid','failed') NOT NULL DEFAULT 'paid',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (stay_id) REFERENCES stays(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Отзывы: один на проживание
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stay_id INT NOT NULL UNIQUE,
    user_id INT NOT NULL,
    hostel_id INT NOT NULL,
    comment TEXT NULL,
    owner_reply TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (stay_id) REFERENCES stays(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Оценки по шести параметрам (0–10)
CREATE TABLE review_scores (
    review_id INT NOT NULL,
    parameter ENUM('location','cleanliness','quiet','staff','amenities','value') NOT NULL,
    score TINYINT NOT NULL CHECK (score BETWEEN 0 AND 10),
    PRIMARY KEY (review_id, parameter),
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- История изменений отзыва (окно редактирования 3 суток)
CREATE TABLE review_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    snapshot TEXT NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Избранное гостя
CREATE TABLE favorites (
    user_id INT NOT NULL,
    hostel_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, hostel_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Тестовый администратор: admin@example.com / admin123 (сменить после первого входа)
-- Меню питания хостела: что и почём можно поесть на месте.
-- Владелец ведёт список сам, гость видит его на странице хостела.
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    meal ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'breakfast',
    name VARCHAR(120) NOT NULL,
    description VARCHAR(300) NULL,
    price DECIMAL(10,2) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Уведомления. Одна таблица на все роли: кому адресовано, определяют
-- recipient_type и recipient_id. Так не нужно три похожие таблицы.
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type ENUM('owner','user','admin') NOT NULL,
    recipient_id INT NOT NULL,
    kind ENUM('booking','cancel','review','reply','photo','verification') NOT NULL,
    title VARCHAR(160) NOT NULL,
    body VARCHAR(400) NULL,
    link VARCHAR(200) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient_type, recipient_id, is_read)
) ENGINE=InnoDB;

INSERT INTO admins (email, password_hash, full_name) VALUES
('admin@example.com', '$2y$10$NxP09yj1eTx8nW2akZ7Uvu.mkrJmg.A3GsOvBR3AWDY9KIj5LQRqO', 'Администратор');
