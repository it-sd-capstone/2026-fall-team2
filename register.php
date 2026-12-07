<?php
require_once __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $username = trim(inputText($_POST, 'username'));
    $email = trim(inputText($_POST, 'email'));
    $password = inputText($_POST, 'password');
    $confirmation = inputText($_POST, 'confirm_password');

    if (!preg_match('/\A[A-Za-z0-9_]{3,50}\z/', $username)) {
        $errors[] = 'Use 3 to 50 letters, numbers, or underscores for your username.';
    }

    if (strlen($email) > 254
        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    $passwordLength = preg_match_all('/./us', $password);

    if ($passwordLength === false
        || $passwordLength < 8
        || strlen($password) > 70
        || strpos($password, "\0") !== false) {
        $errors[] = 'Use at least 8 characters.';
    }

    if ($password !== $confirmation) {
        $errors[] = 'The passwords must match.';
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'SELECT user_id
                 FROM users
                 WHERE username = :username OR email = :email'
            );

            $statement->execute([
                'username' => $username,
                'email' => $email,
            ]);

            if ($statement->fetchColumn() !== false) {
                $errors[] = 'That username or email is already registered.';
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash)
                     VALUES (:username, :email, :password_hash)'
                );

                $statement->execute([
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                ]);

                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                $errors[] = 'That username or email is already registered.';
            } else {
                error_log($error->getMessage());
                http_response_code(500);
                $errors[] = 'Registration is unavailable. Please try again later.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="account-panel">
    <h2>Create an Account</h2>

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
            minlength="3"
            maxlength="50"
            pattern="[A-Za-z0-9_]{3,50}"
            autocomplete="username"
            required
        >
        <small>3–50 letters, numbers, or underscores.</small>

        <label for="email">Email</label>
        <input
            id="email"
            name="email"
            type="email"
            maxlength="250"
            value="<?php echo escapeHtml($email); ?>"
            autocomplete="email"
            required
        >

        <label for="password">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            minlength="8"
            maxlength="70"
            autocomplete="new-password"
            required
        >
        <small>Use at least 8 characters.</small>

        <label for="confirm-password">Confirm password</label>
        <input
            id="confirm-password"
            name="confirm_password"
            type="password"
            autocomplete="new-password"
            required
        >

        <button type="submit">Register</button>
    </form>

    <p>Already registered? <a href="login.php">Log in</a>.</p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>