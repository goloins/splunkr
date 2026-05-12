<?php

include_once 'config.php';
include_once 'auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = trim($_POST['username_or_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usernameOrEmail === '' || $password === '') {
        $errors[] = 'Enter your username/email and password.';
    } else {
        $result = login_user($usernameOrEmail, $password);
        if ($result['ok']) {
            header('Location: ' . SITE_URL . '/');
            exit;
        }
        $errors[] = $result['error'];
    }
}

?>
<div id="container">
    <div id="header">
        <h1><a href="<?php echo SITE_URL; ?>"><?php echo SITE_NAME; ?></a></h1>
        <ul>
            <li><a href="<?php echo SITE_URL; ?>">home</a></li>
            <li><a href="<?php echo SITE_URL; ?>/register">register</a></li>
        </ul>
    </div>

    <h2>login</h2>

    <?php foreach ($errors as $error): ?>
        <p><strong><?php echo htmlspecialchars($error); ?></strong></p>
    <?php endforeach; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/login">
        <p>
            <label for="username_or_email">username or email</label><br/>
            <input type="text" id="username_or_email" name="username_or_email" required>
        </p>
        <p>
            <label for="password">password</label><br/>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <button type="submit">log in</button>
        </p>
    </form>
</div>
