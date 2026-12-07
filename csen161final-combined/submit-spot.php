<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Please submit the recommendation form.'); }
$token = $_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) { http_response_code(403); exit('Your form expired. Return to recommend.php and try again.'); }
if ($preview) { http_response_code(503); exit('Submissions are disabled in preview mode. Set preview to false in sqlite-config.php first.'); }
// Keep only known scalar fields. Never trust browser validation by itself.
$old = [];
foreach (['university_id','name','type','address','description','noise_level'] as $key) {
    $old[$key] = isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}
foreach (['wifi','outlets','group_friendly'] as $key) $old[$key] = ($_POST[$key] ?? '') === '1' ? 1 : 0;
$errors = [];
function lengthOf(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : preg_match_all('/./us', $s); }
if (!ctype_digit($old['university_id']) || (int)$old['university_id'] < 1) $errors['university_id'] = 'Choose a valid university.';
if (lengthOf($old['name']) < 2 || lengthOf($old['name']) > 120) $errors['name'] = 'Enter a spot name between 2 and 120 characters.';
if (!in_array($old['type'], $types, true)) $errors['type'] = 'Choose a valid location type.';
if (lengthOf($old['address']) < 3 || lengthOf($old['address']) > 255) $errors['address'] = 'Enter a location between 3 and 255 characters.';
if (lengthOf($old['description']) < 20 || lengthOf($old['description']) > 2000) $errors['description'] = 'Write a description between 20 and 2,000 characters.';
if (!in_array($old['noise_level'], $noiseLevels, true)) $errors['noise_level'] = 'Choose a valid noise level.';
try {
    if (!isset($errors['university_id'])) {
        $check = db()->prepare('SELECT id FROM universities WHERE id = ?'); $check->execute([(int)$old['university_id']]);
        if (!$check->fetch()) $errors['university_id'] = 'That university is not available.';
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO spots (university_id,name,type,address,description,noise_level,wifi,outlets,group_friendly,image_path) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([(int)$old['university_id'],$old['name'],$old['type'],$old['address'],$old['description'],$old['noise_level'],$old['wifi'],$old['outlets'],$old['group_friendly'],imageForType($old['type'])]);
        $_SESSION['spot_success'] = ['id'=>(int)db()->lastInsertId(),'name'=>$old['name']];
        // Rotate after success so re-sending the previous form cannot insert twice.
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: recommend.php', true, 303); exit;
    }
} catch (Throwable $ex) { error_log($ex->getMessage()); $errors['database'] = 'We couldn’t save your recommendation. Please try again.'; }
$_SESSION['form_errors'] = $errors; $_SESSION['form_old'] = $old;
header('Location: recommend.php', true, 303); exit;
