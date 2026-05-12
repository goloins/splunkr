<?php
/*
    admin/modqueue.php - moderation queue review UI.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/modqueue'));
    exit;
}

require_admin();

$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['pending', 'dismissed', 'acted'], true)) {
    $status = 'pending';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && in_array($action, ['dismissed', 'acted'], true)) {
        review_moderation_item($id, $action, (int) current_user()['id']);
    }
    header('Location: ' . SITE_URL . '/admin/modqueue?status=' . urlencode($status));
    exit;
}

$items = fetch_moderation_items('mod', $status, 300);

$page_title = 'moderation queue';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>moderation queue</h2>

<div class="admin-panel">
    <p class="admin-note">review policy-blocked write attempts and moderation events.</p>

    <div class="tab-nav">
        <a class="<?php echo $status === 'pending' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/modqueue?status=pending">pending</a>
        <a class="<?php echo $status === 'dismissed' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/modqueue?status=dismissed">dismissed</a>
        <a class="<?php echo $status === 'acted' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/modqueue?status=acted">acted</a>
    </div>

    <?php if (empty($items)): ?>
        <p class="admin-muted">no items in this queue state.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>when</th>
                <th>type</th>
                <th>who/ip</th>
                <th>reason</th>
                <th>content</th>
                <th>actions</th>
            </tr>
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
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/modqueue?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="action" value="dismissed"/>
                        <button type="submit" class="tool">dismiss</button>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/modqueue?status=<?php echo urlencode($status); ?>" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>"/>
                        <input type="hidden" name="action" value="acted"/>
                        <button type="submit" class="tool">mark acted</button>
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