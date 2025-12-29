<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

$message = '';
$error = '';

// Fetch Data for Form
$customers = $pdo->query("SELECT * FROM customers ORDER BY name ASC")->fetchAll();
$warehouses = $pdo->query("SELECT * FROM warehouses")->fetchAll();
// Fetch Tiles with multiple prices/stock? Join stock for specific warehouse?
// Frontend AJAX is better for stock per warehouse, but let's load all tiles and check stock on submit or dynamic.
// For now, load tiles master.
$tiles = $pdo->query("SELECT * FROM tiles ORDER BY tile_name ASC")->fetchAll();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_bill') {
    $type = $_POST['bill_type']; // invoice or quotation
    $customer_id = $_POST['customer_id'];
    $warehouse_id = $_POST['warehouse_id'];
    $sale_date = $_POST['date'];
    $payment_mode = $_POST['payment_mode'];
    
    $discount_pct = (float)$_POST['discount_percent'];
    $paid_amount = (float)$_POST['paid_amount']; // For Credit sales
    
    $item_ids = $_POST['item_id'];
    $item_qtys = $_POST['item_qty'];
    $item_prices = $_POST['item_price'];
    
    $subtotal_bill = 0;
    $total_tax = 0;
    
    try {
        $pdo->beginTransaction();

        // 1. Calculate Subtotal & Tax
        foreach ($item_ids as $k => $tid) {
            $qty = (int)$item_qtys[$k];
            $price = (float)$item_prices[$k]; // Unit Price
            if ($qty > 0) {
                // Fetch Tax Rate from master
                $tr = $pdo->prepare("SELECT tax_rate FROM tiles WHERE id = ?");
                $tr->execute([$tid]);
                $tax_rate = $tr->fetchColumn();
                
                $line_total = $qty * $price;
                $subtotal_bill += $line_total;
                
                // Tax logic: Is price inclusive or exclusive? 
                // Let's assume Price is Exclusive for calculation or Inclusive? 
                // User said "Tax calculation". Let's add Tax on top of Price.
                $line_tax = $line_total * ($tax_rate / 100);
                $total_tax += $line_tax;
            }
        }

        // 2. Grand Total
        $discount_amount = $subtotal_bill * ($discount_pct / 100);
        $grand_total = ($subtotal_bill - $discount_amount) + $total_tax;
        
        $due_amount = $type === 'invoice' ? ($grand_total - $paid_amount) : 0; // Quotation has no due
        $paid_final = $type === 'invoice' ? $paid_amount : 0;

        // 3. Generate Ref No
        $prefix = $type === 'quotation' ? 'QTN-' : 'INV-';
        $last = $pdo->query("SELECT id FROM sales ORDER BY id DESC LIMIT 1")->fetchColumn();
        $next = $last ? $last + 1 : 1;
        $inv_no = $prefix . str_pad($next, 5, '0', STR_PAD_LEFT);

        // 4. Insert Header
        $sql = "INSERT INTO sales (type, invoice_no, customer_id, warehouse_id, sale_date, total_amount, discount_percent, discount_amount, tax_amount, grand_total, paid_amount, due_amount, payment_mode, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$type, $inv_no, $customer_id, $warehouse_id, $sale_date, $subtotal_bill, $discount_pct, $discount_amount, $total_tax, $grand_total, $paid_final, $due_amount, $payment_mode, $_SESSION['user_id']]);
        $sale_id = $pdo->lastInsertId();

        // 5. Insert Items
        foreach ($item_ids as $k => $tid) {
            $qty = (int)$item_qtys[$k];
            $price = (float)$item_prices[$k];
            $line_total = $qty * $price;
            
            if ($qty > 0) {
                $ins = $pdo->prepare("INSERT INTO sale_items (sale_id, tile_id, quantity_boxes, subtotal) VALUES (?, ?, ?, ?)");
                $ins->execute([$sale_id, $tid, $qty, $line_total]);

                // 6. Reduce Stock ONLY if INVOICE
                if ($type === 'invoice') {
                    // Check availability first? (Should be done in UI, but safety here)
                    // We reduce from specific Warehouse
                    $stk = $pdo->prepare("SELECT id, total_boxes, sqft_per_box FROM stock WHERE tile_id = ? AND warehouse_id = ?");
                    $stk->execute([$tid, $warehouse_id]);
                    $stock_row = $stk->fetch();
                    
                    if (!$stock_row || $stock_row['total_boxes'] < $qty) {
                         throw new Exception("Insufficient stock for Item $tid in Selected Warehouse.");
                    }
                    
                    $sqft_red = $qty * $stock_row['sqft_per_box'];
                    $upd = $pdo->prepare("UPDATE stock SET total_boxes = total_boxes - ?, total_sqft = total_sqft - ? WHERE id = ?");
                    $upd->execute([$qty, $sqft_red, $stock_row['id']]);
                }
            }
        }

        $pdo->commit();
        echo "<script>window.location.href = 'invoice_view.php?id=$sale_id';</script>";
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Transaction Failed: " . $e->getMessage();
    }
}
include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Sales & Billing</h3>

            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="billForm">
                <input type="hidden" name="action" value="save_bill">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left Column: Items -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Controls -->
                        <div class="bg-white p-6 rounded-lg shadow-sm grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">Transaction Type</label>
                                <select name="bill_type" id="bill_type" onchange="togglePay()" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b] bg-amber-50 font-bold">
                                    <option value="invoice">Final Invoice</option>
                                    <option value="quotation">Quotation (Estimate)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">Warehouse (Stock)</label>
                                <select name="warehouse_id" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]">
                                    <?php foreach($warehouses as $w): ?>
                                        <option value="<?php echo $w['id']; ?>"><?php echo htmlspecialchars($w['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Customer Info -->
                        <div class="bg-white p-6 rounded-lg shadow-sm">
                            <div class="flex justify-between items-center mb-4">
                                <h4 class="text-lg font-bold text-gray-700">Customer Details</h4>
                                <a href="customers.php" target="_blank" class="text-sm text-[#b8860b] hover:underline"><i class="fas fa-plus"></i> New Customer</a>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm text-gray-600 mb-1">Select Customer</label>
                                    <select name="customer_id" class="w-full border rounded px-3 py-2 bg-gray-50">
                                        <?php foreach($customers as $c): ?>
                                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> <?php echo $c['project_name'] ? '('.$c['project_name'].')' : ''; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-600 mb-1">Date</label>
                                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" class="w-full border rounded px-3 py-2">
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="bg-white p-6 rounded-lg shadow-sm">
                            <h4 class="text-lg font-bold text-gray-700 mb-4">Items</h4>
                            <table class="w-full text-left" id="itemsTable">
                                <thead>
                                    <tr class="text-xs text-gray-500 border-b uppercase">
                                        <th class="pb-2">Product</th>
                                        <th class="pb-2 w-24">Price</th>
                                        <th class="pb-2 w-20">Qty</th>
                                        <th class="pb-2 w-24 text-right">Total</th>
                                        <th class="pb-2 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody"></tbody>
                            </table>
                            <button type="button" onclick="addRow()" class="mt-4 text-[#b8860b] font-semibold hover:underline">
                                <i class="fas fa-plus-circle"></i> Add Item
                            </button>
                        </div>
                    </div>

                    <!-- Right Column: Calculations -->
                    <div class="lg:col-span-1">
                        <div class="bg-white p-6 rounded-lg shadow-lg border-t-4 border-[#b8860b] sticky top-6">
                            <h4 class="text-xl font-bold text-gray-800 mb-6">Payment</h4>
                            
                            <div class="space-y-3 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal</span>
                                    <span class="font-bold" id="disp_subtotal">0.00</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600">Discount (%)</span>
                                    <input type="number" name="discount_percent" value="0" oninput="calcTotals()" class="w-20 border rounded px-2 py-1 text-right text-sm">
                                </div>
                                <div class="flex justify-between text-gray-500 text-xs text-right">
                                    <span>Discount Amount:</span>
                                    <span id="disp_disc_amt">- 0.00</span>
                                </div>
                                <div class="flex justify-between border-b pb-3">
                                    <span class="text-gray-600">Tax / VAT (Auto)</span>
                                    <span class="font-bold" id="disp_tax">0.00</span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-xl font-bold text-gray-800">Grand Total</span>
                                    <span class="text-xl font-bold text-[#b8860b]" id="disp_grand">0.00</span>
                                </div>
                            </div>

                            <div id="payment_section" class="mt-6 pt-4 border-t border-dashed border-gray-300">
                                <div class="mb-3">
                                    <label class="block text-sm font-bold text-gray-700 mb-1">Paid Amount (LKR)</label>
                                    <input type="number" step="0.01" name="paid_amount" id="inp_paid" oninput="calcDue()" class="w-full border rounded px-3 py-2 font-bold text-green-700 bg-green-50">
                                </div>
                                <div class="flex justify-between items-center mb-4">
                                    <span class="text-sm font-bold text-red-500">Balance Due</span>
                                    <span class="text-lg font-bold text-red-600" id="disp_due">0.00</span>
                                </div>
                                <div class="mb-4">
                                    <label class="block text-sm text-gray-600 mb-1">Payment Mode</label>
                                    <select name="payment_mode" class="w-full border rounded px-3 py-2">
                                        <option>Cash</option>
                                        <option>Card</option>
                                        <option>Bank Transfer</option>
                                        <option>Cheque</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="w-full bg-gray-800 hover:bg-gray-700 text-white font-bold py-4 rounded-lg shadow-lg mt-4 transition">
                                <i class="fas fa-check-circle mr-2"></i> COMPLETE
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    const tilesData = <?php echo json_encode($tiles); ?>;
    
    function togglePay() {
        const type = document.getElementById('bill_type').value;
        const sec = document.getElementById('payment_section');
        if(type === 'quotation') {
            sec.classList.add('opacity-50', 'pointer-events-none');
            document.getElementById('inp_paid').value = 0;
        } else {
            sec.classList.remove('opacity-50', 'pointer-events-none');
        }
    }

    function addRow() {
        const tbody = document.getElementById('itemsBody');
        const rowId = 'r_' + Date.now();
        let ops = '<option value="">Select Item...</option>';
        tilesData.forEach(t => {
            ops += `<option value="${t.id}" data-price="${t.price}" data-tax="${t.tax_rate}">${t.tile_code} - ${t.tile_name} (Tax ${t.tax_rate}%)</option>`;
        });

        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.className = 'border-b';
        tr.innerHTML = `
            <td class="py-2 pr-2">
                <select name="item_id[]" onchange="updateRow(this)" class="w-full border rounded px-2 py-1 text-sm">${ops}</select>
                <input type="hidden" name="row_tax_rate" value="0">
            </td>
            <td class="py-2"><input type="number" name="item_price[]" class="w-full border px-2 py-1 text-right text-sm bg-gray-50" readonly></td>
            <td class="py-2"><input type="number" name="item_qty[]" value="1" min="1" oninput="calcTotals()" class="w-full border px-2 py-1 text-center text-sm"></td>
            <td class="py-2 text-right font-bold row-tot">0.00</td>
            <td class="py-2 text-right"><button type="button" onclick="this.closest('tr').remove();calcTotals()" class="text-red-400"><i class="fas fa-times"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    function updateRow(sel) {
        const row = sel.closest('tr');
        const opt = sel.options[sel.selectedIndex];
        row.querySelector('[name="item_price[]"]').value = opt.getAttribute('data-price') || 0;
        row.querySelector('[name="row_tax_rate"]').value = opt.getAttribute('data-tax') || 0;
        calcTotals();
    }

    function calcTotals() {
        let subtotal = 0;
        let totalTax = 0;
        
        document.querySelectorAll('#itemsBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('[name="item_qty[]"]').value) || 0;
            const price = parseFloat(row.querySelector('[name="item_price[]"]').value) || 0;
            const taxRate = parseFloat(row.querySelector('[name="row_tax_rate"]').value) || 0;
            
            const lineVal = qty * price;
            subtotal += lineVal;
            totalTax += lineVal * (taxRate / 100);
            
            row.querySelector('.row-tot').innerText = lineVal.toFixed(2);
        });

        // Discount
        const discPct = parseFloat(document.querySelector('[name="discount_percent"]').value) || 0;
        const discAmt = subtotal * (discPct / 100);
        
        const grand = (subtotal - discAmt) + totalTax;

        document.getElementById('disp_subtotal').innerText = subtotal.toFixed(2);
        document.getElementById('disp_disc_amt').innerText = '- ' + discAmt.toFixed(2);
        document.getElementById('disp_tax').innerText = totalTax.toFixed(2);
        document.getElementById('disp_grand').innerText = grand.toFixed(2);
        
        calcDue();
    }
    
    function calcDue() {
        const grand = parseFloat(document.getElementById('disp_grand').innerText) || 0;
        const paid = parseFloat(document.getElementById('inp_paid').value) || 0;
        const due = grand - paid;
        document.getElementById('disp_due').innerText = due.toFixed(2);
    }
    
    window.onload = addRow;
</script>

<?php include 'includes/footer.php'; ?>
