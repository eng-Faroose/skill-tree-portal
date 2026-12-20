<?php // Owner: Mohamed Al shaer (branch: data-layer)

declare(strict_types=1);

function getSemesters(PDO $pdo): array
{
    $sql = 'SELECT id, title, academic_year, semester_number
            FROM semesters
            ORDER BY academic_year DESC, semester_number DESC';

    return $pdo->query($sql)->fetchAll();
}

function getCourses(PDO $pdo, ?int $semesterId = null): array
{
    $sql = 'SELECT c.id, c.semester_id, c.title, c.description,
                   s.title AS semester_title, s.academic_year
            FROM courses c
            INNER JOIN semesters s ON c.semester_id = s.id';

    $params = [];

    if ($semesterId !== null) {
        $sql .= ' WHERE c.semester_id = ?';
        $params[] = $semesterId;
    }

    $sql .= ' ORDER BY s.id, c.id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function getCourseSkills(PDO $pdo, int $courseId, int $userId): array
{
    $sql = 'SELECT sk.*,
                   CASE WHEN sc.id IS NOT NULL THEN 1 ELSE 0 END AS is_completed,
                   CASE
                       WHEN sc.id IS NOT NULL THEN 1
                       WHEN NOT EXISTS (
                           SELECT 1
                           FROM skill_dependencies d
                           LEFT JOIN skill_completions pc
                               ON pc.skill_id = d.prerequisite_skill_id
                               AND pc.user_id = ?
                           WHERE d.skill_id = sk.id
                               AND pc.id IS NULL
                       ) THEN 1
                       ELSE 0
                   END AS is_unlocked
            FROM skills sk
            LEFT JOIN skill_completions sc
                ON sc.skill_id = sk.id
                AND sc.user_id = ?
            WHERE sk.course_id = ?
            ORDER BY sk.position, sk.id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId, $courseId]);

    return $stmt->fetchAll();
}

function getSkillDetails(PDO $pdo, int $skillId): ?array
{
    $sql = 'SELECT sk.*, c.title AS course_title
            FROM skills sk
            INNER JOIN courses c ON sk.course_id = c.id
            WHERE sk.id = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$skillId]);
    $skill = $stmt->fetch();

    return $skill ?: null;
}

function getSkillResources(PDO $pdo, int $skillId): array
{
    $stmt = $pdo->prepare('SELECT * FROM resources WHERE skill_id = ? ORDER BY id');
    $stmt->execute([$skillId]);

    return $stmt->fetchAll();
}

function isSkillUnlocked(PDO $pdo, int $userId, int $skillId): bool
{
    $sql = 'SELECT COUNT(*)
            FROM skill_dependencies d
            LEFT JOIN skill_completions sc
                ON sc.skill_id = d.prerequisite_skill_id
                AND sc.user_id = ?
            WHERE d.skill_id = ?
                AND sc.id IS NULL';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $skillId]);

    return (int)$stmt->fetchColumn() === 0;
}

