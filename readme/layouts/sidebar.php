        <?php
        $role_id = $_SESSION['role_id'] ?? 0;
        
        // Fetch menus based on role
        if ($role_id == 1) {
            // Super Admin sees everything
            $stmt = $pdo->query("SELECT * FROM sys_pages WHERE is_menu = 1 ORDER BY sort_order ASC");
        } else {
            // Filtered by role_access
            $stmt = $pdo->prepare("
                SELECT sp.* 
                FROM sys_pages sp
                JOIN role_access ra ON sp.id = ra.page_id
                WHERE ra.role_id = ? AND ra.can_view = 1 AND sp.is_menu = 1
                ORDER BY sp.sort_order ASC
            ");
            $stmt->execute([$role_id]);
        }
        $menus = $stmt->fetchAll();
        ?>
        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="index.php" class="brand-link">
                    <span class="brand-text fw-light">PLMS Library</span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column" data-wrap-treeview role="menu" data-accordion="false">
                        <li class="nav-header">MAIN NAVIGATION</li>
                        <?php 
                        $current_page = basename($_SERVER['PHP_SELF']);
                        foreach ($menus as $menu): ?>
                            <li class="nav-item">
                                <a href="<?php echo $menu['file_path']; ?>" class="nav-link <?php echo $current_page == $menu['file_path'] ? 'active' : ''; ?>">
                                    <i class="nav-icon <?php echo $menu['icon']; ?>"></i>
                                    <p><?php echo $menu['page_title']; ?></p>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        
                        <li class="nav-header">ACCOUNT</li>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link">
                                <i class="nav-icon fas fa-sign-out-alt"></i>
                                <p>Logout</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>
