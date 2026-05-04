<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = "Unauthorized access.";
    redirect('index.php');
}

$page_title = "Manage Roles";

// Handle Role Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_role'])) {
    $name = trim($_POST['role_name']);
    $desc = trim($_POST['description']);

    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO sys_roles (role_name, description) VALUES (?, ?)");
            $stmt->execute([$name, $desc]);
            $_SESSION['success'] = "Role '$name' created successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Roles
$roles = $pdo->query("SELECT * FROM sys_roles ORDER BY id DESC")->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">System Roles</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Roles</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header">
                    <h3 class="card-title">Roles & Permissions</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRoleModal">
                            <i class="fas fa-plus"></i> Add New Role
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Role Name</th>
                                <th>Description</th>
                                <th style="width: 200px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roles as $role): ?>
                            <tr>
                                <td><?php echo $role['id']; ?></td>
                                <td><strong><?php echo $role['role_name']; ?></strong></td>
                                <td><?php echo $role['description']; ?></td>
                                <td>
                                    <a href="permissions.php?role_id=<?php echo $role['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-key"></i> Permissions
                                    </a>
                                    <button class="btn btn-info btn-sm"><i class="fas fa-edit"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add Role Modal -->
<div class="modal fade" id="addRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="roles.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New System Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Role Name</label>
                        <input type="text" name="role_name" class="form-control" placeholder="e.g., Guest" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_role" class="btn btn-primary">Save Role</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
