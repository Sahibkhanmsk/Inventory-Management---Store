<?php
// Notification Logic
$total_notify = 0;
if (isset($pdo)) {
    try {
        $n_stock = $pdo->query("SELECT COUNT(*) FROM stock s JOIN tiles t ON s.tile_id=t.id WHERE s.total_boxes < t.min_stock_alert")->fetchColumn();
        $n_dues = $pdo->query("SELECT COUNT(DISTINCT customer_id) FROM sales WHERE due_amount > 0 AND type='invoice'")->fetchColumn();
        $total_notify = $n_stock + $n_dues;
    } catch(Exception $e) {
        $total_notify = 0;
    }
}
?>
<div class="flex justify-between items-center py-3 px-6 bg-white dark:bg-gray-800 shadow-sm border-b border-gray-100 dark:border-gray-700 transition-colors duration-300">
    <!-- Left side spacer -->
    <div class="flex-1"></div>

    <div class="flex items-center gap-6">
        
        <!-- Icons Section -->
        <div class="flex items-center gap-4">
            <!-- Notification -->
            <a href="notifications.php" class="relative text-gray-400 hover:text-[#b8860b] dark:text-gray-300 dark:hover:text-[#b8860b] transition duration-200">
                <i class="fas fa-bell text-xl"></i>
                <?php if($total_notify > 0): ?>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full border-2 border-white dark:border-gray-800">
                        <?php echo $total_notify; ?>
                    </span>
                <?php endif; ?>
            </a>
            
            <!-- Settings Dropdown -->
            <div class="relative" id="settingsDropdownContainer">
                <button onclick="toggleSettings()" class="text-gray-400 hover:text-gray-600 dark:text-gray-300 dark:hover:text-white transition duration-200 focus:outline-none">
                    <i class="fas fa-cog text-xl animate-spin-slow hover:rotate-90 transition-transform duration-500"></i>
                </button>
                
                <!-- Dropdown Menu -->
                <div id="settingsMenu" class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-lg shadow-xl py-2 z-50 border border-gray-100 dark:border-gray-700">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                        <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase">Settings</p>
                    </div>
                    
                    <!-- Theme Toggle -->
                    <button onclick="toggleTheme()" class="w-full text-left px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center justify-between">
                        <span>
                            <i class="fas fa-moon mr-2 text-gray-400 dark:text-[#b8860b]"></i> Dark Mode
                        </span>
                        <div class="w-8 h-4 bg-gray-300 dark:bg-[#b8860b] rounded-full relative transition-colors">
                            <div class="w-4 h-4 bg-white rounded-full shadow absolute top-0 left-0 dark:left-4 transition-all"></div>
                        </div>
                    </button>
                    
                    <!-- Password Change -->
                    <a href="change_password.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                         <i class="fas fa-key mr-2 text-gray-400"></i> Change Password
                    </a>
                </div>
            </div>
        </div>

        <!-- Vertical Divider -->
        <div class="h-8 w-px bg-gray-200 dark:bg-gray-700"></div>

        <!-- Right side: Profile & Time -->
        <div class="flex items-center gap-3">
            
            <!-- Avatar Circle -->
            <div class="w-10 h-10 rounded-full bg-amber-50 dark:bg-gray-700 flex items-center justify-center text-[#b8860b] font-bold border border-amber-200 dark:border-gray-600 shadow-sm ring-2 ring-white dark:ring-gray-800">
                <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
            </div>

            <!-- Text Info -->
            <div class="text-left">
                <p class="text-sm font-bold text-gray-800 dark:text-gray-100 leading-tight">
                    ADMIN
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 font-medium w-16" id="live_clock">
                    <?php echo date('h:i A'); ?>
                </p>
            </div>

        </div>
    </div>
</div>

<script>
    // Clock
    function updateClock() {
        const now = new Date();
        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12; 
        const strTime = hours + ':' + minutes + ' ' + ampm;
        const clock = document.getElementById('live_clock');
        if(clock) clock.innerText = strTime;
    }
    setInterval(updateClock, 1000);
    updateClock();

    // Toggle Settings Menu
    function toggleSettings() {
        const menu = document.getElementById('settingsMenu');
        menu.classList.toggle('hidden');
    }
    
    // Close dropdown on outside click
    document.addEventListener('click', function(event) {
        const container = document.getElementById('settingsDropdownContainer');
        const menu = document.getElementById('settingsMenu');
        if (!container.contains(event.target)) {
            menu.classList.add('hidden');
        }
    });

    // Theme Logic
    function toggleTheme() {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
        }
    }
</script>
