<?php // Owner: Mohammad Ahmed (branch: student-pages)

/*
 * includes/tree.php
 * -----------------------------------------------------------------------------
 * Helpers for the student pages (index.php, skilltree.php, lesson.php).
 *
 * What this file does:
 *   1. Loads the list of semesters and remembers the selected one in the session.
 *   2. Turns the raw rows from functions.php into ONE semester tree:
 *        semester -> course branches -> skills (with status, level, prerequisites)
 *   3. Computes the four skill statuses: completed / available / upcoming / locked.
 *   4. Small view helpers (escaping, labels, CSRF token).
 *
 * How to use (top of a page):
 *     require_once __DIR__ . '/includes/init.php';
 *     require_once __DIR__ . '/includes/tree.php';   // also loads functions.php
 *
 * Statuses are COMPUTED every time, never stored. Only completions are stored
 * (table skill_completions). Undoing a completion would re-lock dependents.
 *
 * Two small SQL queries live here (semester list, dependency map) because
 * functions.php does not offer them yet. See "REQUESTS FOR MOHAMED" in the
 * plan: once he adds getSemesters() and getSemesterDependencies(), the two
 * st_* functions below can simply call his versions.
 */

require_once __DIR__ . '/functions.php';

/* ============================================================================
 * 1. Vocabulary (shared names, see brief section 7.1)
 * ========================================================================= */

const ST_STATUSES    = ['completed', 'available', 'upcoming', 'locked'];
const ST_SKILL_TYPES = ['lesson', 'assignment', 'assessment', 'research', 'other'];

/** Escape text for safe output inside HTML. */
function st_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Human readable status text (also shown as the 2nd line inside a node). */
function st_status_label(string $status): string
{
    switch ($status) {
        case 'completed': return 'Completed';
        case 'available': return 'Available';
        case 'upcoming':  return 'Up next';
        default:          return 'Locked';
    }
}

/** Human readable skill type. */
function st_type_label(string $type): string
{
    switch ($type) {
        case 'lesson':     return 'Lesson';
        case 'assignment': return 'Assignment';
        case 'assessment': return 'Assessment';
        case 'research':   return 'Research';
        default:           return 'Activity';
    }
}

/**
 * The database column skill_type is free text, so we map anything unknown
 * (or empty) to "other" to keep the vocabulary safe.
 */
function st_normalize_type($type): string
{
    $type = strtolower(trim((string) $type));
    return in_array($type, ST_SKILL_TYPES, true) ? $type : 'other';
}

/* ============================================================================
 * 2. CSRF protection for our POST forms (init.php has none yet)
 * ========================================================================= */

