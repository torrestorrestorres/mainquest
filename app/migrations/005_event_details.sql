-- Events: optional address (Google Maps, Google event results) + optional end (calendar, Google)

ALTER TABLE events ADD COLUMN address TEXT NOT NULL DEFAULT '';   -- e.g. "Lanxess Arena, Willy-Brandt-Platz 3, 50679 Köln"
ALTER TABLE events ADD COLUMN ends_at TEXT;                       -- "2026-11-01 02:00", NULL = start + EVENT_DEFAULT_HOURS
