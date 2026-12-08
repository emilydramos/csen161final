<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/browse-spots.php';

$title = 'Browse Spots';
$active = 'browse';
$pageCss = 'browse.css';
$filters = spotFilters($_GET);
$facilityOptions = ['wifi' => 'Wi-Fi', 'outlets' => 'Power outlets', 'group' => 'Group study friendly'];
$sortOptions = ['recommended' => 'Recommended', 'rating' => 'Highest rated', 'name' => 'Name A–Z'];
$browseFailed = false;

try {
    $pdo = db();
    $pdo->beginTransaction();
    $options = spotFilterOptions();
    $spots = findSpots($filters);
    $reviewsBySpot = spotReviewsFor(array_column($spots, 'id'));
    $pdo->commit();
} catch (RuntimeException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Study spot browse: ' . $error->getMessage());
    http_response_code(503);
    $browseFailed = true;
    $options = ['universities' => [], 'types' => [], 'noise_levels' => []];
    $spots = [];
    $reviewsBySpot = [];
}

$dropdowns = [
    'university' => ['College or university', 'All schools', $options['universities']],
    'type' => ['Spot type', 'All types', $options['types']],
    'noise' => ['Noise level', 'Any noise level', $options['noise_levels']],
];
$spotCount = count($spots);
$hasDetailsPage = is_file(__DIR__ . '/spot.php');
$heroPhoto = researchedSpotCatalog()[researchedSpotKey('Santa Clara University', 'Harrington Learning Commons')]['photo'];

