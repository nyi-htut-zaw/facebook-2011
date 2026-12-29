<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pdo  = tf_db();
$me   = tf_require_login($pdo);
$myId = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    tf_verify_csrf();
    $action   = (string)($_POST['action'] ?? 'send');
    $pokeId   = (int)($_POST['poke_id'] ?? 0);
    $targetId = (int)($_POST['target_id'] ?? 0);

    if ($action === 'dismiss' && $pokeId > 0) {
        $pdo->prepare('UPDATE pokes SET is_active = FALSE WHERE id = :id AND poked_id = :me')
            ->execute([':id' => $pokeId, ':me' => $myId]);
        tf_redirect('home.php');
    }

    if (($action === 'send' || $action === 'poke_back') && $targetId > 0 && $targetId !== $myId) {
        if ($pokeId > 0) {
            $pdo->prepare('UPDATE pokes SET is_active = FALSE WHERE id = :id AND poked_id = :me')
                ->execute([':id' => $pokeId, ':me' => $myId]);
        }
        $target = tf_get_user($pdo, $targetId);
        if ($target) {
            $chk = $pdo->prepare('SELECT 1 FROM pokes WHERE poker_id = :r AND poked_id = :d AND is_active = TRUE');
            $chk->execute([':r' => $myId, ':d' => $targetId]);
            if (!$chk->fetch()) {
                $pdo->prepare('INSERT INTO pokes (poker_id, poked_id, is_active) VALUES (:r, :d, TRUE)')
                    ->execute([':r' => $myId, ':d' => $targetId]);
                tf_add_notification($pdo, $targetId, $myId, 'poke', $me['full_name'] . ' poked you.', 'home.php');
                tf_set_flash('success', 'You poked ' . $target['full_name'] . '!');
            } else {
                tf_set_flash('notice', 'You already poked ' . $target['full_name'] . ' — wait for them to poke back!');
            }
        }
        tf_redirect($action === 'poke_back' ? 'home.php' : 'profile.php?id=' . $targetId);
    }
}

tf_redirect('home.php');
