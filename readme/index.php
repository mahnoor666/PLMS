<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = "Dashboard";

// Update statuses to Overdue if due_date passed
$pdo->query("UPDATE issued_books SET status = 'Overdue' WHERE due_date < NOW() AND status = 'Issued'");

// Fetch Live Stats
$total_books = $pdo->query("SELECT SUM(total_quantity) FROM books")->fetchColumn() ?: 0;
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$issued_books_count = $pdo->query("SELECT COUNT(*) FROM issued_books WHERE status IN ('Issued', 'Overdue')")->fetchColumn();
$overdue_books_count = $pdo->query("SELECT COUNT(*) FROM issued_books WHERE status = 'Overdue'")->fetchColumn();

// Fetch Category Distribution for Chart
$category_distribution = $pdo->query("
    SELECT c.category_name, COUNT(b.id) as book_count 
    FROM categories c 
    LEFT JOIN books b ON c.id = b.category_id 
    GROUP BY c.id 
    HAVING book_count > 0
")->fetchAll();

// Fetch Borrowing Trends (Last 7 Days)
$borrowing_trends = $pdo->query("
    SELECT DATE(issue_date) as date, COUNT(*) as count 
    FROM issued_books 
    WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    GROUP BY DATE(issue_date) 
    ORDER BY date ASC
")->fetchAll();

// Prepare charts data
$cat_labels = []; $cat_data = [];
foreach ($category_distribution as $row) {
    $cat_labels[] = $row['category_name'];
    $cat_data[] = $row['book_count'];
}

$dates = [];
for($i=6; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dates[$d] = 0;
}
foreach($borrowing_trends as $row) {
    if(isset($dates[$row['date']])) $dates[$row['date']] = $row['count'];
}
$trend_labels = array_map(function($d) { return date('D', strtotime($d)); }, array_keys($dates));
$trend_data = array_values($dates);

// Fetch Overdue List
$overdue_list = $pdo->query("
    SELECT i.*, b.title, m.full_name 
    FROM issued_books i 
    JOIN books b ON i.book_id = b.id 
    JOIN members m ON i.member_id = m.id 
    WHERE i.status = 'Overdue' 
    ORDER BY i.due_date ASC LIMIT 5
")->fetchAll();

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
        --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
        --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        --danger-gradient: linear-gradient(135deg, #ef4444 0%, #b91d1d 100%);
        --glass: rgba(255, 255, 255, 0.7);
        --glass-border: rgba(255, 255, 255, 0.4);
    }
    body { background-color: #f8fafc; }
    
    .fancy-bg {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        z-index: -1; overflow: hidden; pointer-events: none;
    }
    .fancy-bg::after {
        content: ""; position: absolute; top: -10%; right: -5%; width: 400px; height: 400px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.1) 0%, transparent 70%);
        filter: blur(50px);
    }

    .info-card {
        border-radius: 16px;
        border: 1px solid var(--glass-border);
        backdrop-filter: blur(10px);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        overflow: hidden;
    }
    .info-card:hover { transform: translateY(-3px); box-shadow: 0 12px 20px -5px rgba(0,0,0,0.1); }
    
    .card-primary { background: var(--primary-gradient); color: white; }
    .card-success { background: var(--success-gradient); color: white; }
    .card-warning { background: var(--warning-gradient); color: white; }
    .card-danger { background: var(--danger-gradient); color: white; }

    .shortcut-item {
        border-radius: 12px;
        padding: 8px 18px;
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.05);
        background: white;
        display: flex;
        align-items: center;
        text-decoration: none;
        color: #1e293b;
        font-weight: 600;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .shortcut-item:hover {
        background: #1e293b;
        color: white;
        transform: scale(1.05);
    }
    .shortcut-item i { margin-right: 8px; font-size: 1rem; }
    
    .chart-container {
        background: var(--glass);
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        border-radius: 18px;
        padding: 20px;
        height: 240px;
    }
    
    .list-card {
        background: var(--glass);
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        border-radius: 18px;
        height: 240px;
    }
    .app-content-header { background: transparent; padding: 20px 0; }
    .header-title { font-size: 1.5rem; letter-spacing: -0.5px; }
</style>

<div class="fancy-bg"></div>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-5">
                    <h4 class="fw-bold mb-0 header-title text-dark">Welcome back, <span class="text-primary"><?php echo explode(' ', $_SESSION['full_name'] ?? 'Admin')[0]; ?></span> ✨</h4>
                    <p class="text-muted small mb-0"><i class="far fa-calendar-check me-1"></i> Today is <?php echo date('l, d M Y'); ?></p>
                </div>
                <div class="col-md-7">
                    <div class="d-flex justify-content-end gap-3">
                        <a href="issue_book.php" class="shortcut-item shadow-sm"><i class="fas fa-plus-circle text-primary"></i> Issue</a>
                        <a href="return_book.php" class="shortcut-item shadow-sm"><i class="fas fa-undo text-success"></i> Return</a>
                        <a href="books.php" class="shortcut-item shadow-sm"><i class="fas fa-book text-info"></i> Inventory</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            
            <!-- Compact Premium Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card info-card card-primary border-0 shadow-sm">
                        <div class="card-body py-3 d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 p-3 rounded-3 me-3"><i class="fas fa-book-open fa-lg"></i></div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($total_books); ?></h3>
                                <small class="text-white text-opacity-75 uppercase small fw-bold">Stock</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card info-card card-success border-0 shadow-sm">
                        <div class="card-body py-3 d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 p-3 rounded-3 me-3"><i class="fas fa-users fa-lg"></i></div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($total_members); ?></h3>
                                <small class="text-white text-opacity-75 uppercase small fw-bold">Members</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card info-card card-warning border-0 shadow-sm">
                        <div class="card-body py-3 d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 p-3 rounded-3 me-3"><i class="fas fa-hand-holding fa-lg"></i></div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($issued_books_count); ?></h3>
                                <small class="text-white text-opacity-75 uppercase small fw-bold">Issued</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card info-card card-danger border-0 shadow-sm">
                        <div class="card-body py-3 d-flex align-items-center">
                            <div class="bg-white bg-opacity-20 p-3 rounded-3 me-3"><i class="fas fa-bell fa-lg"></i></div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?php echo number_format($overdue_books_count); ?></h3>
                                <small class="text-white text-opacity-75 uppercase small fw-bold">Overdue</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Activity Chart -->
                <div class="col-md-8">
                    <div class="chart-container">
                        <h6 class="fw-bold mb-3">Weekly Activity</h6>
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
                
                <!-- Overdue List -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-3" style="height: 220px; overflow-y: auto;">
                        <div class="card-header bg-white border-0 py-2">
                            <h6 class="fw-bold mb-0">Overdue List</h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($overdue_list)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                                    <p class="small text-muted mb-0">All clear!</p>
                                </div>
                            <?php else: ?>
                                <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                    <tbody>
                                        <?php foreach($overdue_list as $ov): ?>
                                        <tr>
                                            <td class="text-truncate" style="max-width: 140px;"><?php echo $ov['title']; ?></td>
                                            <td><span class="badge bg-danger">Overdue</span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Activity Chart
    const ctx = document.getElementById('weeklyChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trend_labels); ?>,
            datasets: [{
                label: 'Books Issued',
                data: <?php echo json_encode($trend_data); ?>,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#007bff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>

<?php include 'layouts/footer.php'; ?>
