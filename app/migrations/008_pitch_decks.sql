-- Password-protected pitch deck downloads under a secret link (/pitch/<token>), see app/pitch_decks.php

CREATE TABLE pitch_decks (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    title            TEXT NOT NULL,                 -- shown after unlocking + name of the downloaded file
    recipient        TEXT NOT NULL DEFAULT '',      -- internal note: for whom (only visible in the admin)
    token            TEXT NOT NULL UNIQUE,          -- random part of the link
    password_hash    TEXT NOT NULL,                 -- password_hash(), the password itself is never stored
    file             TEXT NOT NULL,                 -- random file name in data/pitch-decks/
    file_size        INTEGER NOT NULL DEFAULT 0,
    original_name    TEXT NOT NULL DEFAULT '',      -- name of the uploaded file (only shown in the admin)
    is_active        INTEGER NOT NULL DEFAULT 1,
    expires_at       TEXT,                          -- YYYY-MM-DD, valid until the end of this day; NULL = no end
    download_count   INTEGER NOT NULL DEFAULT 0,
    last_download_at TEXT,
    created_at       TEXT NOT NULL,
    updated_at       TEXT NOT NULL
);

-- failed password attempts (brute-force protection). IP only as HMAC hash.
CREATE TABLE pitch_deck_attempts (
    deck_id      INTEGER NOT NULL REFERENCES pitch_decks (id) ON DELETE CASCADE,
    ip_hash      TEXT NOT NULL,
    attempted_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX pitch_deck_attempts_deck ON pitch_deck_attempts (deck_id, attempted_at);