/** Returns the session CSRF token, creating it on first use. */
function st_csrf_token(): string
{
    if (empty($_SESSION['st_csrf'])) {
        $_SESSION['st_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['st_csrf'];
}

/** True when the posted token matches the session token. */
function st_check_csrf(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['st_csrf'])
        && hash_equals($_SESSION['st_csrf'], $token);
}

/* ============================================================================
 * 3. Semesters
 * ========================================================================= */

/**
 * All semesters, newest first (same order the dashboard uses).
 * TEMPORARY: replace with Mohamed's getSemesters() when it exists.
 */
function st_get_semesters(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT id, title, academic_year, semester_number
        FROM semesters
        ORDER BY academic_year DESC, semester_number DESC, id ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Decide which semester is selected, then remember it in the session.
 * Priority: ?semester_id=  ->  session  ->  first (newest) semester.
 * Any id that is not a real semester is ignored. Returns null if there are
 * no semesters at all.
 */
function st_resolve_semester_id(array $semesters): ?int
{
    $validIds = array_map('intval', array_column($semesters, 'id'));

    $candidates = [
        $_GET['semester_id'] ?? null,
        $_SESSION['semester_id'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if ($candidate !== null && is_numeric($candidate) && in_array((int) $candidate, $validIds, true)) {
            $_SESSION['semester_id'] = (int) $candidate;
            return (int) $candidate;
        }
    }

    if ($validIds) {
        $_SESSION['semester_id'] = $validIds[0];
        return $validIds[0];
    }

    return null;
}

/** Find one semester row inside the array returned by st_get_semesters(). */
function st_find_semester(array $semesters, int $semesterId): ?array
{
    foreach ($semesters as $semester) {
        if ((int) $semester['id'] === $semesterId) {
            return $semester;
        }
    }
    return null;
}

/* ============================================================================
 * 4. Dependencies, levels and statuses (pure logic, no database)
 * ========================================================================= */

/**
 * Prerequisite map for one semester.
 * Returns [skill_id => [prerequisite_id, ...]] for skills that have at least one.
 * TEMPORARY: replace with Mohamed's getSemesterDependencies() when it exists.
 */
function st_get_dependency_map(PDO $pdo, int $semesterId): array
{
    $stmt = $pdo->prepare("
        SELECT d.skill_id, d.prerequisite_skill_id
        FROM skill_dependencies d
        INNER JOIN skills s  ON s.id = d.skill_id
        INNER JOIN courses c ON c.id = s.course_id
        WHERE c.semester_id = :semester_id
        ORDER BY d.skill_id, d.prerequisite_skill_id
    ");
    $stmt->execute(['semester_id' => $semesterId]);

    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $map[(int) $row['skill_id']][] = (int) $row['prerequisite_skill_id'];
    }
    return $map;
}

/**
 * Level of every skill, used to lay the tree out in rows.
 *   level 0 = no prerequisites
 *   otherwise 1 + the highest level among its prerequisites.
 *
 * Only prerequisites that are inside $skillIds count (dependencies stay inside
 * one course at first). A cycle can never loop forever: the guard returns 0.
 *
 * @param int[] $skillIds skills to compute
 * @param array $deps     [skill_id => [prerequisite_id, ...]]
 * @return array          [skill_id => level]
 */
function st_compute_levels(array $skillIds, array $deps): array
{
    $inScope  = array_flip($skillIds);
    $levels   = [];
    $visiting = [];

    $walk = function (int $id) use (&$walk, &$levels, &$visiting, $deps, $inScope): int {
        if (isset($levels[$id])) {
            return $levels[$id];
        }
        if (isset($visiting[$id])) {
            return 0; // cycle guard
        }
        $visiting[$id] = true;

        $highest = -1;
        foreach ($deps[$id] ?? [] as $prereqId) {
            if (isset($inScope[$prereqId])) {
                $highest = max($highest, $walk($prereqId));
            }
        }

        unset($visiting[$id]);
        return $levels[$id] = $highest + 1;
    };

    foreach ($skillIds as $id) {
        $walk((int) $id);
    }
    return $levels;
}

/**
 * Status of every skill (brief section 4):
 *   completed : the student finished it
 *   available : every prerequisite is completed (or there are none)
 *   upcoming  : not available, but every missing prerequisite is "available"
 *   locked    : at least one missing prerequisite is itself not available
 *
 * @param int[] $skillIds     all skills to classify
 * @param array $deps         [skill_id => [prerequisite_id, ...]]
 * @param int[] $completedIds skills this student has completed
 * @return array              [skill_id => 'completed'|'available'|'upcoming'|'locked']
 */
function st_assign_statuses(array $skillIds, array $deps, array $completedIds): array
{
    $completed = array_flip($completedIds);
    $status    = [];

    // Pass 1: completed and available.
    foreach ($skillIds as $id) {
        $id = (int) $id;
        if (isset($completed[$id])) {
            $status[$id] = 'completed';
            continue;
        }
        $allDone = true;
        foreach ($deps[$id] ?? [] as $prereqId) {
            if (!isset($completed[$prereqId])) {
                $allDone = false;
                break;
            }
        }
        if ($allDone) {
            $status[$id] = 'available';
        }
    }

    // Pass 2: the rest are upcoming (one step away) or locked.
    foreach ($skillIds as $id) {
        $id = (int) $id;
        if (isset($status[$id])) {
            continue;
        }
        $oneStepAway = true;
        foreach ($deps[$id] ?? [] as $prereqId) {
            if (isset($completed[$prereqId])) {
                continue; // this prerequisite is already done
            }
            if (($status[$prereqId] ?? '') !== 'available') {
                $oneStepAway = false;
                break;
            }
        }
        $status[$id] = $oneStepAway ? 'upcoming' : 'locked';
    }

    return $status;
}

/** Progress numbers: done, total, percent (whole number 0-100). */
function st_progress(int $done, int $total): array
{
    return [
        'done'    => $done,
        'total'   => $total,
        'percent' => $total > 0 ? (int) round($done * 100 / $total) : 0,
    ];
}

/* ============================================================================
 * 5. The semester tree
 * ========================================================================= */

/**
 * Build the whole tree for one semester and one student.
 *
 * Shape (matches brief section 7.4, plus a few extra fields for the views):
 *
 * [
 *   'semester' => ['id'=>.., 'title'=>.., 'academic_year'=>..],
 *   'progress' => ['done'=>.., 'total'=>.., 'percent'=>..],
 *   'courses'  => [
 *     [ 'id'=>.., 'title'=>.., 'description'=>..,
 *       'progress' => [...],
 *       'skills'   => [ skill, ... ],      // flat, ordered by level then position
 *       'levels'   => [ 0 => [skill,...], 1 => [skill,...], ... ] // for row layout
 *     ], ...
 *   ],
 *   'skills_by_id' => [ id => skill ],      // quick lookup across all courses
 * ]
 *
 * Each skill: id, course_id, title, description, type, instructions, video_url,
 *   deadline (null until the schema gets that column), position, status, level,
 *   prerequisite_ids, missing_prerequisite_ids.
 */
function st_build_semester_tree(PDO $pdo, int $semesterId, int $userId, array $semesterRow = []): array
{
    $courses = getCourses($pdo, $semesterId);
    $deps    = st_get_dependency_map($pdo, $semesterId);

    // Collect every skill row of the semester (and which ones are completed).
    $rowsByCourse = [];
    $allIds       = [];
    $completedIds = [];

    foreach ($courses as $course) {
        $courseId = (int) $course['id'];
        $rows     = getCourseSkills($pdo, $courseId, $userId);
        $rowsByCourse[$courseId] = $rows;

        foreach ($rows as $row) {
            $allIds[] = (int) $row['id'];
            if ((int) $row['is_completed'] === 1) {
                $completedIds[] = (int) $row['id'];
            }
        }
    }

    $statuses = st_assign_statuses($allIds, $deps, $completedIds);

    $tree = [
        'semester'     => [
            'id'            => $semesterId,
            'title'         => $semesterRow['title'] ?? ($courses[0]['semester_title'] ?? 'Semester'),
            'academic_year' => $semesterRow['academic_year'] ?? ($courses[0]['academic_year'] ?? ''),
        ],
        'progress'     => st_progress(count($completedIds), count($allIds)),
        'courses'      => [],
        'skills_by_id' => [],
    ];

    foreach ($courses as $course) {
        $courseId  = (int) $course['id'];
        $rows      = $rowsByCourse[$courseId];
        $courseIds = array_map(fn($r) => (int) $r['id'], $rows);
        $levels    = st_compute_levels($courseIds, $deps);

        $skills = [];
        $done   = 0;

        foreach ($rows as $row) {
            $id      = (int) $row['id'];
            $prereqs = $deps[$id] ?? [];
            $status  = $statuses[$id];
            if ($status === 'completed') {
                $done++;
            }

            $skills[] = [
                'id'                       => $id,
                'course_id'                => $courseId,
                'title'                    => (string) $row['title'],
                'description'              => (string) ($row['description'] ?? ''),
                'type'                     => st_normalize_type($row['skill_type'] ?? ''),
                'instructions'             => (string) ($row['instructions'] ?? ''),
                'video_url'                => (string) ($row['video_url'] ?? ''),
                'deadline'                 => $row['deadline'] ?? null,
                'position'                 => (int) $row['position'],
                'status'                   => $status,
                'level'                    => $levels[$id] ?? 0,
                'prerequisite_ids'         => $prereqs,
                'missing_prerequisite_ids' => array_values(array_filter(
                    $prereqs,
                    fn($pid) => ($statuses[$pid] ?? '') !== 'completed'
                )),
            ];
        }

        // Order rows by level first, then by the course's own position.
        usort($skills, fn($a, $b) => [$a['level'], $a['position'], $a['id']] <=> [$b['level'], $b['position'], $b['id']]);

        $byLevel = [];
        foreach ($skills as $skill) {
            $byLevel[$skill['level']][] = $skill;
            $tree['skills_by_id'][$skill['id']] = $skill;
        }

        $tree['courses'][] = [
            'id'          => $courseId,
            'title'       => (string) $course['title'],
            'description' => (string) ($course['description'] ?? ''),
            'progress'    => st_progress($done, count($skills)),
            'skills'      => $skills,
            'levels'      => $byLevel,
        ];
    }

    return $tree;
}

/** Titles of a skill's prerequisites, for "Needs: A, B" text. */
function st_prerequisite_titles(array $tree, array $skill, bool $onlyMissing = true): array
{
    $ids    = $onlyMissing ? $skill['missing_prerequisite_ids'] : $skill['prerequisite_ids'];
    $titles = [];
    foreach ($ids as $id) {
        if (isset($tree['skills_by_id'][$id])) {
            $titles[] = $tree['skills_by_id'][$id]['title'];
        }
    }
    return $titles;
}

/* =======================================
 * 6. Small view helpers
 * ================================================== */

/**
 * it only allow http(s) links in href/src attributes. Anything else
 * (javascript:, data:, empty) returns '' so the caller can skip it.
 */
function st_safe_url($url): string
{
    $url = trim((string) $url);
    return preg_match('#^https?://#i', $url) ? $url : '';
}

/** Format a deadline for display, or '' when there is none. */
function st_format_deadline($deadline): string
{
    if (empty($deadline)) {
        return '';
    }
    $time = strtotime((string) $deadline);
    return $time ? date('j M Y', $time) : '';
}

/**
 * Small inline SVG icon shown inside a node. Colour is never the only signal,
 * so completed nodes get a check mark and locked nodes get a padlock.
 * Returns '' for statuses that need no icon.
 */
function st_status_icon(string $status): string
{
    if ($status === 'completed') {
        return '<svg class="st-icon" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M3 8.5l3.2 3.2L13 4.8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }
    if ($status === 'locked') {
        return '<svg class="st-icon" viewBox="0 0 16 16" width="13" height="13" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.5" fill="currentColor"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
    }
    return '';
}

/* =========================
 * 7. Lesson page helpers 
 * ================================== */

/**
 * Which semester does a course belong to? (getSkillDetails() does not return it.)
 * TEMPORARY: If Mohamed adds a function for these, they should replace these.
 */
function st_get_course_semester_id(PDO $pdo, int $courseId): ?int
{
    $stmt = $pdo->prepare('SELECT semester_id FROM courses WHERE id = :id');
    $stmt->execute(['id' => $courseId]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (int) $value;
}

/** Skills (of the tree) that list $skillId as a prerequisite. */
function st_dependents(array $tree, int $skillId): array
{
    $found = [];
    foreach ($tree['skills_by_id'] as $skill) {
        if (in_array($skillId, $skill['prerequisite_ids'], true)) {
            $found[] = $skill;
        }
    }
    return $found;
}

/**
 * Turn a pasted video address into something safe to show.
 *
 * Returns one of:
 *   ['type' => 'iframe', 'url' => embed address]   YouTube or Vimeo
 *   ['type' => 'video',  'url' => file address]    direct .mp4 / .webm / .ogg
 *   ['type' => 'link',   'url' => address]         any other http(s) page
 *   null                                           empty or not http(s)
 *
 * Only addresses we rebuild ourselves go into an iframe, so a student can never
 * be sent to an arbitrary page inside the embed frame.
 */
function st_video_embed(?string $url): ?array
{
    $url = st_safe_url($url);
    if ($url === '') {
        return null;
    }

    $parts = parse_url($url);
    $host  = strtolower(preg_replace('/^www\./i', '', $parts['host'] ?? ''));
    $path  = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);

    // YouTube: watch?v=ID, youtu.be/ID, /embed/ID, /shorts/ID
    $youtubeId = '';
    if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
        if (!empty($query['v'])) {
            $youtubeId = (string) $query['v'];
        } elseif (preg_match('#^/(?:embed|shorts)/([^/?]+)#', $path, $m)) {
            $youtubeId = $m[1];
        }
    } elseif ($host === 'youtu.be' && preg_match('#^/([^/?]+)#', $path, $m)) {
        $youtubeId = $m[1];
    }
    if ($youtubeId !== '' && preg_match('/^[A-Za-z0-9_-]{6,15}$/', $youtubeId)) {
        return ['type' => 'iframe', 'url' => 'https://www.youtube-nocookie.com/embed/' . $youtubeId];
    }

    // Vimeo: vimeo.com/123456789
    if (($host === 'vimeo.com' || $host === 'player.vimeo.com') && preg_match('#/(\d{5,12})(?:$|[/?])#', $path . '?', $m)) {
        return ['type' => 'iframe', 'url' => 'https://player.vimeo.com/video/' . $m[1]];
    }

    // A video file we can play with the browser's own player.
    if (preg_match('/\.(mp4|webm|ogg)$/i', $path)) {
        return ['type' => 'video', 'url' => $url];
    }

    return ['type' => 'link', 'url' => $url];
}