<details class="library-floors"<?= $showFloorsOpen ? ' open' : '' ?>>
    <summary>Library floor guide</summary>
    <dl>
        <?php foreach ($floors as $floor): ?>
            <dt><?= e($floor['label']) ?></dt>
            <dd>
                <?= e($floor['description']) ?>
                <a href="<?= e($floor['source']) ?>">SCU information</a>
            </dd>
        <?php endforeach; ?>
    </dl>
</details>
