<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/spot-research.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Please use the review form.'); }
$token = $_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) { http_response_code(403); exit('Your form expired. Return to the spot page and try again.'); }
$spotId = filter_input(INPUT_POST, 'spot_id', FILTER_VALIDATE_INT);
if (!$spotId || $spotId < 1) { http_response_code(400); exit('Invalid spot ID.'); }
$old = [];
foreach (['reviewer_name','rating','comment','group_friendly'] as $key) $old[$key] = isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
function reviewLength(string $s): int { return preg_match('//u', $s) === 1 ? preg_match_all('/./us', $s) : 0; }
$error = '';
if (reviewLength($old['reviewer_name']) < 1 || reviewLength($old['reviewer_name']) > 80) $error = 'Enter a name of 1–80 characters.';
elseif (!in_array($old['rating'], ['1','2','3','4','5'], true)) $error = 'Choose a rating from 1 to 5.';
elseif (reviewLength($old['comment']) < 1 || reviewLength($old['comment']) > 2000) $error = 'Write a review of 1–2,000 characters.';
elseif (!in_array($old['group_friendly'], ['Yes','Somewhat','No'], true)) $error = 'Choose a group-study assessment.';
try {
    $pdo = db();
    $spotId = canonicalSpotId($pdo, $spotId);
    $check = $pdo->prepare('SELECT id FROM spots WHERE id=?'); $check->execute([$spotId]);
    if (!$check->fetch()) { http_response_code(404); exit('Study spot not found.'); }
    if ($error === '') {
        $insert = $pdo->prepare('INSERT INTO reviews (spot_id,reviewer_name,rating,review_text,group_friendly) VALUES (?,?,?,?,?)');
        $insert->execute([$spotId,$old['reviewer_name'],(int)$old['rating'],$old['comment'],$old['group_friendly']]);
        $_SESSION['review_status'] = 'created';
        $_SESSION['review_spot_id'] = $spotId;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: spot.php?id=' . $spotId, true, 303); exit;
    }
} catch (Throwable $ex) { error_log($ex->getMessage()); $error = 'We couldn’t save your review. Please try again.'; }
$_SESSION['review_status'] = 'invalid'; $_SESSION['review_old'] = $old;
$_SESSION['review_error'] = $error; $_SESSION['review_spot_id'] = $spotId;
header('Location: spot.php?id=' . $spotId, true, 303); exit;
