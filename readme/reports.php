<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$page_title = "Issued Books Report";

if (!hasPermission('reports.php')) {
    $_SESSION['error'] = "Access denied.";
    redirect('index.php');
}

// Search Filters logic
$where = " WHERE 1=1 ";
$params = [];

if (!empty($_GET['from_date'])) {
    $where .= " AND i.issue_date >= ? ";
    $params[] = $_GET['from_date'];
}
if (!empty($_GET['to_date'])) {
    $where .= " AND i.issue_date <= ? ";
    $params[] = $_GET['to_date'] . " 23:59:59";
}
if (!empty($_GET['status'])) {
    $where .= " AND i.status = ? ";
    $params[] = $_GET['status'];
}

// Fetch all transaction history from DB
$sql = "SELECT i.*, b.title AS book, m.full_name AS member 
        FROM issued_books i 
        JOIN books b ON i.book_id = b.id 
        JOIN members m ON i.member_id = m.id 
        $where
        ORDER BY i.issue_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$report_data = $stmt->fetchAll();

// Calculate Summary
$total_fines = 0;
foreach ($report_data as $row) {
    $total_fines += $row['fine_amount'];
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="mb-0">Reports</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Issued Books Report</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card card-primary card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title">Issued Books Report</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" title="Print Report" onclick="window.print()">
                                    <i class="fas fa-print"></i> Print
                                </button>
                                <button type="button" class="btn btn-tool" title="Export CSV" onclick="alert('Export functionality coming soon!')">
                                    <i class="fas fa-file-csv"></i> Export
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filter Section -->
                            <form method="GET" action="reports.php" class="row mb-4">
                                <div class="col-md-3">
                                    <label class="form-label">From Date</label>
                                    <input type="date" name="from_date" class="form-control" value="<?php echo $_GET['from_date'] ?? ''; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">To Date</label>
                                    <input type="date" name="to_date" class="form-control" value="<?php echo $_GET['to_date'] ?? ''; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="Issued" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Issued') ? 'selected' : ''; ?>>Issued</option>
                                        <option value="Returned" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Returned') ? 'selected' : ''; ?>>Returned</option>
                                        <option value="Overdue" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Overdue') ? 'selected' : ''; ?>>Overdue</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">Filter Report</button>
                                </div>
                            </form>

                            <div class="row mb-4">
                                <div class="col-md-3">
                                    <div class="info-box bg-light shadow-sm">
                                        <span class="info-box-icon bg-info text-white"><i class="fas fa-money-bill-wave"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Fines</span>
                                            <span class="info-box-number">PKR <?php echo number_format($total_fines, 2); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>#</th>
                                            <th>Book Title</th>
                                            <th>Member Name</th>
                                            <th>Issue Date</th>
                                            <th>Due Date</th>
                                            <th>Fine (PKR)</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($report_data as $row): ?>
                                        <tr>
                                            <td><?php echo $row['id']; ?></td>
                                            <td><?php echo $row['book']; ?></td>
                                            <td><?php echo $row['member']; ?></td>
                                            <td><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
                                            <td><?php echo date('d M Y', strtotime($row['due_date'])); ?></td>
                                            <td><strong><?php echo number_format($row['fine_amount'], 2); ?></strong></td>
                                            <td>
                                                <?php 
                                                    $badge_class = 'bg-primary';
                                                    if ($row['status'] == 'Returned') $badge_class = 'bg-success';
                                                    if ($row['status'] == 'Overdue') $badge_class = 'bg-danger';
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>"><?php echo $row['status']; ?></span>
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

<?php include 'layouts/footer.php'; ?>
