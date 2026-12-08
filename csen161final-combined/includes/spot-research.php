<?php
declare(strict_types=1);

function researchedSpotKey(string $university, string $name): string
{
    return strtolower(trim($university)) . "\n" . strtolower(trim($name));
}

function researchedSpotCatalog(): array
{
    static $catalog = null;

    if ($catalog === null) {
        $catalog = [];
        $starter = require __DIR__ . '/spot-research-data.php';
        $bayArea = require __DIR__ . '/spot-research-bay-area.php';
        foreach ($starter as $entry) {
            $entry['county'] ??= 'Santa Clara';
            $catalog[researchedSpotKey($entry['university'], $entry['name'])] = $entry;
        }
        foreach ($bayArea as $entry) {
            $catalog[researchedSpotKey($entry['university'], $entry['name'])] = $entry;
        }
    }

    return $catalog;
}

function canonicalSpotId(PDO $pdo, int $id): int
{
    // Code can be deployed before the operator updates an older database.
    $hasAliases = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'spot_aliases'")->fetchColumn();
    if (!$hasAliases) {
        return $id;
    }
    $lookup = $pdo->prepare('SELECT spot_id FROM spot_aliases WHERE former_spot_id = ?');
    $lookup->execute([$id]);
    return (int) $lookup->fetchColumn() ?: $id;
}

/** Consolidate the former third-floor card while preserving reviews and old links. */
function mergeLearningCommons(PDO $pdo): int
{
    $lookup = $pdo->prepare(
        'SELECT s.id FROM spots s JOIN universities u ON u.id = s.university_id
         WHERE u.name = ? AND s.name = ? ORDER BY s.id'
    );
    $lookup->execute(['Santa Clara University', 'University Library, 3rd Floor']);
    $duplicates = $lookup->fetchAll(PDO::FETCH_COLUMN);
    if ($duplicates === []) {
        return 0;
    }

    $lookup->execute(['Santa Clara University', 'Harrington Learning Commons']);
    $canonical = (int) $lookup->fetchColumn();
    $lookup->closeCursor();
    if ($canonical === 0) {
        $canonical = (int) array_shift($duplicates);
        $entry = researchedSpotCatalog()[researchedSpotKey('Santa Clara University', 'Harrington Learning Commons')];
        $rename = $pdo->prepare('UPDATE spots SET name = ?, address = ?, description = ?, image_path = ?,
            wifi = ?, outlets = ?, group_friendly = ? WHERE id = ?');
        $rename->execute([$entry['name'], $entry['address'], $entry['description'], $entry['photo']['path'],
            (int) $entry['wifi'], (int) $entry['outlets'], (int) $entry['group'], $canonical]);
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS spot_aliases (
        former_spot_id INTEGER PRIMARY KEY,
        spot_id INTEGER NOT NULL REFERENCES spots(id) ON DELETE CASCADE
    )');
    $moveReviews = $pdo->prepare('UPDATE reviews SET spot_id = ? WHERE spot_id = ?');
    $saveAlias = $pdo->prepare('INSERT INTO spot_aliases (former_spot_id, spot_id) VALUES (?, ?)');
    $remove = $pdo->prepare('DELETE FROM spots WHERE id = ?');
    foreach ($duplicates as $duplicate) {
        $moveReviews->execute([$canonical, $duplicate]);
        $saveAlias->execute([$duplicate, $canonical]);
        $remove->execute([$duplicate]);
    }

    return count($duplicates);
}

/** Apply to the shared database inside the caller's transaction. */
function importResearchedSpots(PDO $pdo): array
{
    $addUniversity = $pdo->prepare('INSERT OR IGNORE INTO universities (name) VALUES (:university)');
    $addSpot = $pdo->prepare(
        'INSERT INTO spots (university_id, name, type, address, description, image_path,
                            noise_level, wifi, outlets, group_friendly)
         SELECT u.id, :name, :type, :address, :description, :image, :noise, :wifi, :outlets, :group
         FROM universities u
         WHERE u.name = :university AND NOT EXISTS (
             SELECT 1 FROM spots s WHERE s.university_id = u.id AND s.name = :name COLLATE NOCASE
         )'
    );
    $updateExample = $pdo->prepare(
        'UPDATE spots SET type = :type, address = :address, description = :description,
             image_path = :image, noise_level = COALESCE(:noise, noise_level), wifi = :wifi,
             outlets = :outlets, group_friendly = :group
         WHERE university_id = (SELECT id FROM universities WHERE name = :university)
           AND name = :name AND description = :previous_description AND image_path = :previous_image'
    );
    $added = 0;
    $updated = 0;

    foreach (researchedSpotCatalog() as $entry) {
        $parameters = [
            'university' => $entry['university'],
            'name' => $entry['name'],
            'type' => $entry['type'],
            'address' => $entry['address'],
            'description' => $entry['description'],
            'image' => $entry['photo']['path'] ?? $entry['legacy']['image'] ?? 'assets/library.svg',
            'noise' => $entry['noise'],
            'wifi' => (int) $entry['wifi'],
            'outlets' => (int) $entry['outlets'],
            'group' => (int) $entry['group'],
        ];

        if (isset($entry['legacy'])) {
            foreach ([$entry['legacy'], ...($entry['previous_versions'] ?? [])] as $previous) {
                $updateExample->execute($parameters + [
                    'previous_description' => $previous['description'],
                    'previous_image' => $previous['image'],
                ]);
                $updated += $updateExample->rowCount();
            }
            continue;
        }

        $addUniversity->execute(['university' => $entry['university']]);
        // Older databases require a noise enum. Catalog metadata keeps unverified noise out of the UI and filters.
        $parameters['noise'] ??= 'Moderate';
        $addSpot->execute($parameters);
        $added += $addSpot->rowCount();
    }

    return ['added' => $added, 'updated' => $updated, 'merged' => mergeLearningCommons($pdo)];
}
