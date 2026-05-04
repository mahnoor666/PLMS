<?php
/**
 * Global Helper Functions
 */

/**
 * Redirect to a specific page
 */
function redirect($path) {
    if (strpos($path, 'http') === 0) {
        header("Location: " . $path);
    } else {
        header("Location: " . BASE_URL . $path);
    }
    exit();
}

/**
 * Check if the user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the user has permission to access a specific page
 */
function hasPermission($page_path) {
    global $pdo;
    
    if (!isLoggedIn()) return false;
    
    $role_id = $_SESSION['role_id'];
    
    // Super Admin has access to everything
    if ($role_id == 1) return true;
    
    $stmt = $pdo->prepare("
        SELECT ra.can_view 
        FROM role_access ra 
        JOIN sys_pages sp ON ra.page_id = sp.id 
        WHERE ra.role_id = ? AND sp.file_path = ?
    ");
    $stmt->execute([$role_id, $page_path]);
    $access = $stmt->fetch();
    
    return $access && $access['can_view'] == 1;
}

/**
 * Get page information (title, breadcrumbs) from DB
 */
function getPageInfo($file_path) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM sys_pages WHERE file_path = ?");
    $stmt->execute([$file_path]);
    return $stmt->fetch();
}

/**
 * Display a success or error message from session
 */
function displayFlashMessages() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
}
?>
