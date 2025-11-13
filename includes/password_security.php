<?php
/**
 * Secure Password Helper Functions
 * Use these functions instead of MD5 for password handling
 */

/**
 * Hash a password securely
 * @param string $password Plain text password
 * @return string Hashed password
 */
function secure_hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against its hash
 * @param string $password Plain text password to verify
 * @param string $hash Stored password hash
 * @return bool True if password matches, false otherwise
 */
function secure_verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if a password hash needs to be updated
 * @param string $hash Current password hash
 * @return bool True if hash needs updating
 */
function check_password_needs_rehash($hash) {
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
}

/**
 * Generate a secure random token
 * @param int $length Token length (default: 32)
 * @return string Random token
 */
function generate_secure_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Validate password strength
 * @param string $password Password to validate
 * @return array Array with 'valid' boolean and 'message' string
 */
function validate_password_strength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    return [
        'valid' => empty($errors),
        'message' => empty($errors) ? 'Password is strong' : implode('. ', $errors)
    ];
}

/**
 * Legacy MD5 to secure hash migration helper
 * Use this to gradually migrate existing MD5 passwords
 * 
 * @param string $password Plain text password
 * @param string $stored_hash Current stored hash (could be MD5)
 * @param int $user_id User ID for updating database
 * @param mysqli $conn Database connection
 * @return bool True if login successful and hash updated if needed
 */
function migrate_password_if_needed($password, $stored_hash, $user_id, $conn) {
    // Check if it's an old MD5 hash (32 characters, hex)
    if (strlen($stored_hash) === 32 && ctype_xdigit($stored_hash)) {
        // Verify with MD5 (for migration only)
        if (md5($password) === $stored_hash) {
            // Password is correct, upgrade to secure hash
            $new_hash = secure_hash_password($password);
            
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $user_id);
            $stmt->execute();
            
            return true;
        }
    } else {
        // Use secure verification for new hashes
        return secure_verify_password($password, $stored_hash);
    }
    
    return false;
}
?>