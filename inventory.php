<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

$message = '';

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $brand = $_POST['brand'];
    $tile_code = $_POST['tile_code'];
    $tile_name = $_POST['tile_name'];
    $category_id = $_POST['category_id'];
    $size = $_POST['size'];
    $finish = $_POST['finish'];
    $color = $_POST['color'];
    $sqft_box = $_POST['sqft_per_box'];
    $cost_price = $_POST['cost_price'];
    $price = $_POST['price']; // Selling Price
    $tax = $_POST['tax_rate'];
    $stock = isset($_POST['stock']) ? $_POST['stock'] : 0;

    // Image Upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $filename = $tile_code . '_' . time() . '.' . $ext;
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = $filename;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO tiles (brand, tile_code, tile_name, category_id, size, finish, color, sqft_per_box, price, cost_price, tax_rate, image, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$brand, $tile_code, $tile_name, $category_id, $size, $finish, $color, $sqft_box, $price, $cost_price, $tax, $image_path, $stock]);
        
        // Also update 'stock' table if logic requires sync, but simple version uses tiles table logic or trigger.
        // For compliance with previous 'stock' table logic:
        $tile_id = $pdo->lastInsertId();
        $total_sqft = $stock * $sqft_box;
        $pdo->prepare("INSERT INTO stock (tile_id, total_boxes, sqft_per_box, total_sqft) VALUES (?, ?, ?, ?)")->execute([$tile_id, $stock, $sqft_box, $total_sqft]);

        $message = "Tile added successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

$tiles = $pdo->query("SELECT t.*, c.name as category_name FROM tiles t LEFT JOIN categories c ON t.category_id = c.id ORDER BY t.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-3xl font-medium text-gray-700">Tile Master</h3>
                <?php if (in_array($_SESSION['role'], ['admin', 'store_manager'])): ?>
                <button onclick="document.getElementById('addProductModal').classList.remove('hidden')" class="bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-2 px-4 rounded shadow-lg transform hover:-translate-y-0.5 transition">
                    <i class="fas fa-plus mr-2"></i> Add New Tile
                </button>
                <?php endif; ?>
            </div>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert"><p><?php echo htmlspecialchars($message); ?></p></div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($tiles as $t): ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition duration-300 border border-gray-100 group">
                    <div class="relative h-48 bg-gray-200">
                        <?php if ($t['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($t['image']); ?>" alt="Tile" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                <i class="fas fa-image text-4xl"></i>
                            </div>
                        <?php endif; ?>
                        <div class="absolute top-0 right-0 bg-[#b8860b] text-white text-xs font-bold px-2 py-1 m-2 rounded">
                            <?php echo htmlspecialchars($t['brand']); ?>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h4 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($t['tile_code']); ?></h4>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($t['tile_name']); ?></p>
                            </div>
                            <span class="text-xs font-semibold bg-gray-100 px-2 py-1 rounded text-gray-600"><?php echo htmlspecialchars($t['category_name']); ?></span>
                        </div>
                        
                        <div class="space-y-1 mb-4">
                            <div class="flex justify-between text-xs text-gray-500">
                                <span>Size:</span> <span class="font-medium text-gray-700"><?php echo htmlspecialchars($t['size']); ?></span>
                            </div>
                            <div class="flex justify-between text-xs text-gray-500">
                                <span>Finish:</span> <span class="font-medium text-gray-700"><?php echo htmlspecialchars($t['finish']); ?></span>
                            </div>
                             <div class="flex justify-between text-xs text-gray-500">
                                <span>Cov/Box:</span> <span class="font-medium text-gray-700"><?php echo $t['sqft_per_box']; ?> sqft</span>
                            </div>
                        </div>

                        <div class="border-t pt-3 flex justify-between items-center">
                            <div>
                                <p class="text-xs text-gray-400">Selling Price</p>
                                <p class="text-lg font-bold text-[#b8860b]">LKR <?php echo number_format($t['price'], 2); ?></p>
                            </div>
                            <!-- Only Admin/Manager sees Cost -->
                             <?php if (in_array($_SESSION['role'], ['admin', 'store_manager'])): ?>
                            <div class="text-right">
                                <p class="text-xs text-gray-400">Cost (Tax <?php echo $t['tax_rate']; ?>%)</p>
                                <p class="text-sm font-medium text-gray-600">LKR <?php echo number_format($t['cost_price'], 2); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Add Modal -->
<div id="addProductModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="document.getElementById('addProductModal').classList.add('hidden')"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                <h3 class="text-xl font-bold text-gray-900 border-b pb-2 mb-4">Add New Tile Master</h3>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_product">
                    
                    <div class="grid grid-cols-2 gap-4 mb-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Brand</label>
                            <input type="text" name="brand" value="Rocell" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tile Code (SKU)</label>
                            <input type="text" name="tile_code" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tile Name</label>
                        <input type="text" name="tile_name" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" required>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mb-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Category</label>
                            <select name="category_id" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]">
                                <?php foreach($categories as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Size</label>
                            <input type="text" name="size" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" placeholder="e.g. 600x600">
                        </div>
                         <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Finish</label>
                            <select name="finish" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]">
                                <option>Glossy</option>
                                <option>Matte</option>
                                <option>Rustic</option>
                                <option>Satin</option>
                                <option>Wood</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mb-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Color</label>
                            <input type="text" name="color" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Sqft per Box</label>
                            <input type="number" step="0.01" name="sqft_per_box" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Initial Stock (Boxes)</label>
                            <input type="number" name="stock" value="0" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mb-3 bg-gray-50 p-3 rounded">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Cost Price</label>
                            <input type="number" step="0.01" name="cost_price" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" required>
                        </div>
                         <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tax (%)</label>
                            <input type="number" step="0.01" name="tax_rate" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" value="0">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Selling Price</label>
                            <input type="number" step="0.01" name="price" class="w-full border rounded px-3 py-2 text-sm focus:ring-[#b8860b]" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tile Image</label>
                        <input type="file" name="image" class="w-full border rounded text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-[#b8860b] hover:file:bg-amber-100">
                    </div>

                    <div class="flex justify-end">
                        <button type="button" onclick="document.getElementById('addProductModal').classList.add('hidden')" class="mr-3 px-4 py-2 text-gray-600 hover:text-gray-800">Cancel</button>
                        <button type="submit" class="bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-2 px-6 rounded shadow">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
