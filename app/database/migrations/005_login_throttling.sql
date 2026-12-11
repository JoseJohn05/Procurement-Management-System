-- Basic login throttling: lock an account after repeated failures.
ALTER TABLE users ADD COLUMN IF NOT EXISTS failed_logins INT UNSIGNED NOT NULL DEFAULT 0 AFTER must_change_password;
ALTER TABLE users ADD COLUMN IF NOT EXISTS locked_until DATETIME NULL AFTER failed_logins;
