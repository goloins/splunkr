<?php
/*
    save.php - toggle save/unsave for a submission.
    POST only. Route: /save/{id}
*/

include_once 'config.php';
include_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

require_csrf();

$id = (int) ($_GET['id'] ?? 0);

if (!is_logged_in()) {
    header('Location: ' . SITE_URL . '/login?next=/item/' . $id);
    exit;
}

if ($id <= 0) {
    http_response_code(400);
    exit;
}

$action_block = get_action_block_reason('save');
if ($action_block !== null) {
    $domain = '';
    if ($id > 0) {
        $domain = normalize_domain_from_input(find_submission_url_by_id($id));
    }
    enqueue_moderation_item('mod', 'save_attempt', $id > 0 ? $id : null, 'blocked_save', $action_block, 'Save/unsave attempt blocked by policy.', ['domain' => $domain]);
    http_response_code(403);
    die($action_block);
}

// verify submission exists
$chk = $pdo->prepare('SELECT id FROM submissions WHERE id = :id LIMIT 1');
$chk->bindValue(':id', $id, PDO::PARAM_INT);
$chk->execute();
if (!$chk->fetchColumn()) {
    http_response_code(404);
    exit;
}

$user_id = current_user()['id'];

// check current saved state
$check = $pdo->prepare('SELECT id FROM saved_stories WHERE submission_id = :sid AND user_id = :uid LIMIT 1');
$check->bindValue(':sid', $id, PDO::PARAM_INT);
$check->bindValue(':uid', $user_id, PDO::PARAM_INT);
$check->execute();

if ($check->fetchColumn()) {
    // already saved — remove it
    $del = $pdo->prepare('DELETE FROM saved_stories WHERE submission_id = :sid AND user_id = :uid');
    $del->bindValue(':sid', $id, PDO::PARAM_INT);
    $del->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $del->execute();
} else {
    // not saved — add it
    $ins = $pdo->prepare('INSERT INTO saved_stories (submission_id, user_id, created_at) VALUES (:sid, :uid, NOW())');
    $ins->bindValue(':sid', $id, PDO::PARAM_INT);
    $ins->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $ins->execute();
}

$back = $_POST['back'] ?? '/';
if (!str_starts_with($back, '/')) $back = '/';

header('Location: ' . SITE_URL . $back);
exit;
