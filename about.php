<?php
/*
    about.php - brief about page for splunkr.
*/

include_once 'config.php';
include_once 'auth.php';

$page_title = 'about';
include 'includes/header.php';
?>

<div class="form-page">
    <h2>about <?php echo SITE_NAME; ?></h2>

    <p>
        <strong><?php echo SITE_NAME; ?></strong> is a lightweight social news site inspired by the early days of Digg.
        The core idea is simple: people submit links, the community vibes them up, and the best stories rise.
    </p>

    <p>
        We are intentionally old-school in both feel and stack: plain PHP, MySQL, Apache, and a compact
        2006-style interface focused on links and discussion.
    </p>

    <p>
        Features include top stories, upcoming, categories, comments, saved stories, user feeds, and moderation
        tools that help keep spam and abuse under control.
    </p>

    <p>
        We value transparency in moderation decisions. You can review public moderation actions on the
        <a href="<?php echo SITE_URL; ?>/mod_actions">mod actions</a> page.
    </p>

    <p class="form-note">
        want the raw feed? grab the <a href="<?php echo SITE_URL; ?>/rss/">site rss</a>.
    </p>
</div>

<?php include 'includes/footer.php'; ?>
