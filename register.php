<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
if (tf_current_user($pdo) !== null) {
    tf_redirect('home.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName  = trim((string)($_POST['last_name'] ?? ''));
    $email     = strtolower(trim((string)($_POST['email'] ?? '')));
    $email2    = strtolower(trim((string)($_POST['email_confirm'] ?? $email)));
    $password  = (string)($_POST['password'] ?? '');
    $sex       = trim((string)($_POST['sex'] ?? ''));
    $birthday  = trim((string)($_POST['birthday'] ?? ''));
    if ($birthday === '') {
        $bm = (int)($_POST['bday_month'] ?? 0);
        $bd = (int)($_POST['bday_day'] ?? 0);
        $by = (int)($_POST['bday_year'] ?? 0);
        if ($bm > 0 && $bd > 0 && $by > 1900 && checkdate($bm, $bd, $by)) {
            $birthday = sprintf('%04d-%02d-%02d', $by, $bm, $bd);
        }
    }

    if ($firstName === '' || $lastName === '') {
        tf_set_flash('error', 'Please enter both your first name and last name.');
        tf_redirect('index.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tf_set_flash('error', 'Please enter a valid email address.');
        tf_redirect('index.php');
    }
    if ($email !== $email2) {
        tf_set_flash('error', 'Your email addresses do not match.');
        tf_redirect('index.php');
    }
    if (strlen($password) < 6) {
        tf_set_flash('error', 'Your password must be at least 6 characters.');
        tf_redirect('index.php');
    }

    $chk = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :e LIMIT 1');
    $chk->execute([':e' => $email]);
    if ($chk->fetch()) {
        tf_set_flash('error', 'An account with that email address already exists.');
        tf_redirect('index.php');
    }

    if (!in_array($sex, ['', 'Male', 'Female'], true)) {
        $sex = '';
    }
    $bdayParam = ($birthday !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) ? $birthday : null;
    $fullName  = $firstName . ' ' . $lastName;
    $hash      = password_hash($password, PASSWORD_BCRYPT);
    $theme     = random_int(1, 23);

    $ins = $pdo->prepare(
        'INSERT INTO users (email, password_hash, first_name, last_name, full_name, sex, birthday, avatar_theme)
         VALUES (:e, :h, :fn, :ln, :full, :sex, :bday, :t)
         RETURNING id'
    );
    $ins->execute([
        ':e'    => $email,
        ':h'    => $hash,
        ':fn'   => mb_substr($firstName, 0, 60),
        ':ln'   => mb_substr($lastName, 0, 60),
        ':full' => mb_substr($fullName, 0, 130),
        ':sex'  => $sex,
        ':bday' => $bdayParam,
        ':t'    => $theme,
    ]);
    $newId = (int)$ins->fetchColumn();

    tf_login_user($newId);
    tf_set_flash('success', 'Welcome to Facebook, ' . $firstName . '! Start finding friends or share your first update.');
    tf_redirect('home.php');
}

tf_redirect('index.php');
