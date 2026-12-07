<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/search.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$q = $_GET;
$checkIn  = trim((string) ($q['check_in'] ?? ''));
$checkOut = trim((string) ($q['check_out'] ?? ''));
$searched = $checkIn !== '' && $checkOut !== '';

$errors = [];
if ($searched) {
    $dateError = check_dates($checkIn, $checkOut);
    if ($dateError !== null) {
        $errors[] = $dateError;
    }
}

$priceMin = filter_var($q['price_min'] ?? null, FILTER_VALIDATE_FLOAT);
$priceMax = filter_var($q['price_max'] ?? null, FILTER_VALIDATE_FLOAT);
$radius   = filter_var($q['radius'] ?? null, FILTER_VALIDATE_FLOAT);
$filters = [
    'check_in'        => $checkIn,
    'check_out'       => $checkOut,
    'price_min'       => ($priceMin !== false && $priceMin >= 0) ? $priceMin : null,
    'price_max'       => ($priceMax !== false && $priceMax >= 0) ? $priceMax : null,
    'type'            => in_array($q['type'] ?? '', ROOM_TYPES, true) ? $q['type'] : '',
    'gender'          => in_array($q['gender'] ?? '', ROOM_GENDERS, true) ? $q['gender'] : '',
    'radius'          => ($radius !== false && $radius > 0 && $radius <= 50) ? $radius : null,
    'non_smoking'     => !empty($q['non_smoking']),
    'pets_allowed'    => !empty($q['pets_allowed']),
    'wheelchair_access' => !empty($q['wheelchair_access']),
    'amenities'       => array_values(array_intersect(AMENITIES, (array) ($q['amenities'] ?? []))),
];

$results = ($searched && $errors === []) ? search_rooms($filters) : [];

$pageTitle = t('search_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e(t('search_title')) ?></h1>

<form method="get" action="<?= e(url('search.php')) ?>" class="card">
    <div class="grid2">
        <div>
            <label for="check_in"><?= e(t('search_check_in')) ?></label>
            <input type="date" id="check_in" name="check_in" value="<?= e($checkIn) ?>" required>
        </div>
        <div>
            <label for="check_out"><?= e(t('search_check_out')) ?></label>
            <input type="date" id="check_out" name="check_out" value="<?= e($checkOut) ?>" required>
        </div>
    </div>

    <div class="grid2">
        <div>
            <label for="price_min"><?= e(t('search_price_min')) ?></label>
            <input type="number" id="price_min" name="price_min" min="0" step="10" value="<?= e((string) ($q['price_min'] ?? '')) ?>">
        </div>
        <div>
            <label for="price_max"><?= e(t('search_price_max')) ?></label>
            <input type="number" id="price_max" name="price_max" min="0" step="10" value="<?= e((string) ($q['price_max'] ?? '')) ?>">
        </div>
    </div>

    <div class="grid2">
        <div>
            <label for="type"><?= e(t('search_room_type')) ?></label>
            <select id="type" name="type" style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
                <option value=""><?= e(t('search_any')) ?></option>
                <?php foreach (ROOM_TYPES as $tp): ?>
                    <option value="<?= e($tp) ?>" <?= $filters['type'] === $tp ? 'selected' : '' ?>><?= e(t('type_' . $tp)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="gender"><?= e(t('search_gender')) ?></label>
            <select id="gender" name="gender" style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
                <option value=""><?= e(t('search_any')) ?></option>
                <?php foreach (ROOM_GENDERS as $g): ?>
                    <option value="<?= e($g) ?>" <?= $filters['gender'] === $g ? 'selected' : '' ?>><?= e(t('gender_' . $g)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div>
        <label for="radius"><?= e(t('search_radius')) ?></label>
        <select id="radius" name="radius" style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
            <option value=""><?= e(t('search_any_distance')) ?></option>
            <?php foreach ([1, 3, 5, 10] as $km): ?>
                <option value="<?= $km ?>" <?= (string) $filters['radius'] === (string) $km ? 'selected' : '' ?>><?= $km ?> <?= e(t('search_km')) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="hint"><?= e(t('search_from_center')) ?></p>
    </div>

    <div class="radios" style="flex-wrap:wrap;margin-top:12px">
        <label><input type="checkbox" name="non_smoking" value="1" <?= $filters['non_smoking'] ? 'checked' : '' ?>> <?= e(t('room_non_smoking')) ?></label>
        <label><input type="checkbox" name="pets_allowed" value="1" <?= $filters['pets_allowed'] ? 'checked' : '' ?>> <?= e(t('room_pets')) ?></label>
        <label><input type="checkbox" name="wheelchair_access" value="1" <?= $filters['wheelchair_access'] ? 'checked' : '' ?>> <?= e(t('room_wheelchair')) ?></label>
    </div>

    <p class="hint" style="margin-top:12px"><?= e(t('search_amenities')) ?></p>
    <div class="radios" style="flex-wrap:wrap">
        <?php foreach (AMENITIES as $am): ?>
            <label><input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $filters['amenities'], true) ? 'checked' : '' ?>> <?= e(t('am_' . $am)) ?></label>
        <?php endforeach; ?>
    </div>

    <button class="btn" type="submit" style="margin-top:14px"><?= e(t('search_submit')) ?></button>
</form>

<?php if ($errors): ?>
    <div class="errors"><ul>
        <?php foreach ($errors as $key): ?><li><?= e(t($key)) ?></li><?php endforeach; ?>
    </ul></div>
<?php elseif (!$searched): ?>
    <p class="hint"><?= e(t('search_need_dates')) ?></p>
<?php elseif ($results === []): ?>
    <div class="card"><p><?= e(t('search_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($results as $h): ?>
    <?php $rating = hostel_rating((int) $h['id']); ?>
    <article class="card">
        <div class="hcard-head">
            <div>
                <h2><?= e($h['name']) ?></h2>
                <p class="hint">
                    <?= e($h['address']) ?> &middot;
                    <?= e(number_format($h['distance'], 1, '.', '')) ?> <?= e(t('search_km')) ?>
                    <?= e(t('from_center_short')) ?>
                </p>
            </div>
            <?php if ($rating['overall'] !== null): ?>
                <span class="rating-chip"><?= e(number_format($rating['overall'], 1, '.', '')) ?><small><?= e(t('rating_of_ten')) ?></small></span>
            <?php endif; ?>
        </div>

        <?php foreach ($h['rooms'] as $r): ?>
            <div class="room-row">
                <span class="room-main">
                    <?= e(t('room_number')) ?> <?= e($r['number']) ?>
                    <span><?= e(t('type_' . $r['type'])) ?>, <?= e(t('gender_' . $r['gender'])) ?></span>
                </span>
                <span class="room-price">
                    <span class="free"><?= e(t('search_free')) ?>: <?= (int) $r['free'] ?></span>
                    &nbsp; <?= e(number_format((float) $r['price_per_night'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
                </span>
            </div>
        <?php endforeach; ?>

        <a class="btn" href="<?= e(url('hostel.php?id=' . $h['id'] . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut))) ?>"><?= e(t('search_show')) ?></a>
    </article>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
