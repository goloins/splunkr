<?php
/*
    admin/users.php - manage banned users.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/users'));
    exit;
}

require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $result = ban_user_by_username(trim($_POST['username'] ?? ''), trim($_POST['reason'] ?? ''));
        if (!$result['ok']) {
            $errors[] = $result['error'];
        }
    } elseif ($action === 'delete') {
        $user = find_user_by_username(trim($_POST['username'] ?? ''));
        if ($user) {
            unban_user_by_id((int) $user['id']);
        }
    }
}

$rules = fetch_banned_users();
$page_title = 'banned users';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>banned users</h2>
<div class="admin-panel">
    <p class="admin-note">ban by username. login is denied and existing sessions are blocked from write actions.</p>

    <?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/admin/users" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add"/>
        <div class="form-block"><label for="username">username</label><input type="text" id="username" name="username" maxlength="30" required/></div>
        <div class="form-block"><label for="reason">reason</label><input type="text" id="reason" name="reason" maxlength="255"/></div>
        <div class="form-block"><button type="submit" class="btn">ban user</button></div>
    </form>

    <table class="admin-table">
        <thead><tr><th>user</th><th>reason</th><th>actions</th></tr></thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
        <tr>
            <td><?php echo htmlspecialchars($rule['username']); ?></td>
            <td><?php echo htmlspecialchars($rule['reason']); ?></td>
            <td>
                <form method="post" action="<?php echo SITE_URL; ?>/admin/users" class="admin-inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete"/>
                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($rule['username']); ?>"/>
                    <button type="submit" class="tool" onclick="return confirm('Unban this user?');">unban</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>