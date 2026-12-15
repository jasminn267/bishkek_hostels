<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/complaints.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$owner = require_role('owner');

$id = (int) ($_GET['id'] ?? $_POST['hostel_id'] ?? 0);
$hostel = null;
if ($id > 0) {
    $hostel = find_owned_hostel((int) $owner['id'], $id);
    if ($hostel === null) {
        flash('error', t('error_not_found'));
        redirect('hostels.php');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$savedId, $errors] = save_hostel((int) $owner['id'], $hostel ? (int) $hostel['id'] : null, $_POST);
    if ($errors === []) {
        flash('ok', t('hostel_saved'));
        redirect('hostel_edit.php?id=' . $savedId);
    }
    // Ошибки: показываем то, что человек уже ввёл
    $values = $_POST;
} elseif ($hostel !== null) {
    $values = array_merge($hostel, hostel_settings((int) $hostel['id']));
} else {
    // Новый хостел: центр Бишкека и настройки по умолчанию
    $values = [
        'latitude' => '42.8746', 'longitude' => '74.5698',
        'accepts_online' => 1, 'accepts_onsite' => 1,
        'free_cancel_hours' => 24, 'cancel_fee_percent' => 100,
        'check_in_24_7' => 0, 'is_published' => 1,
    ];
}

$isEdit = $hostel !== null;
$photos = $isEdit ? hostel_photos((int) $hostel['id']) : [];
// Фото, скрытые администратором по жалобе гостя
$hiddenPhotos = $isEdit ? hidden_photos_for_owner((int) $hostel['id']) : [];
$rating = $isEdit ? hostel_rating((int) $hostel['id']) : null;