function completeSkill(PDO $pdo, int $userId, int $skillId, ?string $answer = null): bool
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT skill_type FROM skills WHERE id = ? FOR UPDATE');
        $stmt->execute([$skillId]);
        $skillType = $stmt->fetchColumn();
        if ($skillType === false) {
            throw new DomainException('Skill does not exist.');
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        if (!$stmt->fetchColumn()) {
            throw new DomainException('User does not exist.');
        }

        if (!isSkillUnlocked($pdo, $userId, $skillId)) {
            throw new DomainException('Complete prerequisite skills first.');
        }

        $answer = trim((string)$answer);

        if ($skillType !== 'lesson') {
            $stmt = $pdo->prepare('SELECT id FROM skill_submissions WHERE user_id = ? AND skill_id = ?');
            $stmt->execute([$userId, $skillId]);
            $hasSubmission = (bool)$stmt->fetchColumn();

            if ($answer === '' && !$hasSubmission) {
                throw new DomainException('Write your answer before completing this skill.');
            }

            if ($answer !== '') {
                $stmt = $pdo->prepare('INSERT INTO skill_submissions (user_id, skill_id, answer) VALUES (?, ?, ?)
                                       ON DUPLICATE KEY UPDATE answer = VALUES(answer)');
                $stmt->execute([$userId, $skillId, $answer]);
            }
        }

        $stmt = $pdo->prepare('INSERT INTO skill_completions (user_id, skill_id) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE completed_at = completed_at');
        $stmt->execute([$userId, $skillId]);

        $pdo->commit();

        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function getSkillSubmission(PDO $pdo, int $userId, int $skillId): ?array
{
    $stmt = $pdo->prepare('SELECT answer, created_at FROM skill_submissions WHERE user_id = ? AND skill_id = ?');
    $stmt->execute([$userId, $skillId]);
    $submission = $stmt->fetch();

    return $submission ?: null;
}

function getUserProgress(PDO $pdo, int $userId, ?int $courseId = null): array
{
    $sql = 'SELECT COUNT(DISTINCT sk.id) AS total_skills,
                   COUNT(DISTINCT sc.skill_id) AS completed_skills,
                   CASE
                       WHEN COUNT(DISTINCT sk.id) = 0 THEN 0
                       ELSE ROUND(COUNT(DISTINCT sc.skill_id) * 100.0 / COUNT(DISTINCT sk.id), 2)
                   END AS progress_percentage
            FROM skills sk
            INNER JOIN courses c ON sk.course_id = c.id
            LEFT JOIN skill_completions sc
                ON sc.skill_id = sk.id
                AND sc.user_id = ?';

    $params = [$userId];

    if ($courseId !== null) {
        $sql .= ' WHERE c.id = ?';
        $params[] = $courseId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetch();
}

function getCompletedSkills(PDO $pdo, int $userId, ?int $courseId = null): array
{
    $sql = 'SELECT sk.id, sk.title, sk.course_id, sk.position, sc.completed_at
            FROM skill_completions sc
            INNER JOIN skills sk ON sc.skill_id = sk.id
            WHERE sc.user_id = ?';

    $params = [$userId];

    if ($courseId !== null) {
        $sql .= ' AND sk.course_id = ?';
        $params[] = $courseId;
    }

    $sql .= ' ORDER BY sc.completed_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function createCourse(PDO $pdo, int $semesterId, string $title, ?string $description): int
{
    $title = trim($title);

    if ($title === '') {
        throw new InvalidArgumentException('Course title is required.');
    }

    $stmt = $pdo->prepare('INSERT INTO courses (semester_id, title, description) VALUES (?, ?, ?)');
    $stmt->execute([$semesterId, $title, $description]);

    return (int)$pdo->lastInsertId();
}

function createSkill(
    PDO $pdo,
    int $courseId,
    string $title,
    ?string $description,
    string $skillType,
    ?string $instructions,
    int $position
): int {
    $title = trim($title);
    $skillType = trim($skillType);

    if ($title === '') {
        throw new InvalidArgumentException('Skill title is required.');
    }
    if (!in_array($skillType, ['lesson', 'exercise', 'project'], true)) {
        throw new InvalidArgumentException('Unknown skill type.');
    }
    if ($position < 1) {
        throw new InvalidArgumentException('Position must be greater than zero.');
    }

    $sql = 'INSERT INTO skills (course_id, title, description, skill_type, instructions, position)
            VALUES (?, ?, ?, ?, ?, ?)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$courseId, $title, $description, $skillType, $instructions, $position]);

    return (int)$pdo->lastInsertId();
}

function addSkillResource(PDO $pdo, int $skillId, string $title, string $url, string $resourceType = 'link'): int
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException('Invalid resource URL.');
    }

    $sql = 'INSERT INTO resources (skill_id, title, url, resource_type) VALUES (?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$skillId, trim($title), trim($url), trim($resourceType)]);

    return (int)$pdo->lastInsertId();
}

function deleteSkill(PDO $pdo, int $skillId): void
{
    $pdo->prepare('DELETE FROM skills WHERE id = ?')->execute([$skillId]);
}

function addSkillDependency(PDO $pdo, int $skillId, int $prerequisiteSkillId): void
{
    if ($skillId === $prerequisiteSkillId) {
        throw new InvalidArgumentException('A skill cannot require itself.');
    }

    $stmt = $pdo->prepare('INSERT IGNORE INTO skill_dependencies (skill_id, prerequisite_skill_id) VALUES (?, ?)');
    $stmt->execute([$skillId, $prerequisiteSkillId]);
}
