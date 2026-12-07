-- ---------------------------------------------------------------------
-- Демонстрационные данные для показа работы.
-- Выполнять ПОСЛЕ database.sql:
--   phpMyAdmin -> база hostel -> вкладка SQL -> вставить -> Go
--
-- Пароли: владельцы — owner123, гости — guest123, администратор — admin123.
-- Даты считаются от сегодняшнего дня, поэтому данные всегда актуальны.
-- Фотографии не входят в этот файл: их загружают через сайт.
-- ---------------------------------------------------------------------

USE hostel;

-- Владельцы: первый проверен, второй ждёт проверки администратором
INSERT INTO owners (id, email, password_hash, full_name, phone, status) VALUES
(1, 'owner@bishkek.kg',  '$2y$10$q6DRl0O923Ah6SWHDhjuxuP/hxEIuRfJzurCYJLFEWV66LRd3WUJ6', 'Асанов Азамат Болотович',    '0700111222', 'verified'),
(2, 'owner2@bishkek.kg', '$2y$10$q6DRl0O923Ah6SWHDhjuxuP/hxEIuRfJzurCYJLFEWV66LRd3WUJ6', 'Садыкова Нуржамал Азизовна', '0555987654', 'pending');

INSERT INTO owner_verifications (owner_id, document_path, status) VALUES
(2, 'owners/2/demo-document.pdf', 'pending');

-- Гости
INSERT INTO users (id, email, password_hash, full_name, phone) VALUES
(1, 'guest@bishkek.kg',  '$2y$10$D6NjELvFjtembgC5jMem9erYV8VgcJOlLor/AqSTHquutP1i8Qwqy', 'Жумабекова Айпери Нуркановна', '0555333444'),
(2, 'guest2@bishkek.kg', '$2y$10$D6NjELvFjtembgC5jMem9erYV8VgcJOlLor/AqSTHquutP1i8Qwqy', 'Токтосунов Бекзат Эрмекович',  '0772555666');

-- Три хостела проверенного владельца
INSERT INTO hostels (id, owner_id, name, address, latitude, longitude, phone, description, is_published) VALUES
(1, 1, 'Хостел Ала-Тоо', 'Бишкек, ул. Киевская 100', 42.8760, 74.5700, '0312 900901',
 'В центре, десять минут пешком до площади Ала-Тоо. Общая кухня, стиральная машина, тихий двор.', 1),
(2, 1, 'Хостел Достук',  'Бишкек, пр. Чуй 150',      42.8800, 74.5900, '0312 900902',
 'Рядом с автовокзалом, удобно приезжающим из регионов. Круглосуточное заселение.', 1),
(3, 1, 'Хостел Нооруз',  'Бишкек, ул. Токтогула 90', 42.8700, 74.6100, '0312 900903',
 'Небольшой семейный хостел в зелёном районе. Завтрак включён.', 1);

INSERT INTO hostel_settings (hostel_id, accepts_online, accepts_onsite, free_cancel_hours, cancel_fee_percent) VALUES
(1, 1, 1, 24, 100),
(2, 0, 1, 48, 50),
(3, 1, 1, 24, 100);

-- Комнаты
INSERT INTO rooms (id, hostel_id, number, type, beds, gender, non_smoking, pets_allowed, wheelchair_access, amenities, price_per_night) VALUES
(1, 1, '101', 'dorm',    6, 'mixed',  1, 0, 0, 'wifi,kitchen,shower,locker',       700.00),
(2, 1, '102', 'dorm',    4, 'female', 1, 0, 0, 'wifi,kitchen,shower',              800.00),
(3, 1, '201', 'private', 2, 'mixed',  1, 0, 1, 'wifi,shower,conditioner',         2200.00),
(4, 2, '10',  'dorm',    8, 'male',   1, 1, 0, 'wifi,kitchen,parking',             600.00),
(5, 2, '11',  'private', 2, 'mixed',  1, 1, 0, 'wifi,shower,parking',             1900.00),
(6, 3, 'A1',  'dorm',    4, 'mixed',  1, 0, 0, 'wifi,kitchen,breakfast',           900.00),
(7, 3, 'A2',  'private', 2, 'mixed',  1, 0, 0, 'wifi,shower,breakfast,conditioner',2400.00);

-- Брони: первая уже завершилась, вторая идёт сейчас, третья впереди
INSERT INTO bookings (id, hostel_id, room_id, user_id, check_in, check_out, status, payment_method, amount) VALUES
(1, 1, 1, 1, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 7 DAY, 'confirmed', 'onsite', 2100.00),
(2, 1, 3, 2, CURDATE(),                   CURDATE() + INTERVAL 2 DAY, 'confirmed', 'online', 4400.00),
(3, 2, 4, 1, CURDATE() + INTERVAL 5 DAY,  CURDATE() + INTERVAL 8 DAY, 'confirmed', 'onsite', 1800.00);

-- Проживания: гость по первой броне уже выехал, по второй живёт
INSERT INTO stays (id, hostel_id, room_id, user_id, booking_id, check_in, check_out, status) VALUES
(1, 1, 1, 1, 1, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 7 DAY, 'closed'),
(2, 1, 3, 2, 2, CURDATE(),                   CURDATE() + INTERVAL 2 DAY, 'active');

-- Отзыв по завершённому проживанию
INSERT INTO reviews (id, stay_id, user_id, hostel_id, comment, owner_reply) VALUES
(1, 1, 1, 1, 'Чисто, тихо, кухня большая. Персонал помог с такси в аэропорт в пять утра.',
 'Спасибо! Ждём снова.');

INSERT INTO review_scores (review_id, parameter, score) VALUES
(1, 'location', 9), (1, 'cleanliness', 8), (1, 'quiet', 9),
(1, 'staff', 10),   (1, 'amenities', 7),   (1, 'value', 9);

-- Избранное гостя: нужно, чтобы рекомендации стали персональными
INSERT INTO favorites (user_id, hostel_id) VALUES (1, 3);
