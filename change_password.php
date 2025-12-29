<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    // Validate
    if ($new !== $confirm) {
        $error = "New passwords do not match!";
    } else {
        // Check current
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $hash = $stmt->fetchColumn();
        
        if (password_verify($current, $hash)) {
            // Update
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($upd->execute([$new_hash, $_SESSION['user_id']])) {
                $message = "Password updated successfully!";
            } else {
                $error = "Failed to update password.";
            }
        } else {
            $error = "Incorrect current password.";
        }
    }
}

include 'includes/header.php';
?>

<div class="flex h-screen w-screen bg-gray-50 dark:bg-gray-900 bg-opacity-50 overflow-hidden transition-colors duration-300">
    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 dark:bg-gray-900">
        <?php include 'includes/topbar.php'; ?>
        
        <div class="container mx-auto px-6 py-8">
            <h3 class="text-3xl font-medium text-gray-700 dark:text-gray-200 mb-6">Change Password</h3>

            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded shadow"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded shadow"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="bg-white dark:bg-gray-800 shadow-lg rounded-xl overflow-hidden max-w-md mx-auto transition-colors duration-300">
                <div class="p-8">
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Current Password</label>
                            <input type="password" name="current_password" class="w-full px-3 py-2 border dark:border-gray-600 rounded-lg focus:outline-none focus:ring-[#b8860b] focus:border-[#b8860b] dark:bg-gray-700 dark:text-white transition-colors" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">New Password</label>
                            <input type="password" name="new_password" class="w-full px-3 py-2 border dark:border-gray-600 rounded-lg focus:outline-none focus:ring-[#b8860b] focus:border-[#b8860b] dark:bg-gray-700 dark:text-white transition-colors" required>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="w-full px-3 py-2 border dark:border-gray-600 rounded-lg focus:outline-none focus:ring-[#b8860b] focus:border-[#b8860b] dark:bg-gray-700 dark:text-white transition-colors" required>
                        </div>
                        
                        <button type="submit" class="w-full bg-[#b8860b] hover:bg-[#9a7009] text-white font-bold py-3 rounded-lg shadow-lg transform hover:scale-[1.02] transition-all">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>
            
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
