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
        foreach (require __DIR__ . '/spot-research-data.php' as $entry) {
            $catalog[researchedSpotKey($entry['university'], $entry['name'])] = $entry;
        }
    }

    return $catalog;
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
            $updateExample->execute($parameters + [
                'previous_description' => $entry['legacy']['description'],
                'previous_image' => $entry['legacy']['image'],
            ]);
            $updated += $updateExample->rowCount();
            continue;
        }

        $addUniversity->execute(['university' => $entry['university']]);
        $addSpot->execute($parameters);
        $added += $addSpot->rowCount();
    }

    return ['added' => $added, 'updated' => $updated];
}
