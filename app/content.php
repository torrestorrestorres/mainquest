<?php
/*
 * Editable content lists (team, FAQ, partners) + text pages (imprint, privacy policy).
 * The lists work the same way: ordered by position, can be hidden.
 */

declare(strict_types=1);

/* table => fields that may be saved (whitelist, table names never come from the user) */
const CONTENT_TABLES = [
    'team_members' => ['name', 'role', 'image', 'image_alt', 'shape', 'tagline', 'back_text', 'is_visible'],
    'faq_items' => ['question', 'answer', 'is_visible'],
    'partners' => ['name', 'logo', 'url', 'is_visible'],
];

/* Slanted shapes for team photos (CSS classes .team-shape-1 … in styles.css) */
const TEAM_SHAPES = [
    '' => 'Keine – eigenes freigestelltes PNG',
    '1' => 'Form 1 (Ecke oben links)',
    '2' => 'Form 2 (Parallelogramm)',
    '3' => 'Form 3 (hoch, rechts eingeknickt)',
    '4' => 'Form 4 (Kerbe rechts)',
    '5' => 'Form 5 (schräg, rechts eingeknickt)',
];

const LEGAL_PAGES = ['impressum' => 'Impressum', 'datenschutz' => 'Datenschutzerklärung'];

function content_table(string $table): string
{
    if (!array_key_exists($table, CONTENT_TABLES)) {
        throw new InvalidArgumentException("Unknown content table {$table}");
    }
    return $table;
}

/** @return array<int, array> */
function content_list(string $table, bool $onlyVisible = false): array
{
    $where = $onlyVisible ? 'WHERE is_visible = 1' : '';
    return db()->query('SELECT * FROM ' . content_table($table) . " {$where} ORDER BY position, id")->fetchAll();
}

function content_find(string $table, int $id): ?array
{
    $statement = db()->prepare('SELECT * FROM ' . content_table($table) . ' WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

/* Inserts (at the end of the list) or updates, only whitelisted fields. Returns the id. */
function content_save(string $table, array $data, ?int $id = null): int
{
    $values = array_intersect_key($data, array_flip(CONTENT_TABLES[content_table($table)]));

    if ($id) {
        $set = implode(', ', array_map(fn($field) => "{$field} = :{$field}", array_keys($values)));
        db()->prepare("UPDATE {$table} SET {$set} WHERE id = :id")->execute($values + ['id' => $id]);
        return $id;
    }

    $values['position'] = (int) db()->query("SELECT COALESCE(MAX(position), -1) + 1 FROM {$table}")->fetchColumn();
    $fields = implode(', ', array_keys($values));
    $placeholders = implode(', ', array_map(fn($field) => ":{$field}", array_keys($values)));
    db()->prepare("INSERT INTO {$table} ({$fields}) VALUES ({$placeholders})")->execute($values);
    return (int) db()->lastInsertId();
}

function content_delete(string $table, int $id): void
{
    db()->prepare('DELETE FROM ' . content_table($table) . ' WHERE id = ?')->execute([$id]);
}

/* Moves an entry one step up (-1) or down (+1) and renumbers the list 0, 1, 2, … */
function content_move(string $table, int $id, int $direction): void
{
    $ids = array_column(content_list($table), 'id');
    $index = array_search($id, $ids, true);
    $target = $index === false ? false : $index + $direction;
    if ($target === false || !isset($ids[$target])) {
        return;
    }
    [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

    $statement = db()->prepare("UPDATE {$table} SET position = ? WHERE id = ?");
    foreach ($ids as $position => $entryId) {
        $statement->execute([$position, $entryId]);
    }
}

/* List actions in the admin (up, down, toggle visibility, delete).
   Returns the entry as it was before (e.g. to delete its image file), or null. */
function content_list_action(string $table, string $action, int $id): ?array
{
    $entry = content_find($table, $id);
    if (!$entry) {
        return null;
    }
    match ($action) {
        'up' => content_move($table, $id, -1),
        'down' => content_move($table, $id, 1),
        'toggle' => db()->prepare("UPDATE {$table} SET is_visible = 1 - is_visible WHERE id = ?")->execute([$id]),
        'delete' => content_delete($table, $id),
        default => null,
    };
    return $entry;
}

/* ---------- text pages ---------- */

function page_find(string $slug): ?array
{
    $statement = db()->prepare('SELECT * FROM pages WHERE slug = ?');
    $statement->execute([$slug]);
    return $statement->fetch() ?: null;
}

function page_save(string $slug, string $title, string $body): void
{
    db()->prepare("INSERT INTO pages (slug, title, body, updated_at) VALUES (?, ?, ?, datetime('now'))
        ON CONFLICT (slug) DO UPDATE SET title = excluded.title, body = excluded.body, updated_at = excluded.updated_at")
        ->execute([$slug, $title, $body]);
}

/*
 * Plain text -> safe HTML with a few simple rules (for imprint / privacy policy):
 *   ## Heading       ### Smaller heading       - list item
 *   blank line = new paragraph, links + e-mail addresses become clickable
 */
function text_format(string $text): string
{
    $html = '';
    $paragraph = [];
    $list = [];

    $inline = function (string $line): string {
        $line = e($line);
        $line = preg_replace('#\bhttps?://[^\s<]+[^\s<.,;:!?)]#', '<a href="$0" target="_blank" rel="noopener">$0</a>', $line);
        return preg_replace('#\b[\w.+-]+@[\w-]+(\.[\w-]+)+\b#', '<a href="mailto:$0">$0</a>', $line);
    };
    $flush = function () use (&$html, &$paragraph, &$list, $inline) {
        if ($paragraph) {
            $html .= '<p>' . implode('<br>', array_map($inline, $paragraph)) . '</p>';
            $paragraph = [];
        }
        if ($list) {
            $html .= '<ul>' . implode('', array_map(fn($item) => '<li>' . $inline($item) . '</li>', $list)) . '</ul>';
            $list = [];
        }
    };

    foreach (preg_split('/\R/', $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            $flush();
        } elseif (preg_match('/^(#{2,3})\s+(.+)$/', $line, $match)) {
            $flush();
            $level = strlen($match[1]);
            $html .= "<h{$level}>" . e($match[2]) . "</h{$level}>";
        } elseif (preg_match('/^[-*]\s+(.+)$/', $line, $match)) {
            if ($paragraph) {
                $flush();
            }
            $list[] = $match[1];
        } else {
            if ($list) {
                $flush();
            }
            $paragraph[] = $line;
        }
    }
    $flush();
    return $html;
}
