<?php
/*
    rss/index.php - RSS 2.0 feed for the most recent stories site-wide.
*/

include_once '../config.php';

$stmt = $pdo->prepare('SELECT * FROM submissions ORDER BY created_at DESC LIMIT 25');
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title><?php echo htmlspecialchars(SITE_NAME, ENT_XML1); ?></title>
    <link><?php echo htmlspecialchars(SITE_URL, ENT_XML1); ?></link>
    <description>latest stories from <?php echo htmlspecialchars(SITE_NAME, ENT_XML1); ?></description>
    <language>en-us</language>
    <atom:link href="<?php echo htmlspecialchars(SITE_URL . '/rss', ENT_XML1); ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($items as $item): ?>
    <item>
      <title><?php echo htmlspecialchars($item['title'], ENT_XML1); ?></title>
      <link><?php echo htmlspecialchars($item['url'], ENT_XML1); ?></link>
      <description><![CDATA[<?php echo htmlspecialchars($item['description']); ?>]]></description>
      <pubDate><?php echo date('r', strtotime($item['created_at'])); ?></pubDate>
      <guid isPermaLink="false"><?php echo htmlspecialchars(SITE_URL . '/item/' . (int) $item['id'], ENT_XML1); ?></guid>
      <comments><?php echo htmlspecialchars(SITE_URL . '/item/' . (int) $item['id'], ENT_XML1); ?></comments>
      <category><?php echo htmlspecialchars(resolve_category_name($item['category']), ENT_XML1); ?></category>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
