<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$guest = require_role('user');
$stayId = (int) ($_GET['stay_id'] ?? $_POST['stay_id'] ?? 0);
$stay = review_stay_for_user((int) $guest['id'], $stayId);
if ($stay === null) {
    flash('error', t('error_review_not_allowed'));
    redirect('bookings.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$reviewId, $errors] = save_review((int) $guest['id'], $stayId, $_POST);
    if ($errors === []) {
        flash('ok', t('review_saved'));
        redirect('bookings.php');
    }
    // Возвращаем введённое, чтобы не терять оценки при ошибке
    $values = ['comment' => $_POST['comment'] ?? ''];
    foreach (REVIEW_PARAMS as $param) {
        $values[$param] = $_POST['score_' . $param] ?? null;
    }
} else {
    $existing = stay_review($stayId);
    $values = [];
    if ($existing !== null) {
        $values = review_scores((int) $existing['id']);
        $values['comment'] = $existing['comment'];
        $values['_editable'] = (bool) $existing['editable'];
    }
}

$existing = stay_review($stayId);
$locked = $existing !== null && !$existing['editable'];

$pageTitle = t('review_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('bookings.php')) ?>">&larr; <?= e(t('bookings_title')) ?></a></p>
<h1><?= e(t('review_title')) ?></h1>
<p class="hint"><?= e($stay['hostel_name']) ?> · <?= e($stay['check_in']) ?> → <?= e($stay['check_out']) ?></p>

<?php if ($errors): ?>
    <div class="errors"><ul>
        <?php foreach ($errors as $key): ?><li><?= e(t($key)) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<?php $ownerReply = review_owner_reply($stayId); ?>
<?php if ($ownerReply !== null): ?>
    <div class="card">
        <p><strong><?= e(t('owner_reply_title')) ?>:</strong><br><?= nl2br(e($ownerReply)) ?></p>
    </div>
<?php endif; ?>

<?php if ($locked): ?>
    <div class="card"><p><?= e(t('review_locked_hint')) ?></p></div>
<?php else: ?>
    <p class="hint"><?= e($existing ? t('review_edit_hint') : t('review_first_hint')) ?></p>
    <form method="post" action="<?= e(url('review.php')) ?>" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="stay_id" value="<?= $stayId ?>">

        <?php foreach (REVIEW_PARAMS as $param): ?>
            <div>
                <label for="score_<?= e($param) ?>"><?= e(t('review_param_' . $param)) ?> (0–10)</label>
                <select id="score_<?= e($param) ?>" name="score_<?= e($param) ?>" required
                        style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px">
                    <option value=""><?= e(t('review_choose')) ?></option>
                    <?php for ($i = 0; $i <= 10; $i++): ?>
                        <option value="<?= $i ?>" <?= isset($values[$param]) && (int) $values[$param] === $i ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        <?php endforeach; ?>

        <label for="comment"><?= e(t('review_comment')) ?></label>
        <textarea id="comment" name="comment" rows="4" maxlength="<?= REVIEW_COMMENT_MAX ?>"
                  style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px;font:inherit"><?= e((string) ($values['comment'] ?? '')) ?></textarea>

        <button class="btn" type="submit" style="margin-top:12px"><?= e(t('review_submit')) ?></button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
