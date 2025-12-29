<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

// 1. Low Stock Alerts
$low_stock = $pdo->query("
    SELECT t.tile_code, t.tile_name, t.min_stock_alert, s.total_boxes, s.warehouse_id, w.name as warehouse
    FROM stock s 
    JOIN tiles t ON s.tile_id = t.id 
    JOIN warehouses w ON s.warehouse_id = w.id
    WHERE s.total_boxes < t.min_stock_alert
")->fetchAll();

// 2. Payment Due Alerts (Customers with outstanding)
$dues = $pdo->query("
    SELECT c.name, c.phone, SUM(s.due_amount) as total_due 
    FROM sales s 
    JOIN customers c ON s.customer_id = c.id 
    WHERE s.due_amount > 0 AND s.type = 'invoice'
    GROUP BY c.id 
    ORDER BY total_due DESC
")->fetchAll();

// 3. New Stock Arrivals (Last 7 Days)
$arrivals = $pdo->query("
    SELECT p.*, s.name as supplier_name 
    FROM purchases p 
    JOIN suppliers s ON p.supplier_id = s.id 
    WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY p.created_at DESC
")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Notifications & Alerts 🔔</h3>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <!-- Low Stock Box -->
                <div class="bg-white rounded-lg shadow-md border-t-4 border-red-500 p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-lg font-bold text-gray-800">⚠️ Low Stock Alerts</h4>
                        <span class="bg-red-100 text-red-600 py-1 px-3 rounded-full text-xs font-bold"><?php echo count($low_stock); ?> Items</span>
                    </div>
                    <?php if (count($low_stock) > 0): ?>
                        <div class="overflow-y-auto max-h-60">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-red-50 text-red-700">
                                    <tr>
                                        <th class="p-2">Tile</th>
                                        <th class="p-2">Location</th>
                                        <th class="p-2 text-right">Stock / Min</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($low_stock as $ls): ?>
                                    <tr class="border-b">
                                        <td class="p-2 font-medium"><?php echo htmlspecialchars($ls['tile_code']); ?></td>
                                        <td class="p-2 text-gray-500"><?php echo htmlspecialchars($ls['warehouse']); ?></td>
                                        <td class="p-2 text-right font-bold text-red-600">
                                            <?php echo $ls['total_boxes']; ?> / <?php echo $ls['min_stock_alert']; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 text-right">
                            <a href="purchase_entry.php" class="text-sm text-red-600 hover:underline">Restock Now &rarr;</a>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm">All stock levels are good!</p>
                    <?php endif; ?>
                </div>

                <!-- Payment Dues Box -->
                <div class="bg-white rounded-lg shadow-md border-t-4 border-orange-500 p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-lg font-bold text-gray-800">💰 Payment Dues</h4>
                        <span class="bg-orange-100 text-orange-600 py-1 px-3 rounded-full text-xs font-bold"><?php echo count($dues); ?> Customers</span>
                    </div>
                    <?php if (count($dues) > 0): ?>
                        <div class="overflow-y-auto max-h-60">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-orange-50 text-orange-700">
                                    <tr>
                                        <th class="p-2">Customer</th>
                                        <th class="p-2 text-right">Total Due</th>
                                        <th class="p-2 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($dues as $d): ?>
                                    <tr class="border-b">
                                        <td class="p-2">
                                            <div class="font-medium"><?php echo htmlspecialchars($d['name']); ?></div>
                                            <div class="text-xs text-gray-400"><?php echo htmlspecialchars($d['phone']); ?></div>
                                        </td>
                                        <td class="p-2 text-right font-bold text-orange-600">
                                            <?php echo number_format($d['total_due'], 2); ?>
                                        </td>
                                        <td class="p-2 text-center">
                                            <a href="customers.php" class="text-xs bg-orange-100 text-orange-700 px-2 py-1 rounded hover:bg-orange-200">Collect</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm">No pending dues.</p>
                    <?php endif; ?>
                </div>

                <!-- Recent Arrivals Box -->
                <div class="bg-white rounded-lg shadow-md border-t-4 border-green-500 p-6 lg:col-span-2">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-lg font-bold text-gray-800">🚛 New Stock Arrivals (7 Days)</h4>
                    </div>
                     <?php if (count($arrivals) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-green-50 text-green-700">
                                    <tr>
                                        <th class="p-3">Reference</th>
                                        <th class="p-3">Date</th>
                                        <th class="p-3">Supplier</th>
                                        <th class="p-3 text-right">Amount</th>
                                        <th class="p-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($arrivals as $arr): ?>
                                    <tr class="border-b">
                                        <td class="p-3 font-bold"><?php echo htmlspecialchars($arr['reference_no']); ?></td>
                                        <td class="p-3"><?php echo date('Y-m-d', strtotime($arr['created_at'])); ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($arr['supplier_name']); ?></td>
                                        <td class="p-3 text-right"><?php echo number_format($arr['total_amount'], 2); ?></td>
                                        <td class="p-3 text-center">
                                            <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold"><?php echo strtoupper($arr['status']); ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm">No recent shipments.</p>
                    <?php endif; ?>
                </div>
                
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
