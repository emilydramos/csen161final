<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/spot-research.php';

try {
    $pdo = db();
    $pdo->beginTransaction();
    $result = importResearchedSpots($pdo);
    $pdo->commit();
    printf("Added %d researched spots, updated %d catalog entries, and merged %d duplicate library listings.\n", $result['added'], $result['updated'], $result['merged']);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Could not import researched spots: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
