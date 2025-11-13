<?php
session_start();
include('../config/database.php');

// Security checks
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['role']) || $_SESSION['role'] != 'customer' || !isset($_SESSION['user_id'])) {
    header("Location: ../authentication/login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$message = '';

// Handle updating account details (name, phone, and profile picture)
if (isset($_POST['update_details'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $profile_picture = null;

    if (empty($name)) {
        $message = "❌ Name cannot be empty.";
    } else {
        // Check if username already exists (excluding current user)
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE name = ? AND id != ?");
        $check_stmt->bind_param("si", $name, $user_id);
        $check_stmt->execute();
        $existing_user = $check_stmt->get_result()->fetch_assoc();
        
        if ($existing_user) {
            $message = "❌ Username already exists. Please choose a different username.";
        } else {
            // Validate phone number format (optional, basic validation)
            if (!empty($phone) && !preg_match('/^09\d{9}$/', $phone)) {
                $message = "❌ Please enter a valid cellphone number (e.g., 09123456789).";
            } else {
                // Handle profile picture upload
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                    $target_dir = "../uploads/profiles/";
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0755, true);
                    }
                    
                    $original_name = $_FILES["profile_picture"]["name"];
                    $file_tmp = $_FILES["profile_picture"]["tmp_name"];
                    $file_size = $_FILES["profile_picture"]["size"];
                    $file_type = $_FILES["profile_picture"]["type"];
                    
                    // Validate file type
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    if (!in_array($file_type, $allowed_types)) {
                        $message = "❌ Invalid file type. Please upload JPG, PNG, or GIF images only.";
                    }
                    // Validate file size (5MB max)
                    elseif ($file_size > 5 * 1024 * 1024) {
                        $message = "❌ File too large. Please upload images smaller than 5MB.";
                    }
                    else {
                        // Generate unique filename
                        $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                        $unique_name = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                        $target_file = $target_dir . $unique_name;
                        
                        if (move_uploaded_file($file_tmp, $target_file)) {
                            $profile_picture = $unique_name;
                            
                            // Delete old profile picture if exists
                            $old_pic_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
                            $old_pic_stmt->bind_param("i", $user_id);
                            $old_pic_stmt->execute();
                            $old_pic_result = $old_pic_stmt->get_result()->fetch_assoc();
                            if ($old_pic_result && !empty($old_pic_result['profile_picture'])) {
                                $old_file = $target_dir . $old_pic_result['profile_picture'];
                                if (file_exists($old_file)) {
                                    unlink($old_file);
                                }
                            }
                        } else {
                            $message = "❌ Error uploading profile picture.";
                        }
                    }
                }
                
                // Update database
                if (empty($message)) {
                    if ($profile_picture) {
                        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, profile_picture = ? WHERE id = ?");
                        $stmt->bind_param("sssi", $name, $phone, $profile_picture, $user_id);
                    } else {
                        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                        $stmt->bind_param("ssi", $name, $phone, $user_id);
                    }
                    
                    if ($stmt->execute()) {
                        $_SESSION['name'] = $name; // Update session name
                        $message = "Profile updated successfully.";
                    } else {
                        $message = "❌ Error updating profile: " . $stmt->error;
                    }
                }
            }
        }
    }
}

if (empty($message)) {
    $message = "No changes were made.";
}

$_SESSION['profile_message'] = $message;

// Redirect to home page on successful update, otherwise stay on profile page
if (strpos($message, 'Profile updated successfully') !== false) {
    header("Location: customer.php");
} else {
    header("Location: profile.php");
}
exit();
?>