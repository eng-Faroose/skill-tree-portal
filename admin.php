
<?php

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';

require_admin();

$user = current_user();

/* 1. Get Semesters */

$semesterStmt = $pdo->query("
    SELECT id, title, academic_year, semester_number
    FROM semesters
    ORDER BY academic_year DESC, semester_number DESC
");

$semesters = $semesterStmt->fetchAll(PDO::FETCH_ASSOC);

/* 2. Add New Course */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {

    $semesterId = (int) ($_POST['semester_id'] ?? 0);
    $courseTitle = trim($_POST['course_title'] ?? '');
    $courseDescription = trim($_POST['course_description'] ?? '');

    if ($semesterId <= 0 || $courseTitle === '') {

        flash('warning', 'Please select a semester and enter a course title.');

    } else {

        $checkSemester = $pdo->prepare("
            SELECT id
            FROM semesters
            WHERE id = ?
        ");

        $checkSemester->execute([$semesterId]);

        if (!$checkSemester->fetch()) {

            flash('warning', 'The selected semester does not exist.');

        } else {

            try {

                $insertCourse = $pdo->prepare("
                    INSERT INTO courses (semester_id, title, description)
                    VALUES (?, ?, ?)
                ");

                $insertCourse->execute([
                    $semesterId,
                    $courseTitle,
                    $courseDescription
                ]);

                flash('success', 'Course added successfully.');

            } catch (PDOException $e) {

                flash('error', 'Could not add the course.');

            }
        }
    }

    header('Location: admin.php?semester_id=' . $semesterId);
    exit;
}

/* 3. Select Semester */

$selectedSemester = null;

if (isset($_GET['semester_id']) && is_numeric($_GET['semester_id'])) {

    $requestedSemester = (int) $_GET['semester_id'];

    foreach ($semesters as $semester) {

        if ((int) $semester['id'] === $requestedSemester) {

            $selectedSemester = $requestedSemester;
            break;
        }
    }
}

if ($selectedSemester === null && !empty($semesters)) {
    $selectedSemester = (int) $semesters[0]['id'];
}

/* 4. Get Courses */

$courses = [];

if ($selectedSemester !== null) {

    $courseStmt = $pdo->prepare("
        SELECT id, title, description
        FROM courses
        WHERE semester_id = ?
        ORDER BY id ASC
    ");

    $courseStmt->execute([$selectedSemester]);

    $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);
}

/* 5. Get Skills */

$courseData = [];

foreach ($courses as $course) {

    $skillStmt = $pdo->prepare("
        SELECT id, title, description, skill_type, position
        FROM skills
        WHERE course_id = ?
        ORDER BY position ASC
    ");

    $skillStmt->execute([(int) $course['id']]);

    $skills = $skillStmt->fetchAll(PDO::FETCH_ASSOC);

    $courseData[] = [
        'course' => $course,
        'skills' => $skills
    ];
}

/* 6. Get Messages */

$messages = get_flashes();

/* 7. Escape HTML */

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
    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body>

<header class="dashboard-header">

    <div class="header-content">

        <a href="admin.php" class="logo">Skill Tree Admin</a>

        <div class="user-info">

            <span>
                Welcome, <?= escapeHtml($user['full_name'] ?? 'Admin') ?>
            </span>

            <a href="logout.php" class="logout-link">Logout</a>

        </div>

    </div>

</header>

<main class="dashboard-container">

    <section class="welcome-section">

        <h1>Admin Dashboard</h1>

        <p>Manage semesters, courses, and learning skills.</p>

    </section>

    <?php foreach ($messages as $message): ?>

        <div class="message">

            <?= escapeHtml($message['message']) ?>

        </div>

    <?php endforeach; ?>


    <?php if (empty($semesters)): ?>

        <section class="empty-state">

            <h2>No Semesters Available</h2>

            <p>There are no semesters in the database yet.</p>

        </section>

    <?php else: ?>

        <section class="semester-section">

            <div class="section-heading">

                <h2>Manage Courses</h2>

                <form action="admin.php" method="GET">

                    <label for="semester_id">Select Semester</label>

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


            <!-- 8. Add Course Form -->

            <section class="course-form-section">

                <h2>Add New Course</h2>

                <form action="admin.php" method="POST">

                    <input
                        type="hidden"
                        name="semester_id"
                        value="<?= $selectedSemester ?>"
                    >

                    <div>

                        <label for="course_title">Course Name</label>

                        <input
                            type="text"
                            name="course_title"
                            id="course_title"
                            placeholder="Enter course name"
                            required
                        >

                    </div>

                    <div>

                        <label for="course_description">Course Description</label>

                        <textarea
                            name="course_description"
                            id="course_description"
                            placeholder="Enter course description"
                        ></textarea>

                    </div>

                    <button type="submit" name="add_course">
                        Add Course
                    </button>

                </form>

            </section>


            <!-- 9. Display Courses -->

            <?php if (empty($courseData)): ?>

                <div class="empty-state">

                    <h3>No Courses Available</h3>

                    <p>There are no courses in this semester yet.</p>

                </div>

            <?php else: ?>

                <div class="courses-container">

                    <?php foreach ($courseData as $item): ?>

                        <?php
                        $course = $item['course'];
                        $skills = $item['skills'];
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

                            </div>

                            <div class="skills-list">

                                <h4>Course Skills</h4>

                                <?php if (empty($skills)): ?>

                                    <p>No skills added to this course yet.</p>

                                <?php else: ?>

                                    <?php foreach ($skills as $skill): ?>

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

                                        </div>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
