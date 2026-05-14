<?php
/*
    search.php - search page with operator support.
    
    Supported operators:
    - Basic keywords: searched in title and description
    - -word: exclude word from results
    - user:<username>: filter by user
    - cat:<category>: filter by category
    - before:<date>: filter submissions before date (YYYY-MM-DD or MM-DD-YYYY)
*/

include_once 'config.php';
include_once 'auth.php';

$page_title = 'search';
include 'includes/header.php';
echo '<meta name="csrf-token" content="' . htmlspecialchars(generate_csrf_token()) . '">';
?>

<h2>search</h2>

<?php
$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$search_results = [];
$no_query = ($query === '');

if (!$no_query) {
    $params = parse_search_query($query);
    $search_results = search_submissions($params, 100);
}
?>

<div class="search-help">
    <p style="color:#666;font-size:90%;margin-bottom:15px">
        search operators: <code>-word</code> to exclude, <code>user:<name></code> for user, 
        <code>cat:<name></code> for category, <code>before:YYYY-MM-DD</code> for date. 
        combine with keywords to refine results.
    </p>
</div>

<?php if ($no_query): ?>
    <p style="color:#888;font-size:90%;padding:20px 0">enter a search query to get started.</p>
<?php elseif (empty($search_results)): ?>
    <p style="color:#888;font-size:90%;padding:20px 0">no stories match your search.</p>
<?php else: ?>
    <?php foreach ($search_results as $item):
        $author = resolve_username($item['submitted_by']);
        $votes  = (int) $item['votes'];
        if     ($votes >= 500) $shade = 5;
        elseif ($votes >= 100) $shade = 4;
        elseif ($votes >=  50) $shade = 3;
        elseif ($votes >=  10) $shade = 2;
        else                   $shade = 1;

        $user_vibed = false;
        $is_saved   = false;
        if (is_logged_in()) {
            $chk = $pdo->prepare('SELECT 1 FROM votes WHERE submission_id = :sid AND user_id = :uid LIMIT 1');
            $chk->bindValue(':sid', (int) $item['id'], PDO::PARAM_INT);
            $chk->bindValue(':uid', current_user()['id'], PDO::PARAM_INT);
            $chk->execute();
            $user_vibed = (bool) $chk->fetchColumn();
            $is_saved   = is_saved((int) $item['id'], current_user()['id']);
        }
    ?>
    <div class="news-summary" id="enclosure<?php echo (int) $item['id']; ?>">
        <ul class="news-vibe">
            <li class="vibe-count shade-<?php echo $shade; ?>" id="main<?php echo (int) $item['id']; ?>">
                <a href="<?php echo SITE_URL . '/item/' . (int) $item['id']; ?>" id="vibes<?php echo (int) $item['id']; ?>">
                    <strong id="vibes-strong-<?php echo (int) $item['id']; ?>"><?php echo $votes; ?></strong>
                    vibes
                </a>
            </li>
            <li class="vibe-it" id="diglink<?php echo (int) $item['id']; ?>">
                <?php if (!is_logged_in()): ?>
                    <a href="<?php echo SITE_URL; ?>/login">vibe it</a>
                <?php elseif ($user_vibed): ?>
                    <span class="already-vibed">vibed!</span>
                <?php else: ?>
                    <a href="<?php echo SITE_URL . '/vote/' . (int) $item['id']; ?>"
                       onclick="vibeUp(<?php echo (int) $item['id']; ?>, <?php echo $shade; ?>); return false;">vibe it</a>
                    <form id="vibeform<?php echo (int) $item['id']; ?>" method="post"
                          action="<?php echo SITE_URL . '/vote/' . (int) $item['id']; ?>" style="display:none">
                        <?php echo csrf_field(); ?>
                    </form>
                <?php endif; ?>
            </li>
        </ul>

        <div class="news-body">
            <h3 id="title<?php echo (int) $item['id']; ?>">
                <a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['title']); ?></a>
            </h3>
            <p class="news-submitted">
                submitted by
                <a href="<?php echo SITE_URL . '/users/' . rawurlencode($author); ?>"><?php echo htmlspecialchars($author); ?></a>
                &mdash; <?php echo htmlspecialchars($item['created_at']); ?>
                (<a href="<?php echo domain_page_url($item['url']); ?>" class="simple"
                    title="show more stories from <?php echo htmlspecialchars(submission_domain_label($item['url'])); ?>">via <?php echo htmlspecialchars(submission_domain_label($item['url'])); ?></a>)
            </p>
            <?php if ($item['description'] !== ''): ?>
            <?php echo render_markup_summary($item['description']); ?>
            <?php endif; ?>
            <div class="news-details">
                <a href="<?php echo SITE_URL . '/item/' . (int) $item['id']; ?>" class="tool comments"><?php echo (int) count_submission_comments($item['id']); ?> comments</a>
                <span class="tool">category: <a href="<?php echo SITE_URL . '/category/' . rawurlencode($item['category']); ?>"><?php echo htmlspecialchars(resolve_category_name($item['category'])); ?></a></span>
                <?php if (is_logged_in()): ?>
                <form method="post" action="<?php echo SITE_URL . '/save/' . (int) $item['id']; ?>" style="display:inline">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="back" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>"/>
                    <button type="submit" class="tool"><?php echo $is_saved ? 'unsave' : 'save'; ?></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
</div>
