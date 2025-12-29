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
 * Handle Add/Edit Customer
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_customer') {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $project = $_POST['project_name'];
        
        try {
            if (!empty($_POST['customer_id'])) {
                // Update
                $stmt = $pdo->prepare("UPDATE customers SET name=?, phone=?, address=?, project_name=? WHERE id=?");
                $stmt->execute([$name, $phone, $address, $project, $_POST['customer_id']]);
                $message = "Customer updated successfully.";
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO customers (name, phone, address, project_name) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $phone, $address, $project]);
                $message = "Customer added successfully.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Customers with Due Calculation
// Due = Sum of sales.due_amount
$query = "
    SELECT c.*, 
    (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.id) as lifetime_sales,
    (SELECT COALESCE(SUM(due_amount), 0) FROM sales WHERE customer_id = c.id) as current_due
    FROM customers c 
    ORDER BY c.name ASC
";
$customers = $pdo->query($query)->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">Customer Management</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="flex justify-end mb-6">
                <button onclick="openModal()" class="bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-2 px-4 rounded shadow">
                    <i class="fas fa-user-plus mr-2"></i> Add New Customer
                </button>
            </div>

            <!-- Customers Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($customers as $c): 
                    $has_due = $c['current_due'] > 0;
                ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition relative">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($c['name']); ?></h4>
                            <?php if ($c['project_name']): ?>
                                <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-1 rounded"><?php echo htmlspecialchars($c['project_name']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-sm text-gray-500 space-y-1 mb-4">
                            <p><i class="fas fa-phone w-4"></i> <?php echo htmlspecialchars($c['phone']); ?></p>
                            <p><i class="fas fa-map-marker-alt w-4"></i> <?php echo htmlspecialchars($c['address'] ?? 'N/A'); ?></p>
                        </div>

                        <div class="border-t pt-4 grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-gray-400 uppercase">Total Sales</p>
                                <p class="text-gray-700 font-bold">LKR <?php echo number_format($c['lifetime_sales'], 2); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-400 uppercase">Due Amount</p>
                                <p class="font-bold <?php echo $has_due ? 'text-red-600' : 'text-green-600'; ?>">
                                    LKR <?php echo number_format($c['current_due'], 2); ?>
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end space-x-2">
                            <button onclick='editCustomer(<?php echo json_encode($c); ?>)' class="text-gray-400 hover:text-[#b8860b]">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                             <a href="customer_history.php?id=<?php echo $c['id']; ?>" class="text-[#b8860b] hover:underline text-sm font-semibold ml-2">
                                History <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal -->
<div id="custModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeModal()"></div>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                <h3 class="text-lg font-bold text-gray-900 border-b pb-2 mb-4" id="modalTitle">Add Customer</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="save_customer">
                    <input type="hidden" name="customer_id" id="inp_id">
                    
                    <div class="mb-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Customer Name</label>
                        <input type="text" name="name" id="inp_name" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]" required>
                    </div>
                    <div class="mb-4">
                         <label class="block text-sm text-gray-700 font-bold mb-1">Phone</label>
                         <input type="text" name="phone" id="inp_phone" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]">
                    </div>
                    <div class="mb-4">
                         <label class="block text-sm text-gray-700 font-bold mb-1">Project Name (Optional)</label>
                         <input type="text" name="project_name" id="inp_project" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]" placeholder="e.g. Skyline Apartments">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm text-gray-700 font-bold mb-1">Address</label>
                        <textarea name="address" id="inp_address" class="w-full border rounded px-3 py-2 focus:ring-[#b8860b]"></textarea>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="button" onclick="closeModal()" class="mr-3 px-4 py-2 text-gray-600 border rounded">Cancel</button>
                        <button type="submit" class="bg-[#b8860b] text-white font-bold py-2 px-6 rounded">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('modalTitle').innerText = 'Add Customer';
        document.getElementById('inp_id').value = '';
        document.getElementById('inp_name').value = '';
        document.getElementById('inp_phone').value = '';
        document.getElementById('inp_project').value = '';
        document.getElementById('inp_address').value = '';
        document.getElementById('custModal').classList.remove('hidden');
    }
    
    function editCustomer(data) {
        document.getElementById('modalTitle').innerText = 'Edit Customer';
        document.getElementById('inp_id').value = data.id;
        document.getElementById('inp_name').value = data.name;
        document.getElementById('inp_phone').value = data.phone;
        document.getElementById('inp_project').value = data.project_name;
        document.getElementById('inp_address').value = data.address;
        document.getElementById('custModal').classList.remove('hidden');
    }
    
    function closeModal() {
        document.getElementById('custModal').classList.add('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>
