-- Back up the existing database before running this one-time migration.
-- Keeps administrator access, reviews, review survey answers, and visit registrations.

UPDATE reviews r
JOIN users u ON u.id = r.user_id
SET r.guest_name = CASE
        WHEN r.guest_name IS NULL OR TRIM(r.guest_name) = '' THEN u.full_name
        ELSE r.guest_name
    END,
    r.email = CASE
        WHEN r.email IS NULL OR TRIM(r.email) = '' THEN u.email
        ELSE r.email
    END
WHERE r.user_id IS NOT NULL;

ALTER TABLE reviews
    DROP INDEX idx_reviews_user_id,
    DROP COLUMN user_id;

DROP TABLE IF EXISTS visits;
DROP TABLE IF EXISTS user_password_reset_codes;
DROP TABLE IF EXISTS pending_user_registrations;
DROP TABLE IF EXISTS users;
