<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

$message = '';
$error = '';

/**
 * Handle GRN Creation
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_grn') {
    $supplier_id = $_POST['supplier_id'];
    $warehouse_id = $_POST['warehouse_id'];
    $ref_no = $_POST['reference_no'];
    $p_date = $_POST['purchase_date'];
    $status = 'received'; // Auto-receive for now or 'pending' if PO. User asked for GRN which usually means received.
    
    // Arrays
    $item_ids = $_POST['item_id'];
    $item_qtys = $_POST['item_qty'];
    $item_costs = $_POST['item_cost'];

    $total_amount = 0;

    try {
        $pdo->beginTransaction();

        // 1. Calculate Total first
        foreach ($item_ids as $k => $vid) {
            $total_amount += ((int)$item_qtys[$k] * (float)$item_costs[$k]);
        }

        // 2. Insert Purchase Header
        $stmt = $pdo->prepare("INSERT INTO purchases (supplier_id, warehouse_id, reference_no, purchase_date, total_amount, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$supplier_id, $warehouse_id, $ref_no, $p_date, $total_amount, $status, $_SESSION['user_id']]);
        $purchase_id = $pdo->lastInsertId();

        // 3. Process Items
        foreach ($item_ids as $k => $tid) {
            $qty = (int)$item_qtys[$k];
            $cost = (float)$item_costs[$k];
            $subtotal = $qty * $cost;

            if ($qty > 0) {
                // Insert Item
                $ins = $pdo->prepare("INSERT INTO purchase_items (purchase_id, tile_id, quantity_boxes, unit_cost, subtotal) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$purchase_id, $tid, $qty, $cost, $subtotal]);

                // Update Stock (Auto Increase)
                // Check if stock row exists for this warehouse
                $chk = $pdo->prepare("SELECT id, sqft_per_box FROM stock WHERE tile_id = ? AND warehouse_id = ?");
                $chk->execute([$tid, $warehouse_id]);
                $stk_row = $chk->fetch();

                if ($stk_row) {
                    // Update existing
                    $sqft_add = $qty * $stk_row['sqft_per_box'];
                    $upd = $pdo->prepare("UPDATE stock SET total_boxes = total_boxes + ?, total_sqft = total_sqft + ? WHERE id = ?");
                    $upd->execute([$qty, $sqft_add, $stk_row['id']]);
                } else {
                    // Create new stock entry
                    // Need sqft info from Tile Master
                    $tm = $pdo->prepare("SELECT sqft_per_box FROM tiles WHERE id = ?");
                    $tm->execute([$tid]);
                    $master_sqft = $tm->fetchColumn();
                    $total_sqft = $qty * $master_sqft;

                    $ins_stk = $pdo->prepare("INSERT INTO stock (tile_id, warehouse_id, total_boxes, sqft_per_box, total_sqft) VALUES (?, ?, ?, ?, ?)");
                    $ins_stk->execute([$tid, $warehouse_id, $qty, $master_sqft, $total_sqft]);
                }

                // Update Last Cost Price in Master (Optional but useful)
                $upd_cost = $pdo->prepare("UPDATE tiles SET cost_price = ? WHERE id = ?");
                $upd_cost->execute([$cost, $tid]);
            }
        }

        $pdo->commit();
        $message = "GRN Created Successfully! Stock Updated.";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Failed to create GRN: " . $e->getMessage();
    }
}

// Fetch Data
$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name ASC")->fetchAll();
$warehouses = $pdo->query("SELECT * FROM warehouses")->fetchAll();
$tiles = $pdo->query("SELECT * FROM tiles ORDER BY tile_name ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">New Purchase Entry (GRN)</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="purchaseForm" class="bg-white shadow-lg rounded-lg overflow-hidden">
                <input type="hidden" name="action" value="create_grn">
                
                <div class="p-6 border-b border-gray-100 bg-gray-50">
                    <h4 class="text-lg font-bold text-gray-800 mb-4">Header Details</h4>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Supplier</label>
                            <select name="supplier_id" class="w-full border rounded px-3 py-2 bg-white focus:ring-[#b8860b]" required>
                                <option value="">Select Supplier</option>
                                <?php foreach($suppliers as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Warehouse (Stock In)</label>
                            <select name="warehouse_id" class="w-full border rounded px-3 py-2 bg-white focus:ring-[#b8860b]" required>
                                <?php foreach($warehouses as $w): ?>
                                    <option value="<?php echo $w['id']; ?>"><?php echo htmlspecialchars($w['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Ref / Invoice No</label>
                            <input type="text" name="reference_no" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]" placeholder="e.g. SUP-INV-001" required>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Date</label>
                            <input type="date" name="purchase_date" value="<?php echo date('Y-m-d'); ?>" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]" required>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <h4 class="text-lg font-bold text-gray-800 mb-4">Items Received</h4>
                    <table class="w-full text-left" id="pItemsTable">
                        <thead>
                            <tr class="text-xs text-gray-500 border-b uppercase">
                                <th class="pb-2 w-1/3">Tile</th>
                                <th class="pb-2 w-24">Cost (Per Box)</th>
                                <th class="pb-2 w-24">Quantity (Box)</th>
                                <th class="pb-2 w-24 text-right">Total</th>
                                <th class="pb-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="pItemsBody"></tbody>
                    </table>
                    
                    <button type="button" onclick="addPRow()" class="mt-4 text-[#b8860b] font-semibold hover:underline">
                        <i class="fas fa-plus-circle"></i> Add Item
                    </button>
                    
                    <div class="mt-8 border-t pt-4 flex justify-end items-center">
                        <span class="text-xl font-bold text-gray-800 mr-4">Total Amount:</span>
                        <span class="text-2xl font-bold text-[#b8860b]" id="grand_total">LKR 0.00</span>
                    </div>
                </div>
                
                <div class="bg-gray-50 px-6 py-4 flex justify-end">
                    <button type="submit" class="bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-3 px-8 rounded shadow transform hover:scale-[1.02] transition">
                        Confirm & Add Stock
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    const tilesData = <?php echo json_encode($tiles); ?>;
    
    function addPRow() {
        const tbody = document.getElementById('pItemsBody');
        const rowId = 'prow_' + new Date().getTime();
        
        let options = '<option value="">Select Tile...</option>';
        tilesData.forEach(t => {
            options += `<option value="${t.id}" data-cost="${t.cost_price}">${t.tile_code} - ${t.tile_name}</option>`;
        });

        const tr = document.createElement('tr');
        tr.className = "border-b";
        tr.id = rowId;
        tr.innerHTML = `
            <td class="py-3 pr-2">
                <select name="item_id[]" onchange="updatePCost(this)" class="w-full border rounded px-2 py-1 text-sm bg-gray-50 focus:bg-white transition" required>${options}</select>
            </td>
            <td class="py-3 pr-2">
                <input type="number" step="0.01" name="item_cost[]" oninput="calcPRow('${rowId}')" class="w-full border rounded px-2 py-1 text-sm" required>
            </td>
            <td class="py-3 pr-2">
                <input type="number" name="item_qty[]" min="1" value="1" oninput="calcPRow('${rowId}')" class="w-full border rounded px-2 py-1 text-sm text-center" required>
            </td>
            <td class="py-3 text-right font-medium row-total">0.00</td>
            <td class="py-3 text-right">
                <button type="button" onclick="removePRow('${rowId}')" class="text-red-400 hover:text-red-600"><i class="fas fa-trash"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    }

    function updatePCost(select) {
        const row = select.closest('tr');
        const selectedOption = select.options[select.selectedIndex];
        const cost = selectedOption.getAttribute('data-cost') || 0;
        row.querySelector('input[name="item_cost[]"]').value = cost;
        calcPRow(row.id);
    }

    function calcPRow(rowId) {
        const row = document.getElementById(rowId);
        const qty = row.querySelector('input[name="item_qty[]"]').value || 0;
        const cost = row.querySelector('input[name="item_cost[]"]').value || 0;
        const total = qty * cost;
        
        row.querySelector('.row-total').innerText = total.toFixed(2);
        calcPGrandTotal();
    }

    function removePRow(rowId) {
        document.getElementById(rowId).remove();
        calcPGrandTotal();
    }

    function calcPGrandTotal() {
        let total = 0;
        document.querySelectorAll('.row-total').forEach(el => {
            total += parseFloat(el.innerText);
        });
        document.getElementById('grand_total').innerText = 'LKR ' + total.toFixed(2);
    }
    
    // Init
    addPRow();
</script>

<?php include 'includes/footer.php'; ?>
