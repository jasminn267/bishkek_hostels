<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$owner = require_role('owner');
$hostelId = (int) ($_GET['hostel_id'] ?? $_POST['hostel_id'] ?? 0);
$hostel = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $reply    = (string) ($_POST['reply'] ?? '');
    if (save_owner_reply((int) $owner['id'], $reviewId, $reply)) {
        flash('ok', t('owner_reply_saved'));
    } else {
        flash('error', t('error_generic'));
    }
    redirect('owner_reviews.php?hostel_id=' . $hostelId);
}

$reviews = owner_hostel_reviews((int) $owner['id'], $hostelId);

$pageTitle = t('reviews_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_edit.php?id=' . $hostelId)) ?>">&larr; <?= e($hostel['name']) ?></a></p>
<h1><?= e(t('reviews_title')) ?></h1>

<?php $rating = hostel_rating($hostelId); ?>
<?php require __DIR__ . '/../views/rating_block.php'; ?>

<?php if ($reviews === []): ?>
    <div class="card"><p><?= e(t('reviews_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($reviews as $rv): ?>
    <div class="card">
        <p>
            <strong><?= e($rv['author']) ?></strong>
            <?php if ($rv['overall'] !== null): ?>
                · <?= e(number_format((float) $rv['overall'], 1, '.', '')) ?> / 10
            <?php endif; ?>
            · <span class="hint"><?= e(substr((string) $rv['created_at'], 0, 10)) ?></span>
        </p>
        <?php if ($rv['comment']): ?><p><?= nl2br(e($rv['comment'])) ?></p><?php endif; ?>

        <form method="post" action="<?= e(url('owner_reviews.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
            <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">

            <label for="reply-<?= (int) $rv['id'] ?>"><?= e(t('owner_reply_label')) ?></label>
            <textarea id="reply-<?= (int) $rv['id'] ?>" name="reply" rows="3" maxlength="<?= OWNER_REPLY_MAX ?>"
                      style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px;font:inherit"><?= e($rv['owner_reply'] ?? '') ?></textarea>

            <button class="btn" type="submit"><?= e(t('owner_reply_save')) ?></button>
        </form>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
