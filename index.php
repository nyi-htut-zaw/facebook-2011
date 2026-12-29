<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = tf_db();
if (tf_current_user($pdo) !== null) {
    tf_redirect('home.php');
}

$flashes = tf_get_flashes();
$months = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
    7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Facebook - Log In, Sign Up or Learn More</title>
    <link rel="stylesheet" href="assets/css/fb2011.css?v=4">
</head>
<body>
<!-- 2010-2011 Top Blue Header with Pixel-Aligned Inline Login Table -->
<header class="fb-landing-bar">
    <div class="fb-landing-bar-inner">
        <a href="index.php" class="fb-landing-logo">facebook</a>

        <form action="login.php" method="post" class="fb-landing-login-form">
            <?= tf_csrf_field() ?>
            <table class="fb-login-table" cellspacing="0" cellpadding="0">
                <tr>
                    <td class="fb-login-lbl"><label for="top-email">Email</label></td>
                    <td class="fb-login-lbl"><label for="top-pass">Password</label></td>
                    <td></td>
                </tr>
                <tr>
                    <td class="fb-login-cell">
                        <input id="top-email" type="email" name="email" class="fb-login-input" required>
                    </td>
                    <td class="fb-login-cell">
                        <input id="top-pass" type="password" name="password" class="fb-login-input" required>
                    </td>
                    <td class="fb-login-btn-cell">
                        <button type="submit" class="fb-btn-blue fb-login-submit">Log In</button>
                    </td>
                </tr>
                <tr>
                    <td class="fb-login-sub">
                        <label class="fb-keep-logged">
                            <input type="checkbox" name="remember" value="1">
                            <span>Keep me logged in</span>
                        </label>
                    </td>
                    <td class="fb-login-sub">
                        <a href="forgot_password.php" class="fb-forgot-link">Forgot your password?</a>
                    </td>
                    <td></td>
                </tr>
            </table>
        </form>
    </div>
</header>

<!-- Classic 2010-2011 Gradient Hero: Network Map Left + Green Sign-Up Right -->
<section class="fb-landing-hero">
    <div style="max-width:980px; margin:0 auto; padding:0 12px;">
        <?php foreach ($flashes as $fl): ?>
            <div class="fb-flash <?= $fl['type'] === 'error' ? 'fb-flash-error' : '' ?>">
                <?= e((string)$fl['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="fb-landing-grid">
        <!-- Left Column: Tagline + Classic Social Network Map Illustration -->
        <div>
            <h2 style="color:#0E385F; font-size:20px; line-height:1.4; margin:0 0 18px 0; max-width:450px;">
                Facebook helps you connect and share with the people in your life.
            </h2>

            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 220" style="width:100%; max-width:490px; height:auto;">
                <defs>
                    <radialGradient id="mapGlow" cx="50%" cy="50%" r="55%">
                        <stop offset="0%" stop-color="#BAC7E2" stop-opacity="0.75"/>
                        <stop offset="100%" stop-color="#D3D8E8" stop-opacity="0"/>
                    </radialGradient>
                </defs>
                <rect width="500" height="220" fill="url(#mapGlow)" rx="6"/>
                <!-- Network connection arcs -->
                <g stroke="#5B74A8" stroke-width="1.5" fill="none" opacity="0.8">
                    <path d="M70,108 Q175,28 260,88"/>
                    <path d="M260,88 Q350,32 430,104"/>
                    <path d="M70,108 Q185,185 300,148"/>
                    <path d="M165,66 Q240,128 360,72"/>
                    <path d="M260,88 L300,148 L430,104"/>
                    <path d="M165,66 L70,108 L142,162 L260,88"/>
                </g>
                <?php
                $pts = [[70,108],[165,66],[142,162],[260,88],[300,148],[360,72],[430,104]];
                foreach ($pts as [$px, $py]):
                ?>
                    <g transform="translate(<?= $px ?>,<?= $py ?>)">
                        <circle r="16" fill="#3B5998" stroke="#FFFFFF" stroke-width="2"/>
                        <circle cy="-3" r="4.8" fill="#FFFFFF"/>
                        <path d="M-8.5,9.5 C-7.5,3 7.5,3 8.5,9.5 Z" fill="#FFFFFF"/>
                    </g>
                <?php endforeach; ?>
            </svg>
        </div>

        <!-- Right Column: Authentic 2010-2011 Sign Up Form -->
        <div>
            <h2 style="color:#0E385F; font-size:20px; margin:0 0 3px 0;">Sign Up</h2>
            <div style="color:#1D2A5B; font-size:13px; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #9AAFCA;">
                It's free and always will be.
            </div>

            <form action="register.php" method="post">
                <?= tf_csrf_field() ?>
                <table class="fb-form-table">
                    <tr>
                        <td class="fb-lbl"><label for="su-fn">First Name:</label></td>
                        <td><input id="su-fn" type="text" name="first_name" class="fb-input" required></td>
                    </tr>
                    <tr>
                        <td class="fb-lbl"><label for="su-ln">Last Name:</label></td>
                        <td><input id="su-ln" type="text" name="last_name" class="fb-input" required></td>
                    </tr>
                    <tr>
                        <td class="fb-lbl"><label for="su-em">Your Email:</label></td>
                        <td><input id="su-em" type="email" name="email" class="fb-input" required></td>
                    </tr>
                    <tr>
                        <td class="fb-lbl"><label for="su-em2">Re-enter Email:</label></td>
                        <td><input id="su-em2" type="email" name="email_confirm" class="fb-input" required></td>
                    </tr>
                    <tr>
                        <td class="fb-lbl"><label for="su-pw">New Password:</label></td>
                        <td><input id="su-pw" type="password" name="password" class="fb-input" minlength="6" required></td>
                    </tr>
                    <tr>
                        <td class="fb-lbl"><label for="su-sex">I am:</label></td>
                        <td>
                            <select id="su-sex" name="sex" class="fb-input" style="width:140px;">
                                <option value="">Select Sex:</option>
                                <option value="Female">Female</option>
                                <option value="Male">Male</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="fb-lbl">Birthday:</td>
                        <td>
                            <select name="bday_month" style="border:1px solid #BDC7D8; padding:3px 4px; font-size:11px;">
                                <option value="0">Month:</option>
                                <?php foreach ($months as $mNum => $mLabel): ?>
                                    <option value="<?= $mNum ?>"><?= e($mLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="bday_day" style="border:1px solid #BDC7D8; padding:3px 4px; font-size:11px;">
                                <option value="0">Day:</option>
                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                    <option value="<?= $d ?>"><?= $d ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="bday_year" style="border:1px solid #BDC7D8; padding:3px 4px; font-size:11px;">
                                <option value="0">Year:</option>
                                <?php for ($y = (int)date('Y'); $y >= 1930; $y--): ?>
                                    <option value="<?= $y ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="padding-top:8px;">
                            <button type="submit" class="fb-btn-green">Sign Up</button>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
</section>

<?php
$isLandingPage = true;
require __DIR__ . '/includes/footer.php';
?>
