<?php
/*
    rss/user.php - RSS 2.0 feed for a single user's submissions.
    Route: /rss/user/{username}
*/

include_once '../config.php';

$username = $_GET['username'] ?? '';
// strip anything that isn't a valid username character before any DB use
$username = preg_replace('/[^a-zA-Z0-9_\-]/', '', $username);

if ($username === '') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'User not found.';
    exit;
}

$chk = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
$chk->bindValue(':username', $username, PDO::PARAM_STR);
$chk->execute();
if (!$chk->fetchColumn()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'User not found.';
    exit;
}

$items = fetch_user_submissions($username);

header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title><?php echo htmlspecialchars(SITE_NAME . ': submissions by ' . $username, ENT_XML1); ?></title>
    <link><?php echo htmlspecialchars(SITE_URL . '/users/' . rawurlencode($username), ENT_XML1); ?></link>
    <description>stories submitted by <?php echo htmlspecialchars($username, ENT_XML1); ?> on <?php echo htmlspecialchars(SITE_NAME, ENT_XML1); ?></description>
    <language>en-us</language>
    <atom:link href="<?php echo htmlspecialchars(SITE_URL . '/rss/user/' . rawurlencode($username), ENT_XML1); ?>" rel="self" type="application/rss+xml"/>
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
