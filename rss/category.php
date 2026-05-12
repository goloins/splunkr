<?php
/*
    rss/category.php - RSS 2.0 feed for a single category.
    Route: /rss/category/{slug}
*/

include_once '../config.php';

$slug = $_GET['slug'] ?? '';
if ($slug === '' || !isset($categories[$slug])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Category not found.';
    exit;
}

$categoryName = resolve_category_name($slug);

$stmt = $pdo->prepare('SELECT * FROM submissions WHERE category = :cat ORDER BY created_at DESC LIMIT 25');
$stmt->bindValue(':cat', $slug, PDO::PARAM_STR);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title><?php echo htmlspecialchars(SITE_NAME . ': ' . $categoryName, ENT_XML1); ?></title>
    <link><?php echo htmlspecialchars(SITE_URL . '/category/' . $slug, ENT_XML1); ?></link>
    <description><?php echo htmlspecialchars($categoryName, ENT_XML1); ?> stories from <?php echo htmlspecialchars(SITE_NAME, ENT_XML1); ?></description>
    <language>en-us</language>
    <atom:link href="<?php echo htmlspecialchars(SITE_URL . '/rss/category/' . $slug, ENT_XML1); ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($items as $item): ?>
    <item>
      <title><?php echo htmlspecialchars($item['title'], ENT_XML1); ?></title>
      <link><?php echo htmlspecialchars($item['url'], ENT_XML1); ?></link>
      <description><![CDATA[<?php echo htmlspecialchars($item['description']); ?>]]></description>
      <pubDate><?php echo date('r', strtotime($item['created_at'])); ?></pubDate>
      <guid isPermaLink="false"><?php echo htmlspecialchars(SITE_URL . '/item/' . (int) $item['id'], ENT_XML1); ?></guid>
      <comments><?php echo htmlspecialchars(SITE_URL . '/item/' . (int) $item['id'], ENT_XML1); ?></comments>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
