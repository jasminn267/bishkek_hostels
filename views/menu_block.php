<?php
/** Меню питания хостела. Ожидает $menu из hostel_menu_grouped(). */
?>
<?php if ($menu !== []): ?>
    <section class="card menu">
        <h2><?= e(t('menu_title')) ?></h2>
        <p class="hint"><?= e(t('menu_guest_hint')) ?></p>

        <?php foreach (MEALS as $meal): ?>
            <?php if (empty($menu[$meal])) { continue; } ?>
            <h3 class="menu-meal"><?= e(t('meal_' . $meal)) ?></h3>
            <ul class="menu-list">
                <?php foreach ($menu[$meal] as $item): ?>
                    <li>
                        <span class="menu-name">
                            <?= e($item['name']) ?>
                            <?php if ($item['description'] !== null && $item['description'] !== ''): ?>
                                <small><?= e($item['description']) ?></small>
                            <?php endif; ?>
                        </span>
                        <span class="menu-dots" aria-hidden="true"></span>
                        <span class="menu-price"><?= e(number_format((float) $item['price'], 0, '.', ' ')) ?> <?= e(t('som')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
