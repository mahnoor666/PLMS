<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = "Return Book";

if (!hasPermission('return_book.php')) {
    $_SESSION['error'] = "Access denied.";
    redirect('index.php');
}

// Handle Return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_return'])) {
    $issue_id = $_POST['issue_id'];
    $return_date = $_POST['return_date'];
    $fine = $_POST['fine'] ?? 0;

    try {
        $pdo->beginTransaction();

        // 1. Get issued book details
        $stmt = $pdo->prepare("SELECT book_id FROM issued_books WHERE id = ?");
        $stmt->execute([$issue_id]);
        $issued = $stmt->fetch();

        if ($issued) {
            // 2. Update transaction status
            $stmt = $pdo->prepare("UPDATE issued_books SET return_date = ?, status = 'Returned', fine_amount = ? WHERE id = ?");
            $stmt->execute([$return_date, $fine, $issue_id]);

            // 3. Update Book availability
            $stmt = $pdo->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?");
            $stmt->execute([$issued['book_id']]);

            $pdo->commit();
            $_SESSION['success'] = "Book returned successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Error: Transaction record not found.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Fetch pending returns from DB
$sql = "SELECT i.*, b.title AS book_title, m.full_name AS member_name 
        FROM issued_books i 
        JOIN books b ON i.book_id = b.id 
        JOIN members m ON i.member_id = m.id 
        WHERE i.status != 'Returned' 
        ORDER BY i.due_date ASC";
$issued_books = $pdo->query($sql)->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Return Book</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Return Book</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="row">
                <div class="col-md-12">
                    <div class="card card-success card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title">Pending Returns</h3>
                            <div class="card-tools">
                                <div class="input-group input-group-sm" style="width: 250px;">
                                    <input type="text" name="table_search" class="form-control float-right" placeholder="Search Member or Book...">
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-default">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Transaction ID</th>
                                            <th>Member</th>
                                            <th>Book Title</th>
                                            <th>Issue Date</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th style="width: 150px">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($issued_books as $issue): ?>
                                        <tr>
                                            <td>#<?php echo $issue['id']; ?></td>
                                            <td><strong><?php echo $issue['member_name']; ?></strong></td>
                                            <td><?php echo $issue['book_title']; ?></td>
                                            <td><?php echo date('d M Y', strtotime($issue['issue_date'])); ?></td>
                                            <td><?php echo date('d M Y', strtotime($issue['due_date'])); ?></td>
                                            <td>
                                                <span class="badge <?php echo $issue['status'] === 'Overdue' ? 'bg-danger' : 'bg-primary'; ?>">
                                                    <?php echo $issue['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#returnModal<?php echo $issue['id']; ?>">
                                                    <i class="fas fa-undo"></i> Return
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Return Confirmation Modal -->
                                        <div class="modal fade" id="returnModal<?php echo $issue['id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form action="return_book.php" method="POST">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Confirm Return</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Are you sure you want to record the return for:</p>
                                                            <p><strong>Book:</strong> <?php echo $issue['book_title']; ?></p>
                                                            <p><strong>Member:</strong> <?php echo $issue['member_name']; ?></p>
                                                            
                                                            <?php if ($issue['status'] === 'Overdue'): ?>
                                                                <div class="alert alert-warning">
                                                                    <i class="fas fa-exclamation-triangle"></i> This book is overdue!
                                                                    <div class="mt-2">
                                                                        <label class="form-label">Fine Amount (Optional)</label>
                                                                        <input type="number" name="fine" class="form-control" placeholder="0.00" step="0.01">
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>

                                                            <div class="mb-3">
                                                                <label class="form-label">Return Date</label>
                                                                <input type="date" name="return_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <input type="hidden" name="issue_id" value="<?php echo $issue['id']; ?>">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="confirm_return" class="btn btn-success">Confirm Return</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'layouts/footer.php'; ?>
