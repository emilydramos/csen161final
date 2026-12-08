<?php
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/spot-research.php';
$title = 'Find your next study spot'; $active = 'home'; $pageCss = 'home.css';
$error = false; $spots = []; $universities = [];
try {
    $universities = universities($preview);
    if ($preview) {
        $spots = [
            ['id'=>1,'name'=>'Harrington Learning Commons','university'=>'Santa Clara University','type'=>'Library','noise_level'=>'Quiet','wifi'=>1,'outlets'=>1,'group_friendly'=>1,'average_rating'=>4.8,'review_count'=>2,'image_path'=>'assets/library.svg'],
            ['id'=>2,'name'=>'Benson Memorial Center','university'=>'Santa Clara University','type'=>'Café','noise_level'=>'Lively','wifi'=>1,'outlets'=>1,'group_friendly'=>1,'average_rating'=>4.0,'review_count'=>1,'image_path'=>'assets/cafe.svg'],
            ['id'=>3,'name'=>'Mission Gardens','university'=>'Santa Clara University','type'=>'Garden','noise_level'=>'Quiet','wifi'=>0,'outlets'=>0,'group_friendly'=>0,'average_rating'=>null,'review_count'=>0,'image_path'=>'assets/garden.svg'],
        ];
    } else {
        $spots = db()->query('SELECT s.*, u.name AS university, summary.average_rating, COALESCE(summary.review_count,0) AS review_count FROM spots s JOIN universities u ON u.id=s.university_id LEFT JOIN (SELECT spot_id, ROUND(AVG(rating),1) AS average_rating, COUNT(*) AS review_count FROM reviews GROUP BY spot_id) summary ON summary.spot_id=s.id ORDER BY s.id LIMIT 3')->fetchAll();
    }
} catch (Throwable $ex) { error_log($ex->getMessage()); $error = true; }
require __DIR__ . '/includes/header.php';
?>
<main id="main">
<section class="shell hero">
<div><p class="eyebrow">Less searching. More studying.</p><h1>Find your next<br>study spot.</h1>
<p class="lead">Your next focused afternoon starts here. Find libraries, cafés, and quiet corners near campus.</p>
<?php if ($error): ?><p class="notice" role="alert">We couldn’t load study spots right now. Run setup-db.php first, then reload this page.</p>
<?php elseif (!$universities): ?><p class="notice">No colleges or universities have been added yet.</p>
<?php else: ?><form action="browse.php" method="get" class="search-form"><label for="university">College or university</label><select name="university_id" id="university" required><?php foreach ($universities as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?></option><?php endforeach; ?></select><button type="submit" class="button">Find Study Spots <span aria-hidden="true">→</span></button></form><?php endif; ?>
</div><div class="hero-art"><img src="assets/library.svg" width="800" height="600" alt="Illustration of a sunny campus library with bookshelves and study tables"><div class="image-caption"><span class="status-dot"></span> A little space to do your best work.</div></div>
</section>
<section class="shell featured"><div class="section-heading"><div><p class="eyebrow">Make yourself comfortable</p><h2>Good spots. Great study sessions.</h2></div><a class="button secondary" href="browse.php">Browse all spots →</a></div>
<div class="spot-grid">
<?php foreach ($spots as $spot): ?>
    <?php
    $entry = researchedSpotCatalog()[researchedSpotKey($spot['university'], $spot['name'])] ?? null;
    $photo = $entry['photo'] ?? null;
    $credit = $photo !== null && $spot['image_path'] === $photo['path'] ? $photo : null;
    $displayNoise = $entry !== null && $entry['noise'] === null && ($spot['description'] ?? '') === $entry['description']
        ? null : $spot['noise_level'];
    $amenities = array_filter([$spot['wifi'] ? 'Wi-Fi' : '', $spot['outlets'] ? 'Outlets' : '']);
    ?>
    <article class="spot-card">
        <img src="<?= e($spot['image_path'] ?: imageForType($spot['type'])) ?>" alt="" width="800" height="600" loading="lazy">
        <div class="card-body">
            <?php if ($credit): ?><p class="home-credit"><?php require __DIR__ . '/includes/photo-credit.php'; ?></p><?php endif; ?>
            <p class="eyebrow"><?= $displayNoise !== null ? e($displayNoise) . ' / ' : '' ?><?= e($spot['type']) ?></p>
            <h3><?= e($spot['name']) ?></h3>
            <p class="muted"><?= e($spot['university']) ?></p>
            <p class="rating"><?php if ($spot['review_count']): ?><span aria-label="Rating">★ <?= e($spot['average_rating']) ?></span> <span class="muted">· <?= (int)$spot['review_count'] ?> review<?= (int)$spot['review_count'] === 1 ? '' : 's' ?></span><?php else: ?><span class="muted">No reviews yet</span><?php endif; ?></p>
            <?php if ($amenities): ?><p class="amenities"><?= e(implode(' · ', $amenities)) ?></p><?php endif; ?>
            <?php if ($spot['group_friendly']): ?><p class="badge-row"><span class="badge">Study-group friendly</span></p><?php endif; ?>
            <a class="button secondary card-link" href="spot.php?id=<?= (int)$spot['id'] ?>">View Details →</a>
        </div>
    </article>
<?php endforeach; ?>
</div><?php if (!$error && !$spots): ?><p class="notice">Be the first to <a href="recommend.php">recommend a study spot</a>.</p><?php endif; ?></section>
<section class="how-section"><div class="shell"><h2>A better place to get things done.</h2><div class="steps"><div><span>01</span><h3>Pick your university</h3><p>Start with the campus you study near.</p></div><div><span>02</span><h3>Find your kind of spot</h3><p>Compare noise, amenities, and student reviews.</p></div><div><span>03</span><h3>Make it your next stop</h3><p>Check the details, then share your experience.</p></div></div></div></section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
