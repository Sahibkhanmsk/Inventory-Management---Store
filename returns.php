<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

$message = '';
$error = '';

// Process Return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_return') {
    $sale_id = $_POST['sale_id'];
    $return_date = $_POST['date'];
    $reason = $_POST['reason'];
    
    // Arrays
    $tile_ids = $_POST['tile_id'];
    $qtys = $_POST['return_qty'];
    $conditions = $_POST['condition']; // good/damaged
    
    // Validate we have the sale and info
    // For refund calc, we need unit prices from original sale
    
    try {
        $pdo->beginTransaction();
        
        // 1. Generate Return No
        $ret_no = 'RET-' . time();
        
        // 2. Insert Header
        $stmt = $pdo->prepare("INSERT INTO sales_returns (return_no, sale_id, return_date, reason, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ret_no, $sale_id, $return_date, $reason, $_SESSION['user_id']]);
        $return_id = $pdo->lastInsertId();
        
        $total_refund = 0;
        
        // 3. Process Items
        foreach ($tile_ids as $k => $tid) {
            $r_qty = (int)$qtys[$k];
            $cond = $conditions[$k];
            
            if ($r_qty > 0) {
                // Get original price from sale_items
                $orig = $pdo->prepare("SELECT subtotal, quantity_boxes FROM sale_items WHERE sale_id = ? AND tile_id = ?");
                $orig->execute([$sale_id, $tid]);
                $orig_item = $orig->fetch();
                
                if ($orig_item) {
                    $unit_price = $orig_item['subtotal'] / $orig_item['quantity_boxes'];
                    $refund_line = $r_qty * $unit_price;
                    $total_refund += $refund_line;
                    
                    // Insert Line
                    $ins = $pdo->prepare("INSERT INTO sales_return_items (return_id, tile_id, quantity_boxes, refund_amount, condition_status) VALUES (?, ?, ?, ?, ?)");
                    $ins->execute([$return_id, $tid, $r_qty, $refund_line, $cond]);
                    
                    // Stock Logic
                    if ($cond === 'good') {
                        // Add back to stock (Which warehouse? Let's use sale's warehouse)
                        $wh_q = $pdo->prepare("SELECT warehouse_id FROM sales WHERE id = ?");
                        $wh_q->execute([$sale_id]);
                        $wh_id = $wh_q->fetchColumn();
                        
                        // Get sqft
                        $sq_q = $pdo->prepare("SELECT sqft_per_box FROM tiles WHERE id = ?");
                        $sq_q->execute([$tid]);
                        $sqft_box = $sq_q->fetchColumn();
                        
                        // Update stock
                        $upd = $pdo->prepare("UPDATE stock SET total_boxes = total_boxes + ?, total_sqft = total_sqft + ? WHERE tile_id = ? AND warehouse_id = ?");
                        $upd->execute([$r_qty, ($r_qty * $sqft_box), $tid, $wh_id]);
                    }
                    // If damaged, we don't add to stock, OR add to 'Damaged' virtual warehouse? 
                    // User requirement: "Returns Management... Mistake / damage cases."
                    // Implies if damaged, it's a loss, normally discarded or put in Scrap.
                    // Let's just NOT add to stock if damaged. Or Log in Adjustment?
                    if ($cond === 'damaged') {
                        // Log as adjustment so we track it came back but bad
                         $wh_q = $pdo->prepare("SELECT warehouse_id FROM sales WHERE id = ?");
                         $wh_q->execute([$sale_id]);
                         $wh_id = $wh_q->fetchColumn();
                         
                         $log = $pdo->prepare("INSERT INTO inventory_adjustments (tile_id, warehouse_id, type, quantity_boxes, reason, adjusted_by) VALUES (?, ?, 'damage', ?, ?, ?)");
                         $log->execute([$tid, $wh_id, $r_qty, "Return Damaged: $ret_no", $_SESSION['user_id']]);
                    }
                }
            }
        }
        
        // Update Total Refund
        $pdo->prepare("UPDATE sales_returns SET total_refund = ? WHERE id = ?")->execute([$total_refund, $return_id]);

        // Reduce Customer Due? Or create Credit Note?
        // Simple: Update Sales Due amount if unpaid, or add to 'paid_amount' technically Refund is payout.
        // Let's assume Refund is CASH OUT to customer.
        
        $pdo->commit();
        $message = "Return processed successfully. Refund Due: LKR " . number_format($total_refund, 2);
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Return Failed: " . $e->getMessage();
    }
}

