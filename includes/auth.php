<?php

if (session_status() === PHP_SESSION_NONE) {
  ini_set('session.use_strict_mode', '1');

  session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',

  ]);

  session_start();
}

function escapeHtml($value): string {
  return htmlspecialchars(
    (string)$value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
  );
}

function inputText(array $input, string $key): string {
  return isset($input[$key]) && is_string($input[$key])
  ? $input[$key]
  : '';
}

function csrfToken(): string {
  if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function checkCsrf(): void {
  $token = inputText($_POST, 'csrf_token');

  if ($token === '' || !hash_equals(csrfToken(), $token)) {
    http_response_code(403);
    exit('Your form expired. Reload the page and try again.');
  }
}

function currentUserId(): ?int {
  return isset($_SESSION['user_id'])
  ? (int)$_SESSION['user_id']
  : null;
} 

function requireLogin(): int {
  $userId = currentUserId();

  if ($userId === null) {
    header('Location: login.php');
    exit;
  }
  return $userId;
}

function authenticateUser(
  PDO $pdo,
  string $username,
  string $password
): ?array {
  $pdo->beginTransaction();

  try {
    $statement = $pdo->prepare(
      'SELECT user_id, username, password_hash, failed_login_attempts, locked_until,(locked_until > NOW()) AS is_locked
      FROM users
      WHERE username = :username
      FOR UPDATE'
    );

    $statement->execute(['username' => $username]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if ($user === false) {
      password_verify(
        $password,
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.'
      );

      $pdo->commit();
      return null;
    }

    if ($user['is_locked']) {
      $pdo->commit();
      return null;
    }

    if (password_verify($password, $user['password_hash'])) {
      $statement = $pdo->prepare(
        'UPDATE users
        SET failed_login_attempts = 0,
          locked_until = NULL
        WHERE user_id = :user_id'
      );

      $statement->execute(['user_id' => $user ['user_id']]);

      $pdo->commit();
      return $user;
    }

    $attempts = $user['locked_until'] === null
    ? (int)$user['failed_login_attempts'] + 1
    : 1;

    $statement = $pdo->prepare(
      'UPDATE users
      SET failed_login_attempts = :attempts,
        locked_until = CASE
          WHEN :lock_account = 1
          THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
          ELSE NULL
        END
      WHERE user_id = :user_id'
    );

    $statement->execute([
      'attempts' => $attempts,
      'lock_account' => (int)($attempts >= 5),
      'user_id' => $user['user_id'],
    ]);

    $pdo->commit();
    return null;
  } catch (Throwable $error) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    throw $error;
  }
}