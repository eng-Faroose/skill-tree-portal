
<?php

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$user = current_user();
$userId = (int) $user['id'];

$selectedSemester = null;
$errors = [];
$successMessage = '';

/* 1. Get Semesters */

$semesterStmt = $pdo->query("
    SELECT id, title, academic_year, semester_number
    FROM semesters
    ORDER BY academic_year DESC, semester_number DESC
");

$semesters = $semesterStmt->fetchAll(PDO::FETCH_ASSOC);

/* 2. Select Semester */

if (isset($_GET['semester_id']) && is_numeric($_GET['semester_id'])) {
    $selectedSemester = (int) $_GET['semester_id'];
} elseif (!empty($semesters)) {
    $selectedSemester = (int) $semesters[0]['id'];
}

/* 3. Complete Skill */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_skill'])) {

    $skillId = (int) ($_POST['skill_id'] ?? 0);
    $semesterId = (int) ($_POST['semester_id'] ?? 0);

    try {
        completeSkill($pdo, $userId, $skillId);

        header('Location: dashboard.php?semester_id=' . $semesterId);
        exit;

    } catch (Throwable $e) {
        $errors[] = 'Unable to complete this skill. Please try again.';
    }
}

/* 4. Get Courses and Progress */

$courses = getCourses($pdo, $selectedSemester);

$progress = getUserProgress($pdo, $userId);

$totalSkills = (int) ($progress['total_skills'] ?? 0);
$completedSkills = (int) ($progress['completed_skills'] ?? 0);
$progressPercentage = (float) ($progress['progress_percentage'] ?? 0);

/* 5. Get Skills for Each Course */

$courseData = [];
$nextSkill = null;

foreach ($courses as $course) {

    $skills = getCourseSkills(
        $pdo,
        (int) $course['id'],
        $userId
    );

    $courseData[] = [
        'course' => $course,
        'skills' => $skills
    ];

    foreach ($skills as $skill) {

        if (
            (int) $skill['is_completed'] === 0 &&
            (int) $skill['is_unlocked'] === 1 &&
            $nextSkill === null
        ) {
            $nextSkill = [
                'skill' => $skill,
                'course' => $course
            ];
        }
    }
}

