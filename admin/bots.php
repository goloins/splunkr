<?php
/*
    admin/bots.php - manage bot allow/block rules.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/bots'));
    exit;
}

require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $allowed = isset($_POST['allowed']) ? 1 : 0;
        $result = upsert_bot_rule(trim($_POST['pattern'] ?? ''), $allowed, trim($_POST['reason'] ?? ''));
        if (!$result['ok']) {
            $errors[] = $result['error'];
        }
    } elseif ($action === 'delete') {
        delete_bot_rule((int) ($_POST['id'] ?? 0));
    }
}

$rules = fetch_bot_rules();
$page_title = 'bot rules';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>bot rules</h2>
<div class="admin-panel">
    <p class="admin-note">allow good crawlers like googlebot and archivebot. block bad scrapers by pattern.</p>

    <?php if ($errors): ?>
    <div class="form-errors"><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/admin/bots" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add"/>
        <div class="form-block"><label for="pattern">pattern</label><input type="text" id="pattern" name="pattern" maxlength="255" required/></div>
        <div class="form-block"><label for="reason">reason</label><input type="text" id="reason" name="reason" maxlength="255"/></div>
        <div class="form-block admin-inline"><label><input type="checkbox" name="allowed" checked/> allowed bot</label></div>
        <div class="form-block"><button type="submit" class="btn">save rule</button></div>
    </form>

    <table class="admin-table">
        <thead><tr><th>pattern</th><th>type</th><th>reason</th><th>actions</th></tr></thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
        <tr>
            <td><?php echo htmlspecialchars($rule['pattern']); ?></td>
            <td><?php echo ((int) $rule['allowed']) ? 'allow' : 'block'; ?></td>
            <td><?php echo htmlspecialchars($rule['reason']); ?></td>
            <td>
                <form method="post" action="<?php echo SITE_URL; ?>/admin/bots" class="admin-inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete"/>
                    <input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>"/>
                    <button type="submit" class="tool" onclick="return confirm('Delete this bot rule?');">delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>