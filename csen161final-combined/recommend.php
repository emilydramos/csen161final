<?php
require __DIR__ . '/includes/bootstrap.php';
$title = 'Recommend a spot'; $active = 'recommend'; $pageCss = 'recommend.css';
$errors = $_SESSION['form_errors'] ?? []; $old = $_SESSION['form_old'] ?? [];
$success = $_SESSION['spot_success'] ?? null;
unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['spot_success']);
$universities = []; $loadError = false;
try { $universities = universities($preview); } catch (Throwable $ex) { error_log($ex->getMessage()); $loadError = true; }
function fieldError(string $field): void {
    global $errors;
    if (isset($errors[$field])) echo '<small class="field-error" id="error-' . e($field) . '">' . e($errors[$field]) . '</small>';
}
function invalid(string $field): string {
    global $errors;
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="error-' . e($field) . '"' : '';
}
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="shell recommend-main"><p class="eyebrow">Good spots are worth sharing</p><h1>Recommend a spot.</h1><p class="lead">Know a place that makes studying a little easier? Help another student find it.</p>
<?php if ($success): ?><section class="success notice" role="status"><h2>Thanks! Your study spot has been submitted.</h2><p><?= e($success['name']) ?> is ready for students to discover.</p><a href="spot.php?id=<?= (int)$success['id'] ?>">View this spot →</a> <a href="browse.php">Browse spots →</a></section><?php endif; ?>
<?php if ($loadError): ?><p class="notice" role="alert">We couldn’t load universities. Run setup-db.php first, then reload this page.</p><?php endif; ?>
<?php if ($errors): ?><div class="notice errors" role="alert" tabindex="-1" id="error-summary"><strong>Please check your recommendation.</strong><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="recommend-layout"><form class="recommend-form" action="submit-spot.php" method="post" data-validate>
<h2>Tell us about your spot</h2><p class="muted form-hint">Fields marked * are required.</p>
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<fieldset <?= $preview || $loadError || !$universities ? 'disabled' : '' ?>><legend class="sr-only">Study spot information</legend>
<label for="university_id">College or university *</label><select name="university_id" id="university_id" required <?= invalid('university_id') ?>><option value="">Choose a college or university</option><?php foreach ($universities as $u): ?><option value="<?= (int)$u['id'] ?>" <?= ($old['university_id'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select><?php fieldError('university_id'); ?>
<label for="name">Spot name *</label><input id="name" name="name" required maxlength="120" value="<?= e($old['name'] ?? '') ?>" placeholder="e.g. Your favorite campus corner" <?= invalid('name') ?>><?php fieldError('name'); ?>
<label for="type">Type *</label><select id="type" name="type" required <?= invalid('type') ?>><option value="">Select a type</option><?php foreach ($types as $type): ?><option <?= ($old['type'] ?? '') === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select><?php fieldError('type'); ?>
<label for="address">Address or campus location *</label><input id="address" name="address" required maxlength="255" value="<?= e($old['address'] ?? '') ?>" placeholder="Building, floor, or street address" <?= invalid('address') ?>><?php fieldError('address'); ?>
<label for="description">Description *</label><textarea id="description" name="description" required minlength="20" maxlength="2000" rows="5" placeholder="What makes this a good place to study?" <?= invalid('description') ?>><?= e($old['description'] ?? '') ?></textarea><?php fieldError('description'); ?><small class="muted">20–2,000 characters. Mention seating, atmosphere, or useful tips.</small>
<label for="noise_level">Noise level *</label><select id="noise_level" name="noise_level" required <?= invalid('noise_level') ?>><option value="">Select Quiet, Moderate, or Lively</option><?php foreach ($noiseLevels as $noise): ?><option <?= ($old['noise_level'] ?? '') === $noise ? 'selected' : '' ?>><?= e($noise) ?></option><?php endforeach; ?></select><?php fieldError('noise_level'); ?>
<fieldset class="amenity-options"><legend>Amenities</legend><?php foreach (['wifi'=>'Wi-Fi','outlets'=>'Power outlets','group_friendly'=>'Study-group friendly'] as $key=>$label): ?><label><input type="checkbox" name="<?= e($key) ?>" value="1" <?= !empty($old[$key]) ? 'checked' : '' ?>> <?= e($label) ?></label><?php endforeach; ?></fieldset><small class="muted">Group-friendly means there’s room to study together and have discussions.</small>
<button class="button submit-button" type="submit">Submit Recommendation →</button>
</fieldset><p class="muted form-hint">A preset illustration will be used based on the spot type.</p>

</form><aside class="tip-card"><span class="eyebrow">A helpful recommendation</span><h2>A little detail goes a long way.</h2><p>Think about noise, places to plug in, and whether a group can comfortably sit together.</p><hr><h3>No photo upload needed.</h3><p>We use a small set of library, café, and outdoor illustrations to keep things simple.</p></aside></div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