/* 6. Escape HTML */

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body>

    <header class="dashboard-header">

        <div class="header-content">

            <a href="dashboard.php" class="logo">
                Skill Tree
            </a>

            <div class="user-info">
                <span>
                    Welcome, <?= escapeHtml($user['full_name'] ?? 'Student') ?>
                </span>

                <a href="logout.php" class="logout-link">
                    Logout
                </a>
            </div>

        </div>

    </header>


    <main class="dashboard-container">

        <section class="welcome-section">

            <h1>Student Dashboard</h1>

            <p>
                Keep learning, complete your skills, and track your progress.
            </p>

        </section>


        <?php if (!empty($errors)): ?>

            <div class="message error-message">

                <?php foreach ($errors as $error): ?>

                    <p><?= escapeHtml($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Overall Progress -->

        <section class="progress-section">

            <div class="section-heading">
                <h2>Your Overall Progress</h2>
            </div>

            <div class="progress-card">

                <div class="progress-info">

                    <div>
                        <h3><?= $completedSkills ?> / <?= $totalSkills ?></h3>
                        <p>Completed Skills</p>
                    </div>

                    <div class="progress-percentage">
                        <?= escapeHtml($progressPercentage) ?>%
                    </div>

                </div>

                <div class="progress-bar">

                    <div
                        class="progress-fill"
                        style="width: <?= max(0, min(100, $progressPercentage)) ?>%;"
                    ></div>

                </div>

            </div>

        </section>


        <!-- What Should I Do Now? -->

        <section class="next-skill-section">

            <h2>What Should I Do Now?</h2>

            <?php if ($nextSkill !== null): ?>

                <div class="next-skill-card">

                    <p class="course-name">
                        <?= escapeHtml($nextSkill['course']['title']) ?>
                    </p>

                    <h3>
                        <?= escapeHtml($nextSkill['skill']['title']) ?>
                    </h3>

                    <p>
                        <?= escapeHtml($nextSkill['skill']['description'] ?? '') ?>
                    </p>

                    <span class="status available">
                        Available
                    </span>

                </div>

            <?php else: ?>

                <div class="next-skill-card">

                    <h3>No available skills right now</h3>

                    <p>
                        There are no incomplete and unlocked skills in this semester.
                        Complete the required skills to unlock the next ones.
                    </p>

                </div>

            <?php endif; ?>

        </section>


        <!-- Semester Selection -->

        <section class="semester-section">

            <div class="section-heading">

                <h2>Your Courses</h2>

                <form action="dashboard.php" method="GET">

                    <label for="semester_id">
                        Select Semester
                    </label>

                    <select
                        name="semester_id"
                        id="semester_id"
                        onchange="this.form.submit()"
                    >

                        <?php foreach ($semesters as $semester): ?>

                            <option
                                value="<?= (int) $semester['id'] ?>"
                                <?= $selectedSemester === (int) $semester['id'] ? 'selected' : '' ?>
                            >

                                <?= escapeHtml($semester['title']) ?>
                                -
                                <?= escapeHtml($semester['academic_year']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </form>

            </div>


            <?php if (empty($courses)): ?>

                <div class="empty-state">

                    <h3>No courses available</h3>

                    <p>
                        There are no courses in this semester yet.
                    </p>

                </div>

            <?php else: ?>

                <div class="courses-container">

                    <?php foreach ($courseData as $item): ?>

                        <?php

                        $course = $item['course'];
                        $skills = $item['skills'];

                        $courseProgress = getUserProgress(
                            $pdo,
                            $userId,
                            (int) $course['id']
                        );

                        $coursePercentage = (float) (
                            $courseProgress['progress_percentage'] ?? 0
                        );

                        ?>

                        <article class="course-card">

                            <div class="course-header">

                                <div>

                                    <h3>
                                        <?= escapeHtml($course['title']) ?>
                                    </h3>

                                    <p>
                                        <?= escapeHtml($course['description'] ?? '') ?>
                                    </p>

                                </div>

                                <span class="course-percentage">
                                    <?= escapeHtml($coursePercentage) ?>%
                                </span>

                            </div>


                            <div class="progress-bar">

                                <div
                                    class="progress-fill"
                                    style="width: <?= max(0, min(100, $coursePercentage)) ?>%;"
                                ></div>

                            </div>


                            <!-- Skills -->

                            <div class="skills-list">

                                <h4>Skills</h4>

                                <?php if (empty($skills)): ?>

                                    <p>No skills added to this course yet.</p>

                                <?php else: ?>

                                    <?php foreach ($skills as $skill): ?>

                                        <?php

                                        $isCompleted = (int) $skill['is_completed'] === 1;
                                        $isUnlocked = (int) $skill['is_unlocked'] === 1;

                                        ?>

                                        <div class="skill-card">

                                            <div class="skill-information">

                                                <h5>
                                                    <?= escapeHtml($skill['title']) ?>
                                                </h5>

                                                <p>
                                                    <?= escapeHtml($skill['description'] ?? '') ?>
                                                </p>

                                                <span class="skill-type">
                                                    <?= escapeHtml($skill['skill_type'] ?? 'Skill') ?>
                                                </span>

                                            </div>


                                            <div class="skill-status">

                                                <?php if ($isCompleted): ?>

                                                    <span class="status completed">
                                                        Completed
                                                    </span>

                                                <?php elseif ($isUnlocked): ?>

                                                    <span class="status available">
                                                        Available
                                                    </span>

                                                <?php else: ?>

                                                    <span class="status locked">
                                                        Locked
                                                    </span>

                                                <?php endif; ?>

                                            </div>


                                            <?php if ($isUnlocked): ?>

                                                <div class="skill-details">

                                                    <?php if (!empty($skill['instructions'])): ?>

                                                        <p>
                                                            <?= nl2br(escapeHtml($skill['instructions'])) ?>
                                                        </p>

                                                    <?php endif; ?>


                                                    <?php if (!empty($skill['video_url'])): ?>

                                                        <a
                                                            href="<?= escapeHtml($skill['video_url']) ?>"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                        >
                                                            Watch Video
                                                        </a>

                                                    <?php endif; ?>


                                                    <?php

                                                    $resources = getSkillResources(
                                                        $pdo,
                                                        (int) $skill['id']
                                                    );

                                                    ?>

                                                    <?php if (!empty($resources)): ?>

                                                        <div class="resources-list">

                                                            <h6>Learning Resources</h6>

                                                            <?php foreach ($resources as $resource): ?>

                                                                <a
                                                                    href="<?= escapeHtml($resource['url']) ?>"
                                                                    target="_blank"
                                                                    rel="noopener noreferrer"
                                                                >
                                                                    <?= escapeHtml($resource['title']) ?>
                                                                </a>

                                                            <?php endforeach; ?>

                                                        </div>

                                                    <?php endif; ?>


                                                    <?php if (!$isCompleted): ?>

                                                        <form method="POST" action="dashboard.php">

                                                            <input
                                                                type="hidden"
                                                                name="skill_id"
                                                                value="<?= (int) $skill['id'] ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="semester_id"
                                                                value="<?= (int) $selectedSemester ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                name="complete_skill"
                                                                class="complete-button"
                                                            >
                                                                Mark as Completed
                                                            </button>

                                                        </form>

                                                    <?php endif; ?>

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>
