<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = "Unauthorized access.";
    redirect('index.php');
}

$role_id = $_GET['role_id'] ?? null;
if (!$role_id) {
    redirect('roles.php');
}

// Fetch Role Details
$stmt = $pdo->prepare("SELECT * FROM sys_roles WHERE id = ?");
$stmt->execute([$role_id]);
$role = $stmt->fetch();

if (!$role) {
    redirect('roles.php');
}

$page_title = "Manage Permissions - " . $role['role_name'];

// Handle Permission Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_permissions'])) {
    $assigned_pages = $_POST['pages'] ?? [];

    try {
        $pdo->beginTransaction();
        
        // 1. Clear existing permissions for this role
        $stmt = $pdo->prepare("DELETE FROM role_access WHERE role_id = ?");
        $stmt->execute([$role_id]);

        // 2. Insert new permissions
        if (!empty($assigned_pages)) {
            $stmt = $pdo->prepare("INSERT INTO role_access (role_id, page_id, can_view) VALUES (?, ?, 1)");
            foreach ($assigned_pages as $page_id) {
                $stmt->execute([$role_id, $page_id]);
            }
        }

        $pdo->commit();
        $_SESSION['success'] = "Permissions updated for " . $role['role_name'];
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Fetch All Pages
$all_pages = $pdo->query("SELECT * FROM sys_pages ORDER BY sort_order ASC")->fetchAll();

// Fetch Currently Assigned Pages
$stmt = $pdo->prepare("SELECT page_id FROM role_access WHERE role_id = ?");
$stmt->execute([$role_id]);
$current_permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">Role Permissions: <?php echo $role['role_name']; ?></h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="roles.php">Roles</a></li>
                        <li class="breadcrumb-item active">Permissions</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="card card-warning card-outline shadow-sm">
                <form action="permissions.php?role_id=<?php echo $role_id; ?>" method="POST">
                    <div class="card-header">
                        <h3 class="card-title">Module Access Matrix</h3>
                        <div class="card-tools">
                            <button type="submit" name="save_permissions" class="btn btn-success btn-sm">
                                <i class="fas fa-save"></i> Save Permissions
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Select the modules this role is allowed to access.</p>
                        <div class="row">
                            <?php foreach ($all_pages as $page): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="form-check form-switch p-3 border rounded shadow-sm">
                                        <input class="form-check-input" type="checkbox" name="pages[]" 
                                               value="<?php echo $page['id']; ?>" 
                                               id="page_<?php echo $page['id']; ?>"
                                               <?php echo in_array($page['id'], $current_permissions) ? 'checked' : ''; ?>
                                               <?php echo ($role_id == 1) ? 'disabled checked' : ''; ?> >
                                        <label class="form-check-label ms-2" for="page_<?php echo $page['id']; ?>">
                                            <i class="<?php echo $page['icon']; ?> text-primary me-2"></i>
                                            <?php echo $page['page_title']; ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($role_id == 1): ?>
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i> Super Admin role has access to all modules by default.
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include 'layouts/footer.php'; ?>
