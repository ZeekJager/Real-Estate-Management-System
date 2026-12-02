<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $from_user_id = require_login();
    $user = current_user_row($connection);

    $to_user_id = (int) ($_GET['to_user_id'] ?? 0);
    $partner = $to_user_id && $to_user_id !== $from_user_id
        ? mysqli_fetch_assoc(mysqli_execute_query($connection, 'SELECT user_id, user_name, user_image, user_online FROM user_table WHERE user_id = ?', [$to_user_id]))
        : null;

    // Everyone you have talked to, newest conversation first, with the last message.
    $contacts = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT u.user_id, u.user_name, u.user_image, u.user_online, c.message
           FROM (SELECT IF(from_user_id = ?, to_user_id, from_user_id) AS other_id, MAX(id) AS last_id
                   FROM chat_table
                  WHERE from_user_id = ? OR to_user_id = ?
                  GROUP BY other_id) t
           JOIN chat_table c ON c.id = t.last_id
           JOIN user_table u ON u.user_id = t.other_id
          ORDER BY t.last_id DESC',
        [$from_user_id, $from_user_id, $from_user_id]
    ), MYSQLI_ASSOC);

    $messages = $partner ? mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT from_user_id, message FROM chat_table
          WHERE (from_user_id = ? AND to_user_id = ?) OR (from_user_id = ? AND to_user_id = ?)
          ORDER BY id ASC',
        [$from_user_id, $to_user_id, $to_user_id, $from_user_id]
    ), MYSQLI_ASSOC) : [];

    page_head($partner ? 'Chat with ' . $partner['user_name'] : 'Messages');
    site_header('', $user, true);
?>
<main id="main" class="container">
    <h1 class="sr-only">Messages</h1>
    <div class="chat" data-reveal="zoom">
        <nav class="chat__list" aria-label="Conversations">
            <div class="chat__head"><strong>Messages</strong></div>
            <?php if ($partner && !in_array($partner['user_id'], array_column($contacts, 'user_id'))): ?>
                <a class="chat__contact" aria-current="page" href="?to_user_id=<?= (int) $partner['user_id'] ?>">
                    <img src="<?= e(upload_url($partner['user_image'], 'user_profile_icon.png')) ?>" alt="" width="42" height="42">
                    <div><strong><?= e($partner['user_name']) ?></strong><small>New conversation</small></div>
                </a>
            <?php endif; ?>
            <?php foreach ($contacts as $contact): ?>
                <a class="chat__contact" href="?to_user_id=<?= (int) $contact['user_id'] ?>"<?= $partner && (int) $contact['user_id'] === (int) $partner['user_id'] ? ' aria-current="page"' : '' ?>>
                    <img src="<?= e(upload_url($contact['user_image'], 'user_profile_icon.png')) ?>" alt="" width="42" height="42" loading="lazy">
                    <div>
                        <strong><?= e($contact['user_name']) ?></strong><?php if ($contact['user_online']): ?> <i class="fa-solid fa-circle accent" style="font-size: .45rem;" aria-label="online"></i><?php endif; ?>
                        <small><?= e($contact['message']) ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
            <?php if (!$contacts && !$partner): ?>
                <p class="muted" style="padding: 18px;">No conversations yet. Message an owner from any listing.</p>
            <?php endif; ?>
        </nav>

        <section class="chat__window" aria-label="Conversation">
            <?php if ($partner): ?>
                <div class="chat__head person">
                    <img src="<?= e(upload_url($partner['user_image'], 'user_profile_icon.png')) ?>" alt="" width="56" height="56" style="width: 40px; height: 40px;">
                    <div>
                        <strong><a href="<?= e(app_url('html/view_page/profile_view_page.php?user_id=' . (int) $partner['user_id'])) ?>"><?= e($partner['user_name']) ?></a></strong>
                        <span class="muted" style="font-size: .8rem;"><?= $partner['user_online'] ? 'Online' : 'Offline' ?></span>
                    </div>
                </div>
                <div class="chat__messages" id="messages" aria-live="polite">
                    <?php foreach ($messages as $message): ?>
                        <div class="bubble<?= (int) $message['from_user_id'] === $from_user_id ? ' bubble--me' : '' ?>"><?= e($message['message']) ?></div>
                    <?php endforeach; ?>
                    <?php if (!$messages): ?><p class="muted" style="margin: auto;">Say hello to <?= e($partner['user_name']) ?>.</p><?php endif; ?>
                </div>
                <form class="chat__form" action="<?= e(app_url('php/view_page/chat_message_recording.php?to_user_id=' . (int) $partner['user_id'])) ?>" method="post"><?= csrf_field() ?>
                    <label class="sr-only" for="message">Message</label>
                    <input class="input" id="message" type="text" name="message" maxlength="1000" placeholder="Write a message…" autocomplete="off" required autofocus>
                    <button class="btn btn--plain" type="submit" name="send">Send</button>
                </form>
                <script>document.getElementById("messages").scrollTop = 1e9;</script>
            <?php else: ?>
                <div class="empty-state" style="margin: auto; border: 0;"><i class="fa-regular fa-comments" aria-hidden="true"></i><p>Choose a conversation.</p></div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php page_end(); ?>
