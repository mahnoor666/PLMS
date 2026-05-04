<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = "Issue Book";

if (!hasPermission('issue_book.php')) {
    $_SESSION['error'] = "Access denied.";
    redirect('index.php');
}

// Handle Issuance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_book'])) {
    $book_id = $_POST['book_id'];
    $member_id = $_POST['member_id'];
    $issue_date = $_POST['issue_date'];
    $due_date = $_POST['due_date'];

    try {
        $pdo->beginTransaction();

        // 1. Check book availability
        $stmt = $pdo->prepare("SELECT available_quantity FROM books WHERE id = ? FOR UPDATE");
        $stmt->execute([$book_id]);
        $book = $stmt->fetch();

        if ($book && $book['available_quantity'] > 0) {
            // 2. Record issuance
            $stmt = $pdo->prepare("INSERT INTO issued_books (book_id, member_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, 'Issued')");
            $stmt->execute([$book_id, $member_id, $issue_date, $due_date]);

            // 3. Update book availability
            $stmt = $pdo->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ?");
            $stmt->execute([$book_id]);

            $pdo->commit();
            $_SESSION['success'] = "Book issued successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Error: Book is currently not available.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Fetch available books and active members
$books = $pdo->query("SELECT id, title FROM books WHERE available_quantity > 0 ORDER BY title ASC")->fetchAll();
$members = $pdo->query("SELECT id, full_name FROM members WHERE status = 'Active' ORDER BY full_name ASC")->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Issue Book</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Issue Book</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card card-warning card-outline shadow">
                        <div class="card-header">
                            <h3 class="card-title">Book Issuance Form</h3>
                        </div>
                        <form action="issue_book.php" method="POST">
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Select Member</label>
                                    <select name="member_id" class="form-select" required>
                                        <option value="">-- Select Member --</option>
                                        <?php foreach ($members as $member): ?>
                                            <option value="<?php echo $member['id']; ?>"><?php echo $member['full_name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Select Book</label>
                                    <select name="book_id" class="form-select" required>
                                        <option value="">-- Select Book --</option>
                                        <?php foreach ($books as $book): ?>
                                            <option value="<?php echo $book['id']; ?>"><?php echo $book['title']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Issue Date</label>
                                        <input type="date" name="issue_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Due Date</label>
                                        <input type="date" name="due_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" name="issue_book" class="btn btn-warning w-100">
                                    <i class="fas fa-hand-holding"></i> Issue Book
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'layouts/footer.php'; ?>
