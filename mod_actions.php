<?php
/*
    mod_actions.php - public moderation action log.
*/

include_once 'config.php';
include_once 'auth.php';

$page_title = 'moderation actions';
$actions = fetch_public_mod_actions(300);

function render_mod_action_target(array $action): string {
    if ($action['target_type'] === 'user') {
        $name = (string) ($action['target_username'] ?? 'unknown');
        if ($name === '') {
            $name = 'unknown';
        }
        return 'user: ' . htmlspecialchars($name);
    }

    if ($action['target_type'] === 'ip') {
        $ip = (string) ($action['target_ip'] ?? '');
        if ($ip === '') {
            return 'ip: masked';
        }
        return 'ip: ' . htmlspecialchars(mask_ip_public($ip));
    }

    if ($action['target_type'] === 'domain') {
        $domain = (string) ($action['target_domain'] ?? '');
        if ($domain === '') {
            $domain = 'unknown';
        }
        return 'domain: ' . htmlspecialchars($domain);
    }

    return 'unknown target';
}

include 'includes/header.php';
?>

<h2>moderation actions</h2>

<div class="admin-panel">
    <p class="admin-note">
        We value transparency and accountability. This page shows recent moderation actions such as bans and unbans,
        including the stated reason and the moderator who performed the action.
    </p>
    <p class="admin-muted">
        Privacy note: IP addresses are partially masked on this public page.
    </p>

    <?php if (empty($actions)): ?>
        <p class="admin-muted">no moderation actions have been recorded yet.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>when</th>
                <th>action</th>
                <th>target</th>
                <th>reason</th>
                <th>moderator</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($actions as $action): ?>
            <tr>
                <td><?php echo htmlspecialchars($action['created_at']); ?></td>
                <td><?php echo htmlspecialchars(str_replace('_', ' ', (string) $action['action_type'])); ?></td>
                <td><?php echo render_mod_action_target($action); ?></td>
                <td><?php echo htmlspecialchars((string) $action['reason']); ?></td>
                <td><?php echo htmlspecialchars((string) ($action['moderator_username'] ?? 'unknown')); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
