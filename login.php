<?php // Owner: Fares (branch: auth-layout)

require_once __DIR__ . '/includes/init.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Enter your password.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, name, email, user_role, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $valid = $user && password_verify($password, (string)$user['password']);

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'full_name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['user_role'],
            ];
            header('Location: dashboard.php');
            exit;
        }

        $errors[] = 'Invalid email or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card stp-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Log in</h1>

                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email"
                               value="<?= htmlspecialchars($email) ?>" autocomplete="email" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password"
                               autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-success w-100" type="submit">Log in</button>
                </form>

                <p class="text-muted small mt-3 mb-0">No account? <a href="register.php">Register</a>.</p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
