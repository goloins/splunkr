<?php

/*
    splunkr - a content aggregator for anything you dig up! 
    2026 - infinity, by the splunkr team.

    config.php - configuration file for splunkr.

*/

// database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'splunkr');
define('DB_USER', 'splunkr');
define('DB_PASS', 'splunkr');

// other configuration
define('SITE_NAME', 'splunkr');
define('SITE_URL', 'http://localhost/splunkr');
define('HOMEPAGE_ITEMS_PER_PAGE', 25);
define('MAX_TITLE_LENGTH', 120);
define('MAX_DESCRIPTION_LENGTH', 3000);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGE_SIZE', 10 * 1024 * 1024); // 10 MB
define('DEFAULT_THUMBNAIL', SITE_URL . '/img/default_thumbnail.png');

// spam heuristics
define('SUBMIT_RATE_LIMIT', 5);      // max submissions per user per hour
define('DOMAIN_RATE_LIMIT', 3);      // max submissions from same domain per 24 hours (site-wide)
define('KNOWN_GOOD_BOTS', ['googlebot', 'archivebot']);
define('MODQUEUE_DEDUPE_WINDOW_MINUTES', 10);
define('MODQUEUE_RATE_LIMIT_PER_HOUR', 60);

// default categories
$categories = [
    'technology' => 'Technology',
    'science' => 'Science',
    'entertainment' => 'Entertainment',
    'sports' => 'Sports',
    'business' => 'Business',
    'health' => 'Health',
    'world' => 'World',
    'politics' => 'Politics',
    'other' => 'Other'
];

// connect to the database
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}   

// functions! everyone loves em!

function splunk_strtolower(string $value): string {
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    return strtolower($value);
}

function splunk_strpos(string $haystack, string $needle, int $offset = 0) {
    if (function_exists('mb_strpos')) {
        return mb_strpos($haystack, $needle, $offset, 'UTF-8');
    }

    return strpos($haystack, $needle, $offset);
}

function splunk_substr(string $value, int $start, ?int $length = null): string {
    if (function_exists('mb_substr')) {
        return $length === null
            ? mb_substr($value, $start, null, 'UTF-8')
            : mb_substr($value, $start, $length, 'UTF-8');
    }

    return $length === null ? substr($value, $start) : substr($value, $start, $length);
}

function splunk_strlen(string $value): int {
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}

/*
    fetch_items - this fetches all `submissions` from the database, 
    if the category is specified, it will only fetch items from that category.
    else it fetches the homepage items, which are the most voted items from all categories 
    over the past 24 hours.

    db submissions table structure:

    id (int, primary key, auto increment)
    title (varchar(255))
    description (text)
    url (varchar(255))
    thumbnail_url (varchar(255))
    category (varchar(50))
    votes (int)
    created_at (timestamp)
    submitted_by (int, foreign key to users table)


*/

function fetch_items($category = null) {
    global $pdo;

    if ($category) {
        $stmt = $pdo->prepare('SELECT * FROM submissions WHERE category = :category ORDER BY votes DESC LIMIT :limit');
        $stmt->bindValue(':category', $category, PDO::PARAM_STR);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM submissions WHERE created_at >= NOW() - INTERVAL 1 DAY ORDER BY votes DESC LIMIT :limit');
    }
    $stmt->bindValue(':limit', HOMEPAGE_ITEMS_PER_PAGE, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function resolve_username($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT username FROM users WHERE id = :id');
    $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
}

function get_site_setting(string $key, $default = null) {
    global $pdo;
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :setting_key LIMIT 1');
    $stmt->bindValue(':setting_key', $key, PDO::PARAM_STR);
    $stmt->execute();
    $value = $stmt->fetchColumn();

    $cache[$key] = ($value === false) ? $default : $value;
    return $cache[$key];
}

function set_site_setting(string $key, string $value): bool {
    global $pdo;

    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, updated_at)
         VALUES (:setting_key, :setting_value, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
    );
    $stmt->bindValue(':setting_key', $key, PDO::PARAM_STR);
    $stmt->bindValue(':setting_value', $value, PDO::PARAM_STR);

    return $stmt->execute();
}

function is_public_signup_enabled(): bool {
    return get_site_setting('public_signup_enabled', '0') === '1';
}

function normalize_invite_code(string $code): string {
    return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim($code)));
}

function fetch_user_invite_context(int $user_id): ?array {
    global $pdo;

    $stmt = $pdo->prepare('SELECT id, username, created_at, is_admin FROM users WHERE id = :user_id LIMIT 1');
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
}

function fetch_current_invite_code_for_user(int $user_id): ?array {
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT id, code, created_by, redeemed_by, redeemed_at, created_at
         FROM invite_codes
         WHERE created_by = :user_id
           AND YEAR(created_at) = YEAR(NOW())
           AND MONTH(created_at) = MONTH(NOW())
         ORDER BY created_at DESC
         LIMIT 1'
    );
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    $invite = $stmt->fetch(PDO::FETCH_ASSOC);
    return $invite ?: null;
}

function is_monthly_invite_anniversary(string $created_at): bool {
    $joined = new DateTimeImmutable($created_at);
    $now = new DateTimeImmutable('now');

    $months_since_join = ((int) $now->format('Y') - (int) $joined->format('Y')) * 12 + ((int) $now->format('n') - (int) $joined->format('n'));
    if ($months_since_join < 1) {
        return false;
    }

    $join_day = (int) $joined->format('j');
    $current_day = (int) $now->format('j');
    $anniversary_day = min($join_day, (int) $now->format('t'));

    return $current_day === $anniversary_day;
}

