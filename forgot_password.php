<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
if (tf_current_user($pdo) !== null) {
    tf_redirect('account.php');
}

// Non-destructively ensure `password_resets` table exists even on an already-migrated database
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS password_resets (
        id SERIAL PRIMARY KEY,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        reset_code VARCHAR(12) NOT NULL,
        token_hash VARCHAR(255) NOT NULL,
        expires_at TIMESTAMPTZ NOT NULL,
        is_used BOOLEAN NOT NULL DEFAULT FALSE,
        created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
    )'
);

function tf_mask_email(string $email): string
{
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return $email;
    }
    $local = $parts[0];
    $dom   = $parts[1];
    $vis   = substr($local, 0, min(2, max(1, strlen($local) - 1)));
    return $vis . str_repeat('*', max(3, strlen($local) - strlen($vis))) . '@' . $dom;
}

$step = (string)($_GET['step'] ?? 'identify');
if (!in_array($step, ['identify', 'confirm', 'reset'], true)) {
    $step = 'identify';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    // STEP 1: Search account by email or full name
    if ($action === 'identify') {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        if ($identifier === '') {
            tf_set_flash('error', 'Please enter your email address or full name to search for your account.');
            tf_redirect('forgot_password.php');
        }

        $stmt = $pdo->prepare(
            'SELECT id, email, full_name, current_city, education_college, avatar_path, avatar_theme
             FROM users
             WHERE LOWER(email) = LOWER(:e) OR LOWER(full_name) = LOWER(:n)
             ORDER BY id ASC LIMIT 1'
        );
        $stmt->execute([':e' => $identifier, ':n' => $identifier]);
        $found = $stmt->fetch();

        if (!$found) {
            tf_set_flash('error', 'No account matched that email address or name. Please try again.');
            tf_redirect('forgot_password.php');
        }

        $_SESSION['pw_reset_candidate_id'] = (int)$found['id'];
        tf_redirect('forgot_password.php?step=confirm');
    }

    // STEP 2: Generate 6-digit security reset code in PostgreSQL
    if ($action === 'send_code') {
        $candId = (int)($_SESSION['pw_reset_candidate_id'] ?? 0);
        $user = $candId > 0 ? tf_get_user($pdo, $candId) : null;
        if (!$user) {
            tf_redirect('forgot_password.php');
        }

        // Invalidate previous unused codes for this user
        $pdo->prepare('UPDATE password_resets SET is_used = TRUE WHERE user_id = :u AND is_used = FALSE')
            ->execute([':u' => $candId]);

        $code     = (string)random_int(100000, 999999);
        $rawToken = bin2hex(random_bytes(24));
        $tokHash  = password_hash($rawToken, PASSWORD_BCRYPT);

        $ins = $pdo->prepare(
            "INSERT INTO password_resets (user_id, reset_code, token_hash, expires_at)
             VALUES (:u, :c, :th, NOW() + INTERVAL '15 minutes')
             RETURNING id"
        );
        $ins->execute([
            ':u'  => $candId,
            ':c'  => $code,
            ':th' => $tokHash,
        ]);
        $resetId = (int)$ins->fetchColumn();

        $_SESSION['pw_reset_row_id'] = $resetId;
        $_SESSION['pw_reset_token']  = $rawToken;

        // Expose code preview in local development mode when no external SMTP server is configured
        if (tf_env('APP_ENV', 'development') === 'development') {
            $_SESSION['pw_reset_dev_code'] = $code;
        }

        tf_redirect('forgot_password.php?step=reset');
    }

    // STEP 3: Verify 6-digit code & set new password
    if ($action === 'verify_and_reset') {
        $candId   = (int)($_SESSION['pw_reset_candidate_id'] ?? 0);
        $resetId  = (int)($_SESSION['pw_reset_row_id'] ?? 0);
        $rawToken = (string)($_SESSION['pw_reset_token'] ?? '');
        $code     = trim((string)($_POST['reset_code'] ?? ''));
        $new1     = (string)($_POST['new_password'] ?? '');
        $new2     = (string)($_POST['confirm_password'] ?? '');

        if ($candId <= 0 || $resetId <= 0 || $rawToken === '') {
            tf_set_flash('error', 'Your password reset session expired. Please start again.');
            tf_redirect('forgot_password.php');
        }

        if (strlen($new1) < 6) {
            tf_set_flash('error', 'Your new password must be at least 6 characters long.');
            tf_redirect('forgot_password.php?step=reset');
        }
        if ($new1 !== $new2) {
            tf_set_flash('error', 'Passwords did not match. Please re-enter your new password.');
            tf_redirect('forgot_password.php?step=reset');
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM password_resets
             WHERE id = :id AND user_id = :u AND is_used = FALSE AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([':id' => $resetId, ':u' => $candId]);
        $row = $stmt->fetch();

        if (
            !$row ||
            !hash_equals((string)$row['reset_code'], $code) ||
            !password_verify($rawToken, (string)$row['token_hash'])
        ) {
            tf_set_flash('error', 'Invalid or expired 6-digit confirmation code.');
            tf_redirect('forgot_password.php?step=reset');
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE password_resets SET is_used = TRUE WHERE id = :id')->execute([':id' => $resetId]);
        $pdo->prepare('UPDATE users SET password_hash = :h, updated_at = NOW() WHERE id = :u')
            ->execute([':h' => password_hash($new1, PASSWORD_BCRYPT), ':u' => $candId]);
        $pdo->commit();

        unset(
            $_SESSION['pw_reset_candidate_id'],
            $_SESSION['pw_reset_row_id'],
            $_SESSION['pw_reset_token'],
            $_SESSION['pw_reset_dev_code']
        );

        tf_set_flash('success', 'Your password has been reset! Log in below with your new password.');
        tf_redirect('index.php');
    }
}

$candidate = null;
if ($step === 'confirm' || $step === 'reset') {
    $cid = (int)($_SESSION['pw_reset_candidate_id'] ?? 0);
    $candidate = $cid > 0 ? tf_get_user($pdo, $cid) : null;
    if (!$candidate) {
        tf_redirect('forgot_password.php');
    }
}

$pageTitle = 'Forgot Your Password?';
require __DIR__ . '/includes/header.php';
?>

<div style="max-width:580px; margin:18px auto;">
    <?php if ($step === 'identify'): ?>
        <!-- STEP 1: IDENTIFY YOUR ACCOUNT -->
        <div class="fb-card">
            <div class="fb-card-hdr" style="font-size:13px;">Identify Your Account</div>
            <div class="fb-card-body">
                <p style="margin-top:0; line-height:1.5;">
                    Before we can reset your password, please enter your <strong>email address</strong> or <strong>full name</strong> below to help identify your account:
                </p>
                <form action="forgot_password.php" method="post">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="identify">
                    <table class="fb-form-table">
                        <tr>
                            <td class="fb-lbl"><label for="fp-ident">Email or Full Name:</label></td>
                            <td>
                                <input id="fp-ident" type="text" name="identifier" class="fb-input" placeholder="you@example.com" required autofocus>
                            </td>
                        </tr>
                        <tr>
                            <td></td>
                            <td style="padding-top:8px;">
                                <button type="submit" class="fb-btn-blue">Search</button>
                                <a href="index.php" class="fb-btn-gray" style="margin-left:6px;">Cancel</a>
                            </td>
                        </tr>
                    </table>
                </form>
            </div>
        </div>

    <?php elseif ($step === 'confirm' && $candidate): ?>
        <!-- STEP 2: CONFIRM ACCOUNT & SEND CODE -->
        <div class="fb-card">
            <div class="fb-card-hdr" style="font-size:13px;">Reset Your Password</div>
            <div class="fb-card-body">
                <div style="display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; align-items:center;">
                    <div style="flex:1; min-width:240px;">
                        <p style="margin-top:0;">
                            We found the following account associated with your search. Click <strong>Reset Password</strong> to generate a 6-digit password reset code for:
                        </p>
                        <div style="background:#EDEFF4; border:1px solid #D8DFEA; padding:8px 10px; margin-bottom:10px;">
                            <strong>Email:</strong> <?= e(tf_mask_email((string)$candidate['email'])) ?>
                        </div>
                    </div>
                    <div style="text-align:center; border-left:1px solid #E5E5E5; padding-left:16px; min-width:130px;">
                        <img src="<?= e(tf_avatar_url($candidate)) ?>" alt="" style="width:60px; height:60px; object-fit:cover; border:1px solid #CCC;">
                        <div style="font-weight:bold; color:#3B5998; margin-top:4px;"><?= e((string)$candidate['full_name']) ?></div>
                        <div class="fb-muted" style="font-size:10px;"> Facebook User</div>
                    </div>
                </div>

                <div style="border-top:1px solid #E5E5E5; padding-top:10px; margin-top:6px; display:flex; justify-content:flex-end; gap:6px;">
                    <form action="forgot_password.php" method="post" style="margin:0;">
                        <?= tf_csrf_field() ?>
                        <input type="hidden" name="action" value="send_code">
                        <button type="submit" class="fb-btn-blue">Reset Password</button>
                    </form>
                    <a href="forgot_password.php" class="fb-btn-gray">Not My Account</a>
                </div>
            </div>
        </div>

    <?php elseif ($step === 'reset' && $candidate): ?>
        <!-- STEP 3: ENTER 6-DIGIT CODE & NEW PASSWORD -->
        <div class="fb-card">
            <div class="fb-card-hdr" style="font-size:13px;">Enter Security Code &amp; Choose a New Password</div>
            <div class="fb-card-body">
                <p style="margin-top:0;">
                    Enter the 6-digit confirmation code for <strong><?= e((string)$candidate['full_name']) ?></strong> (<?= e(tf_mask_email((string)$candidate['email'])) ?>) and choose a new password.
                </p>

                <?php if (!empty($_SESSION['pw_reset_dev_code'])): ?>
                    <div style="background:#FFF9D7; border:1px solid #E2C822; padding:8px 10px; margin-bottom:12px; color:#333;">
                        <strong>Local Development Mail Preview:</strong> Your 6-digit Facebook password reset code is
                        <code style="font-size:13px; font-weight:bold; background:#FFF; padding:2px 6px; border:1px solid #CCC;"><?= e((string)$_SESSION['pw_reset_dev_code']) ?></code>
                        <span class="fb-muted">(expires in 15 minutes)</span>
                    </div>
                <?php endif; ?>

                <form action="forgot_password.php?step=reset" method="post">
                    <?= tf_csrf_field() ?>
                    <input type="hidden" name="action" value="verify_and_reset">
                    <table class="fb-form-table">
                        <tr>
                            <td class="fb-lbl"><label for="fp-code">6-Digit Code:</label></td>
                            <td>
                                <input id="fp-code" type="text" name="reset_code" class="fb-input" style="width:140px; font-weight:bold; letter-spacing:2px;" maxlength="6" placeholder="123456" required autofocus>
                            </td>
                        </tr>
                        <tr>
                            <td class="fb-lbl"><label for="fp-np1">New Password:</label></td>
                            <td>
                                <input id="fp-np1" type="password" name="new_password" class="fb-input" minlength="6" required>
                            </td>
                        </tr>
                        <tr>
                            <td class="fb-lbl"><label for="fp-np2">Confirm Password:</label></td>
                            <td>
                                <input id="fp-np2" type="password" name="confirm_password" class="fb-input" minlength="6" required>
                            </td>
                        </tr>
                        <tr>
                            <td></td>
                            <td style="padding-top:8px;">
                                <button type="submit" class="fb-btn-blue">Change Password</button>
                                <a href="index.php" class="fb-btn-gray" style="margin-left:6px;">Cancel</a>
                            </td>
                        </tr>
                    </table>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
