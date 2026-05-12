<?php
/*
    admin/domains.php - manage banned submission domains.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/domains'));
    exit;
}

require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $result = ban_domain(trim($_POST['domain'] ?? ''), trim($_POST['reason'] ?? ''));
        if (!$result['ok']) {
            $errors[] = $result['error'];
        }
    } elseif ($action === 'delete') {
        unban_domain(trim($_POST['domain'] ?? ''));
    }
}

$rules = fetch_banned_domains();
$page_title = 'banned domains';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>banned domains</h2>
<div class="admin-panel">
    <p class="admin-note">block submission URLs by host name. domains are normalized by stripping scheme, paths, and <code>www.</code>.</p>

    <?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/admin/domains" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add"/>
        <div class="form-block"><label for="domain">domain</label><input type="text" id="domain" name="domain" maxlength="253" required/></div>
        <div class="form-block"><label for="reason">reason</label><input type="text" id="reason" name="reason" maxlength="255"/></div>
        <div class="form-block"><button type="submit" class="btn">ban domain</button></div>
    </form>

    <table class="admin-table">
        <thead><tr><th>domain</th><th>reason</th><th>actions</th></tr></thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
        <tr>
            <td><?php echo htmlspecialchars($rule['domain']); ?></td>
            <td><?php echo htmlspecialchars($rule['reason']); ?></td>
            <td>
                <form method="post" action="<?php echo SITE_URL; ?>/admin/domains" class="admin-inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete"/>
                    <input type="hidden" name="domain" value="<?php echo htmlspecialchars($rule['domain']); ?>"/>
                    <button type="submit" class="tool" onclick="return confirm('Remove this banned domain?');">remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>