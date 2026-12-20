<?php // Owner: Mohammad Ahmed (branch: student-pages)

/*
 * skilltree.php
 * -----------------------------------------------------------------------------
 * The interactive semester tree (one tree per semester).
 *
 *   Semester root -> course branches -> skills (rows by level)
 *
 * Stage 2: everything is rendered by PHP. Every node is a normal link to
 * lesson.php, so the page already works without JavaScript.
 * Stage 3 (assets/js/skilltree.js) adds the SVG arrows and the details panel.
 *
 * URL: skilltree.php?semester_id=ID&skill=ID   (both optional)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/tree.php';

require_login();

$user   = current_user();
$userId = (int) $user['id'];

/* 1. Which semester are we showing? */
$semesters  = st_get_semesters($pdo);
$semesterId = st_resolve_semester_id($semesters);

/* 2. Build the tree (null when the database has no semesters yet) */
$tree = null;
if ($semesterId !== null) {
    $tree = st_build_semester_tree(
        $pdo,
        $semesterId,
        $userId,
        st_find_semester($semesters, $semesterId) ?? []
    );
}

/* 3. Optional preselected skill (?skill=ID), only if it is in this tree */
$selectedSkillId = 0;
if ($tree && isset($_GET['skill']) && is_numeric($_GET['skill'])
    && isset($tree['skills_by_id'][(int) $_GET['skill']])) {
    $selectedSkillId = (int) $_GET['skill'];
}

/* 4. The "next step" count shown in the summary strip */
$availableCount = 0;
if ($tree) {
    foreach ($tree['skills_by_id'] as $skill) {
        if ($skill['status'] === 'available') {
            $availableCount++;
        }
    }
}

$pageTitle = 'Skill tree';
require __DIR__ . '/includes/header.php';
?>

<div class="st-shell">

<?php if ($tree === null): ?>

    <!-- Empty state: no semesters exist yet -->
    <div class="st-empty">
        <h1 class="st-title">No semesters yet</h1>
        <p>Your skill tree will appear here as soon as an administrator creates a semester.</p>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a class="st-btn st-btn--primary" href="admin.php">Go to admin</a>
        <?php endif; ?>
    </div>

