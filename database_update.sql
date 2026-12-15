-- ---------------------------------------------------------------------
-- Обновление базы: решения администратора по жалобам на фото.
-- Выполнять, только если база `hostel` уже создана по прежнему database.sql.
-- Если база создаётся заново — этот файл не нужен, всё есть в database.sql.
--
-- phpMyAdmin → база `hostel` → вкладка SQL → вставить → Go.
-- ---------------------------------------------------------------------

USE hostel;

-- Фото можно скрыть от гостей, не удаляя запись и файл
ALTER TABLE hostel_photos
    ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0 AFTER caption;

-- Что именно решил администратор и когда
ALTER TABLE photo_reports
    ADD COLUMN admin_action ENUM('hidden','kept') NULL AFTER admin_decision,
    ADD COLUMN resolved_at TIMESTAMP NULL AFTER created_at;


-- Меню питания (добавлено вместе с показом занятости мест)
CREATE TABLE IF NOT EXISTS menu_items (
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


-- Уведомления
CREATE TABLE IF NOT EXISTS notifications (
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
