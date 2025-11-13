<?php
session_start();

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pharmacist') {
    header("Location: ../authentication/login.php");
    exit();
}

// Include database connection
require_once '../config/database.php';

// Get pharmacist information and branch assignment
$pharmacist_name = $_SESSION['name'] ?? 'Pharmacist';
$pharmacist_id = $_SESSION['user_id'];

// Get pharmacist's assigned branch using existing pharmacist_branches table
$branch_sql = "SELECT pb.branch_id, b.name as branch_name, b.address as branch_address 
               FROM pharmacist_branches pb 
               LEFT JOIN branches b ON pb.branch_id = b.id 
               WHERE pb.pharmacist_id = ?";
$branch_stmt = $conn->prepare($branch_sql);
$branch_stmt->bind_param("i", $pharmacist_id);
$branch_stmt->execute();
$branch_result = $branch_stmt->get_result();
$pharmacist_branch = $branch_result->fetch_assoc();

// If pharmacist is not assigned to a branch, show error
if (!$pharmacist_branch || !$pharmacist_branch['branch_id']) {
    die("Error: Pharmacist is not assigned to any branch. Please contact the administrator.");
}

$assigned_branch_id = $pharmacist_branch['branch_id'];
$assigned_branch_name = $pharmacist_branch['branch_name'];

// Fetch pharmacist's profile picture
$pharmacist_profile_picture = null;
$profile_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
if ($profile_stmt) {
    $profile_stmt->bind_param("i", $pharmacist_id);
    $profile_stmt->execute();
    $profile_result = $profile_stmt->get_result()->fetch_assoc();
    if ($profile_result && !empty($profile_result['profile_picture']) && file_exists("../uploads/profiles/" . $profile_result['profile_picture'])) {
        $pharmacist_profile_picture = $profile_result['profile_picture'];
    }
}

// Get dashboard statistics - FILTERED BY BRANCH AND TODAY ONLY
$today = date('Y-m-d'); // Get today's date

// Pending orders count (only for this branch and today)
$pending_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending' AND branch_id = ? AND DATE(created_at) = ?";
$pending_stmt = $conn->prepare($pending_sql);
$pending_stmt->bind_param("is", $assigned_branch_id, $today);
$pending_stmt->execute();
$pending_count = $pending_stmt->get_result()->fetch_assoc()['count'];

// Ready for pickup orders count (only for this branch and today)
$ready_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'ready_for_pickup' AND branch_id = ? AND DATE(created_at) = ?";
$ready_stmt = $conn->prepare($ready_sql);
$ready_stmt->bind_param("is", $assigned_branch_id, $today);
$ready_stmt->execute();
$ready_count = $ready_stmt->get_result()->fetch_assoc()['count'];

// Processing orders count (only for this branch and today)
$processing_sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'processing' AND branch_id = ? AND DATE(created_at) = ?";
$processing_stmt = $conn->prepare($processing_sql);
$processing_stmt->bind_param("is", $assigned_branch_id, $today);
$processing_stmt->execute();
$processing_count = $processing_stmt->get_result()->fetch_assoc()['count'];

// Today's sales statistics - only for this branch and pharmacist
$today_sales_sql = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_amount 
                    FROM sales 
                    WHERE DATE(sale_date) = CURDATE() 
                    AND branch_id = ?";
$today_sales_stmt = $conn->prepare($today_sales_sql);
$today_sales_stmt->bind_param("i", $assigned_branch_id);
$today_sales_stmt->execute();
$today_sales_result = $today_sales_stmt->get_result()->fetch_assoc();
$today_sales_count = $today_sales_result['count'];
$today_sales_amount = $today_sales_result['total_amount'];

// Get recent orders for ongoing transactions - ONLY FOR THIS BRANCH AND TODAY
$recent_orders_sql = "SELECT o.order_number, u.name as customer_name, o.order_status 
                      FROM orders o 
                      LEFT JOIN users u ON o.user_id = u.id 
                      WHERE o.order_status IN ('pending', 'processing', 'ready_for_pickup') 
                      AND o.branch_id = ? AND DATE(o.created_at) = ?
                      ORDER BY o.created_at DESC 
                      LIMIT 3";
