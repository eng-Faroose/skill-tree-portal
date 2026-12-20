<?php // Owner: Fares (branch: auth-layout)

require_once __DIR__ . '/includes/init.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Enter your full name.';
    }
    if (mb_strlen($fullName) > 150) {
        $errors[] = 'Name is too long (150 characters max).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, user_role) VALUES (?, ?, ?, ?)');
        try {
            $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), 'student']);
        } catch (PDOException $e) {
            if ((string)$e->getCode() !== '23000') {
                throw $e;
            }
            $errors[] = 'That email is already registered.';
        }
    }

    if (!$errors) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$pdo->lastInsertId(),
            'full_name' => $fullName,
            'email' => $email,
            'role' => 'student',
        ];
        flash('success', 'Welcome, ' . $fullName . '.');
        header('Location: dashboard.php');
        exit;
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card stp-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Create an account</h1>

                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>

                <form method="post" action="register.php" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="full_name">Full name</label>
                        <input class="form-control" type="text" id="full_name" name="full_name"
                               value="<?= htmlspecialchars($fullName) ?>" autocomplete="name" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email"
                               value="<?= htmlspecialchars($email) ?>" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password"
                               autocomplete="new-password" minlength="8" required>
                        <div class="form-text">At least 8 characters.</div>
                    </div>
                    <button class="btn btn-success w-100" type="submit">Register</button>
                </form>

                <p class="text-muted small mt-3 mb-0">Already registered? <a href="login.php">Log in</a>.</p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
