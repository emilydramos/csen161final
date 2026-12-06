# Study Spot Finder — Part 3 (SQLite)

Home + Recommend a Spot + database setup. Plain PHP, HTML, CSS and JavaScript. No MySQL account or WampServer is required on the school server. PHP must support PDO SQLite and sessions.

## Upload using FileZilla
1. Extract the ZIP. Upload the CONTENTS of study-spot-part3 into your existing project folder, replacing the previous matching files. Upload sqlite-config.php, setup-db.php, includes, database, data (including .htaccess), css, js, and assets. Do not overwrite your teammates’ own pages or a shared header they have changed without merging.
2. The old config.php/config.example.php are not used by this version. You can remove those old files. Keep sqlite-config.php unchanged unless moving the database.
3. Open YOUR-PROJECT-URL/setup-db.php. Click Create database. It creates data/study_spots.db with the study spot catalog and an empty reviews table.
4. Open YOUR-PROJECT-URL/recommend.php. Fields should now be enabled. Submit a spot called Database Test Spot. A success message means the database insert completed.
5. Delete setup-db.php from the server after successful setup. Rerunning it will not reset an initialized database.

The data folder must allow the PHP server process to write to it. If setup fails, check that folder’s ownership/permissions with the course hosting instructions or TA. Do not blindly grant everyone write access. SQLite needs directory write access as well as file access for its journal.

## Protect the database
The included data/.htaccess denies web access on Apache servers that allow this directive. Make sure FileZilla uploads it. Open YOUR-PROJECT-URL/data/study_spots.db: it should return 403, NOT download. If it downloads, move the data folder outside the public web directory and change database_path in sqlite-config.php to its absolute path. Do not store the live database in a downloadable location. database/.htaccess also protects setup SQL.

## What to send teammates
Send TEAM-CONTRACT.md, includes/db.php, sqlite-config.php, and database/setup.sql. Everyone uses SQLite, the same table/column names, and the same db() helper. Each person runs setup once on their own copy. The deployed website uses a single shared database file. Do not replace its data folder with an older local copy during later uploads.

## Preview and pages
Use index.php, browse.php, and recommend.php through the school HTTPS URL. The home and recommendation HTML previews only show their layouts. Browse reads the same SQLite database as Home and Recommend, using the shared `db()` helper. A newly recommended spot appears in Browse after it is saved. The details branch can link to `browse.php` and use `spot.php?id=<spot ID>` once merged.

## Research, photos, and reviews

The Browse catalog includes locations documented by Santa Clara University, San José State University, and Stanford Libraries. Each researched listing links to an official source. Photograph links identify the original file, photographer, and license. Packaged JPEGs are resized versions. Captions identify building exteriors when the photo shows the building that houses the study area.

For a database that already exists, run `php import-researched-spots.php` from this directory once after deployment. The import uses `sqlite-config.php`, adds missing researched listings, and updates only starter listings that still have their original description and artwork. Re-running the import preserves existing reviews and does not duplicate the new listings. Fresh setup includes the researched listings automatically.

Use **Read reviews** on a Browse card to see its actual SQLite review text, ratings, and group-study feedback. New researched listings start without reviews. The separate sample-review script remains available for classroom demos.

## Validation checklist
- Submit a valid recommendation and see success. Refresh: no duplicate insert.
- Invalid/blank fields should show errors and preserve entered text.
- Confirm the teammate’s Browse lists the new spot and Details opens its ID.
- Add a review through teammate code; Home ratings/counts should reflect it.
- Keep data/study_spots.db during future uploads and back it up before changes.

## Existing MySQL data
This package creates a fresh SQLite database. It does not migrate records from an existing MySQL database. No database file is bundled, so uploading the package cannot overwrite a live SQLite database.
