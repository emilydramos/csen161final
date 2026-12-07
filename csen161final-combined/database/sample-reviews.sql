-- Optional fictional reviews. Import once only; rerunning adds duplicates.
INSERT INTO reviews (spot_id,reviewer_name,rating,review_text,group_friendly)
SELECT id,'Alex',5,'Sample review: a comfortable place to work through notes.','Yes'
FROM spots WHERE name='Harrington Learning Commons' ORDER BY id LIMIT 1;
