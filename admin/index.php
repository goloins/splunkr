<?php
/*
    admin/index.php - admin dashboard.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin'));
    exit;
}

require_admin();

$page_title = 'admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>admin</h2>

<div class="admin-panel">
    <p class="admin-note">this area is only visible to admins.</p>
    <ul class="admin-actions">
        <li><a href="<?php echo SITE_URL; ?>/admin/wordfilter">manage wordfilter</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/modqueue">moderation queue</a> <span class="admin-muted">(planned)</span></li>
    </ul>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>