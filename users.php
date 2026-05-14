<?php
/*
    users.php - public user profile page.
    Route: /users/{username}
*/

include_once 'config.php';
include_once 'auth.php';

// username comes from .htaccess rewrite; strip any residual unsafe chars
$username = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['username'] ?? '');

if ($username === '') {
    http_response_code(404);
    $page_title = 'user not found';
    include 'includes/header.php';
    echo '<p>User not found.</p>';
    include 'includes/footer.php';
    exit;
}

$profile_user = find_user_by_username($username);

if (!$profile_user) {
    http_response_code(404);
    $page_title = 'user not found';
    include 'includes/header.php';
    echo '<p>No user named &ldquo;' . htmlspecialchars($username) . '&rdquo; exists.</p>';
    include 'includes/footer.php';
    exit;
}

$stats = fetch_user_stats($profile_user['id']);
$items = fetch_user_submissions($username);

$is_own_profile = is_logged_in() && current_user()['id'] === (int) $profile_user['id'];
$invite_notice = '';
$invite_error = '';
$invite_code = null;

if ($is_own_profile && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'generate_invite') {
        $invite_result = create_invite_code_for_user((int) $profile_user['id']);
        if ($invite_result['ok']) {
            $invite_code = $invite_result['code'];
            $invite_notice = !empty($invite_result['existing'])
                ? 'you already had an invite code for this month.'
                : 'invite code generated.';
        } else {
            $invite_error = $invite_result['error'];
        }
    }
}

$current_invite = $is_own_profile ? fetch_current_invite_code_for_user((int) $profile_user['id']) : null;

$page_title = htmlspecialchars($profile_user['username']) . '\'s profile';

// inject per-user RSS <link> before header outputs <head> close
// We do this by setting a variable the header template checks.
$extra_head = '<link rel="alternate" type="application/rss+xml"'
    . ' title="' . htmlspecialchars(SITE_NAME . ': submissions by ' . $profile_user['username']) . '"'
    . ' href="' . htmlspecialchars(SITE_URL . '/rss/user/' . rawurlencode($profile_user['username'])) . '"/>';

include 'includes/header.php';
echo '<meta name="csrf-token" content="' . htmlspecialchars(generate_csrf_token()) . '">';
?>

<!-- ===== profile header ===== -->
<div class="profile-header">
    <h2><?php echo htmlspecialchars($profile_user['username']); ?></h2>
    <p class="profile-meta">
        member since <?php echo htmlspecialchars(date('F j, Y', strtotime($profile_user['created_at']))); ?>
        &nbsp;&middot;&nbsp;
        <strong><?php echo (int) $stats['total_submissions']; ?></strong> submission<?php echo $stats['total_submissions'] != 1 ? 's' : ''; ?>
        &nbsp;&middot;&nbsp;
        <strong><?php echo (int) $stats['total_vibes_received']; ?></strong> vibe<?php echo $stats['total_vibes_received'] != 1 ? 's' : ''; ?> received
        &nbsp;&middot;&nbsp;
        <a class="rss-inline" href="<?php echo SITE_URL . '/rss/user/' . rawurlencode($profile_user['username']); ?>">&#187; rss</a>
    </p>
    <?php if ($is_own_profile): ?>
    <p class="profile-own-notice">this is your profile.</p>
    <?php endif; ?>
</div><!-- /.profile-header -->

<?php if ($is_own_profile): ?>
<div class="admin-panel">
    <h3>invite code</h3>
    <p class="admin-note">you can generate one invite code on your monthly anniversary. if you're an admin, you can generate one any time.</p>
    <?php if ($invite_notice): ?>
    <p class="admin-note"><?php echo htmlspecialchars($invite_notice); ?></p>
    <?php endif; ?>
    <?php if ($invite_error): ?>
    <div class="form-errors"><ul><li><?php echo htmlspecialchars($invite_error); ?></li></ul></div>
    <?php endif; ?>
    <?php if ($invite_code): ?>
    <p>Your invite code: <strong><?php echo htmlspecialchars($invite_code); ?></strong></p>
    <?php elseif ($current_invite): ?>
    <p>Your current invite code this month: <strong><?php echo htmlspecialchars($current_invite['code']); ?></strong></p>
    <?php endif; ?>
    <form method="post" action="<?php echo SITE_URL; ?>/users/<?php echo rawurlencode($profile_user['username']); ?>" class="admin-inline-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="generate_invite"/>
        <button type="submit" class="btn">generate invite code</button>
    </form>
