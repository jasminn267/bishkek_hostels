<?php
/**
 * Блок занятости мест. Ожидает $roomsState и $beds из hostel_rooms_state()
 * и hostel_beds_summary(), а также $stateFrom/$stateTo — период, за который
 * посчитано (выбранные даты либо сегодняшняя ночь).
 */
?>
<section class="card occupancy">
    <div class="occ-head">
        <h2><?= e(t('occupancy_title')) ?></h2>
        <p class="hint"><?= e(t('occupancy_period')) ?>: <?= e($stateFrom) ?> &ndash; <?= e($stateTo) ?></p>
    </div>

    <div class="occ-summary">
        <div class="occ-figure">
            <strong><?= (int) $beds['free'] ?></strong>
            <span><?= e(t('occupancy_free_of')) ?> <?= (int) $beds['total'] ?></span>
        </div>
        <div class="occ-bar-wrap">
            <div class="occ-bar" role="img"
                 aria-label="<?= e(t('occupancy_taken')) ?>: <?= (int) $beds['taken'] ?> / <?= (int) $beds['total'] ?>">
                <span style="width: <?= (int) $beds['percent'] ?>%"></span>
            </div>
            <p class="hint">
                <?= e(t('occupancy_taken')) ?>: <?= (int) $beds['taken'] ?> &middot;
                <?= e(t('occupancy_free')) ?>: <?= (int) $beds['free'] ?>
            </p>
        </div>
    </div>

    <table class="table occ-table">
        <tr>
            <th><?= e(t('room_number')) ?></th>
            <th><?= e(t('room_type')) ?></th>
            <th><?= e(t('occupancy_beds')) ?></th>
            <th><?= e(t('occupancy_state')) ?></th>
        </tr>
        <?php foreach ($roomsState as $room): ?>
            <tr>
                <td><?= e($room['number']) ?></td>
                <td><?= e(t('type_' . $room['type'])) ?>, <?= e(t('gender_' . $room['gender'])) ?></td>
                <td class="occ-dots">
                    <?php for ($i = 0; $i < $room['total']; $i++): ?>
                        <span class="<?= $i < $room['taken'] ? 'bed taken' : 'bed' ?>"></span>
                    <?php endfor; ?>
                    <small><?= (int) $room['taken'] ?>/<?= (int) $room['total'] ?></small>
                </td>
                <td>
                    <?php if ($room['free'] > 0): ?>
                        <span class="pill free"><?= e(t('occupancy_free')) ?>: <?= (int) $room['free'] ?></span>
                    <?php else: ?>
                        <span class="pill full"><?= e(t('occupancy_full')) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>
