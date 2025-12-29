<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    die("Access Denied: You do not have permission to view this page.");
}
require_once 'config.php';

$message = '';
$error = '';

// Handle Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!empty($username) && !empty($password)) {
        // Check exist
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Username already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            if ($ins->execute([$username, $hash, $role])) {
                $message = "User created successfully.";
            } else {
                $error = "Failed to create user.";
            }
        }
    } else {
        $error = "Please fill all fields.";
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 bg-opacity-50 overflow-hidden">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
    <?php include 'includes/topbar.php'; ?>
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 mb-6">User & Role Management</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert"><p><?php echo $message; ?></p></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert"><p><?php echo $error; ?></p></div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Create User Form -->
                <div class="md:col-span-1">
                    <div class="bg-white shadow-lg rounded-lg p-6">
                        <h4 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Add New User</h4>
                        <form method="POST" action="">
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                                <input type="text" name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-[#b8860b]" required>
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                                <input type="password" name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-[#b8860b]" required>
                            </div>
                            <div class="mb-6">
                                <label class="block text-gray-700 text-sm font-bold mb-2">Role</label>
                                <select name="role" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-[#b8860b]">
                                    <option value="store_manager">Store Manager</option>
                                    <option value="sales_executive">Sales Executive</option>
                                    <option value="accountant">Accountant</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transform hover:scale-[1.02] transition">
                                Create User
                            </button>
                        </form>
                    </div>
                    
                    <div class="mt-6 bg-blue-50 p-4 rounded text-sm text-blue-800">
                        <h5 class="font-bold mb-2">Role Permissions:</h5>
                        <ul class="list-disc ml-4 space-y-1">
                            <li><strong>Admin:</strong> Full Access</li>
                            <li><strong>Store Manager:</strong> Stock, Billing, Sales</li>
                            <li><strong>Sales Exec:</strong> Billing, Stock View</li>
                            <li><strong>Accountant:</strong> Reports, Sales History</li>
                        </ul>
                    </div>
                </div>

                <!-- Users List -->
                <div class="md:col-span-2">
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full whitespace-no-wrap">
                                <thead>
                                    <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                                        <th class="px-4 py-3">Username</th>
                                        <th class="px-4 py-3">Role</th>
                                        <th class="px-4 py-3">Created</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <?php foreach ($users as $u): ?>
                                    <tr class="text-gray-700 hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm font-bold"><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td class="px-4 py-3 text-xs">
                                            <?php 
                                                $role_colors = [
                                                    'admin' => 'bg-purple-100 text-purple-700',
                                                    'store_manager' => 'bg-blue-100 text-blue-700',
                                                    'sales_executive' => 'bg-green-100 text-green-700',
                                                    'accountant' => 'bg-yellow-100 text-yellow-700'
                                                ];
                                                $cls = $role_colors[$u['role']] ?? 'bg-gray-100 text-gray-700';
                                            ?>
                                            <span class="px-2 py-1 font-semibold leading-tight rounded-full <?php echo $cls; ?>">
                                                <?php echo str_replace('_', ' ', strtoupper($u['role'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-500"><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="text-green-500"><i class="fas fa-check-circle"></i> Active</span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