// Fetch Sale for Return Context if ID params
$search_sale = null;
$return_items = [];

if (isset($_GET['sale_id'])) {
    $sid = $_GET['sale_id'];
    $stmt = $pdo->prepare("SELECT s.*, c.name FROM sales s JOIN customers c ON s.customer_id = c.id WHERE s.id = ?");
    $stmt->execute([$sid]);
    $search_sale = $stmt->fetch();
    
    if($search_sale) {
        $stmt_i = $pdo->prepare("SELECT si.*, t.tile_code, t.tile_name FROM sale_items si JOIN tiles t ON si.tile_id = t.id WHERE si.sale_id = ?");
        $stmt_i->execute([$sid]);
        $return_items = $stmt_i->fetchAll();
    }
}

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Sales Returns</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Search Invoice -->
            <div class="bg-white p-6 rounded-lg shadow-sm mb-6">
                <form method="GET" class="flex gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-bold text-gray-700 mb-1">Select Invoice to Return</label>
                        <select name="sale_id" class="w-full border rounded px-3 py-2">
                             <option value="">Choose Invoice...</option>
                             <?php
                                $d_sales = $pdo->query("SELECT s.id, s.invoice_no, c.name FROM sales s JOIN customers c ON s.customer_id=c.id ORDER BY s.id DESC LIMIT 50")->fetchAll();
                                foreach($d_sales as $sa):
                             ?>
                                <option value="<?php echo $sa['id']; ?>" <?php echo (isset($_GET['sale_id']) && $_GET['sale_id'] == $sa['id']) ? 'selected' : ''; ?>>
                                    <?php echo $sa['invoice_no'] . ' - ' . $sa['name']; ?>
                                </option>
                             <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded font-bold hover:bg-blue-700">Load Items</button>
                </form>
            </div>

            <?php if ($search_sale): ?>
            <form method="POST" action="" class="bg-white shadow-lg rounded-lg overflow-hidden">
                <input type="hidden" name="action" value="create_return">
                <input type="hidden" name="sale_id" value="<?php echo $search_sale['id']; ?>">
                
                <div class="p-6 border-b bg-gray-50">
                    <div class="grid grid-cols-3 gap-6">
                        <div>
                            <span class="block text-sm text-gray-500">Invoice No</span>
                            <span class="font-bold"><?php echo $search_sale['invoice_no']; ?></span>
                        </div>
                        <div>
                            <span class="block text-sm text-gray-500">Customer</span>
                            <span class="font-bold"><?php echo $search_sale['name']; ?></span>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-700 font-bold mb-1">Return Date</label>
                            <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" class="w-full border rounded px-2 py-1">
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Reason for Return</label>
                        <textarea name="reason" class="w-full border rounded px-3 py-2" required></textarea>
                    </div>
                </div>

                <div class="p-6">
                    <h4 class="font-bold text-lg mb-4">Select Items to Return</h4>
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-xs text-gray-500 border-b uppercase">
                                <th class="pb-2">Item</th>
                                <th class="pb-2 text-center">Orig Qty</th>
                                <th class="pb-2 text-center w-32">Return Qty</th>
                                <th class="pb-2 w-40">Condition</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($return_items as $item): ?>
                            <tr class="border-b">
                                <td class="py-3">
                                    <div class="font-bold"><?php echo $item['tile_code']; ?></div>
                                    <div class="text-xs"><?php echo $item['tile_name']; ?></div>
                                    <input type="hidden" name="tile_id[]" value="<?php echo $item['tile_id']; ?>">
                                </td>
                                <td class="py-3 text-center"><?php echo $item['quantity_boxes']; ?></td>
                                <td class="py-3">
                                    <input type="number" name="return_qty[]" min="0" max="<?php echo $item['quantity_boxes']; ?>" value="0" class="w-full border rounded px-2 py-1 text-center font-bold">
                                </td>
                                <td class="py-3">
                                    <select name="condition[]" class="w-full border rounded px-2 py-1 text-sm">
                                        <option value="good">Good (Restock)</option>
                                        <option value="damaged">Damaged (Loss)</option>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-8 rounded shadow">
                            Process Return
                        </button>
                    </div>
                </div>
            </form>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
