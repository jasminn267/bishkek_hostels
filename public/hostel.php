<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/search.php';
require_once __DIR__ . '/../src/bookings.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$hostelId = (int) ($_GET['id'] ?? 0);
$hostel = hostel_public($hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('search.php');
}

$checkIn  = trim((string) ($_GET['check_in'] ?? ''));
$checkOut = trim((string) ($_GET['check_out'] ?? ''));
$datesOk  = $checkIn !== '' && $checkOut !== '' && check_dates($checkIn, $checkOut) === null;
$rooms    = $datesOk ? hostel_rooms_for_dates($hostelId, $checkIn, $checkOut) : [];

$settings = hostel_settings($hostelId);
$photos   = hostel_photos($hostelId);
$guest    = current_account('user');
$isFav    = $guest ? is_favorite((int) $guest['id'], $hostelId) : false;

$rating  = hostel_rating($hostelId);
$reviews = hostel_reviews($hostelId);

$pageTitle = $hostel['name'];
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('search.php')) ?>">&larr; <?= e(t('nav_search')) ?></a></p>
<h1><?= e($hostel['name']) ?></h1>
<p class="hint"><?= e($hostel['address']) ?> · <?= e($hostel['phone']) ?></p>

<?php if ($hostel['description']): ?>
    <div class="card"><p><?= nl2br(e($hostel['description'])) ?></p></div>
<?php endif; ?>

