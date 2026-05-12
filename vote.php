<?php
/*
    vote.php - handle a vibe (vote) on a story.
    Accepts POST only. Responds with JSON for AJAX requests, or redirects otherwise.
*/

include_once 'config.php';
include_once 'auth.php';

$is_ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function redirect_response(string $to): void {
    header('Location: ' . $to);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($is_ajax) json_response(['ok' => false, 'error' => 'method_not_allowed'], 405);
    redirect_response(SITE_URL . '/');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    if ($is_ajax) json_response(['ok' => false, 'error' => 'invalid_id'], 400);
    redirect_response(SITE_URL . '/');
}

if (!is_logged_in()) {
    if ($is_ajax) json_response(['ok' => false, 'error' => 'login_required', 'redirect' => SITE_URL . '/login'], 401);
    redirect_response(SITE_URL . '/login');
}

require_csrf();

$action_block = get_action_block_reason('vote');
if ($action_block !== null) {
    $domain = '';
    if ($id > 0) {
        $domain = normalize_domain_from_input(find_submission_url_by_id($id));
    }
    enqueue_moderation_item('mod', 'vote_attempt', $id > 0 ? $id : null, 'blocked_vote', $action_block, 'Vote attempt blocked by policy.', ['domain' => $domain]);
    if ($is_ajax) json_response(['ok' => false, 'error' => 'forbidden', 'message' => $action_block], 403);
    redirect_response(SITE_URL . '/item/' . $id);
}

$user_id = current_user()['id'];

// verify story exists
$chk = $pdo->prepare('SELECT id FROM submissions WHERE id = :id LIMIT 1');
$chk->bindValue(':id', $id, PDO::PARAM_INT);
$chk->execute();
if (!$chk->fetchColumn()) {
    if ($is_ajax) json_response(['ok' => false, 'error' => 'not_found'], 404);
    redirect_response(SITE_URL . '/');
}

try {
    $pdo->beginTransaction();

    // insert vote row — UNIQUE key (submission_id, user_id) catches duplicates
    $ins = $pdo->prepare('INSERT INTO votes (submission_id, user_id, created_at) VALUES (:sid, :uid, NOW())');
    $ins->bindValue(':sid', $id,      PDO::PARAM_INT);
    $ins->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $ins->execute();

    // increment counter on the submission
    $upd = $pdo->prepare('UPDATE submissions SET votes = votes + 1 WHERE id = :id');
    $upd->bindValue(':id', $id, PDO::PARAM_INT);
    $upd->execute();

    // fetch updated count
    $cnt = $pdo->prepare('SELECT votes FROM submissions WHERE id = :id LIMIT 1');
    $cnt->bindValue(':id', $id, PDO::PARAM_INT);
    $cnt->execute();
    $new_votes = (int) $cnt->fetchColumn();

    $pdo->commit();

    if ($is_ajax) json_response(['ok' => true, 'votes' => $new_votes]);
    redirect_response(SITE_URL . '/item/' . $id);

} catch (PDOException $e) {
    $pdo->rollBack();

    // check for duplicate entry (SQLSTATE 23000 / MySQL errno 1062)
    if ($e->getCode() === '23000') {
        if ($is_ajax) json_response(['ok' => false, 'error' => 'already_vibed'], 409);
        redirect_response(SITE_URL . '/item/' . $id . '?already_vibed=1');
    }

    // unexpected DB error
    if ($is_ajax) json_response(['ok' => false, 'error' => 'server_error'], 500);
    redirect_response(SITE_URL . '/item/' . $id);
}
