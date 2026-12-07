# Integration checks

Executed with PHP 8.3 (WebAssembly runtime with PDO SQLite) using the actual PHP request handlers, sessions, GET and POST requests. Syntax checks additionally passed for all 16 PHP files.

Passed:
- Setup creates the schema and full catalog; repeated catalog update preserves submitted spots/reviews.
- Home, Browse, Recommend, and valid Details requests return 200 without PHP warnings.
- Recommendation submission -> Browse search -> matching Details page.
- Review submission -> Details average/count -> Browse inline review -> Home rating/count.
- Review Yes/Somewhat/No matches the shared schema; invalid ratings are rejected and form text preserved.
- Invalid university rejection, CSRF rejection, missing spot 404, escaped HTML in names/comments.
- University handoff from Home, keyword search, amenity/noise filters, and empty results.
- All four rendered pages checked in Chromium at 1440px and 390px: no horizontal overflow and no broken images. Screenshots inspected for Details desktop and Browse mobile.

Not tested against the school's live host: permissions, .htaccess enforcement, server PHP extensions and actual browser upload URL. No live credentials or existing server data were accessed.
