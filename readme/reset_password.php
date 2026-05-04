<?php
require_once 'includes/db.php';
require_once 'includes/config.php';

echo "<h3>Database Debug Info:</h3>";
echo "Connecting to DB: " . DB_NAME . "<br>";

$username = 'admin';
$new_password = 'admin123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

try {
    // Check if user exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    $user = $check->fetch();

    if ($user) {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, status = 'Active' WHERE username = ?");
        $stmt->execute([$hashed_password, $username]);
        echo "<p style='color:green;'><b>Success!</b> Password for user 'admin' has been reset to <b>admin123</b>.</p>";
    } else {
        // Create user if not exists
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role_id, status) VALUES (?, ?, 'Super Admin', 1, 'Active')");
        $stmt->execute([$username, $hashed_password]);
        echo "<p style='color:blue;'><b>Success!</b> User 'admin' did not exist, so it has been created with password <b>admin123</b>.</p>";
    }
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'><b>Database Error:</b> " . $e->getMessage() . "</p>";
}
?>
