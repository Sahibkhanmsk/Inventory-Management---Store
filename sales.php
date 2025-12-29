<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

// Fetch Sales History (Invoices)
$sales = $pdo->query("
    SELECT s.*, c.name as customer_name, u.username 
    FROM sales s 
    JOIN customers c ON s.customer_id = c.id 
    JOIN users u ON s.created_by = u.id 
    ORDER BY s.sale_date DESC, s.id DESC
")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Sales History</h3>

            <div class="bg-white shadow-xl rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-no-wrap">
                        <thead>
                            <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                                <th class="px-4 py-3">Invoice #</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3">Mode</th>
                                <th class="px-4 py-3">Billed By</th>
                                <th class="px-4 py-3 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($sales as $s): ?>
                            <tr class="text-gray-700 hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-bold text-[#b8860b]">
                                    <a href="invoice_view.php?id=<?php echo $s['id']; ?>" class="hover:underline">
                                        <?php echo htmlspecialchars($s['invoice_no']); ?>
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <?php echo date('Y-m-d', strtotime($s['sale_date'])); ?>
                                </td>
                                <td class="px-4 py-3 text-sm font-semibold">
                                    <?php echo htmlspecialchars($s['customer_name']); ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-right font-bold">
                                    <?php echo number_format($s['total_amount'], 2); ?>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="px-2 py-1 font-semibold leading-tight text-gray-700 bg-gray-100 rounded-full">
                                        <?php echo htmlspecialchars($s['payment_mode']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-500">
                                    <?php echo htmlspecialchars($s['username']); ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <a href="invoice_view.php?id=<?php echo $s['id']; ?>" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-bold py-1 px-3 rounded transition">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
