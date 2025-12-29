<aside class="w-64 bg-white shadow-xl h-full flex flex-col hidden md:flex z-10 transition-all duration-300">
    <div class="p-6 flex items-center justify-center border-b border-gray-100">
        <h1 class="text-3xl font-extrabold text-[#b8860b] tracking-tighter">ROCELL</h1>
    </div>
    
    <!-- User Profile Summary Removed -->


    <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $role = $_SESSION['role'] ?? '';

        // Alert Counts
        $n_stock = $pdo->query("SELECT COUNT(*) FROM stock s JOIN tiles t ON s.tile_id=t.id WHERE s.total_boxes < t.min_stock_alert")->fetchColumn();
        $n_dues = $pdo->query("SELECT COUNT(DISTINCT customer_id) FROM sales WHERE due_amount > 0 AND type='invoice'")->fetchColumn();
        $total_notify = $n_stock + $n_dues;
        $badge = $total_notify > 0 ? " <span class='ml-auto bg-red-500 text-white py-0 px-2 rounded-full text-xs'>$total_notify</span>" : "";

        // Define Menu Access
        // Full Menu
        $all_items = [
            'dashboard.php' => ['icon' => 'fa-th-large', 'label' => 'Dashboard', 'roles' => ['admin', 'store_manager', 'sales_executive', 'accountant']],
            'notifications.php' => ['icon' => 'fa-bell', 'label' => "Notifications $badge", 'roles' => ['admin', 'store_manager', 'sales_executive']],
            'inventory.php' => ['icon' => 'fa-layer-group', 'label' => 'Tile Master', 'roles' => ['admin', 'store_manager']], // View Logic handled inside file for Sales? Usually Sales just need Stock view.
            'stock.php' => ['icon' => 'fa-cubes', 'label' => 'Stock (Inventory)', 'roles' => ['admin', 'store_manager', 'sales_executive']], // Sales can view
            'billing.php' => ['icon' => 'fa-cash-register', 'label' => 'Billing / POS', 'roles' => ['admin', 'store_manager', 'sales_executive']],
            'customers.php' => ['icon' => 'fa-user-tie', 'label' => 'Customers', 'roles' => ['admin', 'store_manager', 'sales_executive']],
            'returns.php' => ['icon' => 'fa-undo', 'label' => 'Returns / Refund', 'roles' => ['admin', 'store_manager']],
            'reports.php' => ['icon' => 'fa-chart-pie', 'label' => 'Reports & Analytics', 'roles' => ['admin', 'accountant', 'store_manager']],
            'sales.php' => ['icon' => 'fa-list-alt', 'label' => 'Sales History', 'roles' => ['admin', 'store_manager', 'accountant']],
            'suppliers.php' => ['icon' => 'fa-truck', 'label' => 'Suppliers', 'roles' => ['admin', 'store_manager', 'accountant']],
            'purchase_entry.php' => ['icon' => 'fa-file-invoice-dollar', 'label' => 'Purchase Entry (GRN)', 'roles' => ['admin', 'store_manager']],
            'users.php' => ['icon' => 'fa-users', 'label' => 'Users / Roles', 'roles' => ['admin']]
        ];

        foreach ($all_items as $file => $item): 
            // Check Permission
            if (in_array($role, $item['roles'])):
                $active = $current_page === $file ? 'bg-amber-50 text-[#b8860b] border-r-4 border-[#b8860b]' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors';
        ?>
            <a href="<?php echo $file; ?>" class="flex items-center px-4 py-3 rounded-lg <?php echo $active; ?> group">
                <i class="fas <?php echo $item['icon']; ?> w-6 <?php echo $current_page === $file ? 'text-[#b8860b]' : 'text-gray-400 group-hover:text-[#b8860b]'; ?>"></i>
                <span class="font-medium"><?php echo $item['label']; ?></span>
            </a>
        <?php 
            endif;
        endforeach; 
        ?>
    </nav>
    <div class="p-4 border-t border-gray-100">
        <a href="logout.php" class="flex items-center px-4 py-3 text-red-500 hover:bg-red-50 rounded-lg transition-colors">
            <i class="fas fa-sign-out-alt w-6"></i>
            <span class="font-medium">Logout</span>
        </a>
    </div>
</aside>

<div class="md:hidden bg-white shadow-md p-4 flex justify-between items-center z-20 relative">
    <h1 class="text-xl font-bold text-[#b8860b]">ROCELL</h1>
    <button id="mobile-menu-btn" class="text-gray-600 focus:outline-none">
        <i class="fas fa-bars text-2xl"></i>
    </button>
</div>
