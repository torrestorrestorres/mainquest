-- Editable content: team, FAQ, partner logos, text pages (imprint, privacy policy).
-- The content that was hard-coded on the landing page before is taken over as a start.

CREATE TABLE team_members (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    role       TEXT    NOT NULL DEFAULT '',
    image      TEXT,                            -- URL path
    image_alt  TEXT    NOT NULL DEFAULT '',
    shape      TEXT    NOT NULL DEFAULT '',     -- '' = own cut-out PNG, '1'…'5' = slanted shape via CSS
    back_text  TEXT    NOT NULL DEFAULT '',     -- back of the flip card (empty = no flip)
    position   INTEGER NOT NULL DEFAULT 0,
    is_visible INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE faq_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    question   TEXT    NOT NULL,
    answer     TEXT    NOT NULL DEFAULT '',
    position   INTEGER NOT NULL DEFAULT 0,
    is_visible INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE partners (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    logo       TEXT,                            -- URL path
    url        TEXT,                            -- optional link to the partner
    position   INTEGER NOT NULL DEFAULT 0,
    is_visible INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE pages (
    slug       TEXT PRIMARY KEY,                -- impressum, datenschutz
    title      TEXT NOT NULL,
    body       TEXT NOT NULL DEFAULT '',
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ---------- start content (from the old hard-coded landing page) ----------

INSERT INTO team_members (name, role, image, image_alt, back_text, position) VALUES
    ('Finja', 'Chief Executive Officer', '/imgs/team/finja.png', 'Portrait von Finja', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt.', 0),
    ('Marius', 'Chief Operating Officer', '/imgs/team/marius.png', 'Portrait von Marius', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut enim ad minim veniam.', 1),
    ('Merlin', 'Chief Finance Officer', '/imgs/team/merlin.png', 'Portrait von Merlin', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis aute irure dolor.', 2),
    ('Julian', 'Concept & Creative Support', '/imgs/team/julian.png', 'Portrait von Julian', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Excepteur sint occaecat.', 3),
    ('Björn', 'Creative Designer', '/imgs/team/bjoern.png', 'Portrait von Björn', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer nec odio praesent.', 4);

INSERT INTO faq_items (question, answer, position) VALUES
    ('Bevor deine Quest beginnt', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.', 0),
    ('Alles, was du wissen musst', 'Content-Creation auf dich und dein Content angepasst.', 1),
    ('Noch Fragen? Hier entlang.', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.', 2),
    ('Dein Guide zur nächsten Quest', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Curabitur pretium tincidunt lacus, nulla gravida orci a odio.', 3),
    ('Deine Fragen. Unsere Antworten.', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Integer nec odio praesent libero, sed cursus ante dapibus diam. Sed nisi nulla quis sem at nibh elementum imperdiet.', 4);

INSERT INTO partners (name, logo, position) VALUES
    ('HOLY', '/imgs/partners/holy.png', 0),
    ('xperion', '/imgs/partners/xperion.png', 1),
    ('Logitech G', '/imgs/partners/logi.png', 2),
    ('SK Gaming', '/imgs/partners/SK-Gaming-cropped.png', 3);

INSERT INTO pages (slug, title, body) VALUES
    ('impressum', 'Impressum', '[Platzhalter – bitte im Admin unter „Seiten“ ersetzen]

## Angaben gemäß § 5 DDG

Firmenname
Straße Hausnummer
PLZ Ort

## Kontakt

E-Mail: info@example.com'),
    ('datenschutz', 'Datenschutzerklärung', '[Platzhalter – bitte im Admin unter „Seiten“ ersetzen]

## 1. Datenschutz auf einen Blick

Hier steht später die Datenschutzerklärung, z. B. aus einem Datenschutz-Generator oder von eurer Kanzlei.');
