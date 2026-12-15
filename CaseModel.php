<?php
declare(strict_types=1);

namespace App\Models;

use App\Database;

/** A living case page (spec 3). Named CaseModel because `Case` is reserved. */
final class CaseModel
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM tac_cases WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM tac_cases WHERE slug = ?', [$slug]);
    }

    /**
     * Case list for the section home / case rail, ordered so the most
     * recently updated case sits on top (spec 9: after an update, the case
     * box "jumps to the top"). Includes latest update id + NEW flag.
     */
    public static function allByRecentUpdate(): array
    {
        return Database::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM tac_case_updates u WHERE u.case_id = c.id) AS updates_count,
                    (SELECT p.thumb_path FROM tac_case_photos p WHERE p.case_id = c.id ORDER BY (p.update_id IS NOT NULL), p.sort ASC, p.id ASC LIMIT 1) AS first_photo,
                    (SELECT MAX(u.id) FROM tac_case_updates u WHERE u.case_id = c.id) AS latest_update_id,
                    EXISTS(SELECT 1 FROM tac_case_updates u
                            WHERE u.case_id = c.id AND u.is_new = 1) AS has_new,
                    CASE WHEN LOWER(c.stage) = 'closed' THEN 1 ELSE 0 END AS is_closed
             FROM tac_cases c
             WHERE c.case_group <> 'other_non_us'
             ORDER BY is_closed ASC, GREATEST(COALESCE(c.last_update_at, c.created_at), c.created_at) DESC, c.id DESC"
        );
    }

    /**
     * The "Other crimes not in USA" group (owner's order, 2026-11-11;
     * the 22-case move approved 2026-11-12): non-US crime cases the
     * owner has not approved live in this group, out of the main list.
     * Same shape and order as allByRecentUpdate().
     */
    public static function otherNonUs(): array
    {
        return Database::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM tac_case_updates u WHERE u.case_id = c.id) AS updates_count,
                    (SELECT p.thumb_path FROM tac_case_photos p WHERE p.case_id = c.id ORDER BY (p.update_id IS NOT NULL), p.sort ASC, p.id ASC LIMIT 1) AS first_photo,
                    (SELECT MAX(u.id) FROM tac_case_updates u WHERE u.case_id = c.id) AS latest_update_id,
                    EXISTS(SELECT 1 FROM tac_case_updates u
                            WHERE u.case_id = c.id AND u.is_new = 1) AS has_new,
                    CASE WHEN LOWER(c.stage) = 'closed' THEN 1 ELSE 0 END AS is_closed
             FROM tac_cases c
             WHERE c.case_group = 'other_non_us'
             ORDER BY is_closed ASC, GREATEST(COALESCE(c.last_update_at, c.created_at), c.created_at) DESC, c.id DESC"
        );
    }

    public static function search(string $q): array
    {
        $q = trim($q);
        if ($q === '') return self::allByRecentUpdate();

        $columns = ['name', 'location', 'city', 'state', 'victims_summary', 'suspect_summary', 'summary'];
        $likes = [];
        $params = [];
        foreach ($columns as $col) {
            $likes[] = "c.`$col` LIKE ?";
            $params[] = '%' . $q . '%';
        }
        return Database::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM tac_case_updates u WHERE u.case_id = c.id) AS updates_count,
                    (SELECT p.thumb_path FROM tac_case_photos p WHERE p.case_id = c.id ORDER BY (p.update_id IS NOT NULL), p.sort ASC, p.id ASC LIMIT 1) AS first_photo,
                    (SELECT MAX(u.id) FROM tac_case_updates u WHERE u.case_id = c.id) AS latest_update_id,
                    EXISTS(SELECT 1 FROM tac_case_updates u
                            WHERE u.case_id = c.id AND u.is_new = 1) AS has_new,
                    CASE WHEN LOWER(c.stage) = 'closed' THEN 1 ELSE 0 END AS is_closed
             FROM tac_cases c
             WHERE c.case_group <> 'other_non_us' AND (" . implode(' OR ', $likes) . ")
             ORDER BY is_closed ASC, GREATEST(COALESCE(c.last_update_at, c.created_at), c.created_at) DESC, c.id DESC",
            $params
        );
    }

    /**
     * §9.5 — TRENDING, by TODAY's views.
     * Top 3 by views counted TODAY, recomputed fresh on every page load.
     * Ties: most recently updated, then newest case. Every case eligible, incl. Closed.
     */
    public static function trendingToday(): array
    {
        return Database::all(
            "SELECT c.*,
                    COUNT(v.id) AS views_today,
                    (SELECT p.thumb_path FROM tac_case_photos p WHERE p.case_id = c.id ORDER BY (p.update_id IS NOT NULL), p.sort ASC, p.id ASC LIMIT 1) AS first_photo,
                    EXISTS(SELECT 1 FROM tac_case_updates u WHERE u.case_id = c.id AND u.is_new = 1) AS has_new_update
             FROM tac_cases c
             LEFT JOIN tac_case_views v
                    ON v.case_id = c.id AND v.view_date = CURDATE()
             GROUP BY c.id
             ORDER BY views_today DESC, (c.last_update_at IS NULL), c.last_update_at DESC, c.id DESC
             LIMIT 3"
        );
    }

    /**
     * §9.5 — the view counter.
     * Max 1 view per visitor per case per 30 minutes. Admin opens never count. Bots excluded.
     */
    public static function countView(int $caseId, ?int $userId, string $ip, string $ua, bool $isAdmin): void
    {
        if ($isAdmin || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|bingbot|googlebot/i', $ua)) {
            return;
        }
        $key = $userId ? "u{$userId}" : hash('sha256', $ip . '|' . $ua);
        try {
            $recent = (int) Database::val(
                'SELECT COUNT(*) FROM tac_case_views
                  WHERE case_id = ? AND visitor_key = ?
                    AND created_at >= (NOW() - INTERVAL 30 MINUTE)',
                [$caseId, $key]
            );
            if ($recent > 0) return;
            Database::run(
                'INSERT INTO tac_case_views (case_id, visitor_key, view_date, created_at)
                 VALUES (?, ?, CURDATE(), NOW())',
                [$caseId, $key]
            );
            Database::run('UPDATE tac_cases SET views_count = views_count + 1 WHERE id = ?', [$caseId]);
        } catch (\Throwable $e) {
            // A failed count never breaks the page.
        }
    }

    public static function create(array $data): int
    {
        $slug = $data['slug'];
        $base = $slug;
        $n = 2;
        while (self::findBySlug($slug)) { $slug = $base . '-' . $n++; }

        Database::run(
            'INSERT INTO tac_cases
               (name, slug, incident_date, location, city, state, victims_summary,
                suspect_summary, stage, summary, next_expected_update, video_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'], $slug, $data['incident_date'], $data['location'],
                $data['city'] ?? null, $data['state'] ?? null,
                $data['victims_summary'] ?? null, $data['suspect_summary'] ?? null,
                $data['stage'] ?? 'breaking', $data['summary'] ?? null,
                $data['next_expected_update'] ?? null, $data['video_url'] ?? null,
            ]
        );
        return Database::lastId();
    }

    public static function update(int $id, array $data): void
    {
        Database::run(
            'UPDATE tac_cases SET name = ?, incident_date = ?, location = ?, city = ?, state = ?,
                    victims_summary = ?, suspect_summary = ?, stage = ?, summary = ?,
                    next_expected_update = ?, video_url = ?
             WHERE id = ?',
            [
                $data['name'], $data['incident_date'], $data['location'],
                $data['city'] ?? null, $data['state'] ?? null,
                $data['victims_summary'] ?? null, $data['suspect_summary'] ?? null,
                $data['stage'], $data['summary'] ?? null, $data['next_expected_update'] ?? null, $data['video_url'] ?? null, $id,
            ]
        );
    }

    public static function setStage(int $id, string $stage): void
    {
        Database::run('UPDATE tac_cases SET stage = ? WHERE id = ?', [$stage, $id]);
    }

    /**
     * Case page: RELATED cases — SAME STATE ONLY (the user's order,
     * 2026-12-15: "I want related stories to be only same state
     * cases"). No same-stage fillers from other states: when a state
     * has fewer other cases than the limit, the strip shows just
     * those; when the case has no state set, or no other case shares
     * its state, the result is [] and the strip does not show.
     * Open cases before closed, most recently updated first.
     * ($stage is still passed by the controller but no longer used.)
     */
    public static function related(int $caseId, ?string $state, ?string $stage, int $limit = 3): array
    {
        $state = trim((string) $state);
        if ($state === '') return [];

        return Database::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM tac_case_updates u WHERE u.case_id = c.id) AS updates_count,
                    (SELECT p.thumb_path FROM tac_case_photos p WHERE p.case_id = c.id ORDER BY (p.update_id IS NOT NULL), p.sort ASC, p.id ASC LIMIT 1) AS first_photo,
                    (SELECT MAX(u.id) FROM tac_case_updates u WHERE u.case_id = c.id) AS latest_update_id,
                    EXISTS(SELECT 1 FROM tac_case_updates u WHERE u.case_id = c.id AND u.is_new = 1) AS has_new,
                    CASE WHEN LOWER(c.stage) = 'closed' THEN 1 ELSE 0 END AS is_closed
             FROM tac_cases c
             WHERE c.id <> ? AND c.state = ?
             ORDER BY is_closed ASC, GREATEST(COALESCE(c.last_update_at, c.created_at), c.created_at) DESC, c.id DESC
             LIMIT " . max(1, (int) $limit),
            [$caseId, $state]
        );
    }

    /**
     * Case page (2026-11-05): the NEXT case — the one that follows the
     * given case in the room list order (open first, then most
     * recently updated). Null when the given case is last in the list.
     */
    public static function nextAfter(int $caseId): ?array
    {
        $rows = Database::all(
            "SELECT c.id, c.slug, c.name,
                    CASE WHEN LOWER(c.stage) = 'closed' THEN 1 ELSE 0 END AS is_closed,
                    GREATEST(COALESCE(c.last_update_at, c.created_at), c.created_at) AS activity
             FROM tac_cases c
             ORDER BY is_closed ASC, activity DESC, c.id DESC"
        );
        foreach ($rows as $i => $r) {
            if ((int) $r['id'] === $caseId) {
                $n = $rows[$i + 1] ?? null;
                return $n
                    ? ['id' => (int) $n['id'], 'slug' => (string) $n['slug'], 'name' => (string) $n['name']]
                    : null;
            }
        }
        return null;
    }

    /** Called when a new update is posted: bumps sort order + "Updated X ago". */
    public static function touchLastUpdate(int $id): void
    {
        Database::run('UPDATE tac_cases SET last_update_at = NOW() WHERE id = ?', [$id]);
    }
}