<?php if ($photos): ?>
    <div class="card">
        <h2><?= e(t('photos_title')) ?></h2>
        <div class="grid2" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
            <?php foreach ($photos as $p): ?>
                <div>
                    <img src="<?= e(photo_url($p['file_path'])) ?>" alt="" style="width:100%;height:140px;object-fit:cover;border-radius:6px">
                    <?php if ($guest): ?>
                        <form method="post" action="<?= e(url('photo_report.php')) ?>" style="margin-top:6px">
                            <?= csrf_field() ?>
                            <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
                            <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
                            <input type="text" name="reason" minlength="5" maxlength="500" required
                                   placeholder="<?= e(t('photo_report_placeholder')) ?>" style="margin-bottom:4px">
                            <button class="btn secondary" type="submit"><?= e(t('photo_report_btn')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2><?= e(t('settings_title')) ?></h2>
    <p>
        <?= e(t('pay_online')) ?>: <?= $settings['accepts_online'] ? '✓' : '—' ?> ·
        <?= e(t('pay_onsite')) ?>: <?= $settings['accepts_onsite'] ? '✓' : '—' ?>
    </p>
    <p><?= e(t('free_cancel_hours')) ?>: <?= (int) $settings['free_cancel_hours'] ?> · <?= e(t('cancel_fee_percent')) ?>: <?= (int) $settings['cancel_fee_percent'] ?>%</p>
    <?php if ($settings['quiet_from'] && $settings['quiet_to']): ?>
        <p><?= e(t('quiet_hours')) ?>: <?= e(substr($settings['quiet_from'], 0, 5)) ?> – <?= e(substr($settings['quiet_to'], 0, 5)) ?></p>
    <?php endif; ?>
    <?php if ($settings['check_in_24_7']): ?>
        <p><?= e(t('check_in_24_7')) ?></p>
    <?php endif; ?>
</div>

<?php if ($guest): ?>
    <form method="post" action="<?= e(url('favorite_toggle.php')) ?>" style="margin-bottom:16px">
        <?= csrf_field() ?>
        <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
        <button class="btn secondary" type="submit"><?= e($isFav ? t('hostel_fav_remove') : t('hostel_fav_add')) ?></button>
    </form>
<?php endif; ?>

<div class="card">
    <h2><?= e(t('rating_title')) ?></h2>
    <?php if ($rating['overall'] === null): ?>
        <p class="hint"><?= e(t('rating_none')) ?></p>
    <?php else: ?>
        <p><strong style="font-size:1.6em"><?= e(number_format($rating['overall'], 1, '.', '')) ?></strong> / 10
           · <?= e(t('rating_count')) ?>: <?= (int) $rating['reviews'] ?></p>
        <?php foreach (REVIEW_PARAMS as $param): ?>
            <?php if (isset($rating['by_param'][$param])): ?>
                <p class="hint"><?= e(t('review_param_' . $param)) ?>: <?= e(number_format($rating['by_param'][$param], 1, '.', '')) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2 style="margin-top:16px"><?= e(t('reviews_title')) ?></h2>
    <?php if ($reviews === []): ?>
        <p class="hint"><?= e(t('reviews_empty')) ?></p>
    <?php endif; ?>
    <?php foreach ($reviews as $rv): ?>
        <div style="border-top:1px solid #ddd;padding:10px 0">
            <p><strong><?= e($rv['author']) ?></strong> · <?= e(number_format((float) $rv['overall'], 1, '.', '')) ?> / 10 ·
               <span class="hint"><?= e(substr((string) $rv['created_at'], 0, 10)) ?></span></p>
            <?php if ($rv['comment']): ?><p><?= nl2br(e($rv['comment'])) ?></p><?php endif; ?>
            <?php if (!empty($rv['owner_reply'])): ?>
                <p style="margin-left:16px;padding-left:12px;border-left:3px solid #ddd">
                    <strong><?= e(t('owner_reply_title')) ?>:</strong><br><?= nl2br(e($rv['owner_reply'])) ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2><?= e(t('hostel_free_title')) ?></h2>
    <form method="get" action="<?= e(url('hostel.php')) ?>" class="grid2" style="margin-bottom:12px">
        <input type="hidden" name="id" value="<?= $hostelId ?>">
        <div>
            <label for="check_in"><?= e(t('search_check_in')) ?></label>
            <input type="date" id="check_in" name="check_in" value="<?= e($checkIn) ?>" required>
        </div>
        <div>
            <label for="check_out"><?= e(t('search_check_out')) ?></label>
            <input type="date" id="check_out" name="check_out" value="<?= e($checkOut) ?>" required>
        </div>
        <div style="grid-column:1/-1"><button class="btn secondary" type="submit"><?= e(t('search_submit')) ?></button></div>
    </form>

    <?php if (!$datesOk): ?>
        <p class="hint"><?= e(t('search_need_dates')) ?></p>
    <?php elseif ($rooms === []): ?>
        <p class="hint"><?= e(t('rooms_empty')) ?></p>
    <?php endif; ?>

    <?php foreach ($rooms as $r): ?>
        <div style="border-top:1px solid #ddd;padding:12px 0">
            <p>
                <strong><?= e(t('room_number')) ?> <?= e($r['number']) ?></strong> ·
                <?= e(t('type_' . $r['type'])) ?> ·
                <?= e(t('gender_' . $r['gender'])) ?> ·
                <?= e(number_format((float) $r['price_per_night'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
                <?= e(t('night_short')) ?>
            </p>
            <p class="hint">
                <?= e(t('search_free')) ?>: <?= (int) $r['free'] ?>
                <?= $r['non_smoking'] ? ' · ' . e(t('room_non_smoking')) : '' ?>
                <?= $r['pets_allowed'] ? ' · ' . e(t('room_pets')) : '' ?>
                <?= $r['wheelchair_access'] ? ' · ' . e(t('room_wheelchair')) : '' ?>
            </p>

            <?php if ($r['free'] < 1): ?>
                <p class="hint"><?= e(t('room_no_places')) ?></p>
            <?php elseif (!$guest): ?>
                <p class="hint"><a href="<?= e(url('login.php')) ?>"><?= e(t('hostel_login_to_book')) ?></a></p>
            <?php else: ?>
                <form method="post" action="<?= e(url('book.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
                    <input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="check_in" value="<?= e($checkIn) ?>">
                    <input type="hidden" name="check_out" value="<?= e($checkOut) ?>">
                    <div class="radios" style="margin-bottom:8px">
                        <?php if ($settings['accepts_online']): ?>
                            <label><input type="radio" name="payment_method" value="online" required> <?= e(t('pay_online')) ?></label>
                        <?php endif; ?>
                        <?php if ($settings['accepts_onsite']): ?>
                            <label><input type="radio" name="payment_method" value="onsite" required> <?= e(t('pay_onsite')) ?></label>
                        <?php endif; ?>
                    </div>
                    <button class="btn" type="submit"><?= e(t('book_submit')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
