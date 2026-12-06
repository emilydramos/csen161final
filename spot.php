<?php
require_once __DIR__ . '/db.php';

$spotId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$spotId || $spotId <= 0) {
    http_response_code(400);
    $errorMessage = 'Invalid study spot ID.';
} else {
    $spotStmt = $pdo->prepare('SELECT * FROM spots WHERE id = :id');
    $spotStmt->execute([':id' => $spotId]);
    $spot = $spotStmt->fetch();

    if (!$spot) {
        http_response_code(404);
        $errorMessage = 'Study spot not found.';
    } else {
        $revStmt = $pdo->prepare(
            'SELECT id, reviewer_name, rating, study_group_friendly, comment, created_at
             FROM reviews
             WHERE spot_id = :spot_id
             ORDER BY id DESC'
        );
        $revStmt->execute([':spot_id' => $spotId]);
        $reviews = $revStmt->fetchAll();

        $groupFriendlyCount = 0;
        foreach ($reviews as $rev) {
            if ((int)$rev['study_group_friendly'] === 1) {
                $groupFriendlyCount++;
            }
        }

        $amenitiesList = array_filter(
            array_map('trim', explode(',', (string)$spot['amenities']))
        );
    }
}

$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= isset($spot) ? htmlspecialchars($spot['name']) . ' - Study Spot Details' : 'Study Spot' ?></title>
  <link rel="stylesheet" href="spot.css" />
  <?php if (file_exists(__DIR__ . '/styles.css')): ?>
    <link rel="stylesheet" href="styles.css" />
  <?php endif; ?>
</head>
<body>
  <?php if (file_exists(__DIR__ . '/header.php')): ?>
    <?php include __DIR__ . '/header.php'; ?>
  <?php else: ?>
    <header class="site-header">
      <div class="container">
        <a class="brand" href="index.php">StudySpots</a>
      </div>
    </header>
  <?php endif; ?>

  <main class="container spot-page">
    <?php if (isset($errorMessage)): ?>
      <section class="card notice error">
        <h1><?= htmlspecialchars($errorMessage) ?></h1>
        <p><a href="browse.php">Back to all study spots</a></p>
      </section>
    <?php else: ?>
      <?php if ($status === 'created'): ?>
        <div class="alert success" role="status">Your review was submitted and the spot rating has been updated.</div>
      <?php elseif ($status === 'invalid'): ?>
        <div class="alert error" role="alert">Please enter your name, a rating from 1 to 5, and a review comment.</div>
      <?php endif; ?>

      <article class="card spot-hero">
        <div class="spot-media">
          <img
            src="<?= htmlspecialchars($spot['image_url']) ?>"
            alt="<?= htmlspecialchars($spot['name']) ?>"
          />
        </div>
        <div class="spot-info">
          <p class="eyebrow"><?= htmlspecialchars($spot['university']) ?></p>
          <h1><?= htmlspecialchars($spot['name']) ?></h1>
          <p class="location"><strong>Location:</strong> <?= htmlspecialchars($spot['location']) ?></p>
          <p class="noise"><strong>Noise level:</strong> <?= htmlspecialchars($spot['noise_level']) ?></p>

          <div class="rating-summary">
            <span class="avg-score">
              <?= (int)$spot['review_count'] > 0 ? number_format((float)$spot['avg_rating'], 2) . ' / 5.00' : 'No ratings yet' ?>
            </span>
            <span class="review-meta">
              (<?= (int)$spot['review_count'] ?> <?= (int)$spot['review_count'] === 1 ? 'review' : 'reviews' ?>)
            </span>
            <span class="badge">
              <?= $groupFriendlyCount ?> / <?= count($reviews) ?> say study-group friendly
            </span>
          </div>

          <p class="description"><?= nl2br(htmlspecialchars($spot['description'])) ?></p>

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
          <form id="review-form" action="submit_review.php" method="POST" novalidate>
            <input type="hidden" name="spot_id" value="<?= (int)$spot['id'] ?>" />

            <div class="field">
              <label for="reviewer_name">Your Name</label>
              <input type="text" id="reviewer_name" name="reviewer_name" maxlength="100" required />
            </div>

            <div class="field">
              <label for="rating">Rating (1 to 5)</label>
              <select id="rating" name="rating" required>
                <option value="">Select a rating</option>
                <option value="5">5 - Excellent</option>
                <option value="4">4 - Good</option>
                <option value="3">3 - Okay</option>
                <option value="2">2 - Distracting</option>
                <option value="1">1 - Unusable for studying</option>
              </select>
            </div>

            <div class="field checkbox-field">
              <input type="checkbox" id="study_group_friendly" name="study_group_friendly" value="1" />
              <label for="study_group_friendly">Study-group friendly (good for collaborating out loud)</label>
            </div>

            <div class="field">
              <label for="comment">Review Comment</label>
              <textarea id="comment" name="comment" rows="4" required></textarea>
            </div>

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
                      <span class="tag tag-muted">Solo / quiet focus</span>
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

  <?php if (file_exists(__DIR__ . '/footer.php')): ?>
    <?php include __DIR__ . '/footer.php'; ?>
  <?php else: ?>
    <footer class="site-footer">
      <div class="container">
        <p>StudySpots Group Project</p>
      </div>
    </footer>
  <?php endif; ?>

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
</body>
</html>