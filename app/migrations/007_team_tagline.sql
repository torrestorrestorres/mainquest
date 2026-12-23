-- Team cards: short slogan at the bottom of the card (*word* = highlighted brown)

ALTER TABLE team_members ADD COLUMN tagline TEXT NOT NULL DEFAULT '';

-- start slogans from the design (only for the original people, only if still empty)
UPDATE team_members SET tagline = '*Sidequests* kann jeder.' WHERE name = 'Finja' AND tagline = '';
UPDATE team_members SET tagline = '*Tutorials* skippen.' WHERE name = 'Merlin' AND tagline = '';
UPDATE team_members SET tagline = 'Mach den ersten *Schritt*.' WHERE name = 'Julian' AND tagline = '';
UPDATE team_members SET tagline = 'Dein *Ziel*. Deine *MainQuest*.' WHERE name = 'Björn' AND tagline = '';
