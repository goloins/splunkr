<?php
/*
    admin/suspicious.php - suspicious phrase config + suspicious queue.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/suspicious'));
    exit;
}

require_admin();

$errors = [];
$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'dismissed', 'acted'], true)) {
    $status = 'pending';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_rule') {
        $phrase = trim($_POST['phrase'] ?? '');
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $result = add_suspicious_rule($phrase, $enabled);
        if (!$result['ok']) {
            $errors[] = $result['error'];
        }
    } elseif ($action === 'toggle_rule') {
        toggle_suspicious_rule((int) ($_POST['id'] ?? 0), isset($_POST['enabled']) ? 1 : 0);
    } elseif ($action === 'delete_rule') {
        delete_suspicious_rule((int) ($_POST['id'] ?? 0));
    } elseif ($action === 'review_item') {
        $id = (int) ($_POST['id'] ?? 0);
        $new_status = $_POST['new_status'] ?? '';
        if ($id > 0 && in_array($new_status, ['dismissed', 'acted'], true)) {
            review_moderation_item($id, $new_status, (int) current_user()['id']);
        }
    } elseif (in_array($action, ['ban_user', 'ban_ip', 'ban_domain'], true)) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $result = apply_moderation_quick_action($id, $action, (int) current_user()['id']);
            if (!$result['ok']) {
                $errors[] = $result['error'];
            }
        }
    }

    if (empty($errors)) {
        header('Location: ' . SITE_URL . '/admin/suspicious?status=' . urlencode($status));
        exit;
    }
}

$rules = fetch_suspicious_rules();
$items = fetch_moderation_items('suspicious', $status, 300);

$page_title = 'suspicious queue';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>suspicious queue</h2>

<div class="admin-panel">
    <p class="admin-note">manage suspicious phrase heuristics and review matched submissions/comments.</p>

    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <h3>suspicious phrases</h3>
    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add_rule"/>
        <div class="form-block"><label for="phrase">phrase</label><input type="text" id="phrase" name="phrase" maxlength="255" required/></div>
        <div class="form-block admin-inline"><label><input type="checkbox" name="enabled" checked/> enabled</label></div>
        <div class="form-block"><button type="submit" class="btn">add phrase</button></div>
    </form>

    <?php if (empty($rules)): ?>
        <p class="admin-muted">no suspicious phrases configured yet.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr><th>phrase</th><th>state</th><th>actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
            <tr>
                <td><?php echo htmlspecialchars($rule['phrase']); ?></td>
                <td><?php echo ((int) $rule['enabled']) ? 'enabled' : 'disabled'; ?></td>
                <td>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="toggle_rule"/>
                        <input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>"/>
                        <?php if ((int) $rule['enabled']): ?>
                        <input type="hidden" name="enabled" value="0"/>
                        <button type="submit" class="tool">disable</button>
                        <?php else: ?>
                        <input type="hidden" name="enabled" value="1"/>
                        <button type="submit" class="tool">enable</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_rule"/>
                        <input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>"/>
                        <button type="submit" class="tool" onclick="return confirm('Delete this suspicious phrase?');">delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3>queue items</h3>
    <div class="tab-nav">
        <a class="<?php echo $status === 'pending' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/suspicious?status=pending">pending</a>
        <a class="<?php echo $status === 'dismissed' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/suspicious?status=dismissed">dismissed</a>
        <a class="<?php echo $status === 'acted' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/suspicious?status=acted">acted</a>
    </div>

    <?php if (empty($items)): ?>
        <p class="admin-muted">no suspicious queue items in this state.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr><th>when</th><th>type</th><th>who/ip</th><th>reason</th><th>content</th><th>actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['created_at']); ?></td>
                <td><?php echo htmlspecialchars($item['item_type']); ?><?php if (!empty($item['item_id'])): ?><br/><span class="admin-muted">id #<?php echo (int) $item['item_id']; ?></span><?php endif; ?></td>
                <td><?php echo htmlspecialchars($item['username'] ?: 'guest'); ?><br/><span class="admin-muted"><?php echo htmlspecialchars($item['ip_address'] ?: '-'); ?></span></td>
                <td><?php echo htmlspecialchars($item['reason_text']); ?></td>
                <td><div class="admin-excerpt"><?php echo nl2br(htmlspecialchars((string) ($item['content_excerpt'] ?? ''))); ?></div></td>
                <td>
                    <?php if ($status === 'pending'): ?>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_item"/>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="new_status" value="dismissed"/>
                        <button type="submit" class="tool">dismiss</button>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="review_item"/>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="new_status" value="acted"/>
                        <button type="submit" class="tool">mark acted</button>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="action" value="ban_user"/>
                        <button type="submit" class="tool" onclick="return confirm('Ban user from this queue item?');">ban user</button>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="action" value="ban_ip"/>
                        <button type="submit" class="tool" onclick="return confirm('Ban IP from this queue item?');">ban ip</button>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/suspicious?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="action" value="ban_domain"/>
                        <button type="submit" class="tool" onclick="return confirm('Ban domain from this queue item?');">ban domain</button>
                    </form>
                    <?php else: ?>
                    <span class="admin-muted">reviewed by <?php echo htmlspecialchars($item['reviewed_by_username'] ?: 'n/a'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>