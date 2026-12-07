PRAGMA foreign_keys = ON;
CREATE TABLE IF NOT EXISTS universities (
 id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE
);
CREATE TABLE IF NOT EXISTS spots (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 university_id INTEGER NOT NULL REFERENCES universities(id),
 name TEXT NOT NULL, type TEXT NOT NULL, address TEXT NOT NULL,
 description TEXT NOT NULL, image_path TEXT NOT NULL,
 noise_level TEXT NOT NULL CHECK(noise_level IN ('Quiet','Moderate','Lively')),
 wifi INTEGER NOT NULL DEFAULT 0 CHECK(wifi IN (0,1)),
 outlets INTEGER NOT NULL DEFAULT 0 CHECK(outlets IN (0,1)),
 group_friendly INTEGER NOT NULL DEFAULT 0 CHECK(group_friendly IN (0,1)),
 created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS university_noise ON spots(university_id,noise_level);
CREATE TABLE IF NOT EXISTS reviews (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 spot_id INTEGER NOT NULL REFERENCES spots(id) ON DELETE CASCADE,
 reviewer_name TEXT NOT NULL,
 rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5),
 review_text TEXT NOT NULL,
 group_friendly TEXT NOT NULL CHECK(group_friendly IN ('Yes','Somewhat','No')),
 created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO universities (name) SELECT 'Santa Clara University' WHERE NOT EXISTS (SELECT 1 FROM universities WHERE name='Santa Clara University');
-- Sample descriptions and reviews are demonstration content, not verified location reports.
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'Harrington Learning Commons','Library','Santa Clara University · Learning Commons','Bright shared tables and study areas for a focused afternoon. Check campus access rules before visiting.','assets/library.svg','Quiet',1,1,1 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='Harrington Learning Commons');
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'Benson Memorial Center','Café','Santa Clara University · Benson Memorial Center','A lively campus gathering space for informal study sessions. Check current seating and access when you arrive.','assets/cafe.svg','Lively',1,1,1 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='Benson Memorial Center');
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'Mission Gardens','Garden','Santa Clara University · Mission Gardens','An outdoor setting for reading between classes. Weather and campus events may affect your visit.','assets/garden.svg','Quiet',0,0,0 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='Mission Gardens');
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'University Library, 3rd Floor','Library','Santa Clara University · University Library, 3rd floor','A sample library study location. Confirm floor rules, opening hours, and available seating on campus.','assets/library.svg','Quiet',1,1,0 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='University Library, 3rd Floor');
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'Sobrato Discovery & Innovation','Campus Lounge','Santa Clara University · Sobrato Discovery and Innovation','A sample indoor study space for classmates to work together. Confirm building access and room rules.','assets/library.svg','Moderate',1,1,1 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='Sobrato Discovery & Innovation');
INSERT INTO spots (university_id,name,type,address,description,image_path,noise_level,wifi,outlets,group_friendly) SELECT (SELECT id FROM universities WHERE name='Santa Clara University'),'Lucas Hall Study Lounge','Campus Lounge','Santa Clara University · Lucas Hall','A sample campus lounge for a short study session between classes. Check current building access.','assets/library.svg','Moderate',1,1,1 WHERE NOT EXISTS (SELECT 1 FROM spots WHERE university_id=(SELECT id FROM universities WHERE name='Santa Clara University') AND name='Lucas Hall Study Lounge');
