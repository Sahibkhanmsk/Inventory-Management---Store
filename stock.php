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
 * Handle Stock Actions
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Direct Update / Correction
    if (isset($_POST['action']) && $_POST['action'] === 'update_stock') {
        if (!in_array($_SESSION['role'], ['admin', 'store_manager'])) die("Access Denied");
        
        $stock_id = $_POST['stock_id'];
        $tile_id = $_POST['tile_id'];
        $boxes = (int)$_POST['total_boxes'];
        
        // Recalculate Sqft
        $stmt = $pdo->prepare("SELECT sqft_per_box FROM tiles WHERE id = ?");
        $stmt->execute([$tile_id]);
        $sqft_box = $stmt->fetchColumn();
        $total_sqft = $boxes * $sqft_box;

        $upd = $pdo->prepare("UPDATE stock SET total_boxes = ?, sqft_per_box = ?, total_sqft = ? WHERE id = ?");
        if ($upd->execute([$boxes, $sqft_box, $total_sqft, $stock_id])) {
            $message = "Stock level updated manually.";
        } else {
            $error = "Update failed.";
        }
    }

    // 2. Report Damage / Adjustment
    if (isset($_POST['action']) && $_POST['action'] === 'report_damage') {
        $tile_id = $_POST['tile_id'];
        $warehouse_id = $_POST['warehouse_id'];
        $qty = (int)$_POST['quantity']; // Boxes damaged
        $reason = $_POST['reason'];
        
        try {
            $pdo->beginTransaction();
            
            // Deduct from stock
            $check = $pdo->prepare("SELECT total_boxes FROM stock WHERE tile_id = ? AND warehouse_id = ?");
            $check->execute([$tile_id, $warehouse_id]);
            $current = $check->fetchColumn();
            
            if ($current >= $qty) {
                 // Update stock
                 // Note: we need to update total_sqft too. Join tiles to get sqft_per_box or store it?
                 // Simple logic: Decrement box, decrement total sqft based on current sqft_per_box in stock or master
                 $upd = $pdo->prepare("UPDATE stock SET total_boxes = total_boxes - ?, total_sqft = total_sqft - (? * sqft_per_box) WHERE tile_id = ? AND warehouse_id = ?");
                 $upd->execute([$qty, $qty, $tile_id, $warehouse_id]);
                 
                 // Log Adjustment
                 $log = $pdo->prepare("INSERT INTO inventory_adjustments (tile_id, warehouse_id, type, quantity_boxes, reason, adjusted_by) VALUES (?, ?, 'damage', ?, ?, ?)");
                 $log->execute([$tile_id, $warehouse_id, $qty, $reason, $_SESSION['user_id']]);
                 
                 $pdo->commit();
                 $message = "Damaged stock recorded and deducted successfully.";
            } else {
                $error = "Insufficient stock to report damage.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Fetch Warehouses
$warehouses = $pdo->query("SELECT * FROM warehouses")->fetchAll();

// Default Warehouse Filter
$wh_filter = isset($_GET['warehouse']) ? $_GET['warehouse'] : 1; // Default Showroom

// Fetch Stock with Details
// Right Join to Tiles ensuring we see tiles even if no stock entry? 
// Or Left Join from Tiles to Stock? Better to see all Tiles and their stock status.
// But we have multiple warehouses.
// Let's select Tiles and LEFT JOIN stock for specific warehouse.
$query = "
    SELECT t.id as tile_id, t.tile_code, t.tile_name, t.image, t.min_stock_alert, t.sqft_per_box as master_sqft,
           s.id as stock_id, s.total_boxes, s.total_sqft, s.warehouse_id,
           w.name as warehouse_name
    FROM tiles t
    LEFT JOIN stock s ON t.id = s.tile_id AND s.warehouse_id = ?
    LEFT JOIN warehouses w ON s.warehouse_id = w.id
    ORDER BY t.tile_name ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$wh_filter]);
$stocks = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Stock & Inventory Control</h3>

            <!-- Warehouse Filter -->
            <div class="flex space-x-4 mb-6">
                <?php foreach($warehouses as $wh): ?>
                    <a href="?warehouse=<?php echo $wh['id']; ?>" class="px-4 py-2 rounded-lg font-medium transition <?php echo $wh_filter == $wh['id'] ? 'bg-[#b8860b] text-white shadow-lg' : 'bg-white text-gray-600 hover:bg-gray-50'; ?>">
                        <i class="fas fa-warehouse mr-2"></i> <?php echo htmlspecialchars($wh['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Stock Grid -->
            <div class="grid grid-cols-1 gap-6">
                <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                    <table class="w-full whitespace-no-wrap">
                        <thead>
                            <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                                <th class="px-4 py-3">Tile Details</th>
                                <th class="px-4 py-3 text-center">Location</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-center">Boxes</th>
                                <th class="px-4 py-3 text-right">Total Sq.ft</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($stocks as $s): ?>
                            <?php 
                                $boxes = $s['total_boxes'] ?? 0;
                                $alert = $s['min_stock_alert'];
                                $is_low = $boxes < $alert;
                            ?>
                            <tr class="text-gray-700 hover:bg-gray-50 <?php echo $is_low ? 'bg-red-50' : ''; ?>">
                                <td class="px-4 py-3">
                                    <div class="flex items-center text-sm">
                                        <?php if($s['image']): ?>
                                            <img src="uploads/<?php echo $s['image']; ?>" class="w-10 h-10 object-cover rounded mr-3">
                                        <?php else: ?>
                                            <div class="w-10 h-10 bg-gray-200 rounded mr-3 flex items-center justify-center text-gray-400"><i class="fas fa-image"></i></div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($s['tile_code']); ?></p>
                                            <p class="text-xs text-gray-600"><?php echo htmlspecialchars($s['tile_name']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center text-sm">
                                    <?php echo htmlspecialchars($s['warehouse_name'] ?? 'Not Inited'); ?>
                                </td>
                                <td class="px-4 py-3 text-center text-xs">
                                    <?php if ($is_low): ?>
                                        <span class="px-2 py-1 font-semibold leading-tight text-red-700 bg-red-100 rounded-full animate-pulse">Low Stock</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 font-semibold leading-tight text-green-700 bg-green-100 rounded-full">Good</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-lg">
                                    <?php echo $boxes; ?>
                                    <span class="text-xs font-normal text-gray-500 block">Min: <?php echo $alert; ?></span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-blue-600">
                                    <?php echo number_format($s['total_sqft'] ?? 0, 2); ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <!-- Update Button -->
                                        <?php if (in_array($_SESSION['role'], ['admin', 'store_manager'])): ?>
                                        <button onclick="openUpdateModal('<?php echo $s['tile_id']; ?>', '<?php echo $s['stock_id']; ?>', '<?php echo $boxes; ?>')" class="text-blue-500 hover:text-blue-700" title="Update Stock">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <!-- Damage Button -->
                                        <button onclick="openDamageModal('<?php echo $s['tile_id']; ?>', '<?php echo $wh_filter; ?>')" class="text-red-500 hover:text-red-700" title="Report Damage">
                                            <i class="fas fa-heart-broken"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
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

<!-- Update Stock Modal -->
<div id="updateModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
    <div class="bg-white rounded-lg p-6 w-96">
        <h3 class="text-lg font-bold mb-4">Edit Stock Level</h3>
        <form method="POST">
            <input type="hidden" name="action" value="update_stock">
            <input type="hidden" name="tile_id" id="upd_tile_id">
            <input type="hidden" name="stock_id" id="upd_stock_id">
            
            <div class="mb-4">
                <label class="block text-sm font-bold mb-2">Total Boxes</label>
                <input type="number" name="total_boxes" id="upd_boxes" class="w-full border rounded px-3 py-2" required>
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('updateModal').classList.add('hidden')" class="px-4 py-2 border rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-[#b8860b] text-white rounded">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Damage Modal -->
<div id="damageModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
    <div class="bg-white rounded-lg p-6 w-96">
        <h3 class="text-lg font-bold mb-4 text-red-600">Report Damage</h3>
        <form method="POST">
            <input type="hidden" name="action" value="report_damage">
            <input type="hidden" name="tile_id" id="dmg_tile_id">
            <input type="hidden" name="warehouse_id" id="dmg_warehouse_id">
            
            <div class="mb-4">
                <label class="block text-sm font-bold mb-2">Damaged Boxes</label>
                <input type="number" name="quantity" class="w-full border rounded px-3 py-2" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold mb-2">Reason / Note</label>
                <textarea name="reason" class="w-full border rounded px-3 py-2" placeholder="e.g. Broken during transport"></textarea>
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('damageModal').classList.add('hidden')" class="px-4 py-2 border rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded">Report Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openUpdateModal(tileId, stockId, boxes) {
        document.getElementById('upd_tile_id').value = tileId;
        document.getElementById('upd_stock_id').value = stockId;
        document.getElementById('upd_boxes').value = boxes;
        document.getElementById('updateModal').classList.remove('hidden');
    }
    function openDamageModal(tileId, whId) {
        document.getElementById('dmg_tile_id').value = tileId;
        document.getElementById('dmg_warehouse_id').value = whId;
        document.getElementById('damageModal').classList.remove('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>
