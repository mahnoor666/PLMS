<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = "Manage Books";

if (!hasPermission('books.php')) {
    $_SESSION['error'] = "Access denied.";
    redirect('index.php');
}

// Handle Add Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $data = [
        'title' => $_POST['title'],
        'author' => $_POST['author'],
        'cat_id' => $_POST['category_id'],
        'isbn' => $_POST['isbn'],
        'year' => $_POST['publish_year'],
        'total' => $_POST['total_quantity'],
        'avail' => $_POST['available_quantity']
    ];

    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $ext = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        $filename = time() . '_' . uniqid() . '.' . $ext;
        $target = 'uploads/book_covers/' . $filename;
        if (!is_dir('uploads/book_covers/')) mkdir('uploads/book_covers/', 0777, true);
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $target)) {
            $cover_image = $filename;
        }
    }

    try {
        $sql = "INSERT INTO books (title, author, category_id, isbn, publish_year, total_quantity, available_quantity, cover_image) 
                VALUES (:title, :author, :cat_id, :isbn, :year, :total, :avail, :cover)";
        $stmt = $pdo->prepare($sql);
        $data['cover'] = $cover_image;
        $stmt->execute($data);
        $_SESSION['success'] = "Book '{$data['title']}' added successfully!";
        redirect('books.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Handle Edit Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_book'])) {
    $id = $_POST['book_id'];
    $data = [
        'id' => $id,
        'title' => $_POST['title'],
        'author' => $_POST['author'],
        'cat_id' => $_POST['category_id'],
        'isbn' => $_POST['isbn'],
        'year' => $_POST['publish_year'],
        'total' => $_POST['total_quantity'],
        'avail' => $_POST['available_quantity']
    ];

    try {
        // Fetch current cover
        $stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = ?");
        $stmt->execute([$id]);
        $current_book = $stmt->fetch();
        $cover_image = $current_book['cover_image'] ?? null;

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
            $ext = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $target = 'uploads/book_covers/' . $filename;
            if (!is_dir('uploads/book_covers/')) mkdir('uploads/book_covers/', 0777, true);
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $target)) {
                // Delete old cover if exists
                if ($cover_image && file_exists('uploads/book_covers/' . $cover_image)) {
                    unlink('uploads/book_covers/' . $cover_image);
                }
                $cover_image = $filename;
            }
        }

        $sql = "UPDATE books SET 
                title = :title, 
                author = :author, 
                category_id = :cat_id, 
                isbn = :isbn, 
                publish_year = :year, 
                total_quantity = :total, 
                available_quantity = :avail, 
                cover_image = :cover 
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $data['cover'] = $cover_image;
        $stmt->execute($data);
        $_SESSION['success'] = "Book updated successfully!";
        redirect('books.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Handle Delete Book
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        // First get cover image to delete file
        $stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = ?");
        $stmt->execute([$id]);
        $book = $stmt->fetch();
        
        if ($book) {
            if ($book['cover_image'] && file_exists('uploads/book_covers/' . $book['cover_image'])) {
                unlink('uploads/book_covers/' . $book['cover_image']);
            }
            
            $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Book deleted successfully!";
        }
        redirect('books.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Search Filters logic
$where = " WHERE 1=1 ";
$params = [];

if (!empty($_GET['s_title'])) {
    $where .= " AND b.title LIKE ? ";
    $params[] = "%" . $_GET['s_title'] . "%";
}
if (!empty($_GET['s_author'])) {
    $where .= " AND b.author LIKE ? ";
    $params[] = "%" . $_GET['s_author'] . "%";
}
if (!empty($_GET['s_category'])) {
    $where .= " AND b.category_id = ? ";
    $params[] = $_GET['s_category'];
}
if (!empty($_GET['s_isbn'])) {
    $where .= " AND b.isbn = ? ";
    $params[] = $_GET['s_isbn'];
}

// Fetch books with category names and filters
$sql = "SELECT b.*, c.category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        $where
        ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Fetch categories for dropdown
$categories = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name ASC")->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Book Management</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Books</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="card mb-3 shadow-sm border-0">
                <div class="card-body">
                    <form method="GET" action="books.php" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" name="s_title" class="form-control" placeholder="Search Title..." value="<?php echo $_GET['s_title'] ?? ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="s_author" class="form-control" placeholder="Search Author..." value="<?php echo $_GET['s_author'] ?? ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <select name="s_category" class="form-select">
                                <option value="">Category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_GET['s_category']) && $_GET['s_category'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cat['category_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="s_isbn" class="form-control" placeholder="ISBN..." value="<?php echo $_GET['s_isbn'] ?? ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-secondary w-100">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card card-primary card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title">Book List</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBookModal">
                                    <i class="fas fa-plus"></i> Add New Book
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Cover</th>
                                            <th>Title</th>
                                            <th>Author</th>
                                            <th>Category</th>
                                            <th>ISBN</th>
                                            <th>Year</th>
                                            <th>Qty/Avail</th>
                                            <th style="width: 120px">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($books as $book): ?>
                                        <tr>
                                            <td><?php echo $book['id']; ?></td>
                                            <td>
                                                <?php if (!empty($book['cover_image'])): ?>
                                                    <img src="uploads/book_covers/<?php echo $book['cover_image']; ?>" alt="Cover" style="width: 40px; height: 60px; object-fit: cover;" class="img-thumbnail shadow-sm">
                                                <?php else: ?>
                                                    <div class="bg-light text-center border rounded" style="width: 40px; height: 60px; line-height: 60px;"><i class="fas fa-book text-muted"></i></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?php echo $book['title']; ?></strong></td>
                                            <td><?php echo $book['author']; ?></td>
                                            <td><span class="badge bg-secondary"><?php echo $book['category_name'] ?? 'Uncategorized'; ?></span></td>
                                            <td><?php echo $book['isbn']; ?></td>
                                            <td><?php echo $book['publish_year']; ?></td>
                                            <td>
                                                <span class="text-primary"><?php echo $book['total_quantity']; ?></span> / 
                                                <span class="text-success"><?php echo $book['available_quantity']; ?></span>
                                            </td>
                                            <td>
                                                <button class="btn btn-info btn-sm edit-btn" 
                                                    data-id="<?php echo $book['id']; ?>"
                                                    data-title="<?php echo htmlspecialchars($book['title']); ?>"
                                                    data-author="<?php echo htmlspecialchars($book['author']); ?>"
                                                    data-category="<?php echo $book['category_id']; ?>"
                                                    data-isbn="<?php echo htmlspecialchars($book['isbn']); ?>"
                                                    data-year="<?php echo $book['publish_year']; ?>"
                                                    data-total="<?php echo $book['total_quantity']; ?>"
                                                    data-avail="<?php echo $book['available_quantity']; ?>"
                                                    data-bs-toggle="modal" data-bs-target="#editBookModal">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="books.php?delete=<?php echo $book['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this book?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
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

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="books.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Author</label>
                            <input type="text" name="author" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['category_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Publish Year</label>
                            <input type="number" name="publish_year" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Total Quantity</label>
                            <input type="number" name="total_quantity" class="form-control" required min="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Available</label>
                            <input type="number" name="available_quantity" class="form-control" required min="0">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Book Cover Image</label>
                            <input type="file" name="cover_image" class="form-control shadow-sm" accept="image/*">
                            <small class="text-muted">Recommended size: 300x450px (JPEG/PNG)</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_book" class="btn btn-primary">Save Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Book Modal -->
<div class="modal fade" id="editBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="books.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="book_id" id="edit_book_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Author</label>
                            <input type="text" name="author" id="edit_author" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" id="edit_category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['category_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" id="edit_isbn" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Publish Year</label>
                            <input type="number" name="publish_year" id="edit_publish_year" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Total Quantity</label>
                            <input type="number" name="total_quantity" id="edit_total_quantity" class="form-control" required min="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Available</label>
                            <input type="number" name="available_quantity" id="edit_available_quantity" class="form-control" required min="0">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Book Cover Image</label>
                            <input type="file" name="cover_image" class="form-control shadow-sm" accept="image/*">
                            <small class="text-muted">Leave blank to keep current cover. Recommended size: 300x450px</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="edit_book" class="btn btn-primary">Update Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editBtns = document.querySelectorAll('.edit-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_book_id').value = this.dataset.id;
            document.getElementById('edit_title').value = this.dataset.title;
            document.getElementById('edit_author').value = this.dataset.author;
            document.getElementById('edit_category_id').value = this.dataset.category;
            document.getElementById('edit_isbn').value = this.dataset.isbn;
            document.getElementById('edit_publish_year').value = this.dataset.year;
            document.getElementById('edit_total_quantity').value = this.dataset.total;
            document.getElementById('edit_available_quantity').value = this.dataset.avail;
        });
    });
});
</script>

<?php include 'layouts/footer.php'; ?>
