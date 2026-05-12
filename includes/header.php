<?php
/*
    includes/header.php
    Shared page shell: DOCTYPE, head, topbar, category strip, two-column layout open.

    Pages using this file should set $page_title (optional) before including.
    The main content column is opened here; close it and include footer.php at the bottom.
*/

if (!defined('SITE_URL')) {
    // safety net if included without config
    include_once dirname(__DIR__) . '/config.php';
}
if (!function_exists('is_logged_in')) {
    include_once dirname(__DIR__) . '/auth.php';
}

$page_title = isset($page_title) ? $page_title . ' — ' . SITE_NAME : SITE_NAME;
?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
  "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<meta name="description" content="<?php echo SITE_NAME; ?> — vibe up the best links on the web."/>
<title><?php echo htmlspecialchars($page_title); ?></title>
<link rel="stylesheet" type="text/css" href="<?php echo SITE_URL; ?>/css/splunkr.css" title="splunkr"/>
<link rel="shortcut icon" type="image/png" href="<?php echo SITE_URL; ?>/img/favicon.png"/>
<link rel="alternate" type="application/rss+xml" title="<?php echo SITE_NAME; ?> top stories" href="<?php echo SITE_URL; ?>/rss/"/>
<?php if (isset($extra_head)) echo $extra_head; ?>
</head>
<body>

<div id="container">

<!-- ===== topbar ===== -->
<div id="header">
    <div id="logo">
        <h1><a href="<?php echo SITE_URL; ?>/"><?php echo SITE_NAME; ?></a></h1>
        <span id="tagline">vibe it up.</span>
    </div>
    <ul id="topnav">
        <li>
            <form action="<?php echo SITE_URL; ?>/search" method="get" id="top-search">
                <label for="top-keywords" class="inside">search</label>
                <input type="text" name="q" id="top-keywords" value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"/>
                <input type="submit" id="search-submit" value="go"/>
            </form>
        </li>
        <li><a href="<?php echo SITE_URL; ?>/about" class="topnav-link">about</a></li>
        <li><a href="<?php echo SITE_URL; ?>/mod_actions" class="topnav-link">mod actions</a></li>
        <?php if (is_logged_in()): ?>
            <li><a href="<?php echo SITE_URL; ?>/submit" class="topnav-link topnav-submit">+ vibe a link</a></li>
            <li><a href="<?php echo SITE_URL; ?>/users/<?php echo rawurlencode(current_user()['username']); ?>" class="topnav-link"><?php echo htmlspecialchars(current_user()['username']); ?></a></li>
            <?php if (function_exists('is_admin') && is_admin()): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin" class="topnav-link">admin</a></li>
            <?php endif; ?>
            <li><a href="<?php echo SITE_URL; ?>/logout" class="topnav-link">logout</a></li>
        <?php else: ?>
            <li><a href="<?php echo SITE_URL; ?>/register" class="topnav-link">register</a></li>
            <li><a href="<?php echo SITE_URL; ?>/login" class="topnav-link">login</a></li>
        <?php endif; ?>
    </ul>
</div><!-- /#header -->

<!-- ===== category strip ===== -->
<div id="cat-strip">
    <ul id="cat-strip-nav">
        <li class="<?php echo (!isset($_GET['slug'])) ? 'cat-active' : ''; ?>">
            <a href="<?php echo SITE_URL; ?>/">all</a>
        </li>
        <?php foreach ($categories as $slug => $label): ?>
        <li class="<?php echo (isset($_GET['slug']) && $_GET['slug'] === $slug) ? 'cat-active' : ''; ?>">
            <a href="<?php echo SITE_URL; ?>/category/<?php echo rawurlencode($slug); ?>"><?php echo htmlspecialchars($label); ?></a>
        </li>
        <?php endforeach; ?>
    </ul>
</div><!-- /#cat-strip -->

<!-- ===== two-column layout ===== -->
<div id="content-area">

<!-- ===== left sidebar ===== -->
<div id="sidebar">
    <ul class="main-menu">
        <li id="main-vibe"><a href="<?php echo SITE_URL; ?>/submit">+ vibe a link!</a></li>
        <li id="main-home"><a href="<?php echo SITE_URL; ?>/">top stories</a></li>
        <li id="main-upcoming"><a href="<?php echo SITE_URL; ?>/upcoming">upcoming</a></li>
        <?php if (is_logged_in()): ?>
        <li id="main-saved"><a href="<?php echo SITE_URL; ?>/saved">saved stories</a></li>
        <?php endif; ?>
    </ul>
    <div class="sidebar-section">
        <h4>categories</h4>
        <ul class="category-list">
            <?php foreach ($categories as $slug => $label): ?>
            <li><a href="<?php echo SITE_URL; ?>/category/<?php echo rawurlencode($slug); ?>"><?php echo htmlspecialchars($label); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="sidebar-section">
        <a class="rss" href="<?php echo SITE_URL; ?>/rss/">&#187; site rss feed</a>
        <?php if (is_logged_in()): ?>
        <br/><a class="rss" href="<?php echo SITE_URL; ?>/rss/user/<?php echo rawurlencode(current_user()['username']); ?>">&#187; my submissions rss</a>
        <?php endif; ?>
    </div>
</div><!-- /#sidebar -->

<!-- ===== main column ===== -->
<div id="main-col">
