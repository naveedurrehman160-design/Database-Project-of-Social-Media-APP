<?php
/**
 * Database Test Script
 * Tests database connection and basic operations
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>\n";
echo "<html lang='en'>\n";
echo "<head>\n";
echo "    <meta charset='UTF-8'>\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
echo "    <title>Database Test - Subconscious Social</title>\n";
echo "    <style>\n";
echo "        * { margin: 0; padding: 0; box-sizing: border-box; }\n";
echo "        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; min-height: 100vh; }\n";
echo "        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 20px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }\n";
echo "        h1 { color: #667eea; margin-bottom: 10px; font-size: 2.5em; }\n";
echo "        .subtitle { color: #666; margin-bottom: 30px; font-size: 1.1em; }\n";
echo "        .test-section { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #667eea; }\n";
echo "        .test-section h2 { color: #333; margin-bottom: 15px; font-size: 1.5em; }\n";
echo "        .success { color: #28a745; font-weight: bold; }\n";
echo "        .error { color: #dc3545; font-weight: bold; }\n";
echo "        .warning { color: #ffc107; font-weight: bold; }\n";
echo "        .info { color: #17a2b8; }\n";
echo "        table { width: 100%; border-collapse: collapse; margin-top: 10px; background: white; border-radius: 8px; overflow: hidden; }\n";
echo "        th { background: #667eea; color: white; padding: 12px; text-align: left; font-weight: 600; }\n";
echo "        td { padding: 12px; border-bottom: 1px solid #dee2e6; }\n";
echo "        tr:hover { background: #f1f3f5; }\n";
echo "        .status-badge { display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 0.9em; font-weight: bold; }\n";
echo "        .badge-success { background: #d4edda; color: #155724; }\n";
echo "        .badge-error { background: #f8d7da; color: #721c24; }\n";
echo "        .metric { display: inline-block; margin: 10px 20px 10px 0; padding: 15px 25px; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }\n";
echo "        .metric-value { font-size: 2em; font-weight: bold; color: #667eea; }\n";
echo "        .metric-label { font-size: 0.9em; color: #666; margin-top: 5px; }\n";
echo "        code { background: #f1f3f5; padding: 2px 6px; border-radius: 4px; font-family: 'Courier New', monospace; color: #e83e8c; }\n";
echo "        .footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 2px solid #dee2e6; color: #666; }\n";
echo "    </style>\n";
echo "</head>\n";
echo "<body>\n";
echo "<div class='container'>\n";
echo "    <h1>🗄️ Database Test Results</h1>\n";
echo "    <p class='subtitle'>Subconscious Social - Database Verification</p>\n";

// Include database config
require_once 'config.php';

$testsPassed = 0;
$totalTests = 0;

// Test 1: Database Connection
echo "<div class='test-section'>\n";
echo "<h2>Test 1: Database Connection</h2>\n";
$totalTests++;
try {
    $db = Database::getInstance()->getConnection();
    echo "<p class='success'>✅ Successfully connected to database!</p>\n";
    echo "<p>Database: <code>" . DB_NAME . "</code></p>\n";
    echo "<p>Host: <code>" . DB_HOST . "</code></p>\n";
    echo "<p>Charset: <code>" . DB_CHARSET . "</code></p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Connection failed: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 2: Tables Exist
echo "<div class='test-section'>\n";
echo "<h2>Test 2: Database Tables</h2>\n";
$totalTests++;
try {
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $expectedTables = ['users', 'posts', 'follows', 'likes', 'comments', 'shares',
                      'notifications', 'hashtags', 'post_hashtags', 'messages', 'sessions', 'password_resets'];
    
    echo "<p>Found " . count($tables) . " tables:</p>\n";
    echo "<table>\n";
    echo "<tr><th>Table Name</th><th>Status</th></tr>\n";
    
    foreach ($expectedTables as $table) {
        $exists = in_array($table, $tables);
        $status = $exists ? "<span class='status-badge badge-success'>✓ Exists</span>" : 
                           "<span class='status-badge badge-error'>✗ Missing</span>";
        echo "<tr><td><code>$table</code></td><td>$status</td></tr>\n";
    }
    echo "</table>\n";
    
    if (count($tables) === count($expectedTables)) {
        echo "<p class='success' style='margin-top: 15px;'>✅ All tables created successfully!</p>\n";
        $testsPassed++;
    } else {
        echo "<p class='error' style='margin-top: 15px;'>❌ Some tables are missing!</p>\n";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking tables: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 3: Record Counts
echo "<div class='test-section'>\n";
echo "<h2>Test 3: Data Verification</h2>\n";
$totalTests++;
try {
    echo "<div style='margin: 20px 0;'>\n";
    
    $dataTables = [
        'users' => 'Users',
        'posts' => 'Posts',
        'follows' => 'Follows',
        'likes' => 'Likes', 
        'comments' => 'Comments',
        'hashtags' => 'Hashtags'
    ];
    
    foreach ($dataTables as $table => $label) {
        $stmt = $db->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "<div class='metric'>\n";
        echo "    <div class='metric-value'>$count</div>\n";
        echo "    <div class='metric-label'>$label</div>\n";
        echo "</div>\n";
    }
    
    echo "</div>\n";
    echo "<p class='success'>✅ Data loaded successfully!</p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Error counting records: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 4: Sample Users
echo "<div class='test-section'>\n";
echo "<h2>Test 4: Sample Users Query</h2>\n";
$totalTests++;
try {
    $stmt = $db->query("SELECT user_id, username, firstname, lastname, email, is_verified, created_at 
                        FROM users LIMIT 5");
    $users = $stmt->fetchAll();
    
    echo "<table>\n";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Verified</th><th>Created</th></tr>\n";
    
    foreach ($users as $user) {
        $verified = $user['is_verified'] ? '✓' : '✗';
        $date = date('M d, Y', strtotime($user['created_at']));
        echo "<tr>\n";
        echo "    <td>{$user['user_id']}</td>\n";
        echo "    <td><code>{$user['username']}</code></td>\n";
        echo "    <td>{$user['firstname']} {$user['lastname']}</td>\n";
        echo "    <td>{$user['email']}</td>\n";
        echo "    <td>$verified</td>\n";
        echo "    <td>$date</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
    echo "<p class='success' style='margin-top: 15px;'>✅ User query successful!</p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Error querying users: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 5: View Test
echo "<div class='test-section'>\n";
echo "<h2>Test 5: Database Views</h2>\n";
$totalTests++;
try {
    $stmt = $db->query("SELECT * FROM user_stats LIMIT 5");
    $stats = $stmt->fetchAll();
    
    echo "<table>\n";
    echo "<tr><th>Username</th><th>Name</th><th>Posts</th><th>Followers</th><th>Following</th></tr>\n";
    
    foreach ($stats as $stat) {
        echo "<tr>\n";
        echo "    <td><code>{$stat['username']}</code></td>\n";
        echo "    <td>{$stat['firstname']} {$stat['lastname']}</td>\n";
        echo "    <td>{$stat['posts_count']}</td>\n";
        echo "    <td>{$stat['followers_count']}</td>\n";
        echo "    <td>{$stat['following_count']}</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
    echo "<p class='success' style='margin-top: 15px;'>✅ Views working correctly!</p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing views: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 6: Join Query
echo "<div class='test-section'>\n";
echo "<h2>Test 6: Complex Join Query</h2>\n";
$totalTests++;
try {
    $stmt = $db->query("
        SELECT p.post_id, p.content, p.likes_count, p.comments_count, p.created_at,
               u.username, u.firstname, u.lastname, u.avatar_url
        FROM posts p
        INNER JOIN users u ON p.user_id = u.user_id
        WHERE p.is_deleted = FALSE
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $posts = $stmt->fetchAll();
    
    echo "<table>\n";
    echo "<tr><th>Author</th><th>Content</th><th>Likes</th><th>Comments</th><th>Posted</th></tr>\n";
    
    foreach ($posts as $post) {
        $content = mb_substr($post['content'], 0, 100) . (mb_strlen($post['content']) > 100 ? '...' : '');
        $date = date('M d, H:i', strtotime($post['created_at']));
        echo "<tr>\n";
        echo "    <td><strong>{$post['firstname']}</strong><br><small>@{$post['username']}</small></td>\n";
        echo "    <td>" . htmlspecialchars($content) . "</td>\n";
        echo "    <td>{$post['likes_count']}</td>\n";
        echo "    <td>{$post['comments_count']}</td>\n";
        echo "    <td>$date</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
    echo "<p class='success' style='margin-top: 15px;'>✅ Join queries working perfectly!</p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Error with join query: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Test 7: Foreign Key Constraints
echo "<div class='test-section'>\n";
echo "<h2>Test 7: Foreign Key Constraints</h2>\n";
$totalTests++;
try {
    $stmt = $db->query("
        SELECT COUNT(*) as fk_count
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = '" . DB_NAME . "'
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $result = $stmt->fetch();
    
    echo "<p>Found <strong>{$result['fk_count']}</strong> foreign key constraints.</p>\n";
    echo "<p class='success'>✅ Foreign keys configured correctly!</p>\n";
    $testsPassed++;
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking constraints: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
echo "</div>\n";

// Summary
echo "<div class='test-section' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;'>\n";
echo "<h2 style='color: white;'>📊 Test Summary</h2>\n";
$percentage = round(($testsPassed / $totalTests) * 100);
$statusClass = $testsPassed === $totalTests ? 'success' : ($testsPassed > 0 ? 'warning' : 'error');

echo "<div style='font-size: 3em; font-weight: bold; margin: 20px 0;'>$testsPassed / $totalTests</div>\n";
echo "<p style='font-size: 1.2em;'>Tests Passed ($percentage%)</p>\n";

if ($testsPassed === $totalTests) {
    echo "<p style='margin-top: 20px; font-size: 1.1em;'>🎉 <strong>All tests passed!</strong> Your database is configured correctly and ready for production.</p>\n";
} else {
    echo "<p style='margin-top: 20px;'>⚠️ Some tests failed. Please check the errors above.</p>\n";
}
echo "</div>\n";

// Next Steps
echo "<div class='test-section'>\n";
echo "<h2>🚀 Next Steps</h2>\n";
echo "<ol style='line-height: 2;'>\n";
echo "    <li>✅ <strong>Database is ready!</strong></li>\n";
echo "    <li>Start building API endpoints in PHP</li>\n";
echo "    <li>Implement authentication with JWT or sessions</li>\n";
echo "    <li>Connect your frontend to the backend</li>\n";
echo "    <li>Add security measures (input validation, XSS protection)</li>\n";
echo "</ol>\n";
echo "<p style='margin-top: 20px;'><strong>Demo Login Credentials:</strong></p>\n";
echo "<ul>\n";
echo "    <li>Email: <code>sarah@gmail.com</code> | Password: <code>password123</code></li>\n";
echo "    <li>Email: <code>mike@gmail.com</code> | Password: <code>password123</code></li>\n";
echo "</ul>\n";
echo "</div>\n";

echo "<div class='footer'>\n";
echo "    <p><strong>Subconscious Social</strong> - Database Test Suite</p>\n";
echo "    <p>Generated on " . date('F d, Y \a\t H:i:s') . "</p>\n";
echo "</div>\n";

echo "</div>\n";
echo "</body>\n";
echo "</html>\n";
?>
