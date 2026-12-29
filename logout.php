<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

tf_logout_user();
session_start();
tf_set_flash('success', 'You have been logged out of Thefacebook.');
tf_redirect('index.php');
