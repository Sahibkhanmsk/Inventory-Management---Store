<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
if (!in_array($_SESSION['role'], ['admin', 'store_manager', 'accountant'])) {
    die("Access Denied");
}
require_once 'config.php';

// Date Filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// 1. Sales Report
$sales_sql = "SELECT DATE(sale_date) as date, SUM(grand_total) as total, COUNT(*) as count FROM sales WHERE type='invoice' AND sale_date BETWEEN ? AND ? GROUP BY DATE(sale_date)";
$sales_stmt = $pdo->prepare($sales_sql);
$sales_stmt->execute([$start_date, $end_date]);
$sales_data = $sales_stmt->fetchAll();

$total_sales_period = 0;
foreach($sales_data as $d) $total_sales_period += $d['total'];

// 2. Profit & Loss (Approx based on Current Cost)
// Sales Items joined with Tiles to get Cost
$profit_sql = "
    SELECT 
        SUM(si.subtotal) as revenue,
        SUM(si.quantity_boxes * t.cost_price) as cogs
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    JOIN tiles t ON si.tile_id = t.id
    WHERE s.type='invoice' AND s.sale_date BETWEEN ? AND ?
";
$prof_stmt = $pdo->prepare($profit_sql);
$prof_stmt->execute([$start_date, $end_date]);
$profit_data = $prof_stmt->fetch();
$gross_profit = $profit_data['revenue'] - $profit_data['cogs'];

// 3. Tax / GST Report
$tax_sql = "SELECT SUM(tax_amount) as total_tax FROM sales WHERE type='invoice' AND sale_date BETWEEN ? AND ?";
$tax_stmt = $pdo->prepare($tax_sql);
$tax_stmt->execute([$start_date, $end_date]);
$total_tax = $tax_stmt->fetchColumn();

// 4. Fast Moving Items
$fast_sql = "
    SELECT t.tile_code, t.tile_name, SUM(si.quantity_boxes) as sold_qty 
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    JOIN tiles t ON si.tile_id = t.id
    WHERE s.type='invoice' AND s.sale_date BETWEEN ? AND ?
    GROUP BY t.id
    ORDER BY sold_qty DESC LIMIT 5
";
$fast_stmt = $pdo->prepare($fast_sql);
$fast_stmt->execute([$start_date, $end_date]);
$fast_moving = $fast_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Reports & Analytics 📊</h3>

            <!-- Filter -->
            <form method="GET" class="bg-white p-4 rounded shadow mb-6 flex items-end space-x-4">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="border rounded px-3 py-2">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-bold shadow hover:bg-blue-700">Filter Report</button>
            </form>

            <!-- Key Metrics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <!-- Total Sales -->
                <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full text-blue-500 mr-4">
                            <i class="fas fa-chart-line text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Total Sales</p>
                            <p class="text-2xl font-bold text-gray-800">LKR <?php echo number_format($total_sales_period, 2); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Gross Profit -->
                <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full text-green-500 mr-4">
                            <i class="fas fa-coins text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Gross Profit (Est)</p>
                            <p class="text-2xl font-bold text-gray-800">LKR <?php echo number_format($gross_profit, 2); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Tax Payable -->
                <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-purple-500">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-full text-purple-500 mr-4">
                            <i class="fas fa-file-invoice-dollar text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Tax Collected (Output)</p>
                            <p class="text-2xl font-bold text-gray-800">LKR <?php echo number_format($total_tax, 2); ?></p>
                        </div>
                    </div>
                </div>

                 <!-- Sold Count -->
                <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-orange-500">
                     <div class="flex items-center">
                        <div class="p-3 bg-orange-100 rounded-full text-orange-500 mr-4">
                            <i class="fas fa-shopping-basket text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Transac. Count</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo count($sales_data); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Sales Chart Table -->
                <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b">
                        <h4 class="font-bold text-gray-800">Daily Sales Breakdown</h4>
                    </div>
                    <div class="overflow-y-auto max-h-80">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase text-right">Revenue</th>
                                    <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase text-center">Bills</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach($sales_data as $d): ?>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo $d['date']; ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500 text-right font-mono"><?php echo number_format($d['total'], 2); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500 text-center"><?php echo $d['count']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Fast Moving -->
                <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b">
                        <h4 class="font-bold text-gray-800">🔥 Top 5 Selling Tiles</h4>
                    </div>
                    <table class="w-full text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Tile Name</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase text-center">Qty Sold (Boxes)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach($fast_moving as $f): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-800"><?php echo $f['tile_code']; ?></div>
                                    <div class="text-xs text-gray-500"><?php echo $f['tile_name']; ?></div>
                                </td>
                                <td class="px-6 py-4 text-center font-bold text-[#b8860b]"><?php echo $f['sold_qty']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Dead Stock (No sales in range logic is tricky here, showing simply 'Low Stock' instead valuable) -->
            <!-- Actually let's show Inventory Valuation -->
             <div class="mt-8 bg-white shadow-lg rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b flex justify-between">
                    <h4 class="font-bold text-gray-800">Inventory Value (Current Stock)</h4>
                </div>
                <?php
                     // Calculate Inventory Value
                     $inv_val = $pdo->query("SELECT SUM(s.total_boxes * t.cost_price) as total_cost_val, SUM(s.total_boxes * t.price) as total_sales_val FROM stock s JOIN tiles t ON s.tile_id = t.id")->fetch();
                ?>
                <div class="p-6 grid grid-cols-2 gap-4 text-center">
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-gray-500 text-sm">Total Cost Value (Asset)</p>
                        <p class="text-2xl font-bold text-gray-700">LKR <?php echo number_format($inv_val['total_cost_val'], 2); ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-gray-500 text-sm">Potential Sales Value</p>
                        <p class="text-2xl font-bold text-[#b8860b]">LKR <?php echo number_format($inv_val['total_sales_val'], 2); ?></p>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
