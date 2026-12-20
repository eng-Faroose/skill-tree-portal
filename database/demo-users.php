<?php // Owner: Mohamed Al shaer (branch: data-layer)

declare(strict_types=1);

// Creates or resets the two demo accounts. Run: php database/demo-users.php
require __DIR__ . '/../includes/init.php';

$accounts = [
    ['Portal Admin', 'admin@portal.test', 'admin123', 'admin'],
    ['Sara Student', 'student@portal.test', 'student123', 'student'],
];

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password, user_role)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password), user_role = VALUES(user_role)'
);

foreach ($accounts as [$name, $email, $password, $role]) {
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
}

// Test progress: complete the root lessons so every exercise and project is unlocked.
if ((int)$pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn() > 0) {
    $studentId = (int)$pdo->query("SELECT id FROM users WHERE email = 'student@portal.test'")->fetchColumn();

    $complete = $pdo->prepare('INSERT IGNORE INTO skill_completions (user_id, skill_id) VALUES (?, ?)');

    foreach ([1, 2, 5, 6, 8, 9] as $skillId) {
        $complete->execute([$studentId, $skillId]);
    }
}

echo "Demo accounts ready: admin@portal.test / admin123, student@portal.test / student123\n";
echo "Student progress: lessons 1, 2, 5, 6, 8, 9 completed, so exercises and projects are unlocked.\n";
