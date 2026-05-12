<?php
/*
    item.php - individual story page with comment thread.
*/

include_once 'config.php';
include_once 'auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(404);
    $page_title = 'not found';
    include 'includes/header.php';
    echo '<p>Story not found.</p>';
    include 'includes/footer.php';
    exit;
}

// fetch the story
$stmt = $pdo->prepare('SELECT * FROM submissions WHERE id = :id LIMIT 1');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
    $page_title = 'not found';
    include 'includes/header.php';
    echo '<p>Story not found.</p>';
    include 'includes/footer.php';
    exit;
}

$author    = resolve_username($item['submitted_by']);
$comments  = fetch_comments($id);
$comment_count = count($comments);

// ---- handle comment POST ----
$comment_errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    require_csrf();
    $action_block = get_action_block_reason('comment');
    if ($action_block !== null) {
        $comment_errors[] = $action_block;
        enqueue_moderation_item(
            'mod',
            'comment_attempt',
            null,
            'blocked_comment',
            $action_block,
            (string) ($_POST['comment'] ?? ''),
            ['submission_id' => $id, 'domain' => normalize_domain_from_input((string) $item['url'])]
        );
    }
    $content = trim($_POST['comment'] ?? '');
    if ($content === '') {
        $comment_errors[] = 'Comment cannot be empty.';
    } elseif (mb_strlen($content) > 3000) {
        $comment_errors[] = 'Comment is too long (max 3000 characters).';
    } elseif (check_wordfilter($content)) {
        $comment_errors[] = 'Your comment contains prohibited content.';
    } else {
        add_comment($id, current_user()['id'], $content);
        $new_comment_id = (int) $pdo->lastInsertId();
        $suspicious_hits = find_suspicious_hits($content);
        if (!empty($suspicious_hits)) {
            enqueue_moderation_item(
                'suspicious',
                'comment',
                $new_comment_id,
                'suspicious_comment',
                'Comment matched suspicious phrase(s): ' . implode(', ', $suspicious_hits),
                $content,
                ['hits' => $suspicious_hits, 'submission_id' => $id, 'domain' => normalize_domain_from_input((string) $item['url'])]
            );
        }
        header('Location: ' . SITE_URL . '/item/' . $id . '#comments');
        exit;
    }
}

// ---- pick shade for vibe badge ----
$votes = (int) $item['votes'];
if     ($votes >= 500) $shade = 5;
elseif ($votes >= 100) $shade = 4;
elseif ($votes >=  50) $shade = 3;
elseif ($votes >=  10) $shade = 2;
else                   $shade = 1;

// ---- has the current user already vibed this? ----
$user_vibed = false;
$is_saved   = false;
if (is_logged_in()) {
    $chk = $pdo->prepare('SELECT 1 FROM votes WHERE submission_id = :sid AND user_id = :uid LIMIT 1');
    $chk->bindValue(':sid', $id, PDO::PARAM_INT);
    $chk->bindValue(':uid', current_user()['id'], PDO::PARAM_INT);
    $chk->execute();
    $user_vibed = (bool) $chk->fetchColumn();
    $is_saved   = is_saved($id, current_user()['id']);
}

$page_title = htmlspecialchars($item['title']);
include 'includes/header.php';
// emit CSRF meta so vibe.js can read it without a form
echo '<meta name="csrf-token" content="' . htmlspecialchars(generate_csrf_token()) . '">';
?>

<div class="news-summary news-full" id="enclosure<?php echo $id; ?>">
    <ul class="news-vibe">
        <li class="vibe-count shade-<?php echo $shade; ?>" id="main<?php echo $id; ?>">
            <a href="<?php echo SITE_URL; ?>/item/<?php echo $id; ?>" id="vibes<?php echo $id; ?>">
                <strong id="vibes-strong-<?php echo $id; ?>"><?php echo $votes; ?></strong>
                vibes
            </a>
        </li>
        <li class="vibe-it" id="diglink<?php echo $id; ?>">
            <?php if (!is_logged_in()): ?>
                <a href="<?php echo SITE_URL; ?>/login">vibe it</a>
            <?php elseif ($user_vibed): ?>
                <span class="already-vibed">vibed!</span>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/vote/<?php echo $id; ?>"
                   onclick="vibeUp(<?php echo $id; ?>, <?php echo $shade; ?>); return false;">vibe it</a>
                <!-- no-JS fallback form -->
                <form id="vibeform<?php echo $id; ?>" method="post"
                      action="<?php echo SITE_URL; ?>/vote/<?php echo $id; ?>" style="display:none">
                    <?php echo csrf_field(); ?>
                </form>
            <?php endif; ?>
        </li>
    </ul>

    <div class="news-body">
        <h2><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['title']); ?></a></h2>
        <p class="news-submitted">
            submitted by
            <a href="<?php echo SITE_URL . '/users/' . rawurlencode($author); ?>"><?php echo htmlspecialchars($author); ?></a>
            on <?php echo htmlspecialchars($item['created_at']); ?>
            &mdash;
            <span class="tool">category: <a href="<?php echo SITE_URL . '/category/' . $item['category']; ?>"><?php echo htmlspecialchars(resolve_category_name($item['category'])); ?></a></span>
        </p>
        <?php if ($item['description'] !== ''): ?>
        <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
        <?php endif; ?>
        <div class="news-details">
            <a href="#comments" class="tool comments"><?php echo $comment_count; ?> comment<?php echo $comment_count !== 1 ? 's' : ''; ?></a>
            <a href="<?php echo htmlspecialchars($item['url']); ?>" class="tool" rel="nofollow noopener">visit link &rarr;</a>
            <?php if (is_logged_in()): ?>
            <form method="post" action="<?php echo SITE_URL . '/save/' . $id; ?>" style="display:inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="back" value="/item/<?php echo $id; ?>"/>
                <button type="submit" class="tool"><?php echo $is_saved ? 'unsave' : 'save'; ?></button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== comments ===== -->
<div id="comments">
    <h2><?php echo $comment_count; ?> comment<?php echo $comment_count !== 1 ? 's' : ''; ?></h2>

    <div id="comments-list">
    <?php foreach ($comments as $c): ?>
        <div class="comment" id="comment<?php echo (int) $c['id']; ?>">
            <p class="comment-info">
                <span class="comment-author">
                    <?php echo htmlspecialchars(resolve_username($c['user_id'])); ?>
                </span>
                &mdash; <?php echo htmlspecialchars($c['created_at']); ?>
            </p>
            <div class="comment-body">
                <?php echo render_comment($c['content']); ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($comments)): ?>
        <p style="color:#888;font-size:90%">no comments yet — be the first!</p>
    <?php endif; ?>
    </div>

    <div id="add-comment">
        <?php if (is_logged_in()): ?>
        <h3>add a comment</h3>
        <?php if ($comment_errors): ?>
        <div class="form-errors"><ul>
            <?php foreach ($comment_errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
        </ul></div>
        <?php endif; ?>
        <form method="post" action="<?php echo SITE_URL; ?>/item/<?php echo $id; ?>#add-comment">
            <?php echo csrf_field(); ?>
            <div class="form-block">
                <label for="comment">your comment</label>
                <textarea id="comment" name="comment" maxlength="3000"></textarea>
            </div>
            <div class="form-block">
                <button type="submit" class="btn">post comment</button>
            </div>
        </form>
        <?php else: ?>
        <p class="login-prompt">
            <a href="<?php echo SITE_URL; ?>/login">log in</a> or
            <a href="<?php echo SITE_URL; ?>/register">register</a> to leave a comment.
        </p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
