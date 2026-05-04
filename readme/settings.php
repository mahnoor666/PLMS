<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = "Unauthorized access.";
    redirect('index.php');
}

$page_title = "System Settings";

// Initialize Settings Table if not exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sys_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) UNIQUE,
        setting_value TEXT
    )");
    
    $defaults = [
        'library_name' => 'PLMS Premium Library',
        'fine_per_day' => '10.00',
        'borrow_period' => '14',
        'system_email' => 'admin@plms.com',
        'currency' => 'PKR'
    ];

    foreach ($defaults as $key => $val) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO sys_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$key, $val]);
    }
} catch (PDOException $e) {
    // Table already exists or error
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    try {
        $pdo->beginTransaction();
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $pdo->prepare("UPDATE sys_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }
        $pdo->commit();
        $_SESSION['success'] = "Settings updated successfully!";
        redirect('settings.php');
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
    }
}

// Fetch Settings
$settings_raw = $pdo->query("SELECT setting_key, setting_value FROM sys_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">System Settings</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Settings</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php displayFlashMessages(); ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="card card-primary card-outline shadow">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-sliders-h me-2"></i>Global Configurations</h3>
                        </div>
                        <form action="settings.php" method="POST">
                            <div class="card-body">
                                <div class="row g-4">
                                    <div class="col-md-12">
                                        <label class="form-label fw-bold">Library Name</label>
                                        <input type="text" name="settings[library_name]" class="form-control" value="<?php echo htmlspecialchars($settings_raw['library_name'] ?? ''); ?>" required>
                                        <div class="form-text">This name appears on the dashboard and reports.</div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Fine Per Day (Late Return)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><?php echo $settings_raw['currency'] ?? 'PKR'; ?></span>
                                            <input type="number" step="0.01" name="settings[fine_per_day]" class="form-control" value="<?php echo htmlspecialchars($settings_raw['fine_per_day'] ?? '10.00'); ?>" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Default Borrow Period (Days)</label>
                                        <div class="input-group">
                                            <input type="number" name="settings[borrow_period]" class="form-control" value="<?php echo htmlspecialchars($settings_raw['borrow_period'] ?? '14'); ?>" required>
                                            <span class="input-group-text">Days</span>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">System Email</label>
                                        <input type="email" name="settings[system_email]" class="form-control" value="<?php echo htmlspecialchars($settings_raw['system_email'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Currency Symbol</label>
                                        <input type="text" name="settings[currency]" class="form-control" value="<?php echo htmlspecialchars($settings_raw['currency'] ?? 'PKR'); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-white py-3">
                                <button type="submit" name="save_settings" class="btn btn-primary px-5 rounded-pill shadow-sm">
                                    <i class="fas fa-save me-2"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-info card-outline shadow mb-4">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle me-2"></i>System Info</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table mb-0">
                                <tr>
                                    <td class="fw-bold">PHP Version</td>
                                    <td class="text-end"><?php echo phpversion(); ?></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Database</td>
                                    <td class="text-end">MySQL (PDO)</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Server Time</td>
                                    <td class="text-end"><?php echo date('Y-m-d H:i'); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 shadow-sm">
                        <h5><i class="icon fas fa-exclamation-triangle"></i> Caution!</h5>
                        Changing these settings will affect all future transactions and system behavior. Handle with care.
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'layouts/footer.php'; ?>