<?php else: ?>

    <!-- A. Header: title, semester selector, overall progress -->
    <header class="st-head">
        <div>
            <p class="st-kicker"><span class="st-badge">1</span> Semester map</p>
            <h1 class="st-title"><?= st_e($tree['semester']['title']) ?></h1>
            <?php if ($tree['semester']['academic_year'] !== ''): ?>
                <p class="st-muted mb-0"><?= st_e($tree['semester']['academic_year']) ?></p>
            <?php endif; ?>
        </div>

        <form class="st-selector" method="get" action="skilltree.php">
            <label for="semester_id" class="st-kicker mb-1">Semester</label>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" id="semester_id" name="semester_id">
                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?= (int) $semester['id'] ?>"
                            <?= (int) $semester['id'] === $semesterId ? 'selected' : '' ?>>
                            <?= st_e($semester['title']) ?>
                            <?= !empty($semester['academic_year']) ? '(' . st_e($semester['academic_year']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="st-btn st-btn--outline" type="submit">Show</button>
            </div>
        </form>
    </header>

    <section class="st-summary" aria-label="Semester progress">
        <div class="st-summary__bar">
            <div class="d-flex justify-content-between mb-1">
                <span class="st-kicker">Overall progress</span>
                <span class="st-percent"><?= (int) $tree['progress']['percent'] ?>%</span>
            </div>
            <div class="progress" role="progressbar" aria-label="Semester progress"
                 aria-valuenow="<?= (int) $tree['progress']['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: <?= (int) $tree['progress']['percent'] ?>%"></div>
            </div>
            <p class="st-muted small mt-1 mb-0">
                <?= (int) $tree['progress']['done'] ?> of <?= (int) $tree['progress']['total'] ?> skills completed
            </p>
        </div>
        <div class="st-summary__stat">
            <span class="st-summary__num"><?= $availableCount ?></span>
            <span class="st-muted small">available now</span>
        </div>
    </section>

    <?php if (!$tree['courses']): ?>

        <div class="st-empty">
            <h2 class="st-section-title">No courses in this semester</h2>
            <p>Courses and skills will show up here once they are added.</p>
        </div>

    <?php else: ?>

    <div class="st-layout">

        <!-- C. The tree -->
        <section class="st-tree" id="st-tree" aria-label="Skill tree for <?= st_e($tree['semester']['title']) ?>"
                 data-selected="<?= $selectedSkillId ?>">

            <!-- Semester root node -->
            <div class="st-root-wrap">
                <div class="st-root" id="st-root">
                    <span class="st-root__label">Semester</span>
                    <strong><?= st_e($tree['semester']['title']) ?></strong>
                </div>
            </div>

            <!-- Course branches -->
            <div class="st-courses">
            <?php foreach ($tree['courses'] as $course): ?>
                <section class="st-course" data-course-id="<?= (int) $course['id'] ?>">

                    <header class="st-course__head" id="st-course-head-<?= (int) $course['id'] ?>">
                        <h2 class="st-course__title"><?= st_e($course['title']) ?></h2>
                        <div class="st-course__progress">
                            <div class="progress" role="progressbar"
                                 aria-label="<?= st_e($course['title']) ?> progress"
                                 aria-valuenow="<?= (int) $course['progress']['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= (int) $course['progress']['percent'] ?>%"></div>
                            </div>
                            <span class="st-muted small">
                                <?= (int) $course['progress']['done'] ?> of <?= (int) $course['progress']['total'] ?>
                            </span>
                        </div>
                    </header>

                    <?php if (!$course['skills']): ?>
                        <p class="st-muted small text-center my-3">No skills in this course yet.</p>
                    <?php endif; ?>

                    <!-- One row per level; skills of equal level sit side by side -->
                    <?php foreach ($course['levels'] as $level => $skillsInRow): ?>
                        <div class="st-level" data-level="<?= (int) $level ?>">
                        <?php foreach ($skillsInRow as $skill): ?>
                            <?php $label = st_status_label($skill['status']); ?>
                            <a class="st-node st-node--<?= st_e($skill['status']) ?> flex flex-col justify-center text-left"
                               id="st-node-<?= (int) $skill['id'] ?>"
                               href="lesson.php?id=<?= (int) $skill['id'] ?>"
                               data-skill-id="<?= (int) $skill['id'] ?>"
                               data-status="<?= st_e($skill['status']) ?>"
                               data-prereqs="<?= st_e(implode(',', $skill['prerequisite_ids'])) ?>"
                               aria-label="<?= st_e($skill['title']) ?>, <?= st_e(st_type_label($skill['type'])) ?>, <?= st_e($label) ?>">
                                <span class="st-node__title">
                                    <?= st_status_icon($skill['status']) ?>
                                    <?= st_e($skill['title']) ?>
                                </span>
                                <span class="st-node__meta">
                                    <?= st_e($label) ?> · <?= st_e(st_type_label($skill['type'])) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                </section>
            <?php endforeach; ?>
            </div>

            <!-- Legend (the four states) -->
            <ul class="st-legend" aria-label="Legend">
                <li><span class="st-swatch st-swatch--completed"></span> Completed</li>
                <li><span class="st-swatch st-swatch--available"></span> Available</li>
                <li><span class="st-swatch st-swatch--upcoming"></span> Up next</li>
                <li><span class="st-swatch st-swatch--locked"></span> Locked</li>
            </ul>
        </section>

        <!-- D. Skill details panel (filled in by skilltree.js, Stage 3) -->
        <aside class="st-details" id="st-details" aria-live="polite">
            <p class="st-kicker"><span class="st-badge">2</span> Skill details</p>
            <div class="st-details__placeholder" id="st-details-empty">
                <p class="mb-1"><strong>Select a skill</strong></p>
                <p class="st-muted small mb-0">Choose any node in the tree to read about it, then open the lesson to start.</p>
            </div>

            <?php foreach ($tree['skills_by_id'] as $skill): ?>
                <?php
                $resources = getSkillResources($pdo, (int) $skill['id']);
                $missing   = st_prerequisite_titles($tree, $skill, true);
                $deadline  = st_format_deadline($skill['deadline']);
                ?>
                <article class="st-detail" id="st-detail-<?= (int) $skill['id'] ?>" data-skill-id="<?= (int) $skill['id'] ?>" hidden>
                    <h2 class="st-detail__title"><?= st_e($skill['title']) ?></h2>
                    <div class="st-chips">
                        <span class="st-chip"><?= st_e(st_type_label($skill['type'])) ?></span>
                        <span class="st-chip st-chip--<?= st_e($skill['status']) ?>"><?= st_e(st_status_label($skill['status'])) ?></span>
                        <?php if ($deadline !== ''): ?>
                            <span class="st-chip">Due <?= st_e($deadline) ?></span>
                        <?php endif; ?>
                        <?php if ($skill['video_url'] !== ''): ?>
                            <span class="st-chip">Video</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($skill['description'] !== ''): ?>
                        <p><?= st_e($skill['description']) ?></p>
                    <?php endif; ?>

                    <?php if ($skill['instructions'] !== ''): ?>
                        <h3 class="st-detail__h">Instructions</h3>
                        <p><?= nl2br(st_e($skill['instructions'])) ?></p>
                    <?php endif; ?>

                    <?php if ($missing): ?>
                        <h3 class="st-detail__h">Needs first</h3>
                        <ul class="st-detail__list">
                            <?php foreach ($missing as $title): ?>
                                <li><?= st_e($title) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($resources): ?>
                        <h3 class="st-detail__h">Resources</h3>
                        <ul class="st-detail__list">
                            <?php foreach ($resources as $resource): ?>
                                <?php $href = st_safe_url($resource['url']); ?>
                                <?php if ($href !== ''): ?>
                                    <li><a href="<?= st_e($href) ?>" target="_blank" rel="noopener noreferrer"><?= st_e($resource['title']) ?></a></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="st-actions">
                        <a class="st-btn st-btn--outline" href="lesson.php?id=<?= (int) $skill['id'] ?>">Open lesson</a>

                        <?php if ($skill['status'] === 'available'): ?>
                            <!-- Handled by lesson.php (Stage 4): re-checks prerequisites on the server -->
                            <form method="post" action="lesson.php?id=<?= (int) $skill['id'] ?>">
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="skill_id" value="<?= (int) $skill['id'] ?>">
                                <input type="hidden" name="csrf" value="<?= st_e(st_csrf_token()) ?>">
                                <button class="st-btn st-btn--primary" type="submit">Mark complete</button>
                            </form>
                        <?php elseif ($skill['status'] === 'completed'): ?>
                            <span class="st-muted small">You completed this skill.</span>
                        <?php else: ?>
                            <span class="st-muted small">Complete the prerequisites to unlock it.</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </aside>

    </div>
    <?php endif; ?>

<?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?><?php // Owner: Mohammad Ahmed (branch: student-pages)

/*
 * skilltree.php
 * -----------------------------------------------------------------------------
 * The interactive semester tree (one tree per semester).
 *
 *   Semester root -> course branches -> skills (rows by level)
 *
 * Stage 2: everything is rendered by PHP. Every node is a normal link to
 * lesson.php, so the page already works without JavaScript.
 * Stage 3 (assets/js/skilltree.js) adds the SVG arrows and the details panel.
 *
 * URL: skilltree.php?semester_id=ID&skill=ID   (both optional)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/tree.php';

require_login();

$user   = current_user();
$userId = (int) $user['id'];

/* 1. Which semester are we showing? */
$semesters  = st_get_semesters($pdo);
$semesterId = st_resolve_semester_id($semesters);

/* 2. Build the tree (null when the database has no semesters yet) */
$tree = null;
if ($semesterId !== null) {
    $tree = st_build_semester_tree(
        $pdo,
        $semesterId,
        $userId,
        st_find_semester($semesters, $semesterId) ?? []
    );
}

/* 3. Optional preselected skill (?skill=ID), only if it is in this tree */
$selectedSkillId = 0;
if ($tree && isset($_GET['skill']) && is_numeric($_GET['skill'])
    && isset($tree['skills_by_id'][(int) $_GET['skill']])) {
    $selectedSkillId = (int) $_GET['skill'];
}

/* 4. The "next step" count shown in the summary strip */
$availableCount = 0;
if ($tree) {
    foreach ($tree['skills_by_id'] as $skill) {
        if ($skill['status'] === 'available') {
            $availableCount++;
        }
    }
}

$pageTitle = 'Skill tree';
require __DIR__ . '/includes/header.php';
?>

<div class="st-shell">

<?php if ($tree === null): ?>

    <!-- Empty state: no semesters exist yet -->
    <div class="st-empty">
        <h1 class="st-title">No semesters yet</h1>
        <p>Your skill tree will appear here as soon as an administrator creates a semester.</p>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a class="st-btn st-btn--primary" href="admin.php">Go to admin</a>
        <?php endif; ?>
    </div>

<?php else: ?>

    <!-- A. Header: title, semester selector, overall progress -->
    <header class="st-head">
        <div>
            <p class="st-kicker"><span class="st-badge">1</span> Semester map</p>
            <h1 class="st-title"><?= st_e($tree['semester']['title']) ?></h1>
            <?php if ($tree['semester']['academic_year'] !== ''): ?>
                <p class="st-muted mb-0"><?= st_e($tree['semester']['academic_year']) ?></p>
            <?php endif; ?>
        </div>

        <form class="st-selector" method="get" action="skilltree.php">
            <label for="semester_id" class="st-kicker mb-1">Semester</label>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" id="semester_id" name="semester_id">
                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?= (int) $semester['id'] ?>"
                            <?= (int) $semester['id'] === $semesterId ? 'selected' : '' ?>>
                            <?= st_e($semester['title']) ?>
                            <?= !empty($semester['academic_year']) ? '(' . st_e($semester['academic_year']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="st-btn st-btn--outline" type="submit">Show</button>
            </div>
        </form>
    </header>

    <section class="st-summary" aria-label="Semester progress">
        <div class="st-summary__bar">
            <div class="d-flex justify-content-between mb-1">
                <span class="st-kicker">Overall progress</span>
                <span class="st-percent"><?= (int) $tree['progress']['percent'] ?>%</span>
            </div>
            <div class="progress" role="progressbar" aria-label="Semester progress"
                 aria-valuenow="<?= (int) $tree['progress']['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: <?= (int) $tree['progress']['percent'] ?>%"></div>
            </div>
            <p class="st-muted small mt-1 mb-0">
                <?= (int) $tree['progress']['done'] ?> of <?= (int) $tree['progress']['total'] ?> skills completed
            </p>
        </div>
        <div class="st-summary__stat">
            <span class="st-summary__num"><?= $availableCount ?></span>
            <span class="st-muted small">available now</span>
        </div>
    </section>

    <?php if (!$tree['courses']): ?>

        <div class="st-empty">
            <h2 class="st-section-title">No courses in this semester</h2>
            <p>Courses and skills will show up here once they are added.</p>
        </div>

    <?php else: ?>

    <div class="st-layout">

        <!-- C. The tree -->
        <section class="st-tree" id="st-tree" aria-label="Skill tree for <?= st_e($tree['semester']['title']) ?>"
                 data-selected="<?= $selectedSkillId ?>">

            <!-- Semester root node -->
            <div class="st-root-wrap">
                <div class="st-root" id="st-root">
                    <span class="st-root__label">Semester</span>
                    <strong><?= st_e($tree['semester']['title']) ?></strong>
                </div>
            </div>

            <!-- Course branches -->
            <div class="st-courses">
            <?php foreach ($tree['courses'] as $course): ?>
                <section class="st-course" data-course-id="<?= (int) $course['id'] ?>">

                    <header class="st-course__head" id="st-course-head-<?= (int) $course['id'] ?>">
                        <h2 class="st-course__title"><?= st_e($course['title']) ?></h2>
                        <div class="st-course__progress">
                            <div class="progress" role="progressbar"
                                 aria-label="<?= st_e($course['title']) ?> progress"
                                 aria-valuenow="<?= (int) $course['progress']['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= (int) $course['progress']['percent'] ?>%"></div>
                            </div>
                            <span class="st-muted small">
                                <?= (int) $course['progress']['done'] ?> of <?= (int) $course['progress']['total'] ?>
                            </span>
                        </div>
                    </header>

                    <?php if (!$course['skills']): ?>
                        <p class="st-muted small text-center my-3">No skills in this course yet.</p>
                    <?php endif; ?>

                    <!-- One row per level; skills of equal level sit side by side -->
                    <?php foreach ($course['levels'] as $level => $skillsInRow): ?>
                        <div class="st-level" data-level="<?= (int) $level ?>">
                        <?php foreach ($skillsInRow as $skill): ?>
                            <?php $label = st_status_label($skill['status']); ?>
                            <a class="st-node st-node--<?= st_e($skill['status']) ?> flex flex-col justify-center text-left"
                               id="st-node-<?= (int) $skill['id'] ?>"
                               href="lesson.php?id=<?= (int) $skill['id'] ?>"
                               data-skill-id="<?= (int) $skill['id'] ?>"
                               data-status="<?= st_e($skill['status']) ?>"
                               data-prereqs="<?= st_e(implode(',', $skill['prerequisite_ids'])) ?>"
                               aria-label="<?= st_e($skill['title']) ?>, <?= st_e(st_type_label($skill['type'])) ?>, <?= st_e($label) ?>">
                                <span class="st-node__title">
                                    <?= st_status_icon($skill['status']) ?>
                                    <?= st_e($skill['title']) ?>
                                </span>
                                <span class="st-node__meta">
                                    <?= st_e($label) ?> · <?= st_e(st_type_label($skill['type'])) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                </section>
            <?php endforeach; ?>
            </div>

            <!-- Legend (the four states) -->
            <ul class="st-legend" aria-label="Legend">
                <li><span class="st-swatch st-swatch--completed"></span> Completed</li>
                <li><span class="st-swatch st-swatch--available"></span> Available</li>
                <li><span class="st-swatch st-swatch--upcoming"></span> Up next</li>
                <li><span class="st-swatch st-swatch--locked"></span> Locked</li>
            </ul>
        </section>

        <!-- D. Skill details panel (filled in by skilltree.js, Stage 3) -->
        <aside class="st-details" id="st-details" aria-live="polite">
            <p class="st-kicker"><span class="st-badge">2</span> Skill details</p>
            <div class="st-details__placeholder" id="st-details-empty">
                <p class="mb-1"><strong>Select a skill</strong></p>
                <p class="st-muted small mb-0">Choose any node in the tree to read about it, then open the lesson to start.</p>
            </div>

            <?php foreach ($tree['skills_by_id'] as $skill): ?>
                <?php
                $resources = getSkillResources($pdo, (int) $skill['id']);
                $missing   = st_prerequisite_titles($tree, $skill, true);
                $deadline  = st_format_deadline($skill['deadline']);
                ?>
                <article class="st-detail" id="st-detail-<?= (int) $skill['id'] ?>" data-skill-id="<?= (int) $skill['id'] ?>" hidden>
                    <h2 class="st-detail__title"><?= st_e($skill['title']) ?></h2>
                    <div class="st-chips">
                        <span class="st-chip"><?= st_e(st_type_label($skill['type'])) ?></span>
                        <span class="st-chip st-chip--<?= st_e($skill['status']) ?>"><?= st_e(st_status_label($skill['status'])) ?></span>
                        <?php if ($deadline !== ''): ?>
                            <span class="st-chip">Due <?= st_e($deadline) ?></span>
                        <?php endif; ?>
                        <?php if ($skill['video_url'] !== ''): ?>
                            <span class="st-chip">Video</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($skill['description'] !== ''): ?>
                        <p><?= st_e($skill['description']) ?></p>
                    <?php endif; ?>

                    <?php if ($skill['instructions'] !== ''): ?>
                        <h3 class="st-detail__h">Instructions</h3>
                        <p><?= nl2br(st_e($skill['instructions'])) ?></p>
                    <?php endif; ?>

                    <?php if ($missing): ?>
                        <h3 class="st-detail__h">Needs first</h3>
                        <ul class="st-detail__list">
                            <?php foreach ($missing as $title): ?>
                                <li><?= st_e($title) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($resources): ?>
                        <h3 class="st-detail__h">Resources</h3>
                        <ul class="st-detail__list">
                            <?php foreach ($resources as $resource): ?>
                                <?php $href = st_safe_url($resource['url']); ?>
                                <?php if ($href !== ''): ?>
                                    <li><a href="<?= st_e($href) ?>" target="_blank" rel="noopener noreferrer"><?= st_e($resource['title']) ?></a></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="st-actions">
                        <a class="st-btn st-btn--outline" href="lesson.php?id=<?= (int) $skill['id'] ?>">Open lesson</a>

                        <?php if ($skill['status'] === 'available'): ?>
                            <!-- Handled by lesson.php (Stage 4): re-checks prerequisites on the server -->
                            <form method="post" action="lesson.php?id=<?= (int) $skill['id'] ?>">
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="skill_id" value="<?= (int) $skill['id'] ?>">
                                <input type="hidden" name="csrf" value="<?= st_e(st_csrf_token()) ?>">
                                <button class="st-btn st-btn--primary" type="submit">Mark complete</button>
                            </form>
                        <?php elseif ($skill['status'] === 'completed'): ?>
                            <span class="st-muted small">You completed this skill.</span>
                        <?php else: ?>
                            <span class="st-muted small">Complete the prerequisites to unlock it.</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </aside>

    </div>
    <?php endif; ?>

<?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>