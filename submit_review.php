<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: browse.php');
    exit;
}

$spotId = filter_input(INPUT_POST, 'spot_id', FILTER_VALIDATE_INT);
$reviewerName = trim((string)($_POST['reviewer_name'] ?? ''));
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
$comment = trim((string)($_POST['comment'] ?? ''));
$studyGroupFriendly = isset($_POST['study_group_friendly']) && $_POST['study_group_friendly'] === '1' ? 1 : 0;

if (!$spotId || $spotId <= 0) {
    http_response_code(400);
    exit('Invalid spot ID.');
}

if (
    $reviewerName === '' || mb_strlen($reviewerName) > 100 ||
    $rating === false || $rating === null || $rating < 1 || $rating > 5 ||
    $comment === ''
) {
    header('Location: spot.php?id=' . $spotId . '&status=invalid');
    exit;
}

try {
    $pdo->beginTransaction();

    // Verify spot exists
    $checkSpot = $pdo->prepare('SELECT id FROM spots WHERE id = :id');
    $checkSpot->execute([':id' => $spotId]);
    if (!$checkSpot->fetch()) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Spot not found.');
    }

    // Insert new review
    $insertStmt = $pdo->prepare(
        'INSERT INTO reviews (spot_id, reviewer_name, rating, study_group_friendly, comment)
         VALUES (:spot_id, :reviewer_name, :rating, :study_group_friendly, :comment)'
    );
    $insertStmt->execute([
        ':spot_id' => $spotId,
        ':reviewer_name' => $reviewerName,
        ':rating' => $rating,
        ':study_group_friendly' => $studyGroupFriendly,
        ':comment' => $comment,
    ]);

    // Recalculate average rating and review count from all reviews for this spot
    $statsStmt = $pdo->prepare(
        'SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS review_count
         FROM reviews
         WHERE spot_id = :spot_id'
    );
    $statsStmt->execute([':spot_id' => $spotId]);
    $stats = $statsStmt->fetch();

    $updateSpotStmt = $pdo->prepare(
        'UPDATE spots
         SET avg_rating = :avg_rating, review_count = :review_count
         WHERE id = :spot_id'
    );
    $updateSpotStmt->execute([
        ':avg_rating' => round((float)$stats['avg_rating'], 2),
        ':review_count' => (int)$stats['review_count'],
        ':spot_id' => $spotId,
    ]);

    $pdo->commit();

    header('Location: spot.php?id=' . $spotId . '&status=created');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    exit('Could not save review.');
}