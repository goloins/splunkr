<?php
/*
    splunkr - a content aggregator for anything you dig up! 
    2026 - infinity, by the splunkr team.

    homepage.php - homepage for splunkr
    you vibe it, blog it, share it, etc. 

*/

include_once 'config.php';
include_once 'auth.php';

?>
<div id="container">
<div id="header">
<h1><a href="<?php echo SITE_URL; ?>"><?php echo SITE_NAME; ?></a></h1>
<ul>
<li>
<form action="<?php echo SITE_URL; ?>/search" method="get" name="thisform" id="top-search">
<label for="top-keywords" accesskey="2" class="inside">search</label>
<input type="text" name="search" id="top-keywords" value=""/>
<input type="submit" name="submit" id="search-submit" value="Submit"/>
</form>

</li>
<li><a href="<?php echo SITE_URL; ?>/faq">about <?php echo SITE_NAME; ?></a></li>
<?php if (is_logged_in()): ?>
  <li><a href="<?php echo SITE_URL; ?>/logout">logout (<?php echo htmlspecialchars(current_user()['username']); ?>)</a></li>
<?php else: ?>
  <li><a href="<?php echo SITE_URL; ?>/register">register</a></li>
  <li><a href="<?php echo SITE_URL; ?>/login">login</a></li>
<?php endif; ?>
</ul>
</div>

<h2>latest front page stories</h2>
<div id="contents">
<?php
//we're homepage so:
$items = fetch_items();
foreach ($items as $item) {
   echo '<div class="news-summary" id="enclosure' . $item['id'] . '" style="z-index:1000">
   <div class="news-body">
<h3 id="title' . $item['id'] . '">
  <a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['title']) . '</a>
</h3>
<p class="news-submitted"><a href="' . SITE_URL . '/users/' . resolve_username($item['submitted_by']) . '"><img src="' . DEFAULT_THUMBNAIL . '" alt="' . htmlspecialchars(resolve_username($item['submitted_by'])) . '" width="16" height="16"/></a> submitted by <a href="' . SITE_URL . '/users/' . resolve_username($item['submitted_by']) . '">' . htmlspecialchars(resolve_username($item['submitted_by'])) . '</a> ' . htmlspecialchars($item['created_at']) . ' (<a href="' . htmlspecialchars($item['url']) . '" class="simple tight" title="' . htmlspecialchars($item['title']) . '">via ' . htmlspecialchars($item['url']) . '</a>)</p>
<p>' . htmlspecialchars($item['description']) . '</p>
		<div class="news-details">
<a href="' . htmlspecialchars($item['url']) . '" class="tool comments">' . count_submission_comments($item['id']) . ' comments</a>
<a href="' . SITE_URL . '/vote/' . $item['id'] . '" class="tool">blog this</a>    <span class="tool">category: <a href="' . SITE_URL . '/category/' . $item['category'] . '">' . htmlspecialchars(resolve_category_name($item['category'])) . '</a></span>
</div>
    </div>
    <ul class="news-vibe">
    <li class="vibe-count shade-5" id="main' . $item['id'] . '"><a href="' . SITE_URL . '/item/' . $item['id'] . '" id="vibes' . $item['id'] . '"><strong id="vibes-strong-' . $item['id'] . '">' . (int) $item['votes'] . '</strong> vibes</a></li>
<li class="vibe-it" id="diglink' . $item['id'] . '"><a href="' . SITE_URL . '/vote/' . $item['id'] . '">vibe it</a></li>
</ul>
</div>'; 
}

?>
<!-- todo, need js/css and changes to tags for vibe count vs original. -->
</div>
</div>