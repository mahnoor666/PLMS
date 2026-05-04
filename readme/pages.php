<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = "Unauthorized access.";
    redirect('index.php');
}

$page_title = "Manage Pages";

// Handle Page Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_page'])) {
    $title = $_POST['page_title'];
    $path = $_POST['file_path'];
    $icon = $_POST['icon'] ?: 'far fa-circle';
    $order = (int)$_POST['sort_order'];

    try {
        $stmt = $pdo->prepare("INSERT INTO sys_pages (page_title, file_path, icon, sort_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $path, $icon, $order]);
        $_SESSION['success'] = "Page '$title' added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Fetch Pages
$pages = $pdo->query("SELECT * FROM sys_pages ORDER BY sort_order ASC")->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">System Pages</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Pages</li>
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
                    <h3 class="card-title">Pages Configuration</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPageModal">
                            <i class="fas fa-plus"></i> Add New Page
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Icon</th>
                                <th>Page Title</th>
                                <th>File Path</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pages as $page): ?>
                            <tr>
                                <td><?php echo $page['sort_order']; ?></td>
                                <td><i class="<?php echo $page['icon']; ?>"></i></td>
                                <td><strong><?php echo $page['page_title']; ?></strong></td>
                                <td><code><?php echo $page['file_path']; ?></code></td>
                                <td>
                                    <button class="btn btn-info btn-sm"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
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

<!-- Add Page Modal -->
<div class="modal fade" id="addPageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="pages.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New System Page</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Page Title</label>
                        <input type="text" name="page_title" class="form-control" placeholder="e.g., Manage Books" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">File Path</label>
                        <input type="text" name="file_path" class="form-control" placeholder="e.g., books.php" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon Class (FontAwesome)</label>
                        <input type="text" name="icon" class="form-control" placeholder="e.g., fas fa-book">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_page" class="btn btn-primary">Save Page</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
