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

$errors = [];
$invite_notice = '';
$invite_code = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_public_signup') {
        $enabled = isset($_POST['enabled']) ? '1' : '0';
        if (!set_site_setting('public_signup_enabled', $enabled)) {
            $errors[] = 'Unable to update the signup setting right now.';
        } else {
            $invite_notice = $enabled === '1' ? 'public signup has been enabled.' : 'public signup is now invite-only.';
        }
    } elseif ($action === 'generate_invite') {
        $result = create_invite_code_for_user((int) current_user()['id']);
        if ($result['ok']) {
            $invite_code = $result['code'];
            $invite_notice = !empty($result['existing'])
                ? 'you already had a code for this month.'
                : 'invite code generated.';
        } else {
            $errors[] = $result['error'];
        }
    }
}

$page_title = 'admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>admin</h2>

<div class="admin-panel">
    <p class="admin-note">this area is only visible to admins.</p>
    <?php if ($invite_notice): ?>
    <p class="admin-note"><?php echo htmlspecialchars($invite_notice); ?></p>
    <?php endif; ?>
    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <h3>registration</h3>
    <p class="admin-note">public signup is currently <?php echo is_public_signup_enabled() ? 'enabled' : 'disabled'; ?>.</p>
    <form method="post" action="<?php echo SITE_URL; ?>/admin" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="toggle_public_signup"/>
        <div class="form-block admin-inline">
            <label><input type="checkbox" name="enabled" <?php echo is_public_signup_enabled() ? 'checked' : ''; ?>/> public signup enabled</label>
        </div>
        <div class="form-block">
            <button type="submit" class="btn">save signup setting</button>
        </div>
    </form>

    <h3>invite code</h3>
    <p class="admin-note">admins can generate a new invite code whenever they need one.</p>
    <?php if ($invite_code): ?>
    <p>your invite code: <strong><?php echo htmlspecialchars($invite_code); ?></strong></p>
    <?php endif; ?>
    <form method="post" action="<?php echo SITE_URL; ?>/admin" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="generate_invite"/>
        <div class="form-block">
            <button type="submit" class="btn">generate invite code</button>
        </div>
    </form>

    <ul class="admin-actions">
        <li><a href="<?php echo SITE_URL; ?>/admin/wordfilter">manage wordfilter</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/suspicious">manage suspicious queue + phrases</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/domains">manage banned domains</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/users">manage banned users</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/ips">manage IP bans</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/bots">manage bot rules</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/modqueue">moderation queue</a></li>
    </ul>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>