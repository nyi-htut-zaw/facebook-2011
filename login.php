<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
if (tf_current_user($pdo) !== null) {
    tf_redirect('home.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        tf_set_flash('error', 'Please enter your email and password.');
        tf_redirect('index.php');
    }

    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE LOWER(email) = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        tf_set_flash('error', 'Incorrect email or password. Try one of the 1-click demo accounts below!');
        tf_redirect('index.php');
    }

    tf_login_user((int)$user['id']);
    tf_redirect('home.php');
}

tf_redirect('index.php');
