# Study Spot Finder — Combined Team Project

All three parts integrated: Home, Browse/Search/Filters, Spot Details/Reviews, Recommend a Spot. Plain HTML, CSS, JavaScript, PHP and SQLite. No frameworks or build step.

## Upload to your existing school website
1. Back up your current project and download a backup of data/study_spots.db through FileZilla. Keep that backup outside the public website.
2. Extract this ZIP. Upload the CONTENTS of csen161final-combined into the SAME project folder that currently contains your index.php. Replace matching code files. Do not create a second nested website folder.
3. KEEP your existing data/study_spots.db and its working folder permissions. No database file is included in this ZIP. Keep your existing sqlite-config.php if you customized the database location; otherwise the supplied config uses data/study_spots.db.
4. Open YOUR-PROJECT-URL/setup-db.php. For an existing database, click Update study spot catalog. For a new website, click Create database. The updater adds locations, refreshes unchanged starter records, and combines SCU's former third-floor listing with Harrington Learning Commons. Existing reviews from both listings appear on the Learning Commons page.
5. Test index.php -> Browse Spots -> a spot -> submit a review. Then recommend a new spot and search for it on Browse. Ratings are read from the real reviews table on every page.
6. Delete setup-db.php from the server after the update succeeds. Hard-refresh the browser if it is using old CSS.

No need to import the Details teammate's spot.sql or use their standalone db.php. They had a separate schema and file; both have been replaced by the shared connection in includes/db.php.

## Database
- One database: data/study_spots.db, configured in sqlite-config.php.
- Main tables are universities, spots and reviews. See database/setup.sql for the canonical schema. Updates to an existing catalog store the retired third-floor URL in spot_aliases.
- New spot submissions use the existing spots fields; reviews use review_text and group_friendly (Yes / Somewhat / No).
- No cached rating columns: averages and counts are calculated from reviews, so all pages agree.
- No MySQL credentials required. PHP must have PDO SQLite and sessions enabled.
- SQLite needs write permission on the database folder as well as the file. Keep the ownership/permissions that already work on your account.
- data/.htaccess denies direct downloads on Apache when enabled. Ensure it uploads. YOUR-PROJECT-URL/data/study_spots.db must not download; if it does, move the database outside the public web folder and update its configured absolute path.

## What was combined
- Retained the Browse teammate's search, university/type/noise/amenity filters, sorting, inline reviews, photographs and source credits.
- Adapted the Details teammate's page, review form, review list and group-friendly filter to the canonical database.
- Used one shared header/footer and green styling, with scoped Details CSS to prevent clashes.
- Preserved Home and Recommendation functionality and removed the old HTML-only preview pages from the deployable project.
- Added server-side review validation, CSRF checks, escaped output, preserved invalid form entries and redirect-after-submit behavior.
- setup-db.php supports adding the researched catalog to an existing database without resetting submissions. Run it once after upload; normal visits do not modify the catalog.

## Git
Copy these contents into your integration checkout (the folder containing the repo's index.php). Review git status before committing. Never commit data/*.db, data/*.db-* or server secrets. The .gitignore is included. If a database was already tracked, remove it from Git tracking while keeping the local file before committing.

## Bay Area catalog and photos
The catalog covers all nine Bay Area counties and includes college study rooms, public libraries, cafés and outdoor spaces. Listings link to sources for hours and access policies, and off-campus venues identify their nearby college. Harrington Learning Commons has one entry with a guide to the lower level and the first three floors.

Venue information and image credits are stored in includes/spot-research-data.php and includes/spot-research-bay-area.php. Photo credits appear with the listings. Reviews and student recommendations come from submissions. The optional database/sample-reviews.sql file contains fictional reviews for local demonstrations.

## Checks
See TESTING.md. Local execution passed with PHP 8.3 and SQLite, plus desktop/mobile layout checks. Your live school's file permissions, PHP configuration and .htaccess behavior must still be checked after upload.
