<?php
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/spot-research.php';
$ready = false; $message = ''; $failed = false;
try {
    if (is_file(databasePath())) {
        $check = db()->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('universities','spots','reviews')")->fetchColumn();
        $ready = (int)$check === 3;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) throw new RuntimeException('Form expired. Reload this page and try again.');
        if (!is_dir(dirname(databasePath()))) throw new RuntimeException('The database folder is missing.');
        $pdo = openSqlite();
        $pdo->beginTransaction();
        try {
            $pdo->exec(file_get_contents(__DIR__ . '/database/setup.sql'));
            $changes = importResearchedSpots($pdo);
            $pdo->commit();
        } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
        $ready = true;
        $message = sprintf('Database ready. Catalog update: %d added, %d refreshed and %d merged. Existing recommendations and reviews were preserved.',
            $changes['added'], $changes['updated'], $changes['merged']);
    }
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $failed = true;
    $message = 'Setup could not finish. Confirm PHP PDO SQLite is enabled and the data folder is writable. Check the PHP error log for details.';
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Study Spot Finder setup</title><link rel="stylesheet" href="css/part3-base.css"><body><main class="shell" style="padding-top:60px;padding-bottom:60px"><h1>Database setup</h1>
<?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif; ?>
<?php if ($ready): ?><p>The SQLite database is ready. Running this page again will not reset your data.</p><p><a class="button" href="index.php">Open Home</a> <a class="button secondary" href="recommend.php">Try a recommendation</a></p><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="button secondary">Update study spot catalog</button></form><p>This adds missing catalog locations and updates unchanged starter examples. It does not reset submitted spots or reviews.</p><p>Delete setup-db.php after setup. Keep the data folder and database file.</p>
<?php elseif (!$failed): ?><p>Create the SQLite database and load the study spot catalog.</p><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="button">Create database</button></form><?php endif; ?>
</main></body></html>