function create_invite_code_for_user(int $user_id): array {
    global $pdo;

    $user = fetch_user_invite_context($user_id);
    if (!$user) {
        return ['ok' => false, 'error' => 'User not found.'];
    }

    $is_admin_user = (int) $user['is_admin'] === 1;
    if (!$is_admin_user) {
        $existing = fetch_current_invite_code_for_user($user_id);
        if ($existing) {
            return ['ok' => true, 'code' => $existing['code'], 'existing' => true];
        }

        if (!is_monthly_invite_anniversary((string) $user['created_at'])) {
            return ['ok' => false, 'error' => 'Invite codes can only be generated on your monthly anniversary.'];
        }
    }

    try {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = strtoupper(bin2hex(random_bytes(8)));

            try {
                $stmt = $pdo->prepare('INSERT INTO invite_codes (code, created_by, created_at) VALUES (:code, :created_by, NOW())');
                $stmt->bindValue(':code', $code, PDO::PARAM_STR);
                $stmt->bindValue(':created_by', $user_id, PDO::PARAM_INT);
                $stmt->execute();

                return ['ok' => true, 'code' => $code, 'existing' => false];
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    break;
                }
            }
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Unable to generate an invite code right now.'];
    }

    return ['ok' => false, 'error' => 'Unable to generate an invite code right now.'];
}

function redeem_invite_code(string $invite_code, int $redeemed_by_user_id): array {
    global $pdo;

    $invite_code = normalize_invite_code($invite_code);
    if ($invite_code === '') {
        return ['ok' => false, 'error' => 'Enter a valid invite code.'];
    }

    $stmt = $pdo->prepare(
        'SELECT id, redeemed_by
         FROM invite_codes
         WHERE code = :code
         LIMIT 1'
    );
    $stmt->bindValue(':code', $invite_code, PDO::PARAM_STR);
    $stmt->execute();

    $invite = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$invite) {
        return ['ok' => false, 'error' => 'That invite code is not valid.'];
    }

    if (!empty($invite['redeemed_by'])) {
        return ['ok' => false, 'error' => 'That invite code has already been used.'];
    }

    $update = $pdo->prepare('UPDATE invite_codes SET redeemed_by = :redeemed_by, redeemed_at = NOW() WHERE id = :id AND redeemed_by IS NULL');
    $update->bindValue(':redeemed_by', $redeemed_by_user_id, PDO::PARAM_INT);
    $update->bindValue(':id', (int) $invite['id'], PDO::PARAM_INT);

    if (!$update->execute() || $update->rowCount() === 0) {
        return ['ok' => false, 'error' => 'That invite code could not be redeemed.'];
    }

    return ['ok' => true];
}

/* comment logic.
    comments table structure:

    id (int, primary key, auto increment)
    submission_id (int, foreign key to submissions table)
    user_id (int, foreign key to users table)
    content (text)
    created_at (timestamp)

*/

