<?php

include_once 'config.php';
include_once 'auth.php';

$category = $_GET['slug'] ?? null;

if ($category === null || !isset($categories[$category])) {
    http_response_code(404);
    echo '<h1>category not found</h1>';
    exit;
}

$items = fetch_items($category);
$categoryName = resolve_category_name($category);

?>
<div id="container">
    <div id="header">
        <h1><a href="<?php echo SITE_URL; ?>"><?php echo SITE_NAME; ?></a></h1>
        <ul>
            <li><a href="<?php echo SITE_URL; ?>">home</a></li>
            <li><a href="<?php echo SITE_URL; ?>/faq">about <?php echo SITE_NAME; ?></a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="<?php echo SITE_URL; ?>/logout">logout (<?php echo htmlspecialchars(current_user()['username']); ?>)</a></li>
            <?php else: ?>
                <li><a href="<?php echo SITE_URL; ?>/register">register</a></li>
                <li><a href="<?php echo SITE_URL; ?>/login">login</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <h2><?php echo htmlspecialchars($categoryName); ?> stories</h2>
    <div id="contents">
        <?php foreach ($items as $item): ?>
            <div class="news-summary" id="enclosure<?php echo (int) $item['id']; ?>">
                <div class="news-body">
                    <h3 id="title<?php echo (int) $item['id']; ?>">
                        <a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['title']); ?></a>
                    </h3>
                    <p class="news-submitted">
                        submitted by
                        <a href="<?php echo SITE_URL . '/users/' . rawurlencode(resolve_username($item['submitted_by'])); ?>">
                            <?php echo htmlspecialchars(resolve_username($item['submitted_by'])); ?>
                        </a>
                        <?php echo htmlspecialchars($item['created_at']); ?>
                    </p>
                    <p><?php echo htmlspecialchars($item['description']); ?></p>
                    <div class="news-details">
                        <a href="<?php echo SITE_URL . '/item/' . (int) $item['id']; ?>" class="tool comments"><?php echo (int) count_submission_comments($item['id']); ?> comments</a>
                        <a href="<?php echo SITE_URL . '/vote/' . (int) $item['id']; ?>" class="tool">vibe it</a>
                    </div>
                </div>
                <ul class="news-vibe">
                    <li class="vibe-count shade-5"><strong><?php echo (int) $item['votes']; ?></strong> vibes</li>
                </ul>
            </div>
        <?php endforeach; ?>

        <?php if (count($items) === 0): ?>
            <p>No stories in this category yet. Be the first to submit one.</p>
        <?php endif; ?>
    </div>
</div>
