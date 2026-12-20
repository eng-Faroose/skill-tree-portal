<?php // Owner: Jana Mohamed (branch: dashboard-admin)

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$user = current_user();
$userId = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_skill'])) {
    $skillId = (int)($_POST['skill_id'] ?? 0);
    $semesterId = (int)($_POST['semester_id'] ?? 0);

    try {
        completeSkill($pdo, $userId, $skillId, $_POST['answer'] ?? null);
        flash('success', 'Skill marked as completed.');
    } catch (DomainException $e) {
        flash('warning', $e->getMessage());
    } catch (Throwable $e) {
        flash('danger', 'Could not complete that skill. Please try again.');
    }

    header('Location: dashboard.php?semester_id=' . $semesterId);
    exit;
}

$semesters = getSemesters($pdo);

$selectedSemester = null;
if (isset($_GET['semester_id']) && is_numeric($_GET['semester_id'])) {
    foreach ($semesters as $semester) {
        if ((int)$semester['id'] === (int)$_GET['semester_id']) {
            $selectedSemester = (int)$semester['id'];
            break;
        }
    }
}
if ($selectedSemester === null && $semesters) {
    $selectedSemester = (int)$semesters[0]['id'];
}

$courses = getCourses($pdo, $selectedSemester);

$nextSkill = null;
$totalSkills = 0;
$completedSkills = 0;
$skillsByCourse = [];

foreach ($courses as $course) {
    $skills = getCourseSkills($pdo, (int)$course['id'], $userId);
    $skillsByCourse[(int)$course['id']] = $skills;

    foreach ($skills as $skill) {
        $totalSkills++;
        if ((int)$skill['is_completed'] === 1) {
            $completedSkills++;
        } elseif ((int)$skill['is_unlocked'] === 1 && $nextSkill === null) {
            $nextSkill = ['skill' => $skill, 'course' => $course];
        }
    }
}

$percent = $totalSkills > 0 ? $completedSkills * 100 / $totalSkills : 0.0;

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Welcome, <?= htmlspecialchars($user['full_name']) ?></h1>
        <p class="text-muted mb-0">Read the skill, then mark it complete to unlock the next one.</p>
    </div>
    <form method="get" action="dashboard.php" class="d-flex align-items-center gap-2">
        <label class="form-label mb-0" for="semester_id">Semester</label>
        <select class="form-select" name="semester_id" id="semester_id" onchange="this.form.submit()">
            <?php foreach ($semesters as $semester): ?>
                <option value="<?= (int)$semester['id'] ?>" <?= $selectedSemester === (int)$semester['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($semester['title'] . ' — ' . $semester['academic_year']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="card stp-card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-2">
            <strong><?= $completedSkills ?> / <?= $totalSkills ?> skills completed</strong>
            <span><?= round($percent) ?>%</span>
        </div>
        <div class="progress" role="progressbar" aria-label="Overall progress" aria-valuenow="<?= (int)round($percent) ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar bg-success" style="width: <?= max(0, min(100, $percent)) ?>%"></div>
        </div>
    </div>
</div>

<?php if ($nextSkill): ?>
    <div class="card stp-card mb-4 border-start border-4 border-success">
        <div class="card-body">
            <p class="small text-muted mb-1">Next up — <?= htmlspecialchars($nextSkill['course']['title']) ?></p>
            <h2 class="h5 mb-1"><?= htmlspecialchars($nextSkill['skill']['title']) ?></h2>
            <p class="text-muted mb-0"><?= htmlspecialchars($nextSkill['skill']['description'] ?? '') ?></p>
        </div>
    </div>
<?php endif; ?>

<?php if (!$semesters): ?>
    <div class="alert alert-info">No semesters yet. An admin can add one in the database.</div>
<?php elseif (!$courses): ?>
    <div class="alert alert-info">No courses in this semester yet. An admin can add one from <a href="admin.php">admin.php</a>.</div>
<?php else: ?>
    <?php foreach ($courses as $course): ?>
        <?php
        $skills = $skillsByCourse[(int)$course['id']] ?? [];
        $courseDone = count(array_filter($skills, fn($s) => (int)$s['is_completed'] === 1));
        $coursePercent = count($skills) > 0 ? $courseDone * 100 / count($skills) : 0.0;
        ?>
        <div class="card stp-card mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1"><?= htmlspecialchars($course['title']) ?></h2>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($course['description'] ?? '') ?></p>
                    </div>
                    <span class="badge text-bg-secondary"><?= round($coursePercent) ?>%</span>
                </div>

                <div class="progress mb-3" role="progressbar" aria-label="Course progress" aria-valuenow="<?= (int)round($coursePercent) ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?= max(0, min(100, $coursePercent)) ?>%"></div>
                </div>

                <?php if (!$skills): ?>
                    <p class="text-muted mb-0">No skills in this course yet.</p>
                <?php endif; ?>

                <?php foreach ($skills as $skill): ?>
                    <?php
                    $isCompleted = (int)$skill['is_completed'] === 1;
                    $isUnlocked = (int)$skill['is_unlocked'] === 1;
                    $badge = $isCompleted ? 'success' : ($isUnlocked ? 'primary' : 'secondary');
                    $label = $isCompleted ? 'Completed' : ($isUnlocked ? 'Available' : 'Locked');
                    ?>
                    <div class="border rounded p-3 mb-2 <?= $isUnlocked ? '' : 'bg-light text-muted' ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h3 class="h6 mb-1"><?= htmlspecialchars($skill['title']) ?></h3>
                            <span class="badge text-bg-<?= $badge ?>"><?= $label ?></span>
                        </div>
                        <p class="small text-muted mb-0"><?= htmlspecialchars($skill['description'] ?? '') ?></p>

                        <?php if ($isUnlocked): ?>
                            <?php if (!empty($skill['instructions'])): ?>
                                <p class="small mt-3 mb-2"><?= nl2br(htmlspecialchars($skill['instructions'])) ?></p>
                            <?php endif; ?>

                            <?php $resources = getSkillResources($pdo, (int)$skill['id']); ?>
                            <?php if ($resources): ?>
                                <p class="small mb-2">
                                    <strong>Resources:</strong>
                                    <?php foreach ($resources as $resource): ?>
                                        <a href="<?= htmlspecialchars($resource['url']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($resource['title']) ?></a>
                                    <?php endforeach; ?>
                                </p>
                            <?php endif; ?>

                            <?php $needsAnswer = $skill['skill_type'] !== 'lesson'; ?>
                            <?php $submission = $needsAnswer ? getSkillSubmission($pdo, $userId, (int)$skill['id']) : null; ?>

                            <?php if ($submission): ?>
                                <p class="small mt-3 mb-2"><strong>Your answer:</strong><br><?= nl2br(htmlspecialchars($submission['answer'])) ?></p>
                            <?php endif; ?>

                            <?php if (!$isCompleted): ?>
                                <form method="post" action="dashboard.php">
                                    <input type="hidden" name="skill_id" value="<?= (int)$skill['id'] ?>">
                                    <input type="hidden" name="semester_id" value="<?= (int)$selectedSemester ?>">
                                    <?php if ($needsAnswer && !$submission): ?>
                                        <div class="mt-3 mb-2">
                                            <label class="form-label small" for="answer_<?= (int)$skill['id'] ?>">Your answer (required)</label>
                                            <textarea class="form-control form-control-sm" id="answer_<?= (int)$skill['id'] ?>" name="answer" rows="3" required></textarea>
                                        </div>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-success mt-2" type="submit" name="complete_skill" value="1">Mark as completed</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="small mb-0 mt-2">Complete the skills before this one to unlock it.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
