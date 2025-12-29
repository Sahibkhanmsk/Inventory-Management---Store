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
 * Handle Actions
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Supplier
    if (isset($_POST['action']) && $_POST['action'] === 'add_supplier') {
        $name = $_POST['name'];
        $contact = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $contact, $phone, $email, $address])) {
            $message = "Supplier added successfully.";
        } else {
            $error = "Failed to add supplier.";
        }
    }
}

// Fetch Suppliers with Balance Calculation
// Balance = Total Purchase Amount - Total Paid
$query = "
    SELECT s.*, 
    (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE supplier_id = s.id) as total_purchased,
    (SELECT COALESCE(SUM(paid_amount), 0) FROM purchases WHERE supplier_id = s.id) as total_paid
    FROM suppliers s ORDER BY s.name ASC
";
$suppliers = $pdo->query($query)->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Supplier Management</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- Add Supplier Logic -->
            <div class="mb-6 flex justify-end">
                <button onclick="document.getElementById('addSupplierModal').classList.remove('hidden')" class="bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-2 px-4 rounded shadow">
                    <i class="fas fa-truck mr-2"></i> Add New Supplier
                </button>
            </div>

            <!-- Suppliers List -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($suppliers as $sup): 
                    $balance = $sup['total_purchased'] - $sup['total_paid'];
                    $has_due = $balance > 0;
                ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden border-t-4 <?php echo $has_due ? 'border-red-500' : 'border-green-500'; ?> hover:shadow-lg transition">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($sup['name']); ?></h4>
                                <p class="text-sm text-gray-500"><i class="fas fa-user mr-1"></i> <?php echo htmlspecialchars($sup['contact_person']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-400 uppercase">Outstanding</p>
                                <p class="text-lg font-bold <?php echo $has_due ? 'text-red-600' : 'text-green-600'; ?>">
                                    LKR <?php echo number_format($balance, 2); ?>
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2 text-sm text-gray-600 mb-6">
                            <p><i class="fas fa-phone w-6 text-gray-400"></i> <?php echo htmlspecialchars($sup['phone']); ?></p>
                            <p><i class="fas fa-envelope w-6 text-gray-400"></i> <?php echo htmlspecialchars($sup['email'] ?? '-'); ?></p>
                            <p><i class="fas fa-map-marker-alt w-6 text-gray-400"></i> <?php echo htmlspecialchars($sup['address'] ?? '-'); ?></p>
                        </div>

                        <div class="flex justify-between items-center border-t pt-4">
                            <div class="text-xs">
                                <span class="block text-gray-400">Total Purchased</span>
                                <span class="font-bold text-gray-700"><?php echo number_format($sup['total_purchased'], 2); ?></span>
                            </div>
                            <!-- View History Button -->
                            <a href="#" class="text-[#b8860b] hover:underline font-medium text-sm">View History <i class="fas fa-arrow-right ml-1"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Add Modal -->
<div id="addSupplierModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="document.getElementById('addSupplierModal').classList.add('hidden')"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                <h3 class="text-lg font-bold text-gray-900 border-b pb-2 mb-4">Add Supplier</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_supplier">
                    <div class="mb-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Company Name</label>
                        <input type="text" name="name" class="w-full border rounded px-3 py-2" required>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                         <div>
                            <label class="block text-sm text-gray-700 font-bold mb-1">Contact Person</label>
                            <input type="text" name="contact_person" class="w-full border rounded px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-700 font-bold mb-1">Phone</label>
                            <input type="text" name="phone" class="w-full border rounded px-3 py-2" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Email</label>
                        <input type="email" name="email" class="w-full border rounded px-3 py-2">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Address</label>
                        <textarea name="address" class="w-full border rounded px-3 py-2"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="button" onclick="document.getElementById('addSupplierModal').classList.add('hidden')" class="mr-3 px-4 py-2 text-gray-600 border rounded">Cancel</button>
                        <button type="submit" class="bg-[#b8860b] text-white font-bold py-2 px-6 rounded">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
