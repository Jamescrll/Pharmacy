<?php
session_start();
include('../config/database.php');

// Check if logged in as branch manager
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'branch_manager') {
    header("Location: ../authentication/login.php");
    exit();
}

// Ensure required tables exist (branches and pharmacist_branches)
$conn->query("CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$conn->query("CREATE TABLE IF NOT EXISTS pharmacist_branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pharmacist_id INT NOT NULL,
    branch_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_pharmacist (pharmacist_id),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_pharmacist_user FOREIGN KEY (pharmacist_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// Handle branch creation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_branch'])) {
    $branch_name = trim($_POST['branch_name'] ?? '');
    $branch_address = trim($_POST['branch_address'] ?? '');

    if ($branch_name === '') {
        $message = "❌ Branch name is required.";
    } else {
        // Ensure legacy tables without 'address' column are upgraded
        $colChk = $conn->query("SHOW COLUMNS FROM branches LIKE 'address'");
        if ($colChk && $colChk->num_rows === 0) {
            $conn->query("ALTER TABLE branches ADD COLUMN address VARCHAR(500) NULL");
        }
        $stmt = $conn->prepare("INSERT INTO branches (name, address) VALUES (?, ?)");
        if ($stmt === false) {
            $message = "❌ Error preparing statement: " . $conn->error;
        } else {
            $stmt->bind_param("ss", $branch_name, $branch_address);
            if ($stmt->execute()) {
                $message = "✅ Branch created successfully!";
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
        }
    }
}

// Handle branch deletion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_branch'])) {
    $branch_id = intval($_POST['branch_id'] ?? 0);
    if ($branch_id <= 0) {
        $message = "❌ Invalid branch selected.";
    } else {
        // Begin transaction to ensure all operations succeed or fail together
        $conn->begin_transaction();
        
        try {
            // Check if branch has any stock records first
            $stockCheck = $conn->prepare("SELECT COUNT(*) as stock_count FROM product_stock WHERE branches_id = ?");
            $stockCheck->bind_param("i", $branch_id);
            $stockCheck->execute();
            $stockResult = $stockCheck->get_result()->fetch_assoc();
            
            if ($stockResult['stock_count'] > 0) {
                // Delete all product stock records for this branch first
                $stmtStock = $conn->prepare("DELETE FROM product_stock WHERE branches_id = ?");
                if ($stmtStock) {
                    $stmtStock->bind_param("i", $branch_id);
                    $stmtStock->execute();
                    
                    // After deleting stock records, update the total stock in products table
                    // This ensures the main products table reflects the correct total stock
                    $updateTotalStock = $conn->query("
                        UPDATE products p 
                        SET stock_quantity = (
                            SELECT COALESCE(SUM(ps.stock_quantity), 0) 
                            FROM product_stock ps 
                            WHERE ps.product_id = p.id
                        )
                    ");
                }
            }
            
            // Remove pharmacist assignments pointing to this branch
            $stmtAssign = $conn->prepare("DELETE FROM pharmacist_branches WHERE branch_id = ?");
            if ($stmtAssign) {
                $stmtAssign->bind_param("i", $branch_id);
                $stmtAssign->execute();
            }
            
            // Check for other potential foreign key constraints
            // Delete any cart items that might reference this branch (if applicable)
            $cartCheck = $conn->query("SHOW COLUMNS FROM cart LIKE 'branch_id'");
            if ($cartCheck && $cartCheck->num_rows > 0) {
                $stmtCart = $conn->prepare("DELETE FROM cart WHERE branch_id = ?");
                if ($stmtCart) {
                    $stmtCart->bind_param("i", $branch_id);
                    $stmtCart->execute();
                }
            }
            
            // Delete any sales records that might reference this branch (if applicable)
            $salesCheck = $conn->query("SHOW COLUMNS FROM sales LIKE 'branch_id'");
            if ($salesCheck && $salesCheck->num_rows > 0) {
                $stmtSales = $conn->prepare("DELETE FROM sales WHERE branch_id = ?");
                if ($stmtSales) {
                    $stmtSales->bind_param("i", $branch_id);
                    $stmtSales->execute();
                }
            }

            // Finally, delete the branch itself
            $stmtDel = $conn->prepare("DELETE FROM branches WHERE id = ?");
            if ($stmtDel === false) {
                throw new Exception("Error preparing delete statement: " . $conn->error);
            }
            
            $stmtDel->bind_param("i", $branch_id);
            if (!$stmtDel->execute()) {
                throw new Exception("Error deleting branch: " . $stmtDel->error);
            }
            
            if ($stmtDel->affected_rows > 0) {
                // Commit the transaction
                $conn->commit();
                $message = "✅ Branch and all related data deleted successfully.";
            } else {
                throw new Exception("Branch not found or already deleted.");
            }
            
        } catch (Exception $e) {
            // Rollback the transaction on error
            $conn->rollback();
            $message = "❌ Error deleting branch: " . $e->getMessage();
        }
    }
}

// Handle assigning pharmacist to a branch
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_pharmacist'])) {
    $pharmacist_id = intval($_POST['pharmacist_id'] ?? 0);
    $branch_id = intval($_POST['branch_id'] ?? 0);

    if ($pharmacist_id <= 0 || $branch_id <= 0) {
        $message = "❌ Invalid pharmacist or branch selection.";
    } else {
        // Upsert: one branch per pharmacist
        // Try update first
        $stmtCheck = $conn->prepare("SELECT id FROM pharmacist_branches WHERE pharmacist_id = ?");
        if ($stmtCheck) {
            $stmtCheck->bind_param("i", $pharmacist_id);
            $stmtCheck->execute();
            $res = $stmtCheck->get_result();
            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();
                $existingId = $row['id'];
                $stmtUpd = $conn->prepare("UPDATE pharmacist_branches SET branch_id = ? WHERE id = ?");
                if ($stmtUpd) {
                    $stmtUpd->bind_param("ii", $branch_id, $existingId);
                    if ($stmtUpd->execute()) {
                        $message = "✅ Pharmacist assignment updated.";
                    } else {
                        $message = "❌ Error updating assignment: " . $stmtUpd->error;
                    }
                } else {
                    $message = "❌ Error preparing update: " . $conn->error;
                }
            } else {
                $stmtIns = $conn->prepare("INSERT INTO pharmacist_branches (pharmacist_id, branch_id) VALUES (?, ?)");
                if ($stmtIns) {
                    $stmtIns->bind_param("ii", $pharmacist_id, $branch_id);
                    if ($stmtIns->execute()) {
                        $message = "✅ Pharmacist assigned to branch.";
                    } else {
                        $message = "❌ Error creating assignment: " . $stmtIns->error;
                    }
                } else {
                    $message = "❌ Error preparing insert: " . $conn->error;
                }
            }
        } else {
            $message = "❌ Error preparing check: " . $conn->error;
        }
    }
}

