<?php
declare(strict_types=1);

/**
 * Меню питания хостела.
 * Владелец ведёт список блюд, гость видит его на странице хостела.
 */

const MEALS = ['breakfast', 'lunch', 'dinner', 'snack'];

/**
 * Блюда хостела. $onlyAvailable — для гостя: скрытые позиции не показываем.
 * Порядок: по времени приёма пищи, затем по названию.
 */
function hostel_menu(int $hostelId, bool $onlyAvailable = false): array
{
    $sql = 'SELECT * FROM menu_items WHERE hostel_id = ?';
    if ($onlyAvailable) {
        $sql .= ' AND is_available = 1';
    }
    $sql .= " ORDER BY FIELD(meal, 'breakfast', 'lunch', 'dinner', 'snack'), name";
    $stmt = db()->prepare($sql);
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

/** Блюда, разложенные по приёмам пищи: ['breakfast' => [...], ...] */
function hostel_menu_grouped(int $hostelId, bool $onlyAvailable = false): array
{
    $grouped = [];
    foreach (hostel_menu($hostelId, $onlyAvailable) as $item) {
        $grouped[$item['meal']][] = $item;
    }
    return $grouped;
}

/** Самая низкая цена в меню — для карточки хостела. */
function menu_min_price(int $hostelId): ?float
{
    $stmt = db()->prepare('SELECT MIN(price) FROM menu_items WHERE hostel_id = ? AND is_available = 1');
    $stmt->execute([$hostelId]);
    $value = $stmt->fetchColumn();
    return $value === null || $value === false ? null : (float) $value;
}

function menu_item(int $id, int $hostelId): ?array
{
    $stmt = db()->prepare('SELECT * FROM menu_items WHERE id = ? AND hostel_id = ?');
    $stmt->execute([$id, $hostelId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Добавить блюдо. Возвращает текст ошибки или null, если всё прошло.
 * Проверки на сервере: название непустое, цена положительная и не запредельная.
 */
function menu_add(int $hostelId, string $meal, string $name, string $description, float $price, bool $available): ?string
{
    $name        = trim($name);
    $description = trim($description);

    if ($name === '' || mb_strlen($name) > 120) {
        return t('menu_err_name');
    }
    if (mb_strlen($description) > 300) {
        return t('menu_err_description');
    }
    if (!in_array($meal, MEALS, true)) {
        return t('menu_err_meal');
    }
    if ($price <= 0 || $price > 100000) {
        return t('menu_err_price');
    }

    db()->prepare('INSERT INTO menu_items (hostel_id, meal, name, description, price, is_available) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$hostelId, $meal, $name, $description === '' ? null : $description, $price, $available ? 1 : 0]);
    return null;
}

/** Показывать блюдо гостям или нет. */
function menu_toggle(int $id, int $hostelId): void
{
    db()->prepare('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ? AND hostel_id = ?')
        ->execute([$id, $hostelId]);
}

function menu_delete(int $id, int $hostelId): void
{
    db()->prepare('DELETE FROM menu_items WHERE id = ? AND hostel_id = ?')->execute([$id, $hostelId]);
}
