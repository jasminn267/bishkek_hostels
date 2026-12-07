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
