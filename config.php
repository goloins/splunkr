<?php

/*
    splunkr - a content aggregator for anything you dig up! 
    2026 - infinity, by the splunkr team.

    config.php - configuration file for splunkr.

*/

// database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'splunkr');
define('DB_USER', 'root');
define('DB_PASS', 'password');

// other configuration
define('SITE_NAME', 'splunkr');
define('SITE_URL', 'http://localhost/splunkr');
define('HOMEPAGE_ITEMS_PER_PAGE', 25);
define('MAX_TITLE_LENGTH', 120);
define('MAX_DESCRIPTION_LENGTH', 3000);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGE_SIZE', 10 * 1024 * 1024); // 10 MB
define('DEFAULT_THUMBNAIL', SITE_URL . '/img/default_thumbnail.png');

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

//comments support markdown so:
function render_comment($content) {
    //need to handle markdown rendering here, but for now just return the content, todo.
    return nl2br(htmlspecialchars($content));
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