$recent_orders_stmt = $conn->prepare($recent_orders_sql);
$recent_orders_stmt->bind_param("is", $assigned_branch_id, $today);
$recent_orders_stmt->execute();
$recent_orders_result = $recent_orders_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Auto-refresh every hour -->
    <meta http-equiv="refresh" content="3600">
    <title>Pharmacist Dashboard</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon-16x16.png">
    <link rel="shortcut icon" href="../assets/favicon.ico">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/pharmacist-style.css" rel="stylesheet">
    
    <!-- Real-time Notification Styles -->
    <style>
        .notification-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 16px 20px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
            z-index: 10000;
            display: none;
            animation: slideIn 0.3s ease-out;
            max-width: 350px;
        }

        .notification-toast.show {
            display: block;
        }

        .notification-toast.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            box-shadow: 0 8px 25px rgba(239, 68, 68, 0.3);
        }

        .notification-header {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .notification-body {
            font-size: 14px;
            opacity: 0.95;
        }

        .notification-close {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 12px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .notification-indicator {
            margin-left: auto;
            margin-right: 15px;
            background: #ef4444;
            color: white;
            font-size: 10px;
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 12px;
            min-width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            line-height: 1;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4); }
            50% { box-shadow: 0 2px 12px rgba(239, 68, 68, 0.8), 0 0 0 4px rgba(239, 68, 68, 0.1); }
            100% { box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4); }
        }

        /* Header Avatar Styles */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            flex: 1;
        }

        .header-right {
            display: flex;
            align-items: center;
        }

        .pharmacist-avatar {
            width: 60px;
            height: 60px;
            position: relative;
        }

        .profile-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #20b2aa;
            box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3);
            transition: all 0.3s ease;
        }

        .profile-image:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(32, 178, 170, 0.4);
        }

        .default-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, #20b2aa, #0d9488);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #20b2aa;
            box-shadow: 0 4px 12px rgba(32, 178, 170, 0.3);
            transition: all 0.3s ease;
        }

        .default-avatar i {
            color: white;
            font-size: 24px;
        }

        .default-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(32, 178, 170, 0.4);
        }
    </style>
    
    <!-- Script to refresh at midnight for daily data reset -->
    <script>
        function refreshAtMidnight() {
            const now = new Date();
            const midnight = new Date();
            midnight.setHours(24, 0, 0, 0);  // Set to next midnight
            
            const timeToMidnight = midnight - now;
            setTimeout(function() {
                window.location.reload();  // Reload page at midnight
            }, timeToMidnight);
            
            console.log("Dashboard will refresh at midnight, in " + Math.floor(timeToMidnight/1000/60) + " minutes");
        }
        
        // Run when page loads
        window.onload = refreshAtMidnight;
    </script>
