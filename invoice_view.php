<?php
session_start();
require_once 'config.php';

if (!isset($_GET['id'])) die("ID missing.");
$sale_id = $_GET['id'];

// Fetch Header
$stmt = $pdo->prepare("
    SELECT s.*, c.name as c_name, c.address as c_address, c.phone as c_phone, u.username 
    FROM sales s 
    JOIN customers c ON s.customer_id = c.id 
    JOIN users u ON s.created_by = u.id 
    WHERE s.id = ?
");
$stmt->execute([$sale_id]);
$s = $stmt->fetch();
if (!$s) die("Not Found");

// Fetch Items
$items = $pdo->query("
    SELECT si.*, t.tile_code, t.tile_name, t.size, t.tax_rate 
    FROM sale_items si 
    JOIN tiles t ON si.tile_id = t.id 
    WHERE si.sale_id = $sale_id
")->fetchAll();

$is_quote = $s['type'] === 'quotation';
$title = $is_quote ? "QUOTATION" : "TAX INVOICE";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title . ' #' . $s['invoice_no']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; font-size: 14px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body class="bg-gray-100 p-10">

    <div class="max-w-[210mm] mx-auto bg-white p-10 shadow-lg min-h-[297mm]">
        <!-- Header -->
        <div class="flex justify-between items-center border-b-2 border-gray-800 pb-6 mb-6">
            <div>
                <h1 class="text-4xl font-bold tracking-tight text-[#b8860b]">ROCELL</h1>
                <p class="font-medium">Premium Tile Store</p>
                <div class="text-xs text-gray-500 mt-1">
                    123, Galle Road, Colombo 03<br>
                    Tel: +94 11 234 5678 | Email: sales@rocellstore.com
                </div>
            </div>
            <div class="text-right">
                <h2 class="text-3xl font-bold text-gray-800 uppercase"><?php echo $title; ?></h2>
                <p class="text-lg text-gray-600"># <?php echo $s['invoice_no']; ?></p>
                <p class="text-gray-500">Date: <?php echo date('d-M-Y', strtotime($s['sale_date'])); ?></p>
            </div>
        </div>

        <!-- Info -->
        <div class="flex justify-between mb-8">
            <div class="w-1/2">
                <h3 class="text-xs font-bold text-gray-400 uppercase mb-1">Bill To</h3>
                <p class="font-bold text-lg"><?php echo htmlspecialchars($s['c_name']); ?></p>
                <p class="text-gray-600"><?php echo htmlspecialchars($s['c_address']); ?></p>
                <p class="text-gray-600"><?php echo htmlspecialchars($s['c_phone']); ?></p>
            </div>
            <div class="w-1/2 text-right">
                <?php if(!$is_quote): ?>
                <div class="mb-2">
                    <span class="block text-xs font-bold text-gray-400 uppercase">Payment Mode</span>
                    <span class="font-bold"><?php echo $s['payment_mode']; ?></span>
                </div>
                <?php endif; ?>
                <div>
                    <span class="block text-xs font-bold text-gray-400 uppercase">Sales Executive</span>
                    <span class="font-medium"><?php echo $s['username']; ?></span>
                </div>
            </div>
        </div>

        <!-- Table -->
        <table class="w-full mb-8 border-collapse">
            <thead>
                <tr class="bg-gray-800 text-white text-xs uppercase">
                    <th class="py-2 px-3 text-left w-12">#</th>
                    <th class="py-2 px-3 text-left">Description</th>
                    <th class="py-2 px-3 text-right">Unit Price</th>
                    <th class="py-2 px-3 text-center">Qty</th>
                    <th class="py-2 px-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $i=1; foreach($items as $it): 
                    $u_price = $it['subtotal'] / $it['quantity_boxes'];
                ?>
                <tr class="border-b border-gray-200">
                    <td class="py-3 px-3 text-gray-500 text-center"><?php echo $i++; ?></td>
                    <td class="py-3 px-3">
                        <div class="font-bold"><?php echo htmlspecialchars($it['tile_code']); ?></div>
                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($it['tile_name']); ?> (<?php echo htmlspecialchars($it['size']); ?>)</div>
                    </td>
                    <td class="py-3 px-3 text-right"><?php echo number_format($u_price, 2); ?></td>
                    <td class="py-3 px-3 text-center"><?php echo $it['quantity_boxes']; ?></td>
                    <td class="py-3 px-3 text-right font-bold"><?php echo number_format($it['subtotal'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="flex justify-end">
            <div class="w-1/2 lg:w-1/3">
                <div class="flex justify-between mb-2 text-sm">
                    <span class="text-gray-600">Subtotal</span>
                    <span class="font-bold"><?php echo number_format($s['total_amount'], 2); ?></span>
                </div>
                <?php if($s['discount_amount'] > 0): ?>
                <div class="flex justify-between mb-2 text-sm text-green-600">
                    <span>Discount (<?php echo $s['discount_percent']; ?>%)</span>
                    <span>- <?php echo number_format($s['discount_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between mb-2 text-sm text-gray-500">
                    <span>Tax Amount</span>
                    <span>+ <?php echo number_format($s['tax_amount'], 2); ?></span>
                </div>
                <div class="border-t border-gray-300 pt-2 mt-2 flex justify-between items-center text-xl font-bold">
                    <span>Total</span>
                    <span>LKR <?php echo number_format($s['grand_total'], 2); ?></span>
                </div>
                
                <?php if(!$is_quote): ?>
                <div class="mt-4 pt-4 border-t border-dashed border-gray-300 space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span>Paid Amount</span>
                        <span class="font-bold text-green-600"><?php echo number_format($s['paid_amount'], 2); ?></span>
                    </div>
                    <?php if($s['due_amount'] > 0): ?>
                    <div class="flex justify-between text-red-600 font-bold">
                        <span>Balance Due</span>
                        <span><?php echo number_format($s['due_amount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-16 border-t pt-4 text-center text-xs text-gray-400">
            <p>Goods once sold will not be taken back or exchanged.</p>
            <p>Thank you for choosing Rocell!</p>
        </div>
        
        <div class="no-print fixed bottom-4 right-4">
            <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-3 rounded-full shadow-lg font-bold hover:bg-blue-700">PRINT</button>
            <a href="billing.php" class="bg-gray-600 text-white px-6 py-3 rounded-full shadow-lg font-bold ml-2 hover:bg-gray-700">NEW BILL</a>
        </div>
    </div>

</body>
</html>
