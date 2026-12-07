<?php
declare(strict_types=1);

require_once __DIR__ . '/hostels.php';

const REC_LIMIT = 6;

/**
 * Рекомендации для главной страницы.
 * Учитываются рейтинг гостей, число отзывов и близость минимальной цены
 * к среднему по избранному гостя. Хостелы из избранного не показываются.
 * Гость без избранного получает хостелы по рейтингу.
 */
function recommended_hostels(?int $userId, int $limit = REC_LIMIT): array
{
    $stmt = db()->prepare("
        SELECT h.id, h.name, h.address,
               (SELECT AVG(rs.score) FROM reviews r
                  JOIN review_scores rs ON rs.review_id = r.id
                 WHERE r.hostel_id = h.id) AS overall,
               (SELECT COUNT(*) FROM reviews r WHERE r.hostel_id = h.id) AS reviews,
               (SELECT MIN(rm.price_per_night) FROM rooms rm WHERE rm.hostel_id = h.id) AS min_price
        FROM hostels h
        JOIN owners o ON o.id = h.owner_id
        WHERE h.is_published = 1 AND o.status = 'verified'
          AND h.id NOT IN (SELECT f.hostel_id FROM favorites f WHERE f.user_id = :uid)
    ");
    // Для гостя без аккаунта используем id 0: в избранном таких записей нет
    $stmt->execute(['uid' => $userId ?? 0]);
    $candidates = $stmt->fetchAll();
    if ($candidates === []) {
        return [];
    }

    // Средняя минимальная цена хостелов из избранного гостя
    $favPrices = [];
    if ($userId !== null) {
        $stmt = db()->prepare("
            SELECT (SELECT MIN(rm.price_per_night) FROM rooms rm WHERE rm.hostel_id = f.hostel_id) AS min_price
            FROM favorites f
            WHERE f.user_id = ?
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            if ($row['min_price'] !== null) {
                $favPrices[] = (float) $row['min_price'];
            }
        }
    }
    $favAvg = $favPrices !== [] ? array_sum($favPrices) / count($favPrices) : null;

    $scored = [];
    foreach ($candidates as $h) {
        $overall = $h['overall'] !== null ? (float) $h['overall'] : null;
        $score   = ($overall ?? 0.0) + min((int) $h['reviews'], 10) * 0.1;
        $reason  = $overall !== null ? 'rec_reason_rating' : 'rec_reason_default';

        if ($favAvg !== null && $favAvg > 0 && $h['min_price'] !== null) {
            // closeness: 1 — цена совпадает со средней по избранному, 0 — отличается вдвое и больше
            $closeness = max(0.0, 1 - abs((float) $h['min_price'] - $favAvg) / $favAvg);
            if ($closeness > 0.5) {
                $score += 2 * $closeness;
                $reason = 'rec_reason_favorites';
            }
        }

        $h['overall'] = $overall;
        $h['score']   = $score;
        $h['reason']  = $reason;
        $scored[] = $h;
    }

    usort($scored, static fn(array $a, array $b): int
        => [$b['score'], $a['name']] <=> [$a['score'], $b['name']]);

    return array_slice($scored, 0, $limit);
}
