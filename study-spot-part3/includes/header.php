<?php
$browserTitle = isset($title) && $title !== ''
    ? $title . ' | Study Spot Finder'
    : 'Study Spot Finder';
$siteNav = [
    'home' => ['index.php', 'Home'],
    'browse' => ['browse.php', 'Browse Spots'],
    'recommend' => ['recommend.php', 'Recommend a Spot'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($browserTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/part3-base.css">
    <link rel="stylesheet" href="css/shared.css">
    <?php if (isset($pageCss)): ?>
        <link rel="stylesheet" href="css/<?= htmlspecialchars($pageCss, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <?php endif; ?>
    <script src="js/site.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header" id="top">
    <div class="shell nav-row">
        <a href="index.php" class="brand">
            <span class="brand-icon" aria-hidden="true"></span>
            Study Spot Finder
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <?php foreach ($siteNav as $section => [$url, $label]): ?>
                <a href="<?= $url ?>"<?= ($active ?? '') === $section ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
