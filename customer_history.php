<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

if (!isset($_GET['id'])) {
    header("Location: customers.php");
    exit;
}

$cid = $_GET['id'];

// Get Customer
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$cid]);
$customer = $stmt->fetch();

if (!$customer) die("Customer not found");

// Get Sales
$stmt = $pdo->prepare("SELECT * FROM sales WHERE customer_id = ? ORDER BY sale_date DESC");
$stmt->execute([$cid]);
$sales = $stmt->fetchAll();

// Calculate totals
$total_purchased = 0;
$total_due = 0;
foreach($sales as $s) {
    $total_purchased += $s['total_amount'];
    $total_due += $s['due_amount'];
}

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <div class="flex items-center mb-6">
                <a href="customers.php" class="mr-4 text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left"></i> Back</a>
                <h3 class="text-3xl font-medium text-gray-700"><?php echo htmlspecialchars($customer['name']); ?></h3>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="p-4 bg-white rounded shadow border-l-4 border-blue-500">
                    <p class="text-gray-500 text-sm">Total Purchased</p>
                    <p class="text-2xl font-bold text-gray-800">LKR <?php echo number_format($total_purchased, 2); ?></p>
                </div>
                <div class="p-4 bg-white rounded shadow border-l-4 border-red-500">
                    <p class="text-gray-500 text-sm">Outstanding Dues</p>
                    <p class="text-2xl font-bold text-red-600">LKR <?php echo number_format($total_due, 2); ?></p>
                </div>
                 <div class="p-4 bg-white rounded shadow">
                    <p class="text-gray-500 text-sm">Project</p>
                    <p class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($customer['project_name'] ?? 'None'); ?></p>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h4 class="font-bold text-gray-800">Purchase History</h4>
                </div>
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Invoice #</th>
                            <th class="px-4 py-3 text-right">Total Amount</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Due</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <?php foreach ($sales as $s): 
                             $is_paid = $s['due_amount'] <= 0;
                        ?>
                        <tr class="text-gray-700 hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm"><?php echo date('Y-m-d', strtotime($s['sale_date'])); ?></td>
                            <td class="px-4 py-3 text-sm font-bold"><?php echo htmlspecialchars($s['invoice_no']); ?></td>
                            <td class="px-4 py-3 text-sm text-right"><?php echo number_format($s['total_amount'], 2); ?></td>
                            <td class="px-4 py-3 text-sm text-right text-green-600"><?php echo number_format($s['paid_amount'], 2); ?></td>
                            <td class="px-4 py-3 text-sm text-right text-red-600 font-bold"><?php echo number_format($s['due_amount'], 2); ?></td>
                            <td class="px-4 py-3 text-xs text-center">
                                <?php if ($is_paid): ?>
                                    <span class="px-2 py-1 font-semibold leading-tight text-green-700 bg-green-100 rounded-full">Paid</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 font-semibold leading-tight text-red-700 bg-red-100 rounded-full">Due</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="invoice_view.php?id=<?php echo $s['id']; ?>" class="text-blue-500 hover:underline text-xs">View Bill</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