// Handle pharmacist creation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_pharmacist'])) {
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Validate password strength  
    require_once('../includes/password_security.php');
    $password_check = validate_password_strength($password);
    if (!$password_check['valid']) {
        $message = "❌ " . $password_check['message'];
    } else {
        $pass  = secure_hash_password($password);
        $role  = "pharmacist";

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    
    if ($stmt === false) {
        $message = "❌ Error preparing statement: " . $conn->error;
    } else {
        $stmt->bind_param("ssss", $name, $email, $pass, $role);

            if ($stmt->execute()) {
                $message = "✅ Pharmacist added successfully!";
            } else {
                $message = "❌ Error: " . $stmt->error;
            }
        }
    } // Close password validation else block
}

// Handle pharmacist removal
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remove_pharmacist'])) {
    $pharmacist_id = $_POST['pharmacist_id'];
    
    // Remove any branch assignment first to keep data clean
    $conn->query("DELETE FROM pharmacist_branches WHERE pharmacist_id = " . intval($pharmacist_id));

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'pharmacist'");
    
    if ($stmt === false) {
        $message = "❌ Error preparing statement: " . $conn->error;
    } else {
        $stmt->bind_param("i", $pharmacist_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "✅ Pharmacist removed successfully!";
            } else {
                $message = "❌ Pharmacist not found or already removed!";
            }
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Manager Dashboard</title>
    <link rel="stylesheet" href="../assets/branch-manager-style.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    html{scroll-behavior:smooth}
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:1000}
    .modal{background:#fff;border-radius:10px;max-width:420px;width:92%;box-shadow:0 10px 30px rgba(0,0,0,.2);overflow:hidden}
    .modal-header{padding:14px 18px;border-bottom:1px solid #eee;font-weight:600}
    .modal-body{padding:16px 18px;color:#333}
    .modal-footer{padding:12px 18px;border-top:1px solid #eee;display:flex;gap:10px;justify-content:flex-end}
    .btn{padding:10px 14px;border:none;border-radius:8px;cursor:pointer}
    .btn-cancel{background:#eef1f5;color:#333}
    .btn-danger{background:#e11d48;color:#fff}
    .btn-primary{background:#3b82f6;color:#fff}
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="../assets/logo.png" alt="Yvette Farmacia Logo" class="logo-img" style="height: 40px; margin-right: 10px;">
                    <span class="logo-text">Yvette Farmacia</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="#" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="productdetails.php" class="nav-item">
                    <i class="fas fa-plus-circle"></i>
                    <span>Product Details</span>
                </a>
                <a href="productlist.php" class="nav-item">
                    <i class="fas fa-list-ul"></i>
                    <span>Product List</span>
                </a>
                <a href="#team" class="nav-item">
                    <i class="fas fa-user-md"></i>
                    <span>Pharmacist</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Sales Reports</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../authentication/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="main-header">
                <div class="header-left">
                    <h1>Dashboard</h1>
                    <p><?php echo date('jS M Y'); ?></p>
                </div>
                <div class="header-right">
                    <div class="header-actions">
                        <button class="action-btn">
                            <i class="fas fa-envelope"></i>
                        </button>
                        <button class="action-btn">
                            <i class="fas fa-bell"></i>
                        </button>
                    </div>
                    <div class="user-profile-header">
                        <div class="user-avatar-small">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-info-small">
                            <div class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                            <div class="user-role">Branch Manager</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message Display -->
            <?php if (!empty($message)) echo "<div class='message-alert'>$message</div>"; ?>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card purple">
                    <div class="stat-content">
                        <div class="stat-value"><?php 
                            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'pharmacist'");
                            if ($stmt !== false) {
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $count = $result->fetch_assoc()['count'];
                                echo $count;
                            } else {
                                echo "0";
                            }
                        ?></div>
                        <div class="stat-label">Total Pharmacists</div>
                        <div class="stat-subtitle">Active team members</div>
                    </div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-content">
                        <div class="stat-value"><?php echo date('d'); ?></div>
                        <div class="stat-label">Today's Date</div>
                        <div class="stat-subtitle">Current day of month</div>
                    </div>
                </div>
                <div class="stat-card green">
                    <div class="stat-content">
                        <div class="stat-value"><?php 
                            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM branches");
                            if ($stmt !== false) {
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $count = $result->fetch_assoc()['count'];
                                echo $count;
                            } else {
                                echo "0";
                            }
                        ?></div>
                        <div class="stat-label">Total Branches</div>
                        <div class="stat-subtitle">Active locations</div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="content-grid">
                <!-- Manage Branches Card -->
                <div class="content-card">
                    <div class="card-header">
                        <h2>Manage Branches</h2>
                    </div>
                    <div class="card-content">
                        <form method="POST" class="modern-form">
                            <input type="hidden" name="create_branch" value="1">
                            <div class="form-group">
                                <label for="branch_name">Branch Name</label>
                                <input type="text" id="branch_name" name="branch_name" required placeholder="Enter branch name">
                            </div>
                            <div class="form-group">
                                <label for="branch_address">Address (optional)</label>
                                <input type="text" id="branch_address" name="branch_address" placeholder="Enter branch address">
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-code-branch"></i>
                                Create Branch
                            </button>
                        </form>
                        <div style="margin-top:16px;">
                        <?php
                        $branchesRes = $conn->query("SELECT id, name, address FROM branches ORDER BY name");
                        if ($branchesRes && $branchesRes->num_rows > 0) {
                            echo "<ul class='simple-list'>";
                            while ($b = $branchesRes->fetch_assoc()) {
                                echo "<li style='display:flex; justify-content:space-between; align-items:center; gap:12px;'>";
                                echo "<div><strong>" . htmlspecialchars($b['name']) . "</strong>" . (!empty($b['address']) ? " - " . htmlspecialchars($b['address']) : "") . "</div>";
                                echo "<form method='POST' onsubmit=\"return onDeleteBranch(this);\" style='margin:0;'>";
                                echo "<input type='hidden' name='delete_branch' value='1'>";
                                echo "<input type='hidden' name='branch_id' value='" . intval($b['id']) . "'>";
                                echo "<button type='submit' class='btn-danger-small'><i class='fas fa-trash'></i></button>";
                                echo "</form>";
                                echo "</li>";
                            }
                            echo "</ul>";
                        } else {
                            echo "<div class='no-data'>No branches yet. Create your first branch.</div>";
                        }
                        ?>
                        </div>
                    </div>
                </div>
                <!-- Add Pharmacist Card -->
                <div class="content-card">
                    <div class="card-header">
                        <h2>Add New Pharmacist</h2>
                        <button class="card-action-btn">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="card-content">
                        <form method="POST" class="modern-form">
                            <input type="hidden" name="add_pharmacist" value="1">
                            <div class="form-group">
                                <label for="name">Full Name</label>
                                <input type="text" id="name" name="name" required placeholder="Enter pharmacist's full name">
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required placeholder="Enter email address">
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required placeholder="Enter password">
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-user-plus"></i>
                                Add Pharmacist
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Team Members Card -->
                <div class="content-card" id="team">
                    <div class="card-header">
                        <h2>Pharmacist</h2>
                    </div>
                    <div class="card-content">
                        <?php
                        // Fetch all pharmacists
                        $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'pharmacist' ORDER BY name");
                        if ($stmt !== false) {
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                            echo "<div class='team-members-list'>";
                            while ($row = $result->fetch_assoc()) {
                                echo "<div class='team-member'>";
                                echo "<div class='member-avatar'>";
                                echo "<i class='fas fa-user'></i>";
                                echo "</div>";
                                echo "<div class='member-info'>";
                                echo "<div class='member-name'>" . htmlspecialchars($row['name']) . "</div>";
                                echo "<div class='member-role'>Pharmacist</div>";
                                echo "</div>";
                                echo "<div class='member-actions'>";
                                echo "<form method='POST' class='action-form' onsubmit='return onDeletePharmacist(this)'>";
                                echo "<input type='hidden' name='remove_pharmacist' value='1'>";
                                echo "<input type='hidden' name='pharmacist_id' value='" . $row['id'] . "'>";
                                echo "<button type='submit' class='btn-danger-small'>";
                                echo "<i class='fas fa-trash'></i>";
                                echo "</button>";
                                echo "</form>";
                                echo "</div>";
                                echo "</div>";
                            }
                            echo "</div>";
                            } else {
                                echo "<div class='no-data'>No pharmacists found. Add your first pharmacist using the form above.</div>";
                            }
                        } else {
                            echo "<div class='no-data'>Error loading pharmacists data.</div>";
                        }
                        ?>
                    </div>
                </div>

                <!-- Pharmacists Table Card -->
                <div class="content-card full-width">
                    <div class="card-header">
                        <h2>Pharmacists Management</h2>
                    </div>
                    <div class="card-content">
                        <?php
                        // Fetch all pharmacists for table
                        $stmt_table = $conn->prepare("SELECT u.id, u.name, u.email, pb.branch_id, b.name AS branch_name FROM users u
                            LEFT JOIN pharmacist_branches pb ON pb.pharmacist_id = u.id
                            LEFT JOIN branches b ON b.id = pb.branch_id
                            WHERE u.role = 'pharmacist' ORDER BY u.name");
                        if ($stmt_table !== false) {
                            $stmt_table->execute();
                            $result_table = $stmt_table->get_result();
                            
                            if ($result_table->num_rows > 0) {
                            echo "<div class='table-container'>";
                            echo "<table class='modern-table'>";
                            echo "<thead>";
                            echo "<tr>";
                            echo "<th>ID</th>";
                            echo "<th>Name</th>";
                            echo "<th>Email</th>";
                            echo "<th>Assigned Branch</th>";
                            echo "<th>Actions</th>";
                            echo "</tr>";
                            echo "</thead>";
                            echo "<tbody>";
                            
                            while ($row = $result_table->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                echo "<td>";
                                // Branch select
                                $branches = $conn->query("SELECT id, name FROM branches ORDER BY name");
                                echo "<form method='POST' class='inline-form' style='display:flex; gap:8px; align-items:center;'>";
                                echo "<input type='hidden' name='assign_pharmacist' value='1'>";
                                echo "<input type='hidden' name='pharmacist_id' value='" . intval($row['id']) . "'>";
                                echo "<select name='branch_id' required>";
                                if ($branches && $branches->num_rows > 0) {
                                    while ($br = $branches->fetch_assoc()) {
                                        $selected = ($row['branch_id'] == $br['id']) ? " selected" : "";
                                        echo "<option value='" . intval($br['id']) . "'" . $selected . ">" . htmlspecialchars($br['name']) . "</option>";
                                    }
                                } else {
                                    echo "<option value='' disabled>No branches</option>";
                                }
                                echo "</select>";
                                echo "<button type='submit' class='btn-secondary'><i class='fas fa-link'></i> Assign</button>";
                                echo "</form>";
                                // Current assignment label
                                if (!empty($row['branch_name'])) {
                                    echo "<div class='muted' style='margin-top:6px;'>Current: " . htmlspecialchars($row['branch_name']) . "</div>";
                                } else {
                                    echo "<div class='muted' style='margin-top:6px;'>Not assigned</div>";
                                }
                                echo "</td>";
                                echo "<td>";
                                echo "<form method='POST' class='action-form' onsubmit='return confirmRemove()'>";
                                echo "<input type='hidden' name='remove_pharmacist' value='1'>";
                                echo "<input type='hidden' name='pharmacist_id' value='" . $row['id'] . "'>";
                                echo "<button type='submit' class='btn-danger'>";
                                echo "<i class='fas fa-trash'></i> Remove";
                                echo "</button>";
                                echo "</form>";
                                echo "</td>";
                                echo "</tr>";
                            }
                            echo "</tbody>";
                            echo "</table>";
                            echo "</div>";
                            } else {
                                echo "<div class='no-data'>No pharmacists found. Add your first pharmacist using the form above.</div>";
                            }
                        } else {
                            echo "<div class='no-data'>Error loading pharmacists data.</div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="confirmModal" class="modal-overlay">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
            <div class="modal-header" id="confirmTitle">Confirm Action</div>
            <div class="modal-body" id="confirmMessage">Are you sure?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" id="confirmCancel">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmOk">Confirm</button>
            </div>
        </div>
    </div>

    <script>
    (function(){
        const overlay = document.getElementById('confirmModal');
        const messageNode = document.getElementById('confirmMessage');
        const btnCancel = document.getElementById('confirmCancel');
        const btnOk = document.getElementById('confirmOk');
        let resolver = null;

        function openModal(message){
            messageNode.textContent = message || 'Are you sure?';
            overlay.style.display = 'flex';
            return new Promise(resolve => { resolver = resolve; });
        }
        function closeModal(){ overlay.style.display = 'none'; }
        btnCancel.addEventListener('click', function(){ if(resolver){ resolver(false); } closeModal(); });
        btnOk.addEventListener('click', function(){ if(resolver){ resolver(true); } closeModal(); });
        overlay.addEventListener('click', function(e){ if(e.target === overlay){ if(resolver){ resolver(false); } closeModal(); }});

        window.confirmAction = openModal;
    })();

    function onDeletePharmacist(form){
        confirmAction('Remove this pharmacist? This cannot be undone.').then(function(ok){ if(ok){ form.submit(); } });
        return false;
    }
    function onDeleteBranch(form){
        confirmAction('Delete this branch? Any pharmacist assignments to this branch will be removed.').then(function(ok){ if(ok){ form.submit(); } });
        return false;
    }
    </script>
</body>
</html>