function count_submission_comments($submission_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE submission_id = :id');
    $stmt->bindValue(':id', $submission_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
}

function fetch_comments($submission_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM comments WHERE submission_id = :id ORDER BY created_at ASC');
    $stmt->bindValue(':id', $submission_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function add_comment($submission_id, $user_id, $content) {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO comments (submission_id, user_id, content, created_at) VALUES (:submission_id, :user_id, :content, NOW())');
    $stmt->bindValue(':submission_id', $submission_id, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':content', $content, PDO::PARAM_STR);
    return $stmt->execute();
}

function render_markup($content) {
    // 1. Escape all HTML — no raw HTML passthrough ever.
    $s = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // 2. Extract inline code spans before any other pass so their content is
    //    not re-processed.  Stored in $codes[], replaced by NUL-delimited keys.
    $codes = [];
    $s = preg_replace_callback('/`([^`\n]+)`/', function ($m) use (&$codes) {
        $key = "\x00code" . count($codes) . "\x00";
        $codes[$key] = '<code>' . $m[1] . '</code>';
        return $key;
    }, $s);

    // 3. Bold (**text** or __text__), then italic (*text* or _text_).
    $s = preg_replace('/\*\*(.+?)\*\*/su',        '<strong>$1</strong>', $s);
    $s = preg_replace('/__(.+?)__/su',             '<strong>$1</strong>', $s);
    $s = preg_replace('/\*([^\s*][^*\n]*)\*/su',   '<em>$1</em>', $s);
    $s = preg_replace('/_([^\s_][^_\n]*)_/su',     '<em>$1</em>', $s);

    // 4. Inline links: [text](url) — http/https only.
    //    After htmlspecialchars, '&' in URLs becomes '&amp;', so decode before
    //    validating then re-encode for the href attribute.
    $s = preg_replace_callback(
        '/\[([^\]]{1,200})\]\((https?:\/\/[^\)]{1,500})\)/u',
        function ($m) {
            $raw = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = filter_var($raw, FILTER_VALIDATE_URL);
            if (!$url) return $m[0];
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true)) return $m[0];
            return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                . '" rel="nofollow noopener">' . $m[1] . '</a>';
        },
        $s
    );

    // 5. Restore inline code spans.
    foreach ($codes as $k => $v) {
        $s = str_replace($k, $v, $s);
    }

    // 6. Block-level: process line by line.
    //    After htmlspecialchars, '>' at line start becomes '&gt;'.
    $lines  = explode("\n", $s);
    $out    = [];
    $in_ul  = false;
    foreach ($lines as $line) {
        if (preg_match('/^&gt;\s?(.*)/u', $line, $bq)) {
            if ($in_ul) { $out[] = '</ul>'; $in_ul = false; }
            $out[] = '<blockquote>' . $bq[1] . '</blockquote>';
        } elseif (preg_match('/^[-*]\s+(.+)/u', $line, $li)) {
            if (!$in_ul) { $out[] = '<ul>'; $in_ul = true; }
            $out[] = '<li>' . $li[1] . '</li>';
        } else {
            if ($in_ul) { $out[] = '</ul>'; $in_ul = false; }
            $out[] = $line;
        }
    }
    if ($in_ul) $out[] = '</ul>';

    // 7. Reassemble: blank lines → paragraph breaks, remaining \n → <br>.
    $s = implode("\n", $out);
    $s = preg_replace('/\n{2,}/', '</p><p>', $s);
    $s = str_replace("\n", '<br>', $s);
    return '<p>' . $s . '</p>';
}

function render_markup_summary($content, int $maxLength = 220) {
    $summary = trim((string) $content);
    if ($summary === '') {
        return '';
    }

    // Collapse multiline/block markup down to a single text row for card views.
    $summary = preg_replace('/\[([^\]]{1,200})\]\((https?:\/\/[^\)]{1,500})\)/u', '$1', $summary);
    $summary = preg_replace('/[`*_>#-]+/u', '', $summary);
    $summary = preg_replace('/\s+/u', ' ', $summary);
    $summary = trim($summary);

    if (splunk_strlen($summary) > $maxLength) {
        $summary = rtrim(splunk_substr($summary, 0, $maxLength - 3)) . '...';
    }

    return '<p>' . htmlspecialchars($summary, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
}

// comments support markdown
function render_comment($content) {
    return render_markup($content);
}

//category stuff
function resolve_category_name($category_key) {
    global $categories;
    return isset($categories[$category_key]) ? $categories[$category_key] : 'Unknown';
}

// upcoming feed: all submissions by newest first
function fetch_items_upcoming($limit = null) {
    global $pdo;
    $limit = $limit ?? HOMEPAGE_ITEMS_PER_PAGE;
    $stmt = $pdo->prepare('SELECT * FROM submissions ORDER BY created_at DESC LIMIT :limit');
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// fetch all submissions by a given username (for RSS / profile)
function fetch_user_submissions($username, $limit = 25) {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT s.* FROM submissions s
         JOIN users u ON u.id = s.submitted_by
         WHERE u.username = :username
         ORDER BY s.created_at DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':username', $username, PDO::PARAM_STR);
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// saved stories for a user
function fetch_saved_items($user_id, $limit = 25) {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT s.* FROM submissions s
         JOIN saved_stories ss ON ss.submission_id = s.id
         WHERE ss.user_id = :uid
         ORDER BY ss.created_at DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':uid', (int) $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function is_saved($submission_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT 1 FROM saved_stories WHERE submission_id = :sid AND user_id = :uid LIMIT 1');
    $stmt->bindValue(':sid', (int) $submission_id, PDO::PARAM_INT);
    $stmt->bindValue(':uid', (int) $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return (bool) $stmt->fetchColumn();
}

// aggregate stats for a user profile page
function fetch_user_stats($user_id) {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total_submissions,
                COALESCE(SUM(votes), 0) AS total_vibes_received
         FROM submissions
         WHERE submitted_by = :uid'
    );
    $stmt->bindValue(':uid', (int) $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================================================
// SPAM HEURISTICS
// ============================================================

// Returns true if user has hit the per-hour submission cap.
function check_submit_rate_limit(int $user_id): bool {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM submissions
         WHERE submitted_by = :uid
         AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
    );
    $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return (int) $stmt->fetchColumn() >= SUBMIT_RATE_LIMIT;
}

// Returns true if too many recent submissions share this URL's domain (site-wide, 24 h).
function check_domain_cooldown(string $url): bool {
    global $pdo;
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if ($host === '') return false;
    $norm = preg_replace('/^www\./i', '', $host); // treat www.example.com == example.com
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM submissions
         WHERE (url LIKE :p1 OR url LIKE :p2 OR url LIKE :p3 OR url LIKE :p4)
         AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)'
    );
    $stmt->bindValue(':p1', 'http://'  . $norm    . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p2', 'https://' . $norm    . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p3', 'http://www.'  . $norm . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p4', 'https://www.' . $norm . '/%', PDO::PARAM_STR);
    $stmt->execute();
    return (int) $stmt->fetchColumn() >= DOMAIN_RATE_LIMIT;
}

// ============================================================
// WORD FILTER
// ============================================================

// Loads and caches the blocked-phrase list from the database.
function load_wordfilter(): array {
    static $phrases = null;
    if ($phrases !== null) return $phrases;

    global $pdo;
    $phrases = [];
    $stmt = $pdo->query('SELECT phrase FROM wordfilter_rules WHERE enabled = 1 ORDER BY phrase ASC');
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $phrase) {
        $phrase = trim((string) $phrase);
        if ($phrase === '') {
            continue;
        }
        $phrases[] = splunk_strtolower($phrase);
    }
    return $phrases;
}

function normalize_wordfilter_phrase(string $phrase): string {
    $phrase = trim($phrase);
    $phrase = preg_replace('/\s+/u', ' ', $phrase);
    return splunk_strtolower($phrase);
}

function fetch_wordfilter_rules(): array {
    global $pdo;
    $stmt = $pdo->query('SELECT id, phrase, enabled, created_at, updated_at FROM wordfilter_rules ORDER BY phrase ASC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function add_wordfilter_rule(string $phrase, int $enabled = 1): array {
    global $pdo;
    $phrase = normalize_wordfilter_phrase($phrase);
    if ($phrase === '') {
        return ['ok' => false, 'error' => 'Enter a word or phrase to block.'];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO wordfilter_rules (phrase, enabled, created_at, updated_at) VALUES (:phrase, :enabled, NOW(), NOW())');
        $stmt->bindValue(':phrase', $phrase, PDO::PARAM_STR);
        $stmt->bindValue(':enabled', $enabled ? 1 : 0, PDO::PARAM_INT);
        $stmt->execute();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'That phrase is already in the filter.'];
        }
        throw $e;
    }

    return ['ok' => true];
}

function toggle_wordfilter_rule(int $id, int $enabled): bool {
    global $pdo;
    $stmt = $pdo->prepare('UPDATE wordfilter_rules SET enabled = :enabled, updated_at = NOW() WHERE id = :id');
    $stmt->bindValue(':enabled', $enabled ? 1 : 0, PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

function delete_wordfilter_rule(int $id): bool {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM wordfilter_rules WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

// Returns true if $text contains any blocked phrase (case-insensitive).
function check_wordfilter(string $text): bool {
    $lower = splunk_strtolower($text);
    foreach (load_wordfilter() as $phrase) {
        if (splunk_strpos($lower, $phrase) !== false) return true;
    }
    return false;
}

function request_ip_address(): string {
    return trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function request_user_agent(): string {
    return trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

function normalize_domain_from_input(string $input): string {
    $input = trim($input);
    if ($input === '') {
        return '';
    }

    $host = preg_match('#^https?://#i', $input)
        ? (string) parse_url($input, PHP_URL_HOST)
        : $input;
    $host = strtolower($host);
    $host = preg_replace('/^www\./i', '', $host);
    $host = preg_replace('/:\d+$/', '', $host);
    return $host;
}

function submission_domain_label(string $url): string {
    $domain = normalize_domain_from_input($url);
    return $domain === '' ? trim($url) : $domain;
}

function domain_page_url(string $domain): string {
    $domain = normalize_domain_from_input($domain);
    return SITE_URL . '/domain/' . rawurlencode($domain);
}

function fetch_items_by_domain(string $domain, int $limit = 100): array {
    global $pdo;

    $domain = normalize_domain_from_input($domain);
    if ($domain === '') {
        return [];
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM submissions
         WHERE (url LIKE :p1 OR url LIKE :p2 OR url LIKE :p3 OR url LIKE :p4)
         ORDER BY votes DESC, created_at DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':p1', 'http://' . $domain . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p2', 'https://' . $domain . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p3', 'http://www.' . $domain . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':p4', 'https://www.' . $domain . '/%', PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function normalize_pattern(string $value): string {
    $value = trim($value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return splunk_strtolower($value);
}

function normalize_ban_reason(string $reason): string {
    $reason = trim($reason);
    return $reason === '' ? 'No reason provided.' : $reason;
}

function log_mod_action(
    string $action_type,
    string $target_type,
    ?int $target_user_id,
    ?string $target_username,
    ?string $target_ip,
    ?string $target_domain,
    string $reason,
    ?int $moderator_id = null,
    string $source = 'admin_page',
    ?string $source_ref = null
): bool {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO mod_actions
         (action_type, target_type, target_user_id, target_username, target_ip, target_domain, reason, source, source_ref, moderator_id, created_at)
         VALUES (:action_type, :target_type, :target_user_id, :target_username, :target_ip, :target_domain, :reason, :source, :source_ref, :moderator_id, NOW())'
    );
    $stmt->bindValue(':action_type', $action_type, PDO::PARAM_STR);
    $stmt->bindValue(':target_type', $target_type, PDO::PARAM_STR);
    if ($target_user_id === null) {
        $stmt->bindValue(':target_user_id', null, PDO::PARAM_NULL);
    } else {
        $stmt->bindValue(':target_user_id', $target_user_id, PDO::PARAM_INT);
    }
    $stmt->bindValue(':target_username', $target_username, $target_username === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':target_ip', $target_ip, $target_ip === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':target_domain', $target_domain, $target_domain === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':reason', splunk_substr(normalize_ban_reason($reason), 0, 255), PDO::PARAM_STR);
    $stmt->bindValue(':source', $source, PDO::PARAM_STR);
    $stmt->bindValue(':source_ref', $source_ref, $source_ref === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    if ($moderator_id === null) {
        $stmt->bindValue(':moderator_id', null, PDO::PARAM_NULL);
    } else {
        $stmt->bindValue(':moderator_id', $moderator_id, PDO::PARAM_INT);
    }
    return $stmt->execute();
}

function mask_ip_public(string $ip): string {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.xxx';
        }
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $parts = explode(':', $ip);
        if (!empty($parts)) {
            $parts[count($parts) - 1] = 'xxxx';
            return implode(':', $parts);
        }
    }

    return 'masked';
}

function fetch_public_mod_actions(int $limit = 200): array {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT ma.*, m.username AS moderator_username
         FROM mod_actions ma
         LEFT JOIN users m ON m.id = ma.moderator_id
         ORDER BY ma.created_at DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function is_user_banned(int $user_id): bool {
    global $pdo;
    $stmt = $pdo->prepare('SELECT 1 FROM banned_users WHERE user_id = :uid LIMIT 1');
    $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return (bool) $stmt->fetchColumn();
}

function is_ip_banned(?string $ip = null): bool {
    global $pdo;
    $ip = $ip ?? request_ip_address();
    if ($ip === '') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM banned_ips WHERE ip_address = :ip LIMIT 1');
    $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $stmt->execute();
    return (bool) $stmt->fetchColumn();
}

function is_domain_banned(string $url): bool {
    global $pdo;
    $domain = normalize_domain_from_input($url);
    if ($domain === '') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM banned_domains WHERE domain = :domain LIMIT 1');
    $stmt->bindValue(':domain', $domain, PDO::PARAM_STR);
    $stmt->execute();
    return (bool) $stmt->fetchColumn();
}

function fetch_banned_users(): array {
    global $pdo;
    $stmt = $pdo->query(
        'SELECT bu.id, bu.user_id, bu.reason, bu.created_at, u.username, a.username AS admin_username
         FROM banned_users bu
         JOIN users u ON u.id = bu.user_id
         JOIN users a ON a.id = bu.created_by
         ORDER BY bu.created_at DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ban_user_by_username(string $username, string $reason = '', string $source = 'admin_page', ?string $source_ref = null): array {
    global $pdo;
    $user = find_user_by_username($username);
    if (!$user) {
        return ['ok' => false, 'error' => 'No such user exists.'];
    }

    $normalized_reason = normalize_ban_reason($reason);

    $stmt = $pdo->prepare('INSERT INTO banned_users (user_id, reason, created_by, created_at) VALUES (:uid, :reason, :admin_id, NOW())');
    $stmt->bindValue(':uid', (int) $user['id'], PDO::PARAM_INT);
    $stmt->bindValue(':reason', $normalized_reason, PDO::PARAM_STR);
    $admin_id = (int) current_user()['id'];
    $stmt->bindValue(':admin_id', $admin_id, PDO::PARAM_INT);
    try {
        $stmt->execute();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'That user is already banned.'];
        }
        throw $e;
    }
    log_mod_action('ban_user', 'user', (int) $user['id'], (string) $user['username'], null, null, $normalized_reason, $admin_id, $source, $source_ref);
    return ['ok' => true];
}

function unban_user_by_id(int $user_id): bool {
    global $pdo;
    $u = $pdo->prepare('SELECT username FROM users WHERE id = :uid LIMIT 1');
    $u->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $u->execute();
    $username = (string) ($u->fetchColumn() ?: '');

    $stmt = $pdo->prepare('DELETE FROM banned_users WHERE user_id = :uid');
    $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $ok = $stmt->execute();
    if ($ok && $stmt->rowCount() > 0 && function_exists('current_user') && current_user()) {
        log_mod_action('unban_user', 'user', $user_id, $username === '' ? null : $username, null, null, 'User unbanned.', (int) current_user()['id'], 'admin_page');
    }
    return $ok;
}

function fetch_banned_ips(): array {
    global $pdo;
    $stmt = $pdo->query(
        'SELECT bi.id, bi.ip_address, bi.reason, bi.created_at, a.username AS admin_username
         FROM banned_ips bi
         JOIN users a ON a.id = bi.created_by
         ORDER BY bi.created_at DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ban_ip_address(string $ip, string $reason = '', string $source = 'admin_page', ?string $source_ref = null): array {
    global $pdo;
    $ip = trim($ip);
    if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return ['ok' => false, 'error' => 'Enter a valid IPv4 or IPv6 address.'];
    }

    $normalized_reason = normalize_ban_reason($reason);

    $stmt = $pdo->prepare('INSERT INTO banned_ips (ip_address, reason, created_by, created_at) VALUES (:ip, :reason, :admin_id, NOW())');
    $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $stmt->bindValue(':reason', $normalized_reason, PDO::PARAM_STR);
    $admin_id = (int) current_user()['id'];
    $stmt->bindValue(':admin_id', $admin_id, PDO::PARAM_INT);
    try {
        $stmt->execute();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'That IP is already banned.'];
        }
        throw $e;
    }
    log_mod_action('ban_ip', 'ip', null, null, $ip, null, $normalized_reason, $admin_id, $source, $source_ref);
    return ['ok' => true];
}

function unban_ip_address(string $ip): bool {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM banned_ips WHERE ip_address = :ip');
    $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $ok = $stmt->execute();
    if ($ok && $stmt->rowCount() > 0 && function_exists('current_user') && current_user()) {
        log_mod_action('unban_ip', 'ip', null, null, $ip, null, 'IP unbanned.', (int) current_user()['id'], 'admin_page');
    }
    return $ok;
}

function fetch_banned_domains(): array {
    global $pdo;
    $stmt = $pdo->query(
        'SELECT bd.id, bd.domain, bd.reason, bd.created_at, a.username AS admin_username
         FROM banned_domains bd
         JOIN users a ON a.id = bd.created_by
         ORDER BY bd.created_at DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ban_domain(string $domain, string $reason = '', string $source = 'admin_page', ?string $source_ref = null): array {
    global $pdo;
    $domain = normalize_domain_from_input($domain);
    if ($domain === '') {
        return ['ok' => false, 'error' => 'Enter a valid domain.'];
    }

    $normalized_reason = normalize_ban_reason($reason);

    $stmt = $pdo->prepare('INSERT INTO banned_domains (domain, reason, created_by, created_at) VALUES (:domain, :reason, :admin_id, NOW())');
    $stmt->bindValue(':domain', $domain, PDO::PARAM_STR);
    $stmt->bindValue(':reason', $normalized_reason, PDO::PARAM_STR);
    $admin_id = (int) current_user()['id'];
    $stmt->bindValue(':admin_id', $admin_id, PDO::PARAM_INT);
    try {
        $stmt->execute();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'That domain is already banned.'];
        }
        throw $e;
    }
    log_mod_action('ban_domain', 'domain', null, null, null, $domain, $normalized_reason, $admin_id, $source, $source_ref);
    return ['ok' => true];
}

function unban_domain(string $domain): bool {
    global $pdo;
    $domain = normalize_domain_from_input($domain);
    $stmt = $pdo->prepare('DELETE FROM banned_domains WHERE domain = :domain');
    $stmt->bindValue(':domain', $domain, PDO::PARAM_STR);
    $ok = $stmt->execute();
    if ($ok && $stmt->rowCount() > 0 && function_exists('current_user') && current_user()) {
        log_mod_action('unban_domain', 'domain', null, null, null, $domain, 'Domain unbanned.', (int) current_user()['id'], 'admin_page');
    }
    return $ok;
}

function fetch_bot_rules(): array {
    global $pdo;
    $stmt = $pdo->query(
        'SELECT id, pattern, allowed, reason, created_at
         FROM bot_rules
         ORDER BY allowed DESC, pattern ASC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function upsert_bot_rule(string $pattern, int $allowed, string $reason = ''): array {
    global $pdo;
    $pattern = normalize_pattern($pattern);
    if ($pattern === '') {
        return ['ok' => false, 'error' => 'Enter a bot pattern.'];
    }

    $stmt = $pdo->prepare('INSERT INTO bot_rules (pattern, allowed, reason, created_by, created_at) VALUES (:pattern, :allowed, :reason, :admin_id, NOW()) ON DUPLICATE KEY UPDATE allowed = VALUES(allowed), reason = VALUES(reason), created_by = VALUES(created_by), created_at = VALUES(created_at)');
    $stmt->bindValue(':pattern', $pattern, PDO::PARAM_STR);
    $stmt->bindValue(':allowed', $allowed ? 1 : 0, PDO::PARAM_INT);
    $stmt->bindValue(':reason', trim($reason), PDO::PARAM_STR);
    $stmt->bindValue(':admin_id', (int) current_user()['id'], PDO::PARAM_INT);
    $stmt->execute();
    return ['ok' => true];
}

function delete_bot_rule(int $id): bool {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM bot_rules WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

function user_agent_matches_patterns(string $ua, array $patterns): bool {
    $ua = splunk_strtolower($ua);
    foreach ($patterns as $pattern) {
        if ($pattern !== '' && splunk_strpos($ua, splunk_strtolower($pattern)) !== false) {
            return true;
        }
    }
    return false;
}

function is_allowed_bot(): bool {
    $ua = request_user_agent();
    if ($ua === '') {
        return false;
    }

    $rules = fetch_bot_rules();
    foreach ($rules as $rule) {
        if (!((int) $rule['allowed'])) {
            continue;
        }
        if (user_agent_matches_patterns($ua, [$rule['pattern']])) {
            return true;
        }
    }

    return user_agent_matches_patterns($ua, KNOWN_GOOD_BOTS);
}

function is_blocked_bot(): bool {
    $ua = request_user_agent();
    if ($ua === '') {
        return false;
    }

    $rules = fetch_bot_rules();
    foreach ($rules as $rule) {
        if ((int) $rule['allowed']) {
            continue;
        }
        if (user_agent_matches_patterns($ua, [$rule['pattern']])) {
            return true;
        }
    }

    if (is_allowed_bot()) {
        return false;
    }

    return (bool) preg_match('/\b(bot|crawler|spider|scraper|fetch|archive)\b/i', $ua);
}

function get_action_block_reason(string $context = 'write', string $submission_url = ''): ?string {
    if (!is_logged_in()) {
        return 'You must be logged in to do that.';
    }

    if (is_user_banned((int) current_user()['id'])) {
        return 'This account is banned.';
    }

    if (is_ip_banned()) {
        return 'Your IP address is banned.';
    }

    if (is_blocked_bot()) {
        return 'Bot traffic is not allowed for this action.';
    }

    if ($context === 'submit' && $submission_url !== '' && is_domain_banned($submission_url)) {
        return 'That submission domain is banned.';
    }

    return null;
}

function fetch_suspicious_rules(): array {
    global $pdo;
    $stmt = $pdo->query('SELECT id, phrase, enabled, created_at, updated_at FROM suspicious_rules ORDER BY phrase ASC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function normalize_suspicious_phrase(string $phrase): string {
    $phrase = trim($phrase);
    $phrase = preg_replace('/\s+/u', ' ', $phrase);
    return splunk_strtolower($phrase);
}

function add_suspicious_rule(string $phrase, int $enabled = 1): array {
    global $pdo;
    $phrase = normalize_suspicious_phrase($phrase);
    if ($phrase === '') {
        return ['ok' => false, 'error' => 'Enter a suspicious phrase.'];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO suspicious_rules (phrase, enabled, created_at, updated_at) VALUES (:phrase, :enabled, NOW(), NOW())');
        $stmt->bindValue(':phrase', $phrase, PDO::PARAM_STR);
        $stmt->bindValue(':enabled', $enabled ? 1 : 0, PDO::PARAM_INT);
        $stmt->execute();
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'That suspicious phrase already exists.'];
        }
        throw $e;
    }

    return ['ok' => true];
}

function toggle_suspicious_rule(int $id, int $enabled): bool {
    global $pdo;
    $stmt = $pdo->prepare('UPDATE suspicious_rules SET enabled = :enabled, updated_at = NOW() WHERE id = :id');
    $stmt->bindValue(':enabled', $enabled ? 1 : 0, PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

function delete_suspicious_rule(int $id): bool {
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM suspicious_rules WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

function find_suspicious_hits(string $text): array {
    global $pdo;
    $lower = splunk_strtolower($text);
    $stmt = $pdo->query('SELECT phrase FROM suspicious_rules WHERE enabled = 1 ORDER BY phrase ASC');
    $hits = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $phrase) {
        $phrase = trim((string) $phrase);
        if ($phrase === '') {
            continue;
        }
        if (splunk_strpos($lower, splunk_strtolower($phrase)) !== false) {
            $hits[] = $phrase;
        }
    }
    return array_values(array_unique($hits));
}

function enqueue_moderation_item(
    string $queue_type,
    string $item_type,
    ?int $item_id,
    string $reason_code,
    string $reason_text,
    string $content_excerpt = '',
    array $meta = []
): bool {
    global $pdo;
    $user = function_exists('current_user') ? current_user() : null;
    $user_id = ($user && isset($user['id'])) ? (int) $user['id'] : null;
    $username = ($user && isset($user['username'])) ? (string) $user['username'] : null;
    $ip = request_ip_address();
    $ua = request_user_agent();
    $excerpt = trim($content_excerpt);

    $dedupe = $pdo->prepare(
        'SELECT COUNT(*) FROM moderation_queue
         WHERE queue_type = :queue_type
           AND status = :status
           AND item_type = :item_type
           AND reason_code = :reason_code
           AND COALESCE(item_id, 0) = :item_id
           AND COALESCE(user_id, 0) = :user_id
           AND COALESCE(ip_address, "") = :ip_address
           AND created_at > DATE_SUB(NOW(), INTERVAL :mins MINUTE)'
    );
    $dedupe->bindValue(':queue_type', $queue_type, PDO::PARAM_STR);
    $dedupe->bindValue(':status', 'pending', PDO::PARAM_STR);
    $dedupe->bindValue(':item_type', $item_type, PDO::PARAM_STR);
    $dedupe->bindValue(':reason_code', splunk_substr($reason_code, 0, 100), PDO::PARAM_STR);
    $dedupe->bindValue(':item_id', $item_id ?? 0, PDO::PARAM_INT);
    $dedupe->bindValue(':user_id', $user_id ?? 0, PDO::PARAM_INT);
    $dedupe->bindValue(':ip_address', $ip, PDO::PARAM_STR);
    $dedupe->bindValue(':mins', MODQUEUE_DEDUPE_WINDOW_MINUTES, PDO::PARAM_INT);
    $dedupe->execute();
    if ((int) $dedupe->fetchColumn() > 0) {
        return true;
    }

    $rate = $pdo->prepare(
        'SELECT COUNT(*) FROM moderation_queue
         WHERE queue_type = :queue_type
           AND reason_code = :reason_code
           AND COALESCE(ip_address, "") = :ip_address
           AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
    );
    $rate->bindValue(':queue_type', $queue_type, PDO::PARAM_STR);
    $rate->bindValue(':reason_code', splunk_substr($reason_code, 0, 100), PDO::PARAM_STR);
    $rate->bindValue(':ip_address', $ip, PDO::PARAM_STR);
    $rate->execute();
    if ((int) $rate->fetchColumn() >= MODQUEUE_RATE_LIMIT_PER_HOUR) {
        return true;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO moderation_queue
         (queue_type, status, item_type, item_id, user_id, username, ip_address, user_agent, reason_code, reason_text, content_excerpt, meta_json, created_at)
         VALUES (:queue_type, :status, :item_type, :item_id, :user_id, :username, :ip_address, :user_agent, :reason_code, :reason_text, :content_excerpt, :meta_json, NOW())'
    );
    $stmt->bindValue(':queue_type', $queue_type, PDO::PARAM_STR);
    $stmt->bindValue(':status', 'pending', PDO::PARAM_STR);
    $stmt->bindValue(':item_type', $item_type, PDO::PARAM_STR);
    if ($item_id === null) {
        $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
    } else {
        $stmt->bindValue(':item_id', $item_id, PDO::PARAM_INT);
    }
    if ($user_id !== null) {
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':username', $username ?? '', PDO::PARAM_STR);
    } else {
        $stmt->bindValue(':user_id', null, PDO::PARAM_NULL);
        $stmt->bindValue(':username', null, PDO::PARAM_NULL);
    }
    $stmt->bindValue(':ip_address', $ip === '' ? null : $ip, $ip === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':user_agent', $ua === '' ? null : splunk_substr($ua, 0, 255), $ua === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':reason_code', splunk_substr($reason_code, 0, 100), PDO::PARAM_STR);
    $stmt->bindValue(':reason_text', splunk_substr($reason_text, 0, 255), PDO::PARAM_STR);
    $stmt->bindValue(':content_excerpt', $excerpt === '' ? null : splunk_substr($excerpt, 0, 5000), $excerpt === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $meta_json = empty($meta) ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt->bindValue(':meta_json', $meta_json, $meta_json === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    return $stmt->execute();
}

function fetch_moderation_item_by_id(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM moderation_queue WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function extract_first_url_from_text(string $text): string {
    if (preg_match('~https?://[^\s\)\]\>\"\']+~i', $text, $m)) {
        return $m[0];
    }
    return '';
}

function find_submission_url_by_id(int $submission_id): string {
    global $pdo;
    $stmt = $pdo->prepare('SELECT url FROM submissions WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $submission_id, PDO::PARAM_INT);
    $stmt->execute();
    return (string) ($stmt->fetchColumn() ?: '');
}

function find_comment_submission_url(int $comment_id): string {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT s.url FROM comments c
         JOIN submissions s ON s.id = c.submission_id
         WHERE c.id = :id LIMIT 1'
    );
    $stmt->bindValue(':id', $comment_id, PDO::PARAM_INT);
    $stmt->execute();
    return (string) ($stmt->fetchColumn() ?: '');
}

function resolve_queue_item_domain(array $item): string {
    $meta = [];
    if (!empty($item['meta_json'])) {
        $decoded = json_decode((string) $item['meta_json'], true);
        if (is_array($decoded)) {
            $meta = $decoded;
        }
    }
    if (!empty($meta['domain'])) {
        return normalize_domain_from_input((string) $meta['domain']);
    }

    $item_type = (string) ($item['item_type'] ?? '');
    $item_id = isset($item['item_id']) ? (int) $item['item_id'] : 0;
    if ($item_id > 0) {
        if (in_array($item_type, ['submission', 'vote_attempt', 'save_attempt'], true)) {
            return normalize_domain_from_input(find_submission_url_by_id($item_id));
        }
        if ($item_type === 'comment') {
            return normalize_domain_from_input(find_comment_submission_url($item_id));
        }
    }

    return normalize_domain_from_input(extract_first_url_from_text((string) ($item['content_excerpt'] ?? '')));
}

function apply_moderation_quick_action(int $queue_id, string $action, int $admin_user_id): array {
    $item = fetch_moderation_item_by_id($queue_id);
    if (!$item) {
        return ['ok' => false, 'error' => 'Queue item not found.'];
    }

    $reason = 'Queue #' . $queue_id . ' - ' . (string) ($item['reason_text'] ?? '');
    if ($action === 'ban_user') {
        $user_id = isset($item['user_id']) ? (int) $item['user_id'] : 0;
        if ($user_id <= 0) {
            return ['ok' => false, 'error' => 'No user available on this queue item.'];
        }
        global $pdo;
        $u = $pdo->prepare('SELECT username FROM users WHERE id = :uid LIMIT 1');
        $u->bindValue(':uid', $user_id, PDO::PARAM_INT);
        $u->execute();
        $target_username = (string) ($u->fetchColumn() ?: '');

        $stmt = $pdo->prepare('INSERT INTO banned_users (user_id, reason, created_by, created_at) VALUES (:uid, :reason, :admin, NOW())');
        try {
            $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':reason', splunk_substr(normalize_ban_reason($reason), 0, 255), PDO::PARAM_STR);
            $stmt->bindValue(':admin', $admin_user_id, PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
        log_mod_action('ban_user', 'user', $user_id, $target_username === '' ? null : $target_username, null, null, $reason, $admin_user_id, 'queue_quick_action', 'queue:' . $queue_id);
    } elseif ($action === 'ban_ip') {
        $ip = (string) ($item['ip_address'] ?? '');
        if ($ip === '') {
            return ['ok' => false, 'error' => 'No IP available on this queue item.'];
        }
        $res = ban_ip_address($ip, $reason, 'queue_quick_action', 'queue:' . $queue_id);
        if (!$res['ok'] && $res['error'] !== 'That IP is already banned.') {
            return $res;
        }
    } elseif ($action === 'ban_domain') {
        $domain = resolve_queue_item_domain($item);
        if ($domain === '') {
            return ['ok' => false, 'error' => 'No domain found on this queue item.'];
        }
        $res = ban_domain($domain, $reason, 'queue_quick_action', 'queue:' . $queue_id);
        if (!$res['ok'] && $res['error'] !== 'That domain is already banned.') {
            return $res;
        }
    } else {
        return ['ok' => false, 'error' => 'Unknown quick action.'];
    }

    review_moderation_item($queue_id, 'acted', $admin_user_id);
    return ['ok' => true];
}

function fetch_moderation_items(string $queue_type = 'mod', string $status = 'pending', int $limit = 200): array {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT mq.*, reviewer.username AS reviewed_by_username
         FROM moderation_queue mq
         LEFT JOIN users reviewer ON reviewer.id = mq.reviewed_by
         WHERE mq.queue_type = :queue_type AND mq.status = :status
         ORDER BY mq.created_at DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':queue_type', $queue_type, PDO::PARAM_STR);
    $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function review_moderation_item(int $id, string $status, int $reviewed_by): bool {
    if (!in_array($status, ['dismissed', 'acted'], true)) {
        return false;
    }
    global $pdo;
    $stmt = $pdo->prepare('UPDATE moderation_queue SET status = :status, reviewed_at = NOW(), reviewed_by = :reviewed_by WHERE id = :id');
    $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    $stmt->bindValue(':reviewed_by', $reviewed_by, PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
}

// ============================================================
// SEARCH
// ============================================================

/**
 * Parse a search query and extract operators.
 *
 * Supports:
 * - Basic keywords (searched in title and description)
 * - -word: exclude word from results
 * - user:<username>: filter by user
 * - cat:<category>: filter by category
 * - before:<date>: filter submissions before date (format: YYYY-MM-DD or MM-DD-YYYY)
 *
 * @param string $query The search query string
 * @return array Array with keys: keywords, exclude, user, category, before_date
 */
function parse_search_query(string $query): array {
    $query = trim($query);
    $keywords = [];
    $exclude = [];
    $user = null;
    $category = null;
    $before_date = null;

    $parts = preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY);

    foreach ($parts as $part) {
        // Exclude: -word
        if (preg_match('/^-(.+)$/', $part, $m)) {
            $exclude[] = $m[1];
        }
        // User filter: user:username
        elseif (preg_match('/^user:(.+)$/', $part, $m)) {
            $user = trim($m[1]);
        }
        // Category filter: cat:category
        elseif (preg_match('/^cat:(.+)$/', $part, $m)) {
            $category = trim($m[1]);
        }
        // Date filter: before:date
        elseif (preg_match('/^before:(.+)$/', $part, $m)) {
            $before_date = trim($m[1]);
        }
        // Regular keyword
        else {
            $keywords[] = $part;
        }
    }

    return [
        'keywords' => $keywords,
        'exclude' => $exclude,
        'user' => $user,
        'category' => $category,
        'before_date' => $before_date,
    ];
}

/**
 * Normalize a date string to YYYY-MM-DD format.
 * Accepts: YYYY-MM-DD or MM-DD-YYYY
 */
function normalize_search_date(string $date_str): ?string {
    $date_str = trim($date_str);

    // Try YYYY-MM-DD
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $date_str, $m)) {
        $year = (int) $m[1];
        $month = (int) $m[2];
        $day = (int) $m[3];
    }
    // Try MM-DD-YYYY
    elseif (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $date_str, $m)) {
        $month = (int) $m[1];
        $day = (int) $m[2];
        $year = (int) $m[3];
    }
    else {
        return null;
    }

    // Validate
    if ($month < 1 || $month > 12 || $day < 1 || $day > 31 || $year < 1900 || $year > 2100) {
        return null;
    }

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

/**
 * Execute a search query with operators.
 *
 * @param array $params Parsed search parameters from parse_search_query()
 * @param int $limit Results limit
 * @return array Search results
 */
function search_submissions(array $params, int $limit = 100): array {
    global $pdo;

    $keywords = $params['keywords'] ?? [];
    $exclude = $params['exclude'] ?? [];
    $user = $params['user'] ?? null;
    $category = $params['category'] ?? null;
    $before_date = $params['before_date'] ?? null;

    $where_parts = ['1=1'];
    $bindings = [];

    // Keyword search: title and description
    if (!empty($keywords)) {
        $keyword_where = [];
        foreach ($keywords as $i => $kw) {
            $key_title = ':keyword_title_' . $i;
            $key_desc = ':keyword_desc_' . $i;
            $bindings[$key_title] = '%' . $kw . '%';
            $bindings[$key_desc] = '%' . $kw . '%';
            $keyword_where[] = "(title LIKE $key_title OR description LIKE $key_desc)";
        }
        if (!empty($keyword_where)) {
            $where_parts[] = '(' . implode(' AND ', $keyword_where) . ')';
        }
    }

    // Exclude words
    foreach ($exclude as $i => $ex) {
        $key = ':exclude_' . $i;
        $bindings[$key] = '%' . $ex . '%';
        $where_parts[] = "(title NOT LIKE $key AND description NOT LIKE $key)";
    }

    // User filter
    if ($user !== null && $user !== '') {
        $where_parts[] = 'submitted_by IN (SELECT id FROM users WHERE username = :search_user)';
        $bindings[':search_user'] = $user;
    }

    // Category filter
    if ($category !== null && $category !== '') {
        $where_parts[] = 'category = :search_category';
        $bindings[':search_category'] = $category;
    }

    // Before date filter
    if ($before_date !== null && $before_date !== '') {
        $normalized = normalize_search_date($before_date);
        if ($normalized) {
            $where_parts[] = 'DATE(created_at) < :search_before_date';
            $bindings[':search_before_date'] = $normalized;
        }
    }

    $where_clause = implode(' AND ', $where_parts);
    $sql = "SELECT * FROM submissions WHERE $where_clause ORDER BY votes DESC, created_at DESC LIMIT :limit";

    $stmt = $pdo->prepare($sql);
    foreach ($bindings as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}