$pageTitle = $isEdit ? t('hostel_edit_title') : t('hostel_new_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e($pageTitle) ?></h1>

<?php if ($isEdit): ?>
    <p><a class="btn secondary" href="<?= e(url('hostel_rooms.php?hostel_id=' . (int) $hostel['id'])) ?>"><?= e(t('rooms_title')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_bookings.php?hostel_id=' . (int) $hostel['id'])) ?>"><?= e(t('owner_bookings_title')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_reviews.php?hostel_id=' . (int) $hostel['id'])) ?>"><?= e(t('owner_reviews_btn')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_menu.php?hostel_id=' . (int) $hostel['id'])) ?>"><?= e(t('menu_title')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_reports.php?hostel_id=' . (int) $hostel['id'])) ?>"><?= e(t('report_btn')) ?></a></p>
<?php endif; ?>

<?php if ($isEdit): ?>
    <?php require __DIR__ . '/../views/rating_block.php'; ?>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="errors"><ul>
        <?php foreach ($errors as $key): ?><li><?= e(t($key)) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" action="<?= e(url('hostel_edit.php' . ($isEdit ? '?id=' . (int) $hostel['id'] : ''))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="hostel_id" value="<?= $isEdit ? (int) $hostel['id'] : 0 ?>">

    <div class="card">
        <label for="name"><?= e(t('hostel_name')) ?></label>
        <input type="text" id="name" name="name" value="<?= e($values['name'] ?? '') ?>" required>

        <label for="address"><?= e(t('hostel_address')) ?></label>
        <input type="text" id="address" name="address" value="<?= e($values['address'] ?? '') ?>" required>

        <label for="phone"><?= e(t('hostel_phone')) ?></label>
        <input type="tel" id="phone" name="phone" value="<?= e($values['phone'] ?? '') ?>" required>

        <label for="description"><?= e(t('hostel_description')) ?></label>
        <textarea id="description" name="description" rows="4"
                  style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px;font:inherit"><?= e($values['description'] ?? '') ?></textarea>

        <label><?= e(t('hostel_map_hint')) ?></label>
        <div id="map" style="height:360px;border-radius:8px;margin-top:6px"></div>
        <input type="hidden" id="latitude" name="latitude" value="<?= e((string) ($values['latitude'] ?? '42.8746')) ?>">
        <input type="hidden" id="longitude" name="longitude" value="<?= e((string) ($values['longitude'] ?? '74.5698')) ?>">

        <div class="radios" style="margin-top:14px">
            <label><input type="checkbox" name="is_published" value="1" <?= !empty($values['is_published']) ? 'checked' : '' ?>> <?= e(t('hostel_publish')) ?></label>
        </div>
        <?php if ($owner['status'] !== 'verified'): ?>
            <p class="hint"><?= e(t('hostel_wait_verify')) ?></p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?= e(t('settings_title')) ?></h2>
        <div class="radios">
            <label><input type="checkbox" name="accepts_online" value="1" <?= !empty($values['accepts_online']) ? 'checked' : '' ?>> <?= e(t('pay_online')) ?></label>
            <label><input type="checkbox" name="accepts_onsite" value="1" <?= !empty($values['accepts_onsite']) ? 'checked' : '' ?>> <?= e(t('pay_onsite')) ?></label>
        </div>

        <div class="grid2">
            <div>
                <label for="free_cancel_hours"><?= e(t('free_cancel_hours')) ?></label>
                <input type="number" id="free_cancel_hours" name="free_cancel_hours" min="0" max="720"
                       value="<?= e((string) ($values['free_cancel_hours'] ?? 24)) ?>">
            </div>
            <div>
                <label for="cancel_fee_percent"><?= e(t('cancel_fee_percent')) ?></label>
                <input type="number" id="cancel_fee_percent" name="cancel_fee_percent" min="0" max="100"
                       value="<?= e((string) ($values['cancel_fee_percent'] ?? 100)) ?>">
            </div>
        </div>

        <label><?= e(t('quiet_hours')) ?></label>
        <div class="grid2">
            <div>
                <span class="hint"><?= e(t('quiet_from')) ?></span>
                <input type="time" name="quiet_from" value="<?= e(substr((string) ($values['quiet_from'] ?? ''), 0, 5)) ?>">
            </div>
            <div>
                <span class="hint"><?= e(t('quiet_to')) ?></span>
                <input type="time" name="quiet_to" value="<?= e(substr((string) ($values['quiet_to'] ?? ''), 0, 5)) ?>">
            </div>
        </div>

        <div class="radios" style="margin-top:14px">
            <label><input type="checkbox" name="check_in_24_7" value="1" <?= !empty($values['check_in_24_7']) ? 'checked' : '' ?>> <?= e(t('check_in_24_7')) ?></label>
        </div>
    </div>

    <button class="btn" type="submit"><?= e(t('hostel_save')) ?></button>
</form>

<?php if ($isEdit): ?>
    <div class="card" style="margin-top:20px">
        <h2><?= e(t('photos_title')) ?></h2>
        <p class="hint"><?= e(t('photos_hint')) ?></p>

        <?php if ($photos === []): ?>
            <p class="hint"><?= e(t('photos_none')) ?></p>
        <?php else: ?>
            <div class="grid2" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
                <?php foreach ($photos as $p): ?>
                    <div class="<?= (int) $p['is_hidden'] === 1 ? 'photo-hidden' : '' ?>">
                        <img src="<?= e(photo_url($p['file_path'])) ?>" alt=""
                             style="width:100%;height:140px;object-fit:cover;border-radius:6px">
                        <?php if ((int) $p['is_hidden'] === 1): ?>
                            <p class="hint"><?= e(t('photo_hidden_note')) ?>
                                <?php if (!empty($hiddenPhotos[(int) $p['id']])): ?>
                                    <br><?= e($hiddenPhotos[(int) $p['id']]) ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('hostel_photo_delete.php')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="hostel_id" value="<?= (int) $hostel['id'] ?>">
                            <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
                            <button class="btn secondary" type="submit" style="margin-top:6px"><?= e(t('photo_delete')) ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (count($photos) < MAX_PHOTOS): ?>
            <form method="post" action="<?= e(url('hostel_photo_upload.php')) ?>" enctype="multipart/form-data" style="margin-top:16px">
                <?= csrf_field() ?>
                <input type="hidden" name="hostel_id" value="<?= (int) $hostel['id'] ?>">
                <input type="file" name="photo" accept=".jpg,.jpeg,.png" required>
                <button class="btn" type="submit"><?= e(t('photo_upload')) ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    var latInput = document.getElementById('latitude');
    var lngInput = document.getElementById('longitude');
    var start = [parseFloat(latInput.value), parseFloat(lngInput.value)];

    var map = L.map('map').setView(start, 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var marker = L.marker(start).addTo(map);
    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        latInput.value = e.latlng.lat.toFixed(7);
        lngInput.value = e.latlng.lng.toFixed(7);
    });
})();
</script>
<?php require __DIR__ . '/../views/footer.php'; ?>
