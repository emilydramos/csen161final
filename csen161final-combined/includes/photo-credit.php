<?= e($credit['caption']) ?> ·
<?php if (isset($credit['source'], $credit['license_url'])): ?>
    <a href="<?= e($credit['source']) ?>"><?= e($credit['author']) ?></a>,
    <a href="<?= e($credit['license_url']) ?>"><?= e($credit['license']) ?></a>
<?php else: ?>
    <?= e($credit['author']) ?>
<?php endif; ?>
