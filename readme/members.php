<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = "Manage Members";

if (!hasPermission('members.php')) {
    $_SESSION['error'] = "Access denied.";
    redirect('index.php');
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    $data = [
        'name' => $_POST['full_name'],
        'email' => $_POST['email'],
        'id_no' => $_POST['identity_no'],
        'reg_no' => $_POST['registration_no']
    ];

    try {
        $stmt = $pdo->prepare("INSERT INTO members (full_name, email, identity_no, registration_no) VALUES (:name, :email, :id_no, :reg_no)");
        $stmt->execute($data);
        $_SESSION['success'] = "Member '{$data['name']}' registered successfully!";
        redirect('members.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Handle Edit Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_member'])) {
    $id = $_POST['member_id'];
    $data = [
        'id' => $id,
        'name' => $_POST['full_name'],
        'email' => $_POST['email'],
        'id_no' => $_POST['identity_no'],
        'reg_no' => $_POST['registration_no'],
        'status' => $_POST['status']
    ];

    try {
        $stmt = $pdo->prepare("UPDATE members SET full_name = :name, email = :email, identity_no = :id_no, registration_no = :reg_no, status = :status WHERE id = :id");
        $stmt->execute($data);
        $_SESSION['success'] = "Member updated successfully!";
        redirect('members.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Handle Delete Member
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        // Check if member has issued books
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE member_id = ? AND status = 'Issued'");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = "Cannot delete member as they have unreturned books.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Member deleted successfully!";
        }
        redirect('members.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

// Search Filters logic
$where = " WHERE 1=1 ";
$params = [];

if (!empty($_GET['s_name'])) {
    $where .= " AND full_name LIKE ? ";
    $params[] = "%" . $_GET['s_name'] . "%";
}
if (!empty($_GET['s_email'])) {
    $where .= " AND email LIKE ? ";
    $params[] = "%" . $_GET['s_email'] . "%";
}
if (!empty($_GET['s_reg'])) {
    $where .= " AND registration_no = ? ";
    $params[] = $_GET['s_reg'];
}

// Fetch members with filters
$sql = "SELECT * FROM members $where ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Member Management</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Members</li>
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
                    <form method="GET" action="members.php" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" name="s_name" class="form-control" placeholder="Search Name..." value="<?php echo $_GET['s_name'] ?? ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="s_email" class="form-control" placeholder="Search Email..." value="<?php echo $_GET['s_email'] ?? ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="s_reg" class="form-control" placeholder="Reg No..." value="<?php echo $_GET['s_reg'] ?? ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-secondary w-100">
                                <i class="fas fa-filter"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card card-primary card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title">Member Registry</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                                    <i class="fas fa-plus"></i> Register Member
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Contact (Email)</th>
                                        <th>Identity No</th>
                                        <th>Reg No</th>
                                        <th>Status</th>
                                        <th style="width: 150px">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $member): ?>
                                    <tr>
                                        <td><?php echo $member['id']; ?></td>
                                        <td><strong><?php echo $member['full_name']; ?></strong></td>
                                        <td><?php echo $member['email']; ?></td>
                                        <td><?php echo $member['identity_no']; ?></td>
                                        <td><?php echo $member['registration_no']; ?></td>
                                        <td>
                                            <span class="badge <?php echo $member['status'] === 'Active' ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo $member['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-info btn-sm edit-btn" 
                                                data-id="<?php echo $member['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($member['full_name']); ?>"
                                                data-email="<?php echo htmlspecialchars($member['email']); ?>"
                                                data-idno="<?php echo htmlspecialchars($member['identity_no']); ?>"
                                                data-regno="<?php echo htmlspecialchars($member['registration_no']); ?>"
                                                data-status="<?php echo $member['status']; ?>"
                                                data-bs-toggle="modal" data-bs-target="#editMemberModal" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="reports.php?member=<?php echo $member['id']; ?>" class="btn btn-warning btn-sm" title="History"><i class="fas fa-history"></i></a>
                                            <a href="members.php?delete=<?php echo $member['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this member?')" title="Delete">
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
</main>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="members.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Register New Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Identity No (CNIC/Passport)</label>
                        <input type="text" name="identity_no" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Registration No</label>
                        <input type="text" name="registration_no" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_member" class="btn btn-primary">Register</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="members.php" method="POST">
                <input type="hidden" name="member_id" id="edit_member_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Identity No</label>
                        <input type="text" name="identity_no" id="edit_identity_no" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Registration No</label>
                        <input type="text" name="registration_no" id="edit_registration_no" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="edit_member" class="btn btn-primary">Update Member</button>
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
            document.getElementById('edit_member_id').value = this.dataset.id;
            document.getElementById('edit_full_name').value = this.dataset.name;
            document.getElementById('edit_email').value = this.dataset.email;
            document.getElementById('edit_identity_no').value = this.dataset.idno;
            document.getElementById('edit_registration_no').value = this.dataset.regno;
            document.getElementById('edit_status').value = this.dataset.status;
        });
    });
});
</script>

<?php include 'layouts/footer.php'; ?>
