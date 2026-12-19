<?php

declare(strict_types=1);


function getCourses(PDO $pdo, ?int $semesterId = null): array
{
    $sql = "
        SELECT
            c.id,
            c.semester_id,
            c.title,
            c.description,
            s.title AS semester_title,
            s.academic_year

        FROM courses c

        INNER JOIN semesters s
        ON c.semester_id = s.id
    ";

    $params = [];

    if ($semesterId !== null) {
        $sql .= " WHERE c.semester_id = :semester_id";
        $params['semester_id'] = $semesterId;
    }

    $sql .= " ORDER BY s.id, c.title";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

 

function getCourseSkills(
    PDO $pdo,
    int $courseId,
    int $userId
): array {

    $sql = "
        SELECT

            sk.*,

            CASE
                WHEN sc.id IS NOT NULL THEN 1
                ELSE 0
            END AS is_completed,

            CASE
                WHEN sc.id IS NOT NULL THEN 1

                WHEN NOT EXISTS (

                    SELECT 1

                    FROM skill_dependencies d

                    LEFT JOIN skill_completions pc

                    ON pc.skill_id = d.prerequisite_skill_id

                    AND pc.user_id = :user_id_check

                    WHERE d.skill_id = sk.id

                    AND pc.id IS NULL

                ) THEN 1

                ELSE 0

            END AS is_unlocked

        FROM skills sk

        LEFT JOIN skill_completions sc

        ON sc.skill_id = sk.id

        AND sc.user_id = :user_id_join

        WHERE sk.course_id = :course_id

        ORDER BY sk.position ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id_check' => $userId,
        'user_id_join' => $userId,
        'course_id' => $courseId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
 

function getSkillDetails(
    PDO $pdo,
    int $skillId
): ?array {

    $sql = "
        SELECT
            sk.*,
            c.title AS course_title

        FROM skills sk

        INNER JOIN courses c

        ON sk.course_id = c.id

        WHERE sk.id = :skill_id
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'skill_id' => $skillId
    ]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ?: null;
}

 
function getSkillResources(
    PDO $pdo,
    int $skillId
): array {

    $sql = "
        SELECT *

        FROM resources

        WHERE skill_id = :skill_id

        ORDER BY id ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'skill_id' => $skillId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}




function isSkillUnlocked(
    PDO $pdo,
    int $userId,
    int $skillId
): bool {

    $sql = "
        SELECT COUNT(*)

        FROM skill_dependencies d

        LEFT JOIN skill_completions sc

        ON sc.skill_id = d.prerequisite_skill_id

        AND sc.user_id = :user_id

        WHERE d.skill_id = :skill_id

        AND sc.id IS NULL
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'user_id' => $userId,
        'skill_id' => $skillId
    ]);

    return (int)$stmt->fetchColumn() === 0;
}


function completeSkill(
    PDO $pdo,
    int $userId,
    int $skillId
): bool {

    $pdo->beginTransaction();

    try {

         

        $skillStmt = $pdo->prepare("
            SELECT id
            FROM skills
            WHERE id = :skill_id
            FOR UPDATE
        ");

        $skillStmt->execute([
            'skill_id' => $skillId
        ]);

        if (!$skillStmt->fetchColumn()) {
            throw new DomainException("Skill does not exist.");
        }


         

        $userStmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = :user_id
        ");

        $userStmt->execute([
            'user_id' => $userId
        ]);

        if (!$userStmt->fetchColumn()) {
            throw new DomainException("User does not exist.");
        }


         

        if (!isSkillUnlocked($pdo, $userId, $skillId)) {

            throw new DomainException(
                "Complete prerequisite skills first."
            );

        }


        

        $insert = $pdo->prepare("
            INSERT INTO skill_completions
            (user_id, skill_id)

            VALUES
            (:user_id, :skill_id)

            ON DUPLICATE KEY UPDATE
            completed_at = completed_at
        ");

        $insert->execute([
            'user_id' => $userId,
            'skill_id' => $skillId
        ]);

        $pdo->commit();

        return true;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}



function getUserProgress(
    PDO $pdo,
    int $userId,
    ?int $courseId = null
): array {

    $sql = "
        SELECT

            COUNT(DISTINCT sk.id) AS total_skills,

            COUNT(DISTINCT sc.skill_id) AS completed_skills,

            CASE

                WHEN COUNT(DISTINCT sk.id) = 0
                THEN 0

                ELSE ROUND(

                    COUNT(DISTINCT sc.skill_id)
                    * 100.0
                    / COUNT(DISTINCT sk.id),

                    2

                )

            END AS progress_percentage

        FROM skills sk

        INNER JOIN courses c

        ON sk.course_id = c.id

        LEFT JOIN skill_completions sc

        ON sc.skill_id = sk.id

        AND sc.user_id = :user_id
    ";

    $params = [
        'user_id' => $userId
    ];

    if ($courseId !== null) {

        $sql .= " WHERE c.id = :course_id";

        $params['course_id'] = $courseId;
    }

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


function getCompletedSkills(
    PDO $pdo,
    int $userId,
    ?int $courseId = null
): array {

    $sql = "
        SELECT

            sk.id,
            sk.title,
            sk.course_id,
            sk.position,
            sc.completed_at

        FROM skill_completions sc

        INNER JOIN skills sk

        ON sc.skill_id = sk.id

        WHERE sc.user_id = :user_id
    ";

    $params = [
        'user_id' => $userId
    ];

    if ($courseId !== null) {

        $sql .= " AND sk.course_id = :course_id";

        $params['course_id'] = $courseId;
    }

    $sql .= " ORDER BY sc.completed_at DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function createSkill(
    PDO $pdo,
    int $courseId,
    string $title,
    ?string $description,
    string $skillType,
    ?string $instructions,
    ?string $videoUrl,
    int $position
): int {

    if ($position < 1) {
        throw new InvalidArgumentException(
            "Position must be greater than zero."
        );
    }

    $sql = "
        INSERT INTO skills

        (
            course_id,
            title,
            description,
            skill_type,
            instructions,
            video_url,
            position
        )

        VALUES

        (
            :course_id,
            :title,
            :description,
            :skill_type,
            :instructions,
            :video_url,
            :position
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([

        'course_id' => $courseId,
        'title' => trim($title),
        'description' => $description,
        'skill_type' => trim($skillType),
        'instructions' => $instructions,
        'video_url' => $videoUrl,
        'position' => $position

    ]);

    return (int)$pdo->lastInsertId();
}



function addSkillResource(
    PDO $pdo,
    int $skillId,
    string $title,
    string $url,
    string $resourceType = 'link'
): int {

    if (!filter_var($url, FILTER_VALIDATE_URL)) {

        throw new InvalidArgumentException(
            "Invalid resource URL."
        );
    }

    $sql = "
        INSERT INTO resources

        (
            skill_id,
            title,
            url,
            resource_type
        )

        VALUES

        (
            :skill_id,
            :title,
            :url,
            :resource_type
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([

        'skill_id' => $skillId,
        'title' => trim($title),
        'url' => trim($url),
        'resource_type' => trim($resourceType)

    ]);

    return (int)$pdo->lastInsertId();
}


