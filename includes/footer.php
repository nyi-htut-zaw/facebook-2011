<?php
declare(strict_types=1);

if (!defined('THEFACEBOOK_INIT')) {
    exit('Direct access not permitted.');
}

if (!empty($currentUser)):
    //Render optional right sidebar when requested by page ($showRightWidgets = true)
?>
        </main>
        <?php
        if (!empty($showRightWidgets) && isset($counts) && is_array($counts)) {
            tf_render_right_widgets($pdo, $currentUser, $counts);
        }
        ?>
    </div>

    <!-- ==================== DOCKED BOTTOM-RIGHT 2010 LIVE CHAT BAR ==================== -->
    <?php
    // Pick default active chat buddy (e.g. Tuhin Sengupta or most recent chat partner!)
    $defaultChatBuddy = null;
    $lastChatStmt = $pdo->prepare(
        'SELECT u.id, u.full_name
         FROM chat_messages cm
         JOIN users u ON u.id = CASE WHEN cm.sender_id = :u1 THEN cm.recipient_id ELSE cm.sender_id END
         WHERE cm.sender_id = :u2 OR cm.recipient_id = :u3
         ORDER BY cm.id DESC LIMIT 1'
    );
    $lastChatStmt->execute([':u1' => (int)$currentUser['id'], ':u2' => (int)$currentUser['id'], ':u3' => (int)$currentUser['id']]);
    $defaultChatBuddy = $lastChatStmt->fetch() ?: ($chatFriends[0] ?? null);
    ?>
    <div class="fb-chat-dock" id="fb-chat-dock"
         data-me-id="<?= (int)$currentUser['id'] ?>"
         data-default-peer-id="<?= $defaultChatBuddy ? (int)$defaultChatBuddy['id'] : 0 ?>"
         data-default-peer-name="<?= $defaultChatBuddy ? e((string)$defaultChatBuddy['full_name']) : '' ?>">

        <!-- Active Chat Tab & Popup Window -->
        <div class="fb-chat-tab-wrap" id="fb-active-chat-wrap" style="<?= $defaultChatBuddy ? '' : 'display:none;' ?>">
            <div class="fb-chat-window" id="fb-chat-window">
                <div class="fb-chat-win-hdr" id="fb-chat-win-hdr">
                    <a href="#" id="fb-chat-peer-link"><?= $defaultChatBuddy ? e((string)$defaultChatBuddy['full_name']) : 'Chat' ?></a>
                    <div>
                        <span id="fb-chat-minimize" title="Minimize" style="padding:0 5px;">_</span>
                        <span id="fb-chat-close" title="Close" style="padding:0 3px;">&times;</span>
                    </div>
                </div>
                <div class="fb-chat-messages" id="fb-chat-messages">
                    <div class="fb-muted">Loading conversation...</div>
                </div>
                <form class="fb-chat-input-box" id="fb-chat-form">
                    <input type="text" id="fb-chat-input" placeholder="Write a message and press Enter..." autocomplete="off">
                </form>
            </div>
            <button type="button" class="fb-chat-bar-btn" id="fb-chat-tab-btn">
                <span class="fb-online-dot"></span>
                <span id="fb-chat-tab-label"><?= $defaultChatBuddy ? e((string)$defaultChatBuddy['full_name']) : 'Chat' ?></span>
                <span>💬</span>
            </button>
        </div>

        <!-- Online Friends Roster Drawer ("Chat (17)") -->
        <div class="fb-chat-tab-wrap">
            <div class="fb-chat-roster" id="fb-chat-roster">
                <div class="fb-chat-win-hdr" id="fb-roster-hdr">
                    <span>Friends Online (<?= count($chatFriends) ?>)</span>
                    <span>_</span>
                </div>
                <div class="fb-chat-roster-list">
                    <?php if (empty($chatFriends)): ?>
                        <div style="padding:10px; color:#777;">Add friends to chat live!</div>
                    <?php else: ?>
                        <?php foreach ($chatFriends as $cf): ?>
                            <div class="fb-chat-roster-item js-open-chat"
                                 data-user-id="<?= (int)$cf['id'] ?>"
                                 data-user-name="<?= e((string)$cf['full_name']) ?>">
                                <span class="fb-chat-roster-user">
                                    <img src="<?= e(tf_avatar_url($cf)) ?>" alt="">
                                    <span><?= e((string)$cf['full_name']) ?></span>
                                </span>
                                <span class="fb-online-dot"></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <button type="button" class="fb-chat-bar-btn" id="fb-roster-btn">
                <span>👤</span><span class="fb-online-dot"></span>
                <span>Chat (<?= count($chatFriends) ?>)</span>
            </button>
        </div>
    </div>
<?php elseif (empty($isLandingPage)): ?>
    </div>
<?php endif; ?>

<footer class="fb-footer">
    <div>Facebook &copy; 2011 &middot; Classic 3-Column PHP + PostgreSQL Edition</div>
    <div class="fb-footer-links">
        <a href="about.php">About</a>
        <a href="ads.php">Advertising</a>
        <a href="pages.php">Pages</a>
        <a href="find_friends.php">Find Friends</a>
        <a href="privacy.php">Privacy</a>
        <a href="terms.php">Terms</a>
        <a href="faq.php">Help</a>
    </div>
</footer>

<script src="assets/js/fb2011.js?v=3"></script>
</body>
</html>
