<?php
/*
    admin/ips.php - manage IP bans.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/ips'));
    exit;
}

require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $result = ban_ip_address(trim($_POST['ip_address'] ?? ''), trim($_POST['reason'] ?? ''));
        if (!$result['ok']) {
            $errors[] = $result['error'];
        }
    } elseif ($action === 'delete') {
        unban_ip_address(trim($_POST['ip_address'] ?? ''));
    }
}

$rules = fetch_banned_ips();
$page_title = 'ip bans';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>ip bans</h2>
<div class="admin-panel">
    <p class="admin-note">use this for obvious abuse and repeat spam sources.</p>

    <?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/admin/ips" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add"/>
        <div class="form-block"><label for="ip_address">ip address</label><input type="text" id="ip_address" name="ip_address" maxlength="45" required/></div>
        <div class="form-block"><label for="reason">reason</label><input type="text" id="reason" name="reason" maxlength="255"/></div>
        <div class="form-block"><button type="submit" class="btn">ban ip</button></div>
    </form>

    <table class="admin-table">
        <thead><tr><th>ip</th><th>reason</th><th>actions</th></tr></thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
        <tr>
            <td><?php echo htmlspecialchars($rule['ip_address']); ?></td>
            <td><?php echo htmlspecialchars($rule['reason']); ?></td>
            <td>
                <form method="post" action="<?php echo SITE_URL; ?>/admin/ips" class="admin-inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete"/>
                    <input type="hidden" name="ip_address" value="<?php echo htmlspecialchars($rule['ip_address']); ?>"/>
                    <button type="submit" class="tool" onclick="return confirm('Remove this IP ban?');">remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>