<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/resident_auth.php';

start_secure_session();
if (resident_id() !== null) {
    redirect('/resident/survey.php');
}

$pageTitle = 'Resident Login';
$error = '';
$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $stmt = db()->prepare('SELECT resident_id, password_hash FROM residents WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $row = $stmt->fetch();

    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['resident_id'] = (int) $row['resident_id'];
        redirect('/resident/survey.php');
    }
    $error = 'Invalid username or password.';
}
?>
<?php require __DIR__ . '/../includes/resident_head.php'; ?>
<body class="bg-dark">
<div class="card p-4">
    <h1 class="h4 text-center mb-3">Resident login</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" name="username" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" required>
        </div>
        <button class="btn btn-primary w-100">Log in</button>
    </form>

    <p class="small text-center mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
</div>
</body>
</html>