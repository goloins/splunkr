<?php
/*
    admin/modqueue.php - placeholder moderation queue.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/modqueue'));
    exit;
}

require_admin();

$page_title = 'moderation queue';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>moderation queue</h2>

<div class="admin-panel">
    <p class="admin-note">planned: review flagged submissions and comments here.</p>
    <p class="admin-muted">wordfilter management is live in <a href="<?php echo SITE_URL; ?>/admin/wordfilter">/admin/wordfilter</a>.</p>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>