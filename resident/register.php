<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

start_secure_session();
$pageTitle = 'Create Account';
$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $errors[] = 'Username must be 4 to 20 letters, numbers, or underscores.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!isset($_POST['age_ok'], $_POST['consent'])) {
        $errors[] = 'You must be 25 or older and agree to take part.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM residents WHERE username = ?');
        $check->execute([$username]);
        if ($check->fetch()) {
            $errors[] = 'That username is already taken.';
        }
    }

    if (!$errors) {
        db()->prepare('INSERT INTO residents (username, password_hash) VALUES (?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        flash_set('success', 'Account created. Please log in.');
        redirect('/resident/login.php');
    }
}
?>
<?php require __DIR__ . '/../includes/resident_head.php'; ?>
<body class="bg-dark">
<div class="card p-4">
    <h1 class="h4 text-center mb-3">Create your account</h1>

    <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= h($e) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

        <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" name="username" value="<?= h($username) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password (8 or more characters)</label>
            <input class="form-control" type="password" id="password" name="password" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="confirm">Confirm password</label>
            <input class="form-control" type="password" id="confirm" name="confirm" required>
        </div>

        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="age_ok" name="age_ok" value="1">
            <label class="form-check-label" for="age_ok">I am 25 years old or above</label>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="consent" name="consent" value="1">
            <label class="form-check-label" for="consent">I agree to take part voluntarily. My answers are anonymous.</label>
        </div>

        <button class="btn btn-primary w-100">Create account</button>
    </form>

    <p class="small text-center mt-3 mb-0">Already registered? <a href="login.php">Log in</a></p>
</div>
</body>
</html>