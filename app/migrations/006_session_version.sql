-- Counter per user: goes up when the password changes -> all other sessions of this user become invalid

ALTER TABLE users ADD COLUMN session_version INTEGER NOT NULL DEFAULT 0;
