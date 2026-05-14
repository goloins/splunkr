<?php
/*
    submit.php - submit a new link to splunkr.
*/

include_once 'config.php';
include_once 'auth.php';

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=' . urlencode('/submit'));
    exit;
}

$errors = [];
$form   = ['url' => '', 'title' => '', 'description' => '', 'category' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['url']         = trim($_POST['url']         ?? '');
    $form['title']       = trim($_POST['title']       ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['category']    = trim($_POST['category']    ?? '');

    $action_block = get_action_block_reason('submit', $form['url']);
    if ($action_block !== null) {
        $errors[] = $action_block;
        enqueue_moderation_item(
            'mod',
            'submission_attempt',
            null,
            'blocked_submit',
            $action_block,
            trim($form['title'] . "\n" . $form['url'] . "\n" . $form['description']),
            ['domain' => normalize_domain_from_input($form['url'])]
        );
    }

    // validate
    if ($form['url'] === '') {
        $errors[] = 'A URL is required.';
    } elseif (!filter_var($form['url'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid URL (include http:// or https://).';
    } elseif (!in_array(parse_url($form['url'], PHP_URL_SCHEME), ['http', 'https'])) {
        $errors[] = 'Only http and https URLs are allowed.';
    }

    if ($form['title'] === '') {
        $errors[] = 'A title is required.';
    } elseif (splunk_strlen($form['title']) > MAX_TITLE_LENGTH) {
        $errors[] = 'Title must be ' . MAX_TITLE_LENGTH . ' characters or fewer.';
    }

    if (splunk_strlen($form['description']) > MAX_DESCRIPTION_LENGTH) {
        $errors[] = 'Description must be ' . MAX_DESCRIPTION_LENGTH . ' characters or fewer.';
    }

    if (!isset($categories[$form['category']])) {
        $errors[] = 'Please choose a valid category.';
    }

    // duplicate URL check
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM submissions WHERE url = :url LIMIT 1');
        $chk->bindValue(':url', $form['url'], PDO::PARAM_STR);
        $chk->execute();
        $existing = $chk->fetchColumn();
        if ($existing) {
            $errors[] = 'This URL has already been submitted. <a href="' . SITE_URL . '/item/' . (int) $existing . '">view the existing story</a>.';
        }
    }

    // spam heuristics — only evaluated when no other errors exist
    if (empty($errors) && check_submit_rate_limit(current_user()['id'])) {
        $errors[] = 'You\'re submitting too quickly. Please wait before submitting another link.';
    }

    if (empty($errors) && check_domain_cooldown($form['url'])) {
        $errors[] = 'Too many links from this domain have been submitted recently. Try again later.';
    }

    if (empty($errors) && (check_wordfilter($form['title']) || check_wordfilter($form['description']))) {
        $errors[] = 'Your submission contains prohibited content.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO submissions (title, description, url, category, votes, created_at, submitted_by)
             VALUES (:title, :description, :url, :category, 0, NOW(), :user_id)'
        );
        $stmt->bindValue(':title',       $form['title'],       PDO::PARAM_STR);
        $stmt->bindValue(':description', $form['description'], PDO::PARAM_STR);
        $stmt->bindValue(':url',         $form['url'],         PDO::PARAM_STR);
        $stmt->bindValue(':category',    $form['category'],    PDO::PARAM_STR);
        $stmt->bindValue(':user_id',     current_user()['id'], PDO::PARAM_INT);
        $stmt->execute();
        $new_id = (int) $pdo->lastInsertId();

        $suspicious_hits = find_suspicious_hits($form['title'] . "\n" . $form['description'] . "\n" . $form['url']);
        if (!empty($suspicious_hits)) {
            enqueue_moderation_item(
                'suspicious',
                'submission',
                $new_id,
                'suspicious_submission',
                'Submission matched suspicious phrase(s): ' . implode(', ', $suspicious_hits),
                trim($form['title'] . "\n" . $form['url'] . "\n" . $form['description']),
                ['hits' => $suspicious_hits, 'domain' => normalize_domain_from_input($form['url'])]
            );
        }

        header('Location: ' . SITE_URL . '/item/' . $new_id);
        exit;
    }
}

$page_title = 'submit a link';
include 'includes/header.php';
?>
<div class="form-page">
    <h2>submit a link</h2>

    <?php if ($errors): ?>
    <div class="form-errors">
        <ul>
        <?php foreach ($errors as $e): ?>
            <li><?php echo $e; /* trusted markup only — URL was already validated */ ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?php echo SITE_URL; ?>/submit">
        <?php echo csrf_field(); ?>

        <div class="form-block">
            <label for="url">url <span class="hint">(include http:// or https://)</span></label>
            <input type="url" id="url" name="url" maxlength="2048" required
                   value="<?php echo htmlspecialchars($form['url']); ?>"/>
        </div>

        <div class="form-block">
            <label for="title">title <span class="hint">(<?php echo MAX_TITLE_LENGTH; ?> char max)</span></label>
            <input type="text" id="title" name="title" maxlength="<?php echo MAX_TITLE_LENGTH; ?>" required
                   value="<?php echo htmlspecialchars($form['title']); ?>"/>
        </div>

        <div class="form-block">
            <label for="description">description <span class="hint">(optional)</span></label>
            <textarea id="description" name="description" maxlength="<?php echo MAX_DESCRIPTION_LENGTH; ?>"><?php echo htmlspecialchars($form['description']); ?></textarea>
        </div>

        <div class="form-block">
            <label for="category">category</label>
            <select id="category" name="category" required>
                <option value="">— choose one —</option>
                <?php foreach ($categories as $slug => $label): ?>
                <option value="<?php echo htmlspecialchars($slug); ?>"
                    <?php echo ($form['category'] === $slug) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-block">
            <button type="submit" class="btn">vibe it up!</button>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>
