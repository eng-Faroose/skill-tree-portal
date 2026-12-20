<?php // Owner: Mohammad Ahmed (branch: student-pages)

/*
 * lesson.php
 * -----------------------------------------------------------------------------
 * One skill in full: description, instructions, video, links, prerequisites,
 * what it unlocks, and the "Mark complete" action.
 *
 * URL:   lesson.php?id=SKILL_ID
 * POST:  action=complete, skill_id, csrf      (post / redirect / get)
 *
 * The browser can hide the button, but only the SERVER decides. completeSkill()
 * (functions.php) checks the prerequisites again inside a transaction, so a
 * hand-made request for a locked skill is refused.
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/tree.php';

require_login();

$user   = current_user();
$userId = (int) $user['id'];

/* 1. Which skill? (GET for viewing, POST body as a fallback) */
$skillId = 0;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $skillId = (int) $_GET['id'];
} elseif (isset($_POST['skill_id']) && is_numeric($_POST['skill_id'])) {
    $skillId = (int) $_POST['skill_id'];
}

$skillRow   = $skillId > 0 ? getSkillDetails($pdo, $skillId) : null;
$semesterId = $skillRow ? st_get_course_semester_id($pdo, (int) $skillRow['course_id']) : null;

/* 2. Unknown skill: friendly 404 page */
if ($skillRow === null || $semesterId === null) {
    http_response_code(404);
    $pageTitle = 'Lesson not found';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="st-shell">
        <div class="st-empty">
            <h1 class="st-title">Lesson not found</h1>
            <p>This skill does not exist or was removed.</p>
            <a class="st-btn st-btn--primary" href="skilltree.php">Back to the skill tree</a>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$_SESSION['semester_id'] = $semesterId;   // the tree page opens on the same semester

/* 3. Handle "Mark complete" (POST), then redirect back to this page */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!st_check_csrf($_POST['csrf'] ?? null)) {
        flash('danger', 'Your session expired. Please try again.');
    } elseif ($action !== 'complete') {
        flash('danger', 'Unknown action.');
    } else {
        try {
            $before = st_build_semester_tree($pdo, $semesterId, $userId);
            $wasDone = ($before['skills_by_id'][$skillId]['status'] ?? '') === 'completed';

            // completeSkill() throws DomainException when prerequisites are missing.
            completeSkill($pdo, $userId, $skillId);

            if ($wasDone) {
                flash('info', 'You had already completed this skill.');
            } else {
                $after    = st_build_semester_tree($pdo, $semesterId, $userId);
                $unlocked = [];
                foreach (st_dependents($after, $skillId) as $dependent) {
                    if ($dependent['status'] === 'available') {
                        $unlocked[] = $dependent['title'];
                    }
                }
                $message = 'Skill completed. Your progress was saved.';
                if ($unlocked) {
                    $message .= ' Now available: ' . implode(', ', $unlocked) . '.';
                }
                flash('success', $message);
            }
        } catch (DomainException $e) {
            flash('warning', $e->getMessage());   // e.g. "Complete prerequisite skills first."
        } catch (Throwable $e) {
            flash('danger', 'Could not save your progress. Please try again.');
        }
    }

    header('Location: lesson.php?id=' . $skillId);
    exit;
}

/* 4. Load everything the page shows */
$tree      = st_build_semester_tree($pdo, $semesterId, $userId);
$skill     = $tree['skills_by_id'][$skillId];
$status    = $skill['status'];
$resources = getSkillResources($pdo, $skillId);
$video     = st_video_embed($skill['video_url']);
$deadline  = st_format_deadline($skill['deadline']);
$course    = null;
foreach ($tree['courses'] as $candidate) {
    if ($candidate['id'] === $skill['course_id']) {
        $course = $candidate;
    }
}

$prerequisites = [];
foreach ($skill['prerequisite_ids'] as $id) {
    if (isset($tree['skills_by_id'][$id])) {
        $prerequisites[] = $tree['skills_by_id'][$id];
    }
}
$dependents = st_dependents($tree, $skillId);

$pageTitle = $skill['title'];
require __DIR__ . '/includes/header.php';
?>

