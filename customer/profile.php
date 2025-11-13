<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    header("Location: ../authentication/login.php");
    exit();
}
include('../config/database.php');

$user_id = intval($_SESSION['user_id']);

// Fetch user details (with error handling for profile_picture column)
try {
    $stmt = $conn->prepare("SELECT name, email, phone, profile_picture FROM users WHERE id = ?");
    if ($stmt === false) {
        // If profile_picture column doesn't exist, fall back to basic query
        $stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    // Ensure profile_picture key exists
    if (!isset($user['profile_picture'])) {
        $user['profile_picture'] = null;
    }
} catch (Exception $e) {
    // Fallback if there's any issue with the query
    $stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $user['profile_picture'] = null;
}

$message = '';
if (isset($_SESSION['profile_message'])) {
    $message = $_SESSION['profile_message'];
    unset($_SESSION['profile_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile - Yvette Farmacia</title>
  <link rel="stylesheet" href="../assets/customer-style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="../assets/profile-style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

  <?php include('customer_header.php'); ?>

  <main>
    <section class="profile-section">
        <div class="container">
            <div class="section-header">
                <h2>My Profile</h2>
                <p>Manage your personal information and account settings.</p>
            </div>

            <?php if (!empty($message)):
                $is_success = strpos($message, '✅') !== false;
                $alert_class = $is_success ? 'success' : 'error';
            ?>
                <div class="message-alert <?php echo $alert_class; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="profile-layout">
                <!-- Profile Content -->
                <div class="profile-content">
                    <div class="content-card">
                        <div class="card-header">
                            <h3>Account Information</h3>
                        </div>
                        <div class="card-content">
                            <form action="update_profile.php" method="POST" class="profile-form" enctype="multipart/form-data">
                                <!-- Profile Picture Section -->
                                <div class="form-group profile-picture-section">
                                    <label>Profile Picture</label>
                                    <div class="profile-picture-container">
                                        <div class="profile-picture-preview" id="profilePicturePreview" onclick="document.getElementById('profile_picture').click()">
                                            <?php if (!empty($user['profile_picture']) && file_exists("../uploads/profiles/" . $user['profile_picture'])): ?>
                                                <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture" class="current-profile-pic">
                                            <?php else: ?>
                                                <div class="no-picture-placeholder">
                                                    <i class="fas fa-user-circle"></i>
                                                    <p>Click to upload profile picture</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <input type="file" id="profile_picture" name="profile_picture" accept="image/*" onchange="previewProfilePicture(this)" style="display: none;">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="name">Username</label>
                                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    <small>Email address cannot be changed.</small>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Cellphone Number</label>
                                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="09123456789">
                                    <small>Enter your cellphone number for contact purposes.</small>
                                </div>
                                <div class="form-actions">
                                    <a href="customer.php" class="btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Back to Home
                                    </a>
                                    <button type="submit" name="update_details" class="btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
  </main>

  <?php include('../customer/footer.php'); ?>

  <script src="../assets/customer-script.js"></script>
  
  <script>
  function previewProfilePicture(input) {
      const preview = document.getElementById('profilePicturePreview');
      const file = input.files[0];
      
      if (file) {
          // Validate file type
          const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
          const fileType = file.type.toLowerCase();
          
          if (!allowedTypes.includes(fileType)) {
              alert('❌ Invalid file type. Please upload JPG, PNG, or GIF images only.');
              input.value = '';
              return;
          }
          
          // Validate file size (5MB max)
          if (file.size > 5 * 1024 * 1024) {
              alert('❌ File too large. Please upload images smaller than 5MB.');
              input.value = '';
              return;
          }
          
          const reader = new FileReader();
          reader.onload = function(e) {
              preview.innerHTML = `<img src="${e.target.result}" alt="Profile Picture Preview" class="current-profile-pic">`;
          };
          reader.readAsDataURL(file);
      }
  }
  </script>
</body>
</html>