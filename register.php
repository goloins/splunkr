<?php
/*
    register.php - new account creation.
*/

include_once 'config.php';
include_once 'auth.php';

if (is_logged_in()) {
    header('Location: ' . SITE_URL . '/');
    exit;
}

$errors = [];
$form   = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['username'] = trim($_POST['username'] ?? '');
    $form['email']    = trim($_POST['email']    ?? '');
    $password         = $_POST['password']      ?? '';

    if ($form['username'] === '' || strlen($form['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    } elseif (strlen($form['username']) > 30) {
        $errors[] = 'Username must be 30 characters or fewer.';
    } elseif (!preg_match('/^[a-zA-Z0-9_\-]+$/', $form['username'])) {
        $errors[] = 'Username may only contain letters, numbers, underscores, and hyphens.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (empty($errors)) {
        $result = register_user($form['username'], $form['email'], $password);
        if ($result['ok']) {
            header('Location: ' . SITE_URL . '/');
            exit;
        }
        $errors[] = $result['error'];
    }
}

$page_title = 'register';
include 'includes/header.php';
?>

<div class="form-page">
    <h2>create an account</h2>

    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/register">
        <?php echo csrf_field(); ?>

        <div class="form-block">
            <label for="username">username</label>
            <input type="text" id="username" name="username" maxlength="30" required
                   value="<?php echo htmlspecialchars($form['username']); ?>"/>
        </div>

        <div class="form-block">
            <label for="email">email</label>
            <input type="email" id="email" name="email" maxlength="190" required
                   value="<?php echo htmlspecialchars($form['email']); ?>"/>
        </div>

        <div class="form-block">
            <label for="password">password <span class="hint">(8 characters minimum)</span></label>
            <input type="password" id="password" name="password" required/>
        </div>

        <div class="form-block">
            <button type="submit" class="btn">register</button>
        </div>
    </form>

    <p class="form-note">already have an account? <a href="<?php echo SITE_URL; ?>/login">log in</a>.</p>
</div>

<?php include 'includes/footer.php'; ?>