<div class="st-shell">

    <nav class="st-crumbs" aria-label="Breadcrumb">
        <a href="skilltree.php?semester_id=<?= (int) $semesterId ?>&amp;skill=<?= (int) $skillId ?>">&larr; <?= st_e($tree['semester']['title']) ?> tree</a>
        <span aria-hidden="true">/</span>
        <span><?= st_e($course['title'] ?? '') ?></span>
    </nav>

    <header class="st-lesson-head">
        <p class="st-kicker"><span class="st-badge"><?= (int) $skill["level"] + 1 ?></span> Level <?= (int) $skill["level"] + 1 ?> in this course</p>
        <h1 class="st-title"><?= st_e($skill['title']) ?></h1>
        <div class="st-chips mt-2">
            <span class="st-chip"><?= st_e(st_type_label($skill['type'])) ?></span>
            <span class="st-chip st-chip--<?= st_e($status) ?>"><?= st_e(st_status_label($status)) ?></span>
            <?php if ($deadline !== ''): ?>
                <span class="st-chip">Due <?= st_e($deadline) ?></span>
            <?php endif; ?>
        </div>
    </header>

    <div class="st-layout">

        <!-- Main column: the learning material -->
        <div class="st-lesson-main">

            <?php if ($skill['description'] !== ''): ?>
                <p class="st-lead"><?= st_e($skill['description']) ?></p>
            <?php endif; ?>

            <?php if ($video !== null): ?>
                <section class="st-card" aria-label="Video">
                    <h2 class="st-section-title">Video</h2>
                    <?php if ($video['type'] === 'iframe'): ?>
                        <div class="ratio ratio-16x9">
                            <iframe src="<?= st_e($video['url']) ?>" title="<?= st_e($skill['title']) ?> video"
                                    loading="lazy" allowfullscreen
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"></iframe>
                        </div>
                    <?php elseif ($video['type'] === 'video'): ?>
                        <video class="w-100 rounded" controls preload="metadata" src="<?= st_e($video['url']) ?>">
                            Your browser cannot play this video.
                        </video>
                    <?php else: ?>
                        <p class="mb-0"><a href="<?= st_e($video['url']) ?>" target="_blank" rel="noopener noreferrer">Watch the video (opens in a new tab)</a></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="st-card" aria-label="Instructions">
                <h2 class="st-section-title">Instructions</h2>
                <?php if ($skill['instructions'] !== ''): ?>
                    <p class="mb-0"><?= nl2br(st_e($skill['instructions'])) ?></p>
                <?php else: ?>
                    <p class="st-muted mb-0">No instructions were added for this skill yet.</p>
                <?php endif; ?>
            </section>

            <section class="st-card" aria-label="Resources">
                <h2 class="st-section-title">Resources</h2>
                <?php
                $shown = 0;
                foreach ($resources as $resource):
                    $href = st_safe_url($resource['url']);
                    if ($href === '') { continue; }
                    $shown++;
                    ?>
                    <p class="st-resource">
                        <a href="<?= st_e($href) ?>" target="_blank" rel="noopener noreferrer"><?= st_e($resource['title']) ?></a>
                        <?php if (!empty($resource['resource_type'])): ?>
                            <span class="st-chip"><?= st_e(ucfirst((string) $resource['resource_type'])) ?></span>
                        <?php endif; ?>
                    </p>
                <?php endforeach; ?>
                <?php if ($shown === 0): ?>
                    <p class="st-muted mb-0">No links for this skill yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <!-- Side column: status, action, prerequisites, what it unlocks -->
        <aside class="st-details st-lesson-side">

            <p class="st-kicker">Your progress</p>

            <?php if ($status === 'completed'): ?>
                <p><strong>You completed this skill.</strong></p>
            <?php elseif ($status === 'available'): ?>
                <p class="mb-2">All prerequisites are done. Finish the material, then mark it complete.</p>
                <form method="post" action="lesson.php?id=<?= (int) $skillId ?>">
                    <input type="hidden" name="action" value="complete">
                    <input type="hidden" name="skill_id" value="<?= (int) $skillId ?>">
                    <input type="hidden" name="csrf" value="<?= st_e(st_csrf_token()) ?>">
                    <button class="st-btn st-btn--primary w-100" type="submit">Mark complete</button>
                </form>
            <?php else: ?>
                <p class="mb-0">This skill is
                    <strong><?= $status === 'upcoming' ? 'up next' : 'locked' ?></strong>.
                    Complete the prerequisites below to unlock it.</p>
            <?php endif; ?>

            <h2 class="st-detail__h">Prerequisites</h2>
            <?php if (!$prerequisites): ?>
                <p class="st-muted small mb-0">None. You can start this any time.</p>
            <?php else: ?>
                <ul class="st-links">
                    <?php foreach ($prerequisites as $item): ?>
                        <li>
                            <a href="lesson.php?id=<?= (int) $item['id'] ?>"><?= st_e($item['title']) ?></a>
                            <span class="st-chip st-chip--<?= st_e($item['status']) ?>"><?= st_e(st_status_label($item['status'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h2 class="st-detail__h">Unlocks</h2>
            <?php if (!$dependents): ?>
                <p class="st-muted small mb-0">Nothing depends on this skill.</p>
            <?php else: ?>
                <ul class="st-links">
                    <?php foreach ($dependents as $item): ?>
                        <li>
                            <a href="lesson.php?id=<?= (int) $item['id'] ?>"><?= st_e($item['title']) ?></a>
                            <span class="st-chip st-chip--<?= st_e($item['status']) ?>"><?= st_e(st_status_label($item['status'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="st-actions">
                <a class="st-btn st-btn--outline" href="skilltree.php?semester_id=<?= (int) $semesterId ?>&amp;skill=<?= (int) $skillId ?>">Back to tree</a>
            </div>
        </aside>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>