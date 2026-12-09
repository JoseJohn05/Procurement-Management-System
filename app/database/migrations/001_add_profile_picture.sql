-- Add profile picture support to existing installations.
-- MariaDB 10.x supports IF NOT EXISTS; safe to re-run.
ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(500) NULL AFTER phone;