require __DIR__ . '/includes/header.php';
?>
<main class="site-shell browse-main" id="main">
    <section class="hero" aria-labelledby="browse-heading">
        <div class="hero-content">
            <h1 id="browse-heading">Find your next<br class="hero-break"> study spot.</h1>
            <p>Explore libraries, cafés, and campus spaces for your next solo session or group project.</p>
            <div class="search-bar" role="search" aria-label="Search study spots">
                <label class="visually-hidden" for="spot-search">Search by spot, university, or city</label>
                <span class="search-symbol" aria-hidden="true"></span>
                <input id="spot-search" type="search" name="q" form="spot-filters" value="<?= e($filters['q']) ?>" placeholder="Name, school, or city" maxlength="120">
                <button class="button button-primary" type="submit" form="spot-filters">Search</button>
            </div>
        </div>
        <figure class="hero-visual">
            <img class="hero-photo" src="<?= e($heroPhoto['path']) ?>" alt="" fetchpriority="high">
            <figcaption class="hero-photo-credit">
                <?= e($heroPhoto['caption']) ?> ·
                <a href="<?= e($heroPhoto['source']) ?>"><?= e($heroPhoto['author']) ?></a>,
                <a href="<?= e($heroPhoto['license_url']) ?>"><?= e($heroPhoto['license']) ?></a>
            </figcaption>
        </figure>
    </section>

    <div class="directory">
        <aside class="filter-panel" aria-labelledby="filter-heading">
            <div class="filter-heading">
                <h2 id="filter-heading">Filters</h2>
                <a class="text-link" href="browse.php">Reset all</a>
            </div>
            <form action="browse.php#results-heading" method="get" id="spot-filters">
                <?php foreach ($dropdowns as $key => [$label, $placeholder, $choices]): ?>
                    <div class="field">
                        <label for="filter-<?= $key ?>"><?= $label ?></label>
                        <select name="<?= $key ?>" id="filter-<?= $key ?>">
                            <option value=""><?= $placeholder ?></option>
                            <?php foreach ($choices as $value => $choice): ?>
                                <option value="<?= e($value) ?>"<?= $filters[$key] === (string) $value ? ' selected' : '' ?>><?= e($choice) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <fieldset class="facility-options">
                    <legend>Amenities</legend>
                    <?php foreach ($facilityOptions as $key => $label): ?>
                        <label class="check-option">
                            <input type="checkbox" name="<?= $key ?>" value="1"<?= $filters[$key] ? ' checked' : '' ?>>
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <button class="button button-primary filter-submit" type="submit">Apply filters</button>
            </form>
        </aside>

        <section class="results" aria-labelledby="results-heading">
            <div class="results-heading">
                <div>
                    <h2 id="results-heading">Study spots</h2>
                    <?php if (!$browseFailed): ?>
                        <p><?= $spotCount ?> <?= $spotCount === 1 ? 'spot' : 'spots' ?> found<?= $filters['q'] !== '' ? ' for “' . e($filters['q']) . '”' : '' ?></p>
                    <?php endif; ?>
                </div>
                <div class="sort-control">
                    <label for="sort-spots">Sort by</label>
                    <select name="sort" id="sort-spots" form="spot-filters">
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= $value ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="button button-secondary" form="spot-filters">Apply sort</button></noscript>
                </div>
            </div>

            <?php if ($browseFailed): ?>
                <div class="result-message" role="alert">
                    <h3>Study spots are temporarily unavailable.</h3>
                    <p>Try again when the shared database is available.</p>
                    <button class="button button-secondary" type="submit" form="spot-filters">Try again</button>
                </div>
            <?php elseif ($spotCount === 0): ?>
                <div class="result-message">
                    <h3>No matching study spots</h3>
                    <p>Try another keyword or remove a filter.</p>
                    <a class="button button-secondary" href="browse.php">Clear search and filters</a>
                </div>
            <?php else: ?>
                <div class="spot-grid">
                    <?php foreach ($spots as $position => $spot): ?>
                        <?php
                        $spotReviews = $reviewsBySpot[$spot['id']] ?? [];
                        $research = $spot['research'];
                        $photo = $research['photo'] ?? null;
                        $image = (string) ($spot['image'] ?? '');
                        if ($photo !== null && $image === ($research['legacy']['image'] ?? null)) {
                            $image = $photo['path'];
                        }
                        if (!preg_match('~^assets/[a-z0-9_./-]+$~iD', $image)
                            || str_contains($image, '../') || !is_file(__DIR__ . '/' . $image)) {
                            $image = imageForType($spot['type_name']);
                        }
                        $credit = $image === ($photo['path'] ?? null) ? $photo : null;
                        $placeholder = in_array($image, ['assets/library.svg', 'assets/cafe.svg', 'assets/garden.svg'], true);
                        ?>
                        <article class="spot-card">
                            <div class="spot-media">
                                <?php if ($placeholder): ?>
                                    <span class="spot-no-photo">No verified photo yet</span>
                                <?php else: ?>
                                    <img src="<?= e($image) ?>" alt=""<?= $position > 2 ? ' loading="lazy"' : '' ?> decoding="async">
                                <?php endif; ?>
                                <span class="spot-type"><?= e($spot['type_name']) ?></span>
                            </div>
                            <div class="spot-content">
                                <?php if ($credit !== null): ?>
                                    <p class="spot-photo-credit"><?php require __DIR__ . '/includes/photo-credit.php'; ?></p>
                                <?php endif; ?>
                                <div class="spot-campus"><?= !empty($research['nearby']) ? 'Near ' : '' ?><?= e($spot['university_name']) ?></div>
                                <h3>
                                    <?php if ($hasDetailsPage): ?>
                                        <a href="spot.php?id=<?= (int) $spot['id'] ?>"><?= e($spot['name']) ?></a>
                                    <?php else: ?>
                                        <?= e($spot['name']) ?>
                                    <?php endif; ?>
                                </h3>
                                <?php if (!empty($spot['address'])): ?>
                                    <p class="spot-address"><?= e($spot['address']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($spot['description'])): ?>
                                    <p class="spot-description"><?= e($spot['description']) ?></p>
                                <?php endif; ?>
                                <?php if ($research !== null): ?>
                                    <p class="spot-references">
                                        <a href="<?= e($research['source']) ?>">Location information</a>
                                        <?php if (isset($research['tour'])): ?>
                                            <a href="<?= e($research['tour']) ?>">Official 360° tour</a>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <ul class="spot-tags" aria-label="Spot features">
                                    <?php if ($spot['noise_name'] !== ''): ?>
                                        <li class="noise-tag"><?= e($spot['noise_name']) ?></li>
                                    <?php endif; ?>
                                    <?php foreach ($facilityOptions as $key => $label): ?>
                                        <?php if ($spot[$key]): ?>
                                            <li><?= $key === 'group' ? 'Group friendly' : $label ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (!empty($research['floors'])): ?>
                                    <?php $floors = $research['floors']; $showFloorsOpen = false; require __DIR__ . '/includes/library-floors.php'; ?>
                                <?php endif; ?>
                                <div class="spot-rating">
                                    <?php if ($spot['rating'] !== null): ?>
                                        <span class="star" aria-hidden="true">★</span>
                                        <span class="visually-hidden">Rating</span>
                                        <strong><?= number_format($spot['rating'], 1) ?></strong>
                                        <span class="visually-hidden">out of 5</span>
                                        <span class="review-count">(<?= $spot['review_count'] ?> <?= $spot['review_count'] === 1 ? 'review' : 'reviews' ?>)</span>
                                    <?php else: ?>
                                        <span class="review-count">No ratings yet</span>
                                    <?php endif; ?>
                                </div>
                                <details class="spot-reviews">
                                    <summary aria-label="Read reviews for <?= e($spot['name']) ?>">Read reviews</summary>
                                    <?php if ($spotReviews === []): ?>
                                        <p class="spot-reviews-empty">No reviews yet.</p>
                                    <?php else: ?>
                                        <ul class="spot-review-list" tabindex="0" aria-label="Reviews for <?= e($spot['name']) ?>">
                                            <?php foreach ($spotReviews as $review): ?>
                                                <li>
                                                    <div class="spot-review-byline">
                                                        <strong><?= e($review['reviewer_name']) ?></strong>
                                                        <span><span class="star" aria-hidden="true">★</span> <?= (int) $review['rating'] ?>/5</span>
                                                    </div>
                                                    <p class="spot-review-meta">
                                                        <?php if ($review['review_date'] !== null): ?>
                                                            <time datetime="<?= e($review['review_date']) ?>"><?= e($review['review_date']) ?></time>
                                                            <span aria-hidden="true"> · </span>
                                                        <?php endif; ?>
                                                        Group friendly: <?= e($review['group_friendly']) ?>
                                                    </p>
                                                    <p class="spot-review-text"><?= e($review['review_text']) ?></p>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </details>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<script>
    const sortSelect = document.querySelector('#sort-spots');
    sortSelect.addEventListener('change', () => sortSelect.form.requestSubmit());
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