</div>
<?php endif; ?>

<h2 class="profile-submissions-heading">submissions by <?php echo htmlspecialchars($profile_user['username']); ?></h2>

<?php if (empty($items)): ?>
    <p style="color:#888;font-size:90%;padding:14px 0">
        <?php echo $is_own_profile ? 'you haven\'t submitted anything yet. <a href="' . SITE_URL . '/submit">submit a link!</a>' : htmlspecialchars($profile_user['username']) . ' hasn\'t submitted anything yet.'; ?>
    </p>
<?php else:
    foreach ($items as $item):
        $votes = (int) $item['votes'];
        if     ($votes >= 500) $shade = 5;
        elseif ($votes >= 100) $shade = 4;
        elseif ($votes >=  50) $shade = 3;
        elseif ($votes >=  10) $shade = 2;
        else                   $shade = 1;

        $user_vibed = false;
        $is_saved   = false;
        if (is_logged_in()) {
            $chk = $pdo->prepare('SELECT 1 FROM votes WHERE submission_id = :sid AND user_id = :uid LIMIT 1');
            $chk->bindValue(':sid', (int) $item['id'], PDO::PARAM_INT);
            $chk->bindValue(':uid', current_user()['id'], PDO::PARAM_INT);
            $chk->execute();
            $user_vibed = (bool) $chk->fetchColumn();
            $is_saved   = is_saved((int) $item['id'], current_user()['id']);
        }
?>
<div class="news-summary" id="enclosure<?php echo (int) $item['id']; ?>">
    <ul class="news-vibe">
        <li class="vibe-count shade-<?php echo $shade; ?>" id="main<?php echo (int) $item['id']; ?>">
            <a href="<?php echo SITE_URL . '/item/' . (int) $item['id']; ?>" id="vibes<?php echo (int) $item['id']; ?>">
                <strong id="vibes-strong-<?php echo (int) $item['id']; ?>"><?php echo $votes; ?></strong>
                vibes
            </a>
        </li>
        <li class="vibe-it" id="diglink<?php echo (int) $item['id']; ?>">
            <?php if (!is_logged_in()): ?>
                <a href="<?php echo SITE_URL; ?>/login">vibe it</a>
            <?php elseif ($user_vibed): ?>
                <span class="already-vibed">vibed!</span>
            <?php else: ?>
                <a href="<?php echo SITE_URL . '/vote/' . (int) $item['id']; ?>"
                   onclick="vibeUp(<?php echo (int) $item['id']; ?>, <?php echo $shade; ?>); return false;">vibe it</a>
                <form id="vibeform<?php echo (int) $item['id']; ?>" method="post"
                      action="<?php echo SITE_URL . '/vote/' . (int) $item['id']; ?>" style="display:none">
                    <?php echo csrf_field(); ?>
                </form>
            <?php endif; ?>
        </li>
    </ul>

    <div class="news-body">
        <h3 id="title<?php echo (int) $item['id']; ?>">
            <a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['title']); ?></a>
        </h3>
        <p class="news-submitted">
            <?php echo htmlspecialchars($item['created_at']); ?>
            (<a href="<?php echo domain_page_url($item['url']); ?>" class="simple"
                title="show more stories from <?php echo htmlspecialchars(submission_domain_label($item['url'])); ?>">via <?php echo htmlspecialchars(submission_domain_label($item['url'])); ?></a>)
        </p>
        <?php if ($item['description'] !== ''): ?>
        <?php echo render_markup_summary($item['description']); ?>
        <?php endif; ?>
        <div class="news-details">
            <a href="<?php echo SITE_URL . '/item/' . (int) $item['id']; ?>" class="tool comments"><?php echo (int) count_submission_comments($item['id']); ?> comments</a>
            <span class="tool">category: <a href="<?php echo SITE_URL . '/category/' . rawurlencode($item['category']); ?>"><?php echo htmlspecialchars(resolve_category_name($item['category'])); ?></a></span>
            <?php if (is_logged_in()): ?>
            <form method="post" action="<?php echo SITE_URL . '/save/' . (int) $item['id']; ?>" style="display:inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="back" value="/users/<?php echo rawurlencode($profile_user['username']); ?>"/>
                <button type="submit" class="tool"><?php echo $is_saved ? 'unsave' : 'save'; ?></button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>

<?php include 'includes/footer.php'; ?>
