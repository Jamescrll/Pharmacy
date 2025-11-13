<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');

// Set timezone for consistent time calculations
date_default_timezone_set('Asia/Manila');
$conn->query("SET time_zone = '+08:00'");

$user_id = intval($_SESSION['user_id']);

// Fetch all orders for the user with branch information
$orders_sql = "SELECT o.*, b.name as branch_name, b.address as branch_address 
               FROM orders o 
               LEFT JOIN branches b ON o.branch_id = b.id 
               WHERE o.user_id = ? 
               ORDER BY o.created_at DESC";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$orders = [];
if ($orders_result->num_rows > 0) {
    while ($order = $orders_result->fetch_assoc()) {
        $orders[$order['id']] = $order;
        $orders[$order['id']]['items'] = [];
    }

    // Fetch all items for these orders in a single query
    $order_ids = array_keys($orders);
    $order_ids_placeholder = implode(',', array_fill(0, count($order_ids), '?'));
    $types = str_repeat('i', count($order_ids));

    $items_sql = "SELECT oi.*, p.product_name, p.image_path 
                  FROM order_items oi 
                  LEFT JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id IN ($order_ids_placeholder)";
    $stmt_items = $conn->prepare($items_sql);
    $stmt_items->bind_param($types, ...$order_ids);
    $stmt_items->execute();
    $items_result = $stmt_items->get_result();

    while ($item = $items_result->fetch_assoc()) {
        $orders[$item['order_id']]['items'][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Orders - Yvette Farmacia</title>
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/my-orders-style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <style>
    /* Timer Warning States */
    .timer-warning {
        background: linear-gradient(135deg, #fef7cd, #fef08a) !important;
        border-color: #eab308 !important;
        animation: pulse-warning 2s infinite;
    }
    
    .timer-urgent {
        background: linear-gradient(135deg, #fef3c7, #fcd34d) !important;
        border-color: #f59e0b !important;
        animation: pulse-urgent 1.5s infinite;
    }
    
    .timer-critical {
        background: linear-gradient(135deg, #fee2e2, #fca5a5) !important;
        border-color: #ef4444 !important;
        animation: pulse-critical 1s infinite;
    }
    
    @keyframes pulse-warning {
        0%, 100% { box-shadow: 0 4px 12px rgba(234, 179, 8, 0.3); }
        50% { box-shadow: 0 4px 20px rgba(234, 179, 8, 0.6); }
    }
    
    @keyframes pulse-urgent {
        0%, 100% { box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4); }
        50% { box-shadow: 0 4px 25px rgba(245, 158, 11, 0.7); }
    }
    
    @keyframes pulse-critical {
        0%, 100% { box-shadow: 0 4px 12px rgba(239, 68, 68, 0.5); }
        50% { box-shadow: 0 4px 30px rgba(239, 68, 68, 0.8); }
    }
    
    @keyframes slideDownWarning {
        from {
            opacity: 0;
            transform: translateX(-50%) translateY(-100px);
        }
        to {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    }
    
    @keyframes slideUpWarning {
        from {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
        to {
            opacity: 0;
            transform: translateX(-50%) translateY(-100px);
        }
    }

  </style>
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="my-orders-section">
        <div class="container">
            <div class="section-header">
                <h2>My Orders</h2>
                <p>View your order history and track the status of your purchases.</p>
            </div>

            <div class="orders-list">
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-card-header">
                            <div class="order-info">
                                <h3>Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                                <p>Placed on: <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="order-status <?php echo strtolower(str_replace(' ', '-', $order['order_status'])); ?>">
                                <?php 
                                if ($order['order_status'] === 'cancelled') {
                                    echo 'Cancelled';
                                    // Show cancellation reason if available
                                    if (!empty($order['cancellation_reason'])) {
                                        echo '<small style="display: block; font-size: 0.8em; margin-top: 2px; opacity: 0.9;">';
                                        if (strpos($order['cancellation_reason'], 'Automatic') !== false) {
                                            if (strpos($order['cancellation_reason'], 'pickup deadline') !== false) {
                                                echo '🕐 Auto-cancelled: Pickup deadline expired';
                                            } elseif (strpos($order['cancellation_reason'], 'pending too long') !== false) {
                                                echo '⏰ Auto-cancelled: Order expired';
                                            } else {
                                                echo '🤖 ' . $order['cancellation_reason'];
                                            }
                                        } else {
                                            echo htmlspecialchars($order['cancellation_reason']);
                                        }
                                        echo '</small>';
                                    }
                                } else {
                                    echo htmlspecialchars(ucwords(str_replace('_', ' ', $order['order_status'])));
                                }
                                ?>
                            </div>
                            <div class="order-total">
                                <span>Total:</span>
                                <strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                        
                        <?php if ($order['order_status'] === 'ready_for_pickup'): ?>
                            
                            <?php if (!empty($order['pickup_deadline'])): ?>
                                <?php
                                // Use consistent timezone for accurate time calculation
                                $deadline = strtotime($order['pickup_deadline']);
                                $now = time(); // This will now use Asia/Manila timezone
                                $time_left = $deadline - $now;
                                
                                // Only show timer if there's still time left (orders that pass deadline will be auto-cancelled)
                                if ($time_left > 0):
                                ?>
                                <div class="pickup-timer-customer <?php echo $time_left < 180 ? 'timer-warning' : ''; ?>" data-deadline="<?php echo $deadline; ?>">
                                    <div class="timer-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="timer-content">
                                        <strong>⏰ Pickup Deadline:</strong>
                                        <div class="timer-countdown-customer" data-deadline="<?php echo $deadline; ?>">
                                            <?php
                                            $hours = floor($time_left / 3600);
                                            $minutes = floor(($time_left % 3600) / 60);
                                            $seconds = $time_left % 60;
                                            if ($hours > 0) {
                                                echo sprintf("%d hour %d min remaining", $hours, $minutes);
                                            } else {
                                                echo sprintf("%d min %d sec remaining", $minutes, $seconds);
                                            }
                                            ?>
                                        </div>
                                        <p class="timer-message">Please pick up within 1 hour to avoid auto-cancellation!</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="order-card-body">
                            <div class="order-details">
                                <h4>Pickup Information:</h4>
                                <div class="pickup-info">
                                    <?php if (!empty($order['branch_name'])): ?>
                                    <p><i class="fas fa-store"></i> <strong>Branch:</strong> <?php echo htmlspecialchars($order['branch_name']); ?></p>
                                    <p><i class="fas fa-map-marker-alt"></i> <strong>Address:</strong> <?php echo htmlspecialchars($order['branch_address']); ?></p>
                                    <?php else: ?>
                                    <p><i class="fas fa-store"></i> <strong>Pickup:</strong> Store Pickup</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <h4>Items in this order:</h4>
                            <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <span class="item-name"><?php echo htmlspecialchars($item['product_name'] ?? 'Product Deleted'); ?></span>
                                <span class="item-qty">x <?php echo $item['quantity']; ?></span>
                                <span class="item-price">₱<?php echo number_format($item['price'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products-found">
                        <i class="fas fa-box-open"></i>
                        <h3>No Orders Yet</h3>
                        <p>You haven't placed any orders yet. Start shopping to see your orders here.</p>
                        <a href="products.php" class="btn-primary">Start Shopping</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  
  <script>
    // Track which warnings have been shown
    let warningShown = {};

    // Pickup Ready Notifications
    function requestNotificationPermission() {
        if ("Notification" in window && Notification.permission === "default") {
            Notification.requestPermission().then(function (permission) {
                if (permission === "granted") {
                    console.log("Notification permission granted.");
                }
            });
        }
    }

    function showPickupNotification(orderNumber) {
        if ("Notification" in window && Notification.permission === "granted") {
            const notification = new Notification("Order Ready for Pickup! 🎉", {
                body: `Your order #${orderNumber} is ready for pickup at the pharmacy!`,
                icon: "../assets/images/pharmacy-icon.png",
                tag: `order-${orderNumber}`,
                requireInteraction: true
            });

            notification.onclick = function() {
                window.focus();
                notification.close();
            };

            // Auto-close notification after 10 seconds
            setTimeout(() => {
                notification.close();
            }, 10000);
        }
    }

    function playNotificationSound() {
        try {
            console.log('🔊 Testing notification sound...');
            
            // Create audio context for notification sound
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            // Resume audio context if needed
            if (audioContext.state === 'suspended') {
                audioContext.resume().then(() => {
                    createTestBeep(audioContext);
                });
            } else {
                createTestBeep(audioContext);
            }
            
        } catch (e) {
            console.log("Could not play notification sound:", e);
            
            // Fallback method
            try {
                // Try using a simple beep
                const fallbackBeep = () => {
                    const audio = new Audio("data:audio/wav;base64,UklGRjIAAABXQVZFZm10IBAAAAABAAEARKwAAIhYAQACABAAZGF0YQ4AAAC7u7u7u7u7u7u7u7u7uw==");
                    audio.volume = 0.5;
                    audio.play().catch(() => console.log('Fallback audio failed'));
                };
                fallbackBeep();
            } catch (fallbackError) {
                console.log("All audio methods failed:", fallbackError);
            }
        }
    }

    // Show cancellation warning popup
    function showCancellationWarning(message, type) {
        // Remove existing warning if any
        const existingWarning = document.getElementById('cancellationWarning');
        if (existingWarning) {
            existingWarning.remove();
        }

        // Create warning popup
        const warningDiv = document.createElement('div');
        warningDiv.id = 'cancellationWarning';
        warningDiv.className = `cancellation-warning ${type}`;
        
        let bgColor, borderColor, textColor, icon;
        switch(type) {
            case 'critical':
                bgColor = 'linear-gradient(135deg, #fee2e2, #fca5a5)';
                borderColor = '#ef4444';
                textColor = '#7f1d1d';
                icon = '🚨';
                break;
            case 'urgent':
                bgColor = 'linear-gradient(135deg, #fef3c7, #fcd34d)';
                borderColor = '#f59e0b';
                textColor = '#92400e';
                icon = '⚠️';
                break;
            default: // warning
                bgColor = 'linear-gradient(135deg, #fef7cd, #fef08a)';
                borderColor = '#eab308';
                textColor = '#a16207';
                icon = '⏰';
        }
        
        warningDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="font-size: 24px;">${icon}</span>
                <div style="flex: 1;">
                    <div style="font-weight: 700; font-size: 16px; margin-bottom: 4px;">PICKUP REMINDER</div>
                    <div style="font-size: 14px;">${message}</div>
                </div>
                <button onclick="hideCancellationWarning()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: ${textColor}; opacity: 0.7;">&times;</button>
            </div>
        `;
        
        warningDiv.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10000;
            max-width: 500px;
            padding: 20px;
            background: ${bgColor};
            color: ${textColor};
            border: 2px solid ${borderColor};
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            font-weight: 600;
            animation: slideDownWarning 0.5s ease-out;
        `;
        
        document.body.appendChild(warningDiv);
        
        // Play warning sound
        playWarningSound(type);
        
        // Auto-hide after 10 seconds for warning, 15 for urgent, 20 for critical
        let autoHideDelay = type === 'critical' ? 20000 : (type === 'urgent' ? 15000 : 10000);
        setTimeout(() => {
            if (document.getElementById('cancellationWarning')) {
                hideCancellationWarning();
            }
        }, autoHideDelay);
    }

    function hideCancellationWarning() {
        const warning = document.getElementById('cancellationWarning');
        if (warning) {
            warning.style.animation = 'slideUpWarning 0.5s ease-out forwards';
            setTimeout(() => warning.remove(), 500);
        }
    }

    function playWarningSound(type) {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            if (audioContext.state === 'suspended') {
                audioContext.resume().then(() => {
                    createWarningBeep(audioContext, type);
                });
            } else {
                createWarningBeep(audioContext, type);
            }
        } catch (e) {
            console.log("Could not play warning sound:", e);
        }
    }

    function createWarningBeep(audioContext, type) {
        try {
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            // Different sounds for different warning levels
            if (type === 'critical') {
                // Rapid beeping for critical
                oscillator.frequency.setValueAtTime(1000, audioContext.currentTime);
                oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.1);
                oscillator.frequency.setValueAtTime(1000, audioContext.currentTime + 0.2);
                oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.3);
                gainNode.gain.setValueAtTime(0.7, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.4);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.4);
            } else if (type === 'urgent') {
                // Double beep for urgent
                oscillator.frequency.setValueAtTime(900, audioContext.currentTime);
                oscillator.frequency.setValueAtTime(700, audioContext.currentTime + 0.15);
                gainNode.gain.setValueAtTime(0.6, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            } else {
                // Single beep for warning
                oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                gainNode.gain.setValueAtTime(0.5, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.2);
            }
        } catch (e) {
            console.log('Warning beep creation failed:', e);
        }
    }
    
    function createTestBeep(audioContext) {
        try {
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

            gainNode.gain.setValueAtTime(0.5, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
            
            console.log('✅ Test beep sound played successfully');
        } catch (e) {
            console.log('Test beep creation failed:', e);
        }
    }



            
    
    // Test notification system
    function testNotificationSystem() {
        console.log('🧪 Testing notification system...');
        
        // Test browser notification permission
        if ("Notification" in window) {
            if (Notification.permission === "granted") {
                console.log('✅ Notification permission granted');
                
                // Show test notification
                const notification = new Notification("🎉 Test Notification!", {
                    body: "This is a test notification with sound. If you can hear a beep, notifications are working!",
                    icon: "../assets/images/pharmacy-icon.png",
                    tag: "test-notification"
                });
                
                setTimeout(() => notification.close(), 3000);
                
            } else if (Notification.permission === "default") {
                console.log('⚠️ Requesting notification permission...');
                Notification.requestPermission().then(permission => {
                    if (permission === "granted") {
                        testNotificationSystem(); // Try again
                    } else {
                        alert("Please enable notifications to hear order ready alerts!");
                    }
                });
                return;
            } else {
                console.log('❌ Notification permission denied');
                alert("Notifications are blocked. Please enable them in your browser settings.");
            }
        } else {
            console.log('❌ Notifications not supported');
            alert("Your browser doesn't support notifications.");
        }
        
        // Test sound
        playNotificationSound();
        
        // Show feedback
        const btn = document.getElementById('testNotificationBtn');
        const originalText = btn.textContent;
        btn.textContent = '✅ Test Complete!';
        btn.style.background = '#10b981';
        
        setTimeout(() => {
            btn.textContent = originalText;
            btn.style.background = '#3b82f6';
        }, 2000);
    }
    
    // Countdown Timer for Customer Orders
    function updateCustomerCountdowns() {
        const timers = document.querySelectorAll('.timer-countdown-customer');
        timers.forEach(timer => {
            const deadline = parseInt(timer.getAttribute('data-deadline'));
            const now = Math.floor(Date.now() / 1000);
            const timeLeft = deadline - now;
            
            if (timeLeft > 0) {
                const hours = Math.floor(timeLeft / 3600);
                const minutes = Math.floor((timeLeft % 3600) / 60);
                const seconds = timeLeft % 60;
                
                if (hours > 0) {
                    timer.textContent = `${hours} hour ${minutes} min remaining`;
                } else {
                    timer.textContent = `${minutes} min ${seconds} sec remaining`;
                }
                
                const timerDiv = timer.closest('.pickup-timer-customer');
                
                // Add warning class and show cancellation warning for different time thresholds
                const warningKey = `${deadline}_${Math.floor(timeLeft/60)}min`;
                
                if (timeLeft <= 60) {
                    // Less than 1 minute - CRITICAL WARNING
                    timerDiv.classList.add('timer-critical');
                    if (!warningShown[`${deadline}_critical`]) {
                        showCancellationWarning('CRITICAL: Order will be cancelled in less than 1 minute!', 'critical');
                        warningShown[`${deadline}_critical`] = true;
                    }
                } else if (timeLeft <= 180) {
                    // Less than 3 minutes - URGENT WARNING
                    timerDiv.classList.add('timer-urgent');
                    if (!warningShown[`${deadline}_urgent`]) {
                        showCancellationWarning('URGENT: Only 3 minutes left! Please pick up your order immediately or it will be cancelled!', 'urgent');
                        warningShown[`${deadline}_urgent`] = true;
                    }
                }
            } else {
                // Deadline has passed - trigger immediate auto-cancellation check
                timer.textContent = 'Cancelling order...';
                timer.closest('.pickup-timer-customer').classList.add('timer-expired');
                
                // Trigger immediate auto-cancellation
                fetch('/pharmacy_system/api/auto_cancel_expired_orders.php')
                    .then(response => response.text())
                    .then(result => {
                        console.log('Auto-cancellation triggered:', result);
                        // Refresh page to show cancelled status
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    })
                    .catch(error => {
                        console.error('Auto-cancellation failed:', error);
                        // Still refresh page in case cancellation happened elsewhere
                        setTimeout(() => {
                            window.location.reload();
                        }, 5000);
                    });
            }
        });
    }
    
    // Initialize notifications and timers when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Request notification permission
        requestNotificationPermission();
        
        // Note: Badge will always show current ready order count (not cleared by visiting)
        console.log('My Orders page loaded - badge shows live count');
        
        // Update timers every second if they exist
        if (document.querySelectorAll('.timer-countdown-customer').length > 0) {
            updateCustomerCountdowns();
            setInterval(updateCustomerCountdowns, 1000);
        }
    });
  </script>
</body>
</html>