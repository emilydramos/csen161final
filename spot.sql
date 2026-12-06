CREATE TABLE IF NOT EXISTS spots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(150) NOT NULL,
    university VARCHAR(150) NOT NULL,
    location VARCHAR(200) NOT NULL,
    noise_level VARCHAR(50) NOT NULL,
    amenities VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT 'placeholder-spot.jpg',
    avg_rating DECIMAL(3, 2) NOT NULL DEFAULT 0.00,
    review_count INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    spot_id INTEGER NOT NULL,
    reviewer_name VARCHAR(100) NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    study_group_friendly INTEGER NOT NULL DEFAULT 0,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (spot_id) REFERENCES spots(id) ON DELETE CASCADE
);

-- Sample data for local development
INSERT OR IGNORE INTO spots (id, name, university, location, noise_level, amenities, description, image_url, avg_rating, review_count)
VALUES
(1, '3rd Floor Quiet Reading Room', 'Santa Clara University', 'Harrington Learning Commons', 'Quiet', 'Power Outlets, Wi-Fi, Whiteboards', 'Bright tables along the north window with plenty of outlets and low foot traffic during finals week.', 'reading-room.jpg', 4.50, 2),
(2, 'Engineering Group Collaboration Pod B', 'Santa Clara University', 'Sobrato Campus for Discovery and Innovation', 'Moderate', 'Whiteboards, Monitors, Power Outlets', 'Enclosed glass study pod suited for 4–6 teammates working on code, circuit debugging, or slide decks.', 'collab-pod.jpg', 5.00, 1);

INSERT OR IGNORE INTO reviews (id, spot_id, reviewer_name, rating, study_group_friendly, comment)
VALUES
(1, 1, 'Alex Rivera', 4, 0, 'Great solo spot with reliable outlets; better for headphones than group talk.'),
(2, 1, 'Priya Nair', 5, 1, 'Super calm atmosphere and easy to find a seat on weekday mornings.'),
(3, 2, 'Devon Brooks', 5, 1, 'Large display and whiteboard made group architecture planning effortless.');