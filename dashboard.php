<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

// --- STATS QUERIES ---

// 1. Total Stock Value (Asset Valuation)
$stock_val_q = $pdo->query("SELECT SUM(s.total_boxes * t.cost_price) FROM stock s JOIN tiles t ON s.tile_id = t.id");
$total_stock_value = $stock_val_q->fetchColumn() ?: 0;

// 2. Today's Sales
$today = date('Y-m-d');
$sales_today_q = $pdo->query("SELECT SUM(grand_total) FROM sales WHERE type='invoice' AND DATE(sale_date) = '$today'");
$sales_today = $sales_today_q->fetchColumn() ?: 0;

// 3. Pending Payments (Total Dues)
$dues_q = $pdo->query("SELECT SUM(due_amount) FROM sales WHERE type='invoice'");
$total_dues = $dues_q->fetchColumn() ?: 0;

// 4. Low Stock Tiles List
$low_stock = $pdo->query("
    SELECT t.tile_code, t.tile_name, s.total_boxes, s.warehouse_id, w.name as warehouse, t.min_stock_alert
    FROM stock s 
    JOIN tiles t ON s.tile_id = t.id 
    JOIN warehouses w ON s.warehouse_id = w.id
    WHERE s.total_boxes < t.min_stock_alert
    LIMIT 5
")->fetchAll();

// 5. Top Selling Tiles (All time)
$top_selling = $pdo->query("
    SELECT t.tile_code, t.tile_name, SUM(si.quantity_boxes) as value 
    FROM sale_items si 
    JOIN tiles t ON si.tile_id = t.id
    GROUP BY t.id 
    ORDER BY value DESC LIMIT 5
")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f3f4f6]">
        
        <?php include 'includes/topbar.php'; ?>
    <div class="container mx-auto px-6 py-8">
            
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h3 class="text-3xl font-bold text-gray-800 tracking-tight">Dashboard Overview</h3>
                    <p class="text-gray-500 text-sm">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                </div>
                <div>
                    <span class="bg-white px-4 py-2 rounded-full shadow-sm text-sm font-semibold text-gray-600">
                        <i class="far fa-calendar-alt mr-2 text-[#b8860b]"></i> <?php echo date('l, F j, Y'); ?>
                    </span>
                </div>
            </div>

            <!-- KEY VALUES GRID -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                
                <!-- Stock Value -->
                <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-xl shadow-lg p-6 text-white relative overflow-hidden group">
                    <div class="absolute right-0 top-0 mt-4 mr-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <i class="fas fa-boxes text-6xl"></i>
                    </div>
                    <p class="text-gray-400 text-sm font-medium uppercase tracking-wider">Total Stock Value</p>
                    <h4 class="text-3xl font-bold mt-2">LKR <?php echo number_format($total_stock_value); ?></h4>
                    <p class="text-xs text-gray-500 mt-4">Current Warehouse Assets</p>
                </div>

                <!-- Today Sales -->
                <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-[#b8860b] relative overflow-hidden group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm font-bold uppercase">Today's Sales</p>
                            <h4 class="text-3xl font-bold text-gray-800 mt-2">LKR <?php echo number_format($sales_today); ?></h4>
                        </div>
                        <div class="p-4 bg-amber-50 rounded-full text-[#b8860b]">
                            <i class="fas fa-cash-register text-2xl"></i>
                        </div>
                    </div>
                    <p class="text-xs text-green-600 mt-4 font-semibold"><i class="fas fa-arrow-up"></i> Real-time Revenue</p>
                </div>

                <!-- Pending Payments -->
                <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-red-500 relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm font-bold uppercase">Pending Dues</p>
                            <h4 class="text-3xl font-bold text-red-600 mt-2">LKR <?php echo number_format($total_dues); ?></h4>
                        </div>
                        <div class="p-4 bg-red-50 rounded-full text-red-500">
                            <i class="fas fa-hand-holding-usd text-2xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="notifications.php" class="text-xs text-red-500 font-bold hover:underline">View Details &rarr;</a>
                    </div>
                </div>

            </div>

            <!-- LISTS GRID -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Low Stock Alert -->
                <div class="bg-white shadow-lg rounded-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                        <h4 class="font-bold text-gray-800"><i class="fas fa-exclamation-triangle text-amber-500 mr-2"></i> Low Stock Alerts</h4>
                        <a href="stock.php" class="text-xs text-[#b8860b] hover:underline font-bold">Manage Stock</a>
                    </div>
                    <?php if(empty($low_stock)): ?>
                        <div class="p-8 text-center text-gray-400">
                            <i class="fas fa-check-circle text-4xl mb-2 text-green-400"></i>
                            <p>All stock levels are healthy!</p>
                        </div>
                    <?php else: ?>
                    <table class="w-full text-left">
                        <thead class="text-xs text-gray-400 uppercase bg-gray-50">
                            <tr>
                                <th class="px-6 py-3">Tile</th>
                                <th class="px-6 py-3">Location</th>
                                <th class="px-6 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($low_stock as $ls): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($ls['tile_code']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($ls['tile_name']); ?></div>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-500">
                                    <?php echo htmlspecialchars($ls['warehouse']); ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="text-xs font-bold text-red-600 bg-red-100 px-2 py-1 rounded">
                                        <?php echo $ls['total_boxes']; ?> / <?php echo $ls['min_stock_alert']; ?> Box
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>

                <!-- Top Selling -->
                <div class="bg-white shadow-lg rounded-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                        <h4 class="font-bold text-gray-800"><i class="fas fa-fire text-orange-500 mr-2"></i> Top Selling Items</h4>
                        <a href="reports.php" class="text-xs text-[#b8860b] hover:underline font-bold">View Report</a>
                    </div>
                    <?php if(empty($top_selling)): ?>
                        <div class="p-8 text-center text-gray-400">
                            <p>No sales data yet.</p>
                        </div>
                    <?php else: ?>
                    <table class="w-full text-left">
                        <thead class="text-xs text-gray-400 uppercase bg-gray-50">
                            <tr>
                                <th class="px-6 py-3">Product</th>
                                <th class="px-6 py-3 text-right">Sales Volume</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($top_selling as $ts): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($ts['tile_code']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($ts['tile_name']); ?></div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="font-bold text-gray-800"><?php echo $ts['value']; ?></span> <span class="text-xs text-gray-500">Boxes</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                     <?php endif; ?>
                </div>

            </div>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
