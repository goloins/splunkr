<?php
/*
    admin/wordfilter.php - database word filter management.
*/

include_once dirname(__DIR__) . '/config.php';
include_once dirname(__DIR__) . '/auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/admin/wordfilter'));
    exit;
}

require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $should_redirect = true;

    if ($action === 'add') {
        $phrase = trim($_POST['phrase'] ?? '');
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $result = add_wordfilter_rule($phrase, $enabled);
        if (!$result['ok']) {
            $errors[] = $result['error'];
            $should_redirect = false;
        }
    } elseif ($action === 'toggle') {
        toggle_wordfilter_rule((int) ($_POST['id'] ?? 0), isset($_POST['enabled']) ? 1 : 0);
    } elseif ($action === 'delete') {
        delete_wordfilter_rule((int) ($_POST['id'] ?? 0));
    }

    if ($should_redirect) {
        header('Location: ' . SITE_URL . '/admin/wordfilter');
        exit;
    }
}

$rules = fetch_wordfilter_rules();

$page_title = 'wordfilter admin';
include dirname(__DIR__) . '/includes/header.php';
?>

<h2>wordfilter</h2>

<div class="admin-panel">
    <p class="admin-note">manage blocked phrases from the database. matching is case-insensitive and checks titles, descriptions, and comments.</p>

    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/admin/wordfilter" class="admin-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add"/>
        <div class="form-block">
            <label for="phrase">blocked phrase</label>
            <input type="text" id="phrase" name="phrase" maxlength="255" required/>
        </div>
        <div class="form-block admin-inline">
            <label><input type="checkbox" name="enabled" checked/> enabled</label>
        </div>
        <div class="form-block">
            <button type="submit" class="btn">add phrase</button>
        </div>
    </form>

    <h3>current rules</h3>
    <?php if (empty($rules)): ?>
        <p class="admin-muted">no phrases are configured yet.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>phrase</th>
                <th>state</th>
                <th>actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rules as $rule): ?>
            <tr>
                <td><?php echo htmlspecialchars($rule['phrase']); ?></td>
                <td><?php echo ((int) $rule['enabled']) ? 'enabled' : 'disabled'; ?></td>
                <td>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/wordfilter" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>"/>
                        <?php if ((int) $rule['enabled']): ?>
                            <input type="hidden" name="action" value="toggle"/>
                            <input type="hidden" name="enabled" value="0"/>
                            <button type="submit" class="tool">disable</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="toggle"/>
                            <input type="hidden" name="enabled" value="1"/>
                            <button type="submit" class="tool">enable</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" action="<?php echo SITE_URL; ?>/admin/wordfilter" class="admin-inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete"/>
                        <input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>"/>
                        <button type="submit" class="tool" onclick="return confirm('Delete this wordfilter rule?');">delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>