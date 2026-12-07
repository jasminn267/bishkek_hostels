<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/rooms.php';
start_session();

$owner = require_role('owner');

$hostelId = (int) ($_GET['hostel_id'] ?? $_POST['hostel_id'] ?? 0);
$hostel = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

$roomId = (int) ($_GET['id'] ?? $_POST['room_id'] ?? 0);
$room = null;
if ($roomId > 0) {
    $room = find_room($hostelId, $roomId);
    if ($room === null) {
        flash('error', t('error_not_found'));
        redirect('hostel_rooms.php?hostel_id=' . $hostelId);
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Удаление комнаты
    if (($_POST['action'] ?? '') === 'delete' && $room !== null) {
        $error = delete_room((int) $owner['id'], $hostelId, (int) $room['id']);
        if ($error === null) {
            flash('ok', t('room_deleted'));
            redirect('hostel_rooms.php?hostel_id=' . $hostelId);
        }
        flash('error', t($error));
        redirect('room_edit.php?hostel_id=' . $hostelId . '&id=' . (int) $room['id']);
    }

    [$savedId, $errors] = save_room((int) $owner['id'], $hostelId, $room ? (int) $room['id'] : null, $_POST);
    if ($errors === []) {
        flash('ok', t('room_saved'));
        redirect('hostel_rooms.php?hostel_id=' . $hostelId);
    }
    $values = $_POST;
} elseif ($room !== null) {
    $values = $room;
    $values['amenities'] = $room['amenities'] ? explode(',', $room['amenities']) : [];
} else {
    $values = [
        'type' => 'dorm', 'gender' => 'mixed', 'beds' => 4,
        'non_smoking' => 1, 'price_per_night' => '', 'amenities' => [],
    ];
}

$isEdit = $room !== null;
$selectedAmenities = (array) ($values['amenities'] ?? []);

$pageTitle = $isEdit ? t('room_edit_title') : t('room_add_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_rooms.php?hostel_id=' . $hostelId)) ?>">&larr; <?= e(t('rooms_title')) ?></a></p>
<h1><?= e($pageTitle) ?></h1>

<?php if ($errors): ?>
    <div class="errors"><ul>
        <?php foreach ($errors as $key): ?><li><?= e(t($key)) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" action="<?= e(url('room_edit.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
    <input type="hidden" name="room_id" value="<?= $isEdit ? (int) $room['id'] : 0 ?>">

    <div class="card">
        <label for="number"><?= e(t('room_number')) ?></label>
        <input type="text" id="number" name="number" maxlength="20" value="<?= e($values['number'] ?? '') ?>" required>

        <div class="grid2">
            <div>
                <label for="type"><?= e(t('room_type')) ?></label>
                <select id="type" name="type" style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
                    <?php foreach (ROOM_TYPES as $tp): ?>
                        <option value="<?= e($tp) ?>" <?= ($values['type'] ?? '') === $tp ? 'selected' : '' ?>><?= e(t('type_' . $tp)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="gender"><?= e(t('room_gender')) ?></label>
                <select id="gender" name="gender" style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
                    <?php foreach (ROOM_GENDERS as $g): ?>
                        <option value="<?= e($g) ?>" <?= ($values['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e(t('gender_' . $g)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid2">
            <div>
                <label for="beds"><?= e(t('room_beds')) ?></label>
                <input type="number" id="beds" name="beds" min="1" max="100" value="<?= e((string) ($values['beds'] ?? 1)) ?>" required>
            </div>
            <div>
                <label for="price_per_night"><?= e(t('room_price')) ?></label>
                <input type="number" id="price_per_night" name="price_per_night" min="0.01" max="<?= MAX_ROOM_PRICE ?>" step="0.01"
                       value="<?= e((string) ($values['price_per_night'] ?? '')) ?>" required>
            </div>
        </div>
    </div>

    <div class="card">
        <h2><?= e(t('room_features')) ?></h2>
        <div class="radios" style="flex-wrap:wrap">
            <label><input type="checkbox" name="non_smoking" value="1" <?= !empty($values['non_smoking']) ? 'checked' : '' ?>> <?= e(t('room_non_smoking')) ?></label>
            <label><input type="checkbox" name="pets_allowed" value="1" <?= !empty($values['pets_allowed']) ? 'checked' : '' ?>> <?= e(t('room_pets')) ?></label>
            <label><input type="checkbox" name="wheelchair_access" value="1" <?= !empty($values['wheelchair_access']) ? 'checked' : '' ?>> <?= e(t('room_wheelchair')) ?></label>
        </div>

        <h2 style="margin-top:20px"><?= e(t('room_amenities')) ?></h2>
        <div class="radios" style="flex-wrap:wrap">
            <?php foreach (AMENITIES as $am): ?>
                <label><input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $selectedAmenities, true) ? 'checked' : '' ?>> <?= e(t('am_' . $am)) ?></label>
            <?php endforeach; ?>
        </div>
    </div>

    <button class="btn" type="submit"><?= e(t('room_save')) ?></button>
</form>

<?php if ($isEdit): ?>
    <form method="post" action="<?= e(url('room_edit.php?hostel_id=' . $hostelId . '&id=' . (int) $room['id'])) ?>"
          onsubmit="return confirm('<?= e(t('room_delete_confirm')) ?>');" style="margin-top:16px">
        <?= csrf_field() ?>
        <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
        <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
        <input type="hidden" name="action" value="delete">
        <button class="btn secondary" type="submit"><?= e(t('room_delete')) ?></button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
