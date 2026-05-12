<?php

include_once 'config.php';
include_once 'auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (empty($errors)) {
        $result = register_user($username, $email, $password);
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
            <li><a href="<?php echo SITE_URL; ?>/login">login</a></li>
        </ul>
    </div>

    <h2>register</h2>

    <?php foreach ($errors as $error): ?>
        <p><strong><?php echo htmlspecialchars($error); ?></strong></p>
    <?php endforeach; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/register">
        <p>
            <label for="username">username</label><br/>
            <input type="text" id="username" name="username" maxlength="30" required>
        </p>
        <p>
            <label for="email">email</label><br/>
            <input type="email" id="email" name="email" maxlength="190" required>
        </p>
        <p>
            <label for="password">password</label><br/>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <button type="submit">create account</button>
        </p>
    </form>
</div>
