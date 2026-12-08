<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/spot-research.php';
$active = 'browse'; $pageCss = 'spot.css'; $title = 'Study spot';
$spot = null; $reviews = []; $amenitiesList = []; $photo = null;
$spotId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$status = $_SESSION['review_status'] ?? '';
$reviewOld = $_SESSION['review_old'] ?? [];
$reviewError = $_SESSION['review_error'] ?? '';
if (($_SESSION['review_spot_id'] ?? null) !== $spotId) { $status = ''; $reviewOld = []; $reviewError = ''; }
unset($_SESSION['review_status'], $_SESSION['review_old'], $_SESSION['review_error'], $_SESSION['review_spot_id']);
if (!$spotId || $spotId < 1) { http_response_code(400); $errorMessage = 'Invalid study spot ID.'; }
else {
    try {
        $pdo = db();
        $currentId = canonicalSpotId($pdo, $spotId);
        if ($currentId !== $spotId) {
            header('Location: spot.php?id=' . $currentId, true, 301);
            exit;
        }
        $stmt = $pdo->prepare('SELECT s.*, u.name AS university, s.address AS location, s.image_path AS image_url,
            summary.avg_rating, COALESCE(summary.review_count,0) AS review_count
            FROM spots s JOIN universities u ON u.id=s.university_id
            LEFT JOIN (SELECT spot_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews GROUP BY spot_id) summary ON summary.spot_id=s.id
            WHERE s.id=?');
        $stmt->execute([$spotId]); $spot = $stmt->fetch();
        if (!$spot) { http_response_code(404); $errorMessage = 'Study spot not found.'; }
        else {
            $title = $spot['name'];
            $stmt = $pdo->prepare("SELECT *, review_text AS comment, CASE WHEN group_friendly='Yes' THEN 1 ELSE 0 END AS study_group_friendly FROM reviews WHERE spot_id=? ORDER BY created_at DESC,id DESC");
            $stmt->execute([$spotId]); $reviews = $stmt->fetchAll();
            if ($spot['wifi']) $amenitiesList[] = 'Wi-Fi';
            if ($spot['outlets']) $amenitiesList[] = 'Power outlets';
            if ($spot['group_friendly']) $amenitiesList[] = 'Study-group friendly';
            $entry = researchedSpotCatalog()[researchedSpotKey($spot['university'], $spot['name'])] ?? null;
            $photo = $entry['photo'] ?? null;
            $displayNoise = $spot['noise_level'];
            $isCatalogDescription = $entry !== null && $spot['description'] === $entry['description'];
            if ($isCatalogDescription && $entry['noise'] === null) $displayNoise = 'Check the venue';
            if (!empty($entry['floors'])) $displayNoise = 'Quiet and collaborative areas';
            $image = $spot['image_url'];
            if (!preg_match('~^assets/[a-z0-9_./-]+$~iD', $image) || strpos($image,'..') !== false || !is_file(__DIR__ . '/' . $image)) $image = imageForType($spot['type']);
            $spot['image_url'] = $image;
            $isPlaceholder = in_array($image, ['assets/library.svg', 'assets/cafe.svg', 'assets/garden.svg'], true);
        }
    } catch (Throwable $ex) { error_log($ex->getMessage()); http_response_code(503); $errorMessage = 'Study spots are temporarily unavailable. Please try again later.'; }
}
require __DIR__ . '/includes/header.php';
?>
  <main class="shell spot-page" id="main">
    <p><a href="browse.php">← Back to study spots</a></p>
    <?php if (isset($errorMessage)): ?>
      <section class="card notice error">
        <h1><?= htmlspecialchars($errorMessage) ?></h1>
        <p><a href="browse.php">Back to all study spots</a></p>
      </section>
    <?php else: ?>
      <?php if ($status === 'created'): ?>
        <div class="alert success" role="status">Your review was submitted and the spot rating has been updated.</div>
      <?php elseif ($status === 'invalid'): ?>
        <div class="alert error" role="alert"><?= e($reviewError ?: 'Please check your review and try again.') ?></div>
      <?php endif; ?>

      <article class="card spot-hero">
        <div class="spot-media">
          <img
            src="<?= htmlspecialchars($spot['image_url']) ?>"
            alt="<?= $isPlaceholder ? '' : e($photo['caption'] ?? $spot['name']) ?>"
          />
          <?php if ($photo !== null && $spot['image_url'] === $photo['path']): ?>
            <?php $credit = $photo; ?>
            <p class="photo-credit"><?php require __DIR__ . '/includes/photo-credit.php'; ?></p>
          <?php elseif ($isPlaceholder && $isCatalogDescription): ?>
            <p class="photo-credit">No verified photo yet</p>
          <?php endif; ?>
        </div>
        <div class="spot-info">
          <p class="eyebrow"><?= !empty($entry['nearby']) ? 'Near ' : '' ?><?= e($spot['university']) ?></p>
          <h1><?= htmlspecialchars($spot['name']) ?></h1>
          <p class="location"><strong>Location:</strong> <?= htmlspecialchars($spot['location']) ?></p>
          <p class="noise"><strong>Noise level:</strong> <?= e($displayNoise) ?></p>
          <p><strong>Listed as study-group friendly:</strong> <?= $spot['group_friendly'] ? 'Yes' : ($isCatalogDescription ? 'Check the venue' : 'No') ?></p>
          <p><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($spot['location']) ?>" target="_blank" rel="noopener">Open in Google Maps ↗</a></p>

          <div class="rating-summary">
            <span class="avg-score">
              <?= (int)$spot['review_count'] > 0 ? number_format((float)$spot['avg_rating'], 2) . ' / 5.00' : 'No ratings yet' ?>
            </span>
            <span class="review-meta">
              (<?= (int)$spot['review_count'] ?> <?= (int)$spot['review_count'] === 1 ? 'review' : 'reviews' ?>)
            </span>
            
          </div>

          <p class="description"><?= nl2br(htmlspecialchars($spot['description'])) ?></p>
          <?php if ($entry !== null): ?>
            <p><a href="<?= e($entry['source']) ?>">Location information</a></p>
          <?php endif; ?>
          <?php if (!empty($entry['floors'])): ?>
            <?php $floors = $entry['floors']; $showFloorsOpen = true; require __DIR__ . '/includes/library-floors.php'; ?>
          <?php endif; ?>

          <?php if (!empty($amenitiesList)): ?>
            <div class="amenities">
              <h2>Amenities</h2>
              <ul class="tag-list">
                <?php foreach ($amenitiesList as $amenity): ?>
                  <li class="tag"><?= htmlspecialchars($amenity) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>
      </article>

      <section class="grid-two">
        <div class="card">
          <h2>Write a Review</h2>
          <form id="review-form" action="submit_review.php" method="POST">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="spot_id" value="<?= (int)$spot['id'] ?>" />

            <div class="field">
              <label for="reviewer_name">Your Name</label>
              <input type="text" id="reviewer_name" name="reviewer_name" maxlength="80" value="<?= e($reviewOld['reviewer_name'] ?? '') ?>" required />
            </div>

            <div class="field">
              <label for="rating">Rating (1 to 5)</label>
              <select id="rating" name="rating" required>
                <option value="">Select a rating</option>
                <option value="5" <?= ($reviewOld['rating'] ?? '') === '5' ? 'selected' : '' ?>>5 - Excellent</option>
                <option value="4" <?= ($reviewOld['rating'] ?? '') === '4' ? 'selected' : '' ?>>4 - Good</option>
                <option value="3" <?= ($reviewOld['rating'] ?? '') === '3' ? 'selected' : '' ?>>3 - Okay</option>
                <option value="2" <?= ($reviewOld['rating'] ?? '') === '2' ? 'selected' : '' ?>>2 - Distracting</option>
                <option value="1" <?= ($reviewOld['rating'] ?? '') === '1' ? 'selected' : '' ?>>1 - Unusable for studying</option>
              </select>
            </div>

            <div class="field">
              <label for="group_friendly">Is this spot study-group friendly?</label>
              <select id="group_friendly" name="group_friendly" required>
                <?php foreach (['Yes','Somewhat','No'] as $answer): ?>
                  <option <?= ($reviewOld['group_friendly'] ?? 'Somewhat') === $answer ? 'selected' : '' ?>><?= e($answer) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="comment">Review Comment</label>
              <textarea id="comment" name="comment" rows="4" maxlength="2000" required><?= e($reviewOld['comment'] ?? '') ?></textarea>
            </div>

            <p class="muted">Please keep personal contact information out of your review.</p>
            <p id="form-error" class="form-error" role="alert" hidden></p>
            <button type="submit" class="btn">Submit Review</button>
          </form>
        </div>

        <div class="card">
          <div class="reviews-header">
            <h2>Student Reviews</h2>
            <label class="filter-toggle">
              <input type="checkbox" id="filter-group-friendly" />
              <span>Study-group friendly only</span>
            </label>
          </div>

          <?php if (empty($reviews)): ?>
            <p class="muted">No reviews yet. Be the first to share how this spot works for studying.</p>
          <?php else: ?>
            <ul class="review-list" id="review-list">
              <?php foreach ($reviews as $rev): ?>
                <?php $isGroup = (int)$rev['study_group_friendly'] === 1; ?>
                <li class="review-item" data-group-friendly="<?= $isGroup ? '1' : '0' ?>">
                  <div class="review-top">
                    <strong><?= htmlspecialchars($rev['reviewer_name']) ?></strong>
                    <span class="stars"><?= (int)$rev['rating'] ?> / 5</span>
                  </div>
                  <div class="review-tags">
                    <?php if ($isGroup): ?>
                      <span class="tag tag-accent">Study-group friendly</span>
                    <?php else: ?>
                      <span class="tag tag-muted">Group friendly: <?= e($rev['group_friendly']) ?></span>
                    <?php endif; ?>
                    <time class="muted"><?= htmlspecialchars($rev['created_at']) ?></time>
                  </div>
                  <p class="review-comment"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <script>
    const reviewForm = document.getElementById('review-form');
    const formError = document.getElementById('form-error');
    const groupFilter = document.getElementById('filter-group-friendly');
    const reviewItems = document.querySelectorAll('#review-list .review-item');

    if (reviewForm) {
      reviewForm.addEventListener('submit', (e) => {
        const nameVal = document.getElementById('reviewer_name').value.trim();
        const ratingVal = Number(document.getElementById('rating').value);
        const commentVal = document.getElementById('comment').value.trim();

        if (!nameVal || !Number.isInteger(ratingVal) || ratingVal < 1 || ratingVal > 5 || !commentVal) {
          e.preventDefault();
          formError.textContent = 'Please fill in your name, choose a rating (1–5), and write a comment.';
          formError.hidden = false;
        } else {
          formError.hidden = true;
        }
      });
    }

    if (groupFilter && reviewItems.length > 0) {
      groupFilter.addEventListener('change', () => {
        reviewItems.forEach((item) => {
          const isGroup = item.dataset.groupFriendly === '1';
          item.hidden = groupFilter.checked && !isGroup;
        });
      });
    }
  </script>

<?php require __DIR__ . '/includes/footer.php'; ?>
