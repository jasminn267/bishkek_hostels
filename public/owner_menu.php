<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/menu.php';
start_session();

$owner    = require_role('owner');
$hostelId = (int) ($_GET['hostel_id'] ?? $_POST['hostel_id'] ?? 0);
$hostel   = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? 'add');

    if ($action === 'delete') {
        menu_delete((int) ($_POST['item_id'] ?? 0), $hostelId);
        flash('ok', t('menu_deleted'));
    } elseif ($action === 'toggle') {
        menu_toggle((int) ($_POST['item_id'] ?? 0), $hostelId);
        flash('ok', t('menu_saved'));
    } else {
        $error = menu_add(
            $hostelId,
            (string) ($_POST['meal'] ?? 'breakfast'),
            (string) ($_POST['name'] ?? ''),
            (string) ($_POST['description'] ?? ''),
            (float) str_replace(',', '.', (string) ($_POST['price'] ?? '0')),
            isset($_POST['is_available'])
        );
        if ($error === null) {
            flash('ok', t('menu_added'));
        } else {
            flash('error', $error);
        }
    }
    redirect('owner_menu.php?hostel_id=' . $hostelId);
}

$grouped = hostel_menu_grouped($hostelId);

$pageTitle = t('menu_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_edit.php?id=' . $hostelId)) ?>">&larr; <?= e($hostel['name']) ?></a></p>
<h1><?= e(t('menu_title')) ?></h1>
<p class="hint"><?= e(t('menu_owner_hint')) ?></p>

<section class="card">
    <h2><?= e(t('menu_add')) ?></h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="hostel_id" value="<?= (int) $hostelId ?>">
        <input type="hidden" name="action" value="add">

        <div>
            <label for="meal"><?= e(t('menu_meal')) ?></label>
            <select id="meal" name="meal">
                <?php foreach (MEALS as $meal): ?>
                    <option value="<?= e($meal) ?>"><?= e(t('meal_' . $meal)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="name"><?= e(t('menu_name')) ?></label>
            <input type="text" id="name" name="name" maxlength="120" required>
        </div>

        <div>
            <label for="price"><?= e(t('menu_price')) ?></label>
            <input type="number" id="price" name="price" min="1" max="100000" step="1" required>
        </div>

        <div class="span-2">
            <label for="description"><?= e(t('menu_description')) ?></label>
            <input type="text" id="description" name="description" maxlength="300">
        </div>

        <div class="span-2">
            <label class="check">
                <input type="checkbox" name="is_available" checked>
                <?= e(t('menu_available')) ?>
            </label>
        </div>

        <div class="span-2">
            <button class="btn" type="submit"><?= e(t('menu_add_button')) ?></button>
        </div>
    </form>
</section>

<?php if ($grouped === []): ?>
    <p class="hint"><?= e(t('menu_empty_owner')) ?></p>
<?php else: ?>
    <?php foreach (MEALS as $meal): ?>
        <?php if (empty($grouped[$meal])) { continue; } ?>
        <section class="card">
            <h2><?= e(t('meal_' . $meal)) ?></h2>
            <table class="table">
                <tr>
                    <th><?= e(t('menu_name')) ?></th>
                    <th><?= e(t('menu_price')) ?></th>
                    <th><?= e(t('menu_state')) ?></th>
                    <th></th>
                </tr>
                <?php foreach ($grouped[$meal] as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e($item['name']) ?></strong>
                            <?php if ($item['description'] !== null && $item['description'] !== ''): ?>
                                <br><span class="hint"><?= e($item['description']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(number_format((float) $item['price'], 0, '.', ' ')) ?> <?= e(t('som')) ?></td>
                        <td>
                            <?= (int) $item['is_available'] === 1
                                ? e(t('menu_shown'))
                                : '<span class="hint">' . e(t('menu_hidden')) . '</span>' ?>
                        </td>
                        <td class="row-actions">
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="hostel_id" value="<?= (int) $hostelId ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="link" type="submit">
                                    <?= (int) $item['is_available'] === 1 ? e(t('menu_hide')) : e(t('menu_show')) ?>
                                </button>
                            </form>
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="hostel_id" value="<?= (int) $hostelId ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="link danger" type="submit"><?= e(t('photo_delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../views/footer.php'; ?>
