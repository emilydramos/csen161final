<?php /* Shared markup: teammates may replace this with the agreed header. */ ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Study Spot Finder</title>
<link rel="stylesheet" href="css/part3-base.css">
<?php if (isset($pageCss)): ?><link rel="stylesheet" href="css/<?= e($pageCss) ?>"><?php endif; ?>
<script src="js/site.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header"><div class="shell nav-row">
<a href="index.php" class="brand"><span class="brand-icon" aria-hidden="true">▤</span> Study Spot Finder</a>
<nav aria-label="Main navigation">
<a href="index.php" <?= $active === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
<a href="browse.php">Browse Spots</a>
<a href="recommend.php" <?= $active === 'recommend' ? 'aria-current="page"' : '' ?>>Recommend a Spot</a>
</nav></div></header>