</head>
<body>
    <!-- Sidebar -->
        <div class="sidebar" style="display: flex; flex-direction: column; height: 100%;">
            <div class="logo">
                <img src="../assets/logo.png" alt="Yvette Farmacia Logo" style="height: 60px; margin-right: 15px;">
                Yvette Farmacia
            </div>
            
            <a href="pharmacist.php" class="menu-item active">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>

            <a href="pos.php" class="menu-item">
                <i class="fas fa-cash-register"></i>
                POS System
            </a>
            
            <a href="manageorders.php" class="menu-item" style="position: relative; display: flex; align-items: center;">
                <i class="fas fa-clipboard-list"></i>
                Manage Pre-Orders
                <span id="orderNotificationBadge" class="notification-indicator" style="display: none;">0</span>
            </a>
            
            <a href="salesreport.php" class="menu-item">
                <i class="fas fa-chart-line"></i>
                Sales Report
            </a>
            
            <div style="margin-top: auto; padding-top: 20px; margin-bottom: 15px;">
                <a href="../authentication/logout.php" class="menu-item" style="color: #ff3b30; border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 15px;">
                    <i class="fas fa-sign-out-alt"></i>
                    Log out
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <div class="welcome-text">Welcome,</div>
                    <div class="page-title"><?php echo htmlspecialchars($pharmacist_name); ?></div>
                    <div class="branch-info">
                        <i class="fas fa-store"></i>
                        Managing: <strong><?php echo htmlspecialchars($assigned_branch_name); ?></strong>
                    </div>
                </div>
                <div class="header-right">
                    <div class="pharmacist-avatar">
                        <?php if ($pharmacist_profile_picture): ?>
                            <img src="../uploads/profiles/<?php echo htmlspecialchars($pharmacist_profile_picture); ?>" alt="Pharmacist Profile" class="profile-image">
                        <?php else: ?>
                            <div class="default-avatar">
                                <i class="fas fa-user-md"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <a href="manageorders.php" class="stat-card clickable">
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-sublabel">Pre-orders</div>
                </a>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $ready_count; ?></div>
                    <div class="stat-label">Ready for</div>
                    <div class="stat-sublabel">Pickup</div>
                </div>
                <a href="manageorders.php" class="stat-card clickable">
                    <div class="stat-number"><?php echo $processing_count; ?></div>
                    <div class="stat-label">Processing</div>
                    <div class="stat-sublabel">Orders</div>
                </a>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $today_sales_count; ?></div>
                    <div class="stat-label">Today's Sales</div>
                    <div class="stat-sublabel">₱<?php echo number_format($today_sales_amount, 2); ?></div>
                </div>
            </div>

            <!-- Centered horizontal actions section -->
            <div class="centered-search-actions">
                <div class="action-buttons">
                    <a href="manageorders.php" class="btn btn-secondary">
                        <i class="fas fa-check"></i>
                        Approve Pre-order
                    </a>
                    <a href="pos.php" class="btn btn-primary">
                        <i class="fas fa-cash-register"></i>
                        Open POS System
                    </a>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Ongoing Transactions -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">
                            <i class="fas fa-exchange-alt"></i>
                            Ongoing Transactions
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="transaction-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recent_orders_result->num_rows > 0): ?>
                                    <?php while ($order = $recent_orders_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                            <td><span class="status-badge status-<?php echo $order['order_status']; ?>"><?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: #666;">No ongoing transactions</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <div style="text-align: right; margin-top: 20px;">
                            <a href="manageorders.php" class="btn btn-primary">
                                <i class="fas fa-external-link-alt"></i>
                                View All Transactions
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            
        </div>

    <!-- Notification Toast Container -->
    <div id="notificationToast" class="notification-toast">
        <button class="notification-close" onclick="hideNotification()">&times;</button>
        <div class="notification-header">
            <i class="fas fa-bell"></i>
            <span id="notificationTitle">New Order</span>
        </div>
        <div class="notification-body" id="notificationMessage">
            You have a new order!
        </div>
    </div>

    <script>
        // Dashboard auto-refresh functionality with real-time notifications
        document.addEventListener('DOMContentLoaded', function() {
            // Add click handlers for menu items
            document.querySelectorAll('.menu-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    // Don't prevent default for items with href attributes
                    if (this.getAttribute('href') && this.getAttribute('href') !== '#') {
                        // If clicking on manage orders, clear the notification badge
                        if (this.getAttribute('href') === 'manageorders.php') {
                            const badge = document.getElementById('orderNotificationBadge');
                            if (badge) {
                                badge.style.display = 'none';
                                // Store in localStorage that user has visited manage orders
                                localStorage.setItem('manageOrdersVisited_' + new Date().toDateString(), 'true');
                            }
                        }
                        return; // Let the navigation happen
                    }
                    e.preventDefault();
                    document.querySelectorAll('.menu-item').forEach(mi => mi.classList.remove('active'));
                    this.classList.add('active');
                });
            });

            // Add search functionality
            const searchInput = document.querySelector('.search-input');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    // Add search logic here later
                    console.log('Searching for:', e.target.value);
                });
            }

            // Initialize notification system
            let lastOrderCount = <?php echo $pending_count + $processing_count; ?>;
            let lastOrderId = null;
            
            // Initialize notification badge on page load
            updateNotificationBadge(lastOrderCount);
            
            // Request notification permission
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }

            // Auto-refresh dashboard data with real-time notifications
            function updateDashboard() {
                fetch('dashboard_data.php')
                    .then(response => {
                        if (response.status === 403) {
                            // Session expired, redirect to login
                            window.location.href = '../authentication/login.php';
                            return;
                        }
                        return response.json();
                    })
                    .then(data => {
                        // Check for new orders
                        const currentOrderCount = data.stats.pending_count + data.stats.processing_count;
                        
                        if (currentOrderCount > lastOrderCount) {
                            // New order detected!
                            const newOrdersCount = currentOrderCount - lastOrderCount;
                            showNewOrderNotification(newOrdersCount, data.latest_order);
                            playNotificationSound();
                            
                            // Update notification badge
                            updateNotificationBadge(currentOrderCount);
                            
                            // Show browser notification if permission granted
                            if ('Notification' in window && Notification.permission === 'granted') {
                                new Notification('New Order Alert', {
                                    body: `You have ${newOrdersCount} new order${newOrdersCount > 1 ? 's' : ''}!`,
                                    icon: '../assets/logo.png',
                                    tag: 'new-order'
                                });
                            }
                        }
                        
                        // Update notification badge even without new orders
                        updateNotificationBadge(currentOrderCount);
                        
                        lastOrderCount = currentOrderCount;

                        // Update stats cards
                        const statsCards = document.querySelectorAll('.stats-grid .stat-card .stat-number');
                        if (statsCards.length >= 4) {
                            statsCards[0].textContent = data.stats.pending_count;
                            statsCards[1].textContent = data.stats.ready_count;
                            statsCards[2].textContent = data.stats.processing_count;
                            statsCards[3].textContent = data.stats.today_sales_count;
                        }

                        // Update inventory alerts (if they exist)
                        const lowStockAlert = document.querySelector('.alert-item.low-stock .alert-count');
                        const outStockAlert = document.querySelector('.alert-item.out-stock .alert-count');
                        if (lowStockAlert) lowStockAlert.textContent = data.stats.low_stock_count + ' items';
                        if (outStockAlert) outStockAlert.textContent = data.stats.out_stock_count + ' items';

                        // Update transactions table
                        const transactionTbody = document.querySelector('.transaction-table tbody');
                        if (transactionTbody) {
                            if (data.recent_orders.length > 0) {
                                let tableHTML = '';
                                data.recent_orders.forEach(order => {
                                    const statusFormatted = order.order_status.replace(/_/g, ' ')
                                        .split(' ')
                                        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
                                        .join(' ');
                                    
                                    tableHTML += `
                                        <tr>
                                            <td>${order.order_number}</td>
                                            <td>${order.customer_name}</td>
                                            <td><span class="status-badge status-${order.order_status}">${statusFormatted}</span></td>
                                        </tr>
                                    `;
                                });
                                transactionTbody.innerHTML = tableHTML;
                            } else {
                                transactionTbody.innerHTML = '<tr><td colspan="3" style="text-align: center; color: #666;">No ongoing transactions</td></tr>';
                            }
                        }

                        // Update last refresh time (optional visual indicator)
                        console.log('Dashboard updated at:', data.timestamp);
                    })
                    .catch(error => {
                        console.error('Error updating dashboard:', error);
                    });
            }

            // Notification functions
            function showNewOrderNotification(count, orderDetails) {
                const toast = document.getElementById('notificationToast');
                const title = document.getElementById('notificationTitle');
                const message = document.getElementById('notificationMessage');
                
                title.textContent = `New Order Alert!`;
                if (orderDetails) {
                    message.innerHTML = `
                        <strong>Order #${orderDetails.order_number}</strong><br>
                        Customer: ${orderDetails.customer_name}<br>
                        Amount: ₱${orderDetails.total_amount}
                    `;
                } else {
                    message.textContent = `You have ${count} new order${count > 1 ? 's' : ''}! Check the manage orders section.`;
                }
                
                toast.classList.add('show');
                
                // Auto-hide after 8 seconds
                setTimeout(() => {
                    hideNotification();
                }, 8000);
            }
            
            function hideNotification() {
                document.getElementById('notificationToast').classList.remove('show');
            }
            
            function updateNotificationBadge(orderCount) {
                const badge = document.getElementById('orderNotificationBadge');
                const today = new Date().toDateString();
                const hasVisitedToday = localStorage.getItem('manageOrdersVisited_' + today);
                
                // Only show badge if there are orders AND user hasn't visited manage orders today
                if (orderCount > 0 && !hasVisitedToday) {
                    badge.textContent = orderCount;
                    badge.style.display = 'flex'; // Use flex to center the number
                } else {
                    badge.style.display = 'none';
                }
            }
            
            function playNotificationSound() {
                try {
                    // MAXIMUM VOLUME NOTIFICATION SOUND - VERY LOUD VERSION
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    
                    // Force resume audio context
                    if (audioContext.state === 'suspended') {
                        audioContext.resume();
                    }
                    
                    // Create compressor for maximum loudness
                    const compressor = audioContext.createDynamicsCompressor();
                    compressor.threshold.value = -24;
                    compressor.knee.value = 30;
                    compressor.ratio.value = 12;
                    compressor.attack.value = 0.003;
                    compressor.release.value = 0.25;
                    compressor.connect(audioContext.destination);
                    
                    function beep(frequency = 800, duration = 400, delay = 0, volume = 1.0) {
                        setTimeout(() => {
                            const oscillator1 = audioContext.createOscillator();
                            const oscillator2 = audioContext.createOscillator(); // Dual oscillators for MORE VOLUME
                            const gainNode = audioContext.createGain();
                            
                            oscillator1.connect(gainNode);
                            oscillator2.connect(gainNode);
                            gainNode.connect(compressor); // Connect to compressor for max loudness
                            
                            oscillator1.frequency.value = frequency;
                            oscillator2.frequency.value = frequency * 1.01; // Slight detune for beating effect = LOUDER
                            oscillator1.type = 'sawtooth'; // Sawtooth is even louder than square
                            oscillator2.type = 'square';
                            
                            // MAXIMUM VOLUME - 1.0 (100%)
                            gainNode.gain.setValueAtTime(volume, audioContext.currentTime);
                            gainNode.gain.exponentialRampToValueAtTime(0.02, audioContext.currentTime + duration / 1000);
                            
                            oscillator1.start(audioContext.currentTime);
                            oscillator2.start(audioContext.currentTime);
                            oscillator1.stop(audioContext.currentTime + duration / 1000);
                            oscillator2.stop(audioContext.currentTime + duration / 1000);
                        }, delay);
                    }
                    
                    // EXTREME ALERT PATTERN - 7 beeps, maximum volume, aggressive frequencies
                    beep(1000, 350, 0, 1.0);      // LOUD
                    beep(1400, 350, 200, 1.0);    // VERY HIGH PITCH
                    beep(800, 350, 400, 1.0);     // LOW BOOM
                    beep(1600, 350, 600, 1.0);    // PIERCING HIGH
                    beep(1000, 350, 800, 1.0);    // LOUD AGAIN
                    beep(1400, 350, 1000, 1.0);   // VERY HIGH PITCH
                    beep(1200, 600, 1200, 1.0);   // FINAL LONG BLAST
                    
                    console.log('� Playing MAXIMUM VOLUME notification sound - 7 aggressive beeps');
                } catch (error) {
                    console.log('Audio notification failed:', error);
                    
                    // AGGRESSIVE FALLBACK - Multiple audio elements for more volume
                    try {
                        for (let i = 0; i < 3; i++) {
                            setTimeout(() => {
                                const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmgfCzyS2fDMeykGJH3K8N+SSA0PVqzn77BdGAc+ltryxnkpBSl+zPLaizsIGGS57+OZURE');
                                audio.volume = 1.0; // Maximum volume
                                audio.play();
                            }, i * 300);
                        }
                        console.log('🔊 Playing fallback TRIPLE audio');
                    } catch (fallbackError) {
                        console.log('All audio methods failed:', fallbackError);
                    }
                }
            }

            // Initial update after page load  
            setTimeout(updateDashboard, 2000);

            // Set interval for auto-refresh every 15 seconds for real-time notifications
            setInterval(updateDashboard, 15000);
        });

        // Global function for hiding notifications
        function hideNotification() {
            document.getElementById('notificationToast').classList.remove('show');
        }
    </script>
</body>
</html>
