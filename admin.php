<?php // Owner: Jana Mohamed (branch: dashboard-admin)

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';

require_admin();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $semesterId = (int)($_POST['semester_id'] ?? 0);
    $redirect = 'admin.php' . ($semesterId > 0 ? '?semester_id=' . $semesterId : '');

    if ($action === 'add_course') {
        $title = trim($_POST['course_title'] ?? '');
        $description = trim($_POST['course_description'] ?? '');

        $stmt = $pdo->prepare('SELECT id FROM semesters WHERE id = ?');
        $stmt->execute([$semesterId]);

        if ($semesterId <= 0 || !$stmt->fetch()) {
            flash('warning', 'Select a valid semester.');
        } elseif ($title === '') {
            flash('warning', 'Course title is required.');
        } else {
            createCourse($pdo, $semesterId, $title, $description);
            flash('success', 'Course added.');
        }

        header('Location: ' . $redirect);
        exit;
    }

    if ($action === 'add_skill') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = trim($_POST['skill_title'] ?? '');
        $description = trim($_POST['skill_description'] ?? '');
        $type = trim($_POST['skill_type'] ?? 'lesson');
        $instructions = trim($_POST['instructions'] ?? '');
        $position = (int)($_POST['position'] ?? 0);

        $stmt = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND semester_id = ?');
        $stmt->execute([$courseId, $semesterId]);

        if (!$stmt->fetch()) {
            flash('warning', 'Select a valid course.');
        } elseif ($title === '') {
            flash('warning', 'Skill title is required.');
        } elseif ($position < 1) {
            flash('warning', 'Position must be 1 or more.');
        } else {
            $skillId = createSkill($pdo, $courseId, $title, $description, $type, $instructions, $position);

            try {
                foreach ((array)($_POST['prerequisite_ids'] ?? []) as $prereqId) {
                    $prereqId = (int)$prereqId;
                    if ($prereqId > 0) {
                        addSkillDependency($pdo, $skillId, $prereqId);
                    }
                }
                flash('success', 'Skill added.');
            } catch (Throwable $e) {
                flash('warning', 'Skill added, but the prerequisites were not valid.');
            }
        }

        header('Location: ' . $redirect);
        exit;
    }

    if ($action === 'delete_skill') {
        $skillId = (int)($_POST['skill_id'] ?? 0);
        if ($skillId > 0) {
            deleteSkill($pdo, $skillId);
            flash('success', 'Skill deleted.');
        }
        header('Location: ' . $redirect);
        exit;
    }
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

$courses = $selectedSemester !== null ? getCourses($pdo, $selectedSemester) : [];

$courseData = [];
foreach ($courses as $course) {
    $stmt = $pdo->prepare('SELECT id, title, description, skill_type, position FROM skills WHERE course_id = ? ORDER BY position, id');
    $stmt->execute([(int)$course['id']]);
    $courseData[] = ['course' => $course, 'skills' => $stmt->fetchAll()];
}

$pageTitle = 'Admin';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Admin</h1>
        <p class="text-muted mb-0">Add courses and text lessons, delete lessons.</p>
    </div>
    <form method="get" action="admin.php" class="d-flex align-items-center gap-2">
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

<?php if (!$semesters): ?>
    <div class="alert alert-info">No semesters in the database. Import database/seed.sql first.</div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card stp-card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add course</h2>
                    <form method="post" action="admin.php">
                        <input type="hidden" name="action" value="add_course">
                        <input type="hidden" name="semester_id" value="<?= (int)$selectedSemester ?>">
                        <div class="mb-3">
                            <label class="form-label" for="course_title">Title</label>
                            <input class="form-control" type="text" id="course_title" name="course_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="course_description">Description</label>
                            <textarea class="form-control" id="course_description" name="course_description" rows="2"></textarea>
                        </div>
                        <button class="btn btn-success" type="submit">Add course</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card stp-card h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add text lesson</h2>
                    <?php if (!$courses): ?>
                        <p class="text-muted mb-0">Add a course first.</p>
                    <?php else: ?>
                        <form method="post" action="admin.php">
                            <input type="hidden" name="action" value="add_skill">
                            <input type="hidden" name="semester_id" value="<?= (int)$selectedSemester ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="course_id">Course</label>
                                    <select class="form-select" id="course_id" name="course_id" required>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?= (int)$course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="skill_type">Type</label>
                                    <select class="form-select" id="skill_type" name="skill_type">
                                        <option value="lesson">Lesson</option>
                                        <option value="exercise">Exercise</option>
                                        <option value="project">Project</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="position">Position</label>
                                    <input class="form-control" type="number" id="position" name="position" min="1" value="1" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="skill_title">Title</label>
                                    <input class="form-control" type="text" id="skill_title" name="skill_title" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="skill_description">Short description</label>
                                    <input class="form-control" type="text" id="skill_description" name="skill_description">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="instructions">Lesson text</label>
                                    <textarea class="form-control" id="instructions" name="instructions" rows="3"></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="prerequisite_ids">Prerequisites (optional)</label>
                                    <select class="form-select" id="prerequisite_ids" name="prerequisite_ids[]" multiple size="4">
                                        <?php foreach ($courseData as $item): ?>
                                            <?php foreach ($item['skills'] as $existing): ?>
                                                <option value="<?= (int)$existing['id'] ?>"><?= htmlspecialchars($item['course']['title'] . ' — ' . $existing['title']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Hold Ctrl to pick more than one. Leave empty to make it available at once.</div>
                                </div>
                            </div>
                            <button class="btn btn-success mt-3" type="submit">Add lesson</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$courses): ?>
        <div class="alert alert-info">No courses in this semester yet.</div>
    <?php else: ?>
        <?php foreach ($courseData as $item): ?>
            <div class="card stp-card mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-1"><?= htmlspecialchars($item['course']['title']) ?></h2>
                    <p class="text-muted small mb-3"><?= htmlspecialchars($item['course']['description'] ?? '') ?></p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Pos</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$item['skills']): ?>
                                <tr><td colspan="4" class="text-muted">No lessons in this course yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($item['skills'] as $skill): ?>
                                <tr>
                                    <td><?= (int)$skill['position'] ?></td>
                                    <td><?= htmlspecialchars($skill['title']) ?></td>
                                    <td><?= htmlspecialchars($skill['skill_type']) ?></td>
                                    <td class="text-end">
                                        <form method="post" action="admin.php" onsubmit="return confirm('Delete this lesson and its dependent links?');">
                                            <input type="hidden" name="action" value="delete_skill">
                                            <input type="hidden" name="semester_id" value="<?= (int)$selectedSemester ?>">
                                            <input type="hidden" name="skill_id" value="<?= (int)$skill['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
