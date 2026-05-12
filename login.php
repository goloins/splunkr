<?php
/*
    login.php - user login.
*/

include_once 'config.php';
include_once 'auth.php';

if (is_logged_in()) {
    header('Location: ' . SITE_URL . '/');
    exit;
}

$errors = [];
$next   = $_GET['next'] ?? '/';
if (!str_starts_with($next, '/')) $next = '/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $usernameOrEmail = trim($_POST['username_or_email'] ?? '');
    $password        = $_POST['password'] ?? '';

    if ($usernameOrEmail === '' || $password === '') {
        $errors[] = 'Enter your username or email and password.';
    } else {
        $result = login_user($usernameOrEmail, $password);
        if ($result['ok']) {
            header('Location: ' . SITE_URL . $next);
            exit;
        }
        $errors[] = $result['error'];
    }
}

$page_title = 'login';
include 'includes/header.php';
?>

<div class="form-page">
    <h2>login</h2>

    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/login">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>"/>

        <div class="form-block">
            <label for="username_or_email">username or email</label>
            <input type="text" id="username_or_email" name="username_or_email"
                   autocomplete="username" required/>
        </div>

        <div class="form-block">
            <label for="password">password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required/>
        </div>

        <div class="form-block">
            <button type="submit" class="btn">log in</button>
        </div>
    </form>

    <p class="form-note">no account yet? <a href="<?php echo SITE_URL; ?>/register">register for free</a>.</p>
</div>

<?php include 'includes/footer.php'; ?>
