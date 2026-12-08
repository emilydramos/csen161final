<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/spot-research.php';

const SPOT_NOISE_LEVELS = [
    'quiet' => 'Quiet',
    'moderate' => 'Moderate',
    'lively' => 'Lively',
];

function spotFilters(array $input): array
{
    $get = static function (string $key) use ($input): string {
        $value = $input[$key] ?? '';
        return is_string($value) && preg_match('//u', $value) === 1 ? trim($value) : '';
    };

    // Browse owns the university filter. The home page sends university_id.
    $university = $get('university');
    if (!array_key_exists('university', $input)) {
        $university = $get('university_id');
    }

    $noise = $get('noise');
    $sort = $get('sort');

    return [
        'q' => $get('q'),
        'university' => ctype_digit($university) ? ltrim($university, '0') : '',
        'type' => $get('type'),
        'noise' => isset(SPOT_NOISE_LEVELS[$noise]) ? $noise : '',
        'wifi' => $get('wifi') === '1',
        'outlets' => $get('outlets') === '1',
        'group' => $get('group') === '1',
        'sort' => in_array($sort, ['rating', 'name'], true) ? $sort : 'recommended',
    ];
}

function spotFilterOptions(): array
{
    // Keep universities selectable even before anyone has recommended a spot there.
    $universities = db()->query('SELECT id, name FROM universities ORDER BY name COLLATE NOCASE, id')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $types = [];

    foreach (spotRows() as $spot) {
        $types[$spot['type']] = $spot['type_name'];
    }

    natcasesort($types);
    return [
        'universities' => $universities,
        'types' => $types,
        'noise_levels' => SPOT_NOISE_LEVELS,
    ];
}

function findSpots(array $filters): array
{
    $words = preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY);
    $spots = array_values(array_filter(spotRows(), static function (array $spot) use ($filters, $words): bool {
        foreach (['university', 'type'] as $field) {
            if ($filters[$field] !== '' && $filters[$field] !== $spot[$field]) {
                return false;
            }
        }
        if ($filters['noise'] !== '' && !in_array($filters['noise'], $spot['noise_values'], true)) {
            return false;
        }

        foreach (['wifi', 'outlets', 'group'] as $field) {
            if ($filters[$field] && !$spot[$field]) {
                return false;
            }
        }

        $floors = $spot['research']['floors'] ?? [];
        $searchable = implode(' ', [
            $spot['name'], $spot['university_name'], $spot['address'], $spot['type_name'],
            $spot['type'], $spot['description'], $spot['research']['county'] ?? '',
            ...array_column($floors, 'label'), ...array_column($floors, 'description'),
        ]);

        foreach ($words as $word) {
            if (preg_match('~' . preg_quote($word, '~') . '~iu', $searchable) !== 1) {
                return false;
            }
        }

        return true;
    }));

    if ($filters['sort'] === 'rating') {
        usort($spots, static fn (array $a, array $b): int =>
            ($b['rating'] ?? -1) <=> ($a['rating'] ?? -1)
                ?: $b['review_count'] <=> $a['review_count']
                ?: $a['id'] <=> $b['id']
        );
    }

    if ($filters['sort'] === 'name') {
        usort($spots, static fn (array $a, array $b): int =>
            strnatcasecmp($a['name'], $b['name']) ?: $a['id'] <=> $b['id']
        );
    }

    return $spots;
}

function spotReviewsFor(array $spotIds): array
{
    if ($spotIds === []) {
        return [];
    }

    $parameters = implode(', ', array_fill(0, count($spotIds), '?'));
    $statement = db()->prepare(
        'SELECT spot_id, reviewer_name, rating, review_text, group_friendly, date(created_at) AS review_date
         FROM reviews
         WHERE spot_id IN (' . $parameters . ')
         ORDER BY spot_id, created_at DESC, id DESC'
    );
    $statement->execute($spotIds);

    $reviewsBySpot = [];
    foreach ($statement as $review) {
        $reviewsBySpot[(int) $review['spot_id']][] = $review;
    }

    return $reviewsBySpot;
}

function spotRows(): array
{
    static $spots = null;
    if ($spots !== null) {
        return $spots;
    }

    $rows = db()->query(
        'SELECT s.id, s.name, s.university_id AS university, u.name AS university_name,
                s.type AS type_name, s.address, s.description, s.noise_level AS noise_name,
                s.image_path AS image, s.wifi, s.outlets, s.group_friendly AS "group",
                summary.average_rating AS rating, COALESCE(summary.review_count, 0) AS review_count
         FROM spots s
         JOIN universities u ON u.id = s.university_id
         LEFT JOIN (
             SELECT spot_id, ROUND(AVG(rating), 1) AS average_rating, COUNT(*) AS review_count
             FROM reviews GROUP BY spot_id
         ) summary ON summary.spot_id = s.id
         ORDER BY s.id'
    )->fetchAll();

    $research = researchedSpotCatalog();
    $spots = array_map(static function (array $row) use ($research): array {
        // The team labels the type Café; keep cafe useful as a filter and keyword.
        $type = strtr($row['type_name'], ['é' => 'e', 'É' => 'E']);
        $row['type'] = strtolower(str_replace(' ', '-', trim($type)));
        $row['university'] = (string) $row['university'];
        $row['noise'] = strtolower($row['noise_name']);
        $row['id'] = (int) $row['id'];
        $row['rating'] = $row['rating'] === null ? null : (float) $row['rating'];
        $row['review_count'] = (int) $row['review_count'];
        $row['wifi'] = (bool) $row['wifi'];
        $row['outlets'] = (bool) $row['outlets'];
        $row['group'] = (bool) $row['group'];
        $entry = $research[researchedSpotKey($row['university_name'], $row['name'])] ?? null;
        $row['research'] = $entry;
        if ($entry !== null && $entry['noise'] === null && $row['description'] === $entry['description']) {
            $row['noise'] = '';
            $row['noise_name'] = '';
        }
        $row['noise_values'] = $row['noise'] === '' ? [] : [$row['noise']];
        if (!empty($entry['floors'])) {
            $row['noise_values'] = array_values(array_unique(array_map('strtolower', array_column($entry['floors'], 'noise'))));
            $row['noise_name'] = 'Quiet & collaborative areas';
        }
        return $row;
    }, $rows);

    return $spots;
}
