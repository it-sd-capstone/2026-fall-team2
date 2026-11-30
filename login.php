<?php
require_once __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

if (currentUserId() !== null) {
    header('Location: my-recipes.php');
    exit;
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $username = trim(inputText($_POST, 'username'));
    $password = inputText($_POST, 'password');

    if ($username === ''
        || strlen($username) > 200
        || $password === ''
        || strlen($password) > 1024) {
        $errors[] = 'Enter your username and password.';
    } else {
        try {
            $user = authenticateUser($pdo, $username, $password);

            if ($user !== null) {
                session_regenerate_id(true);

                $_SESSION = [
                    'user_id' => (int)$user['user_id'],
                    'username' => $user['username'],
                ];

                header('Location: my-recipes.php');
                exit;
            }

            $errors[] = 'Login failed. Check your details. After five failed attempts, wait 15 minutes before trying again.';
        } catch (PDOException $error) {
            error_log($error->getMessage());
            http_response_code(500);
            $errors[] = 'Login is unavailable. Please try again later.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="account-panel">
    <h2>Log in</h2>

    <?php if (inputText($_GET, 'registered') === '1'): ?>
        <p role="status">
            Your account was created. Log in to add recipes.
        </p>
    <?php endif; ?>

    <?php include __DIR__ . '/includes/form-errors.php'; ?>

    <form method="post" class="entry-form">
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo escapeHtml(csrfToken()); ?>"
        >

        <label for="username">Username</label>
        <input
            id="username"
            name="username"
            value="<?php echo escapeHtml($username); ?>"
            autocomplete="username"
            required
        >

        <label for="password">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            autocomplete="current-password"
            required
        >

        <button type="submit">Log in</button>
    </form>

    <p>Need an account? <a href="register.php">Register</a>.</p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>