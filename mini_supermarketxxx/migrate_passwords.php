<?php
/**
 * Password Migration Script
 * Converts plain-text passwords to bcrypt encrypted passwords
 * Run this once to migrate all passwords in the database
 */

require 'includes/db_connect.php';

// Map of username => plain-text password
// Update this with your actual plain-text passwords
$users_to_migrate = [
    'admin' => 'admin1',      // The actual password for admin account
    'staff1' => 'staff1',     // The actual password for staff1
    'staff2' => 'staff2'      // The actual password for staff2
];

echo "=========================================\n";
echo "Password Migration Script\n";
echo "=========================================\n\n";

// Check if passwords are already encrypted
$check_sql = "SELECT id, username, password, role FROM users";
$result = $conn->query($check_sql);

if ($result && $result->num_rows > 0) {
    $users_in_db = [];
    while ($row = $result->fetch_assoc()) {
        $users_in_db[$row['username']] = $row;
    }
    
    echo "Current users in database:\n";
    echo str_pad("Username", 20) . str_pad("Role", 10) . "Password Status\n";
    echo str_repeat("-", 50) . "\n";
    
    foreach ($users_in_db as $username => $user) {
        // Check if password is already bcrypt
        $is_bcrypt = preg_match('/^\$2[aby]\$/', $user['password']);
        $status = $is_bcrypt ? "Already Encrypted (BCrypt)" : "Plain Text / Invalid Hash";
        echo str_pad($username, 20) . str_pad($user['role'], 10) . $status . "\n";
    }
    
    echo "\n=========================================\n";
    echo "Starting Migration...\n";
    echo "=========================================\n\n";
    
    $updated_count = 0;
    $skipped_count = 0;
    
    // Migrate passwords
    foreach ($users_to_migrate as $username => $plain_password) {
        if (isset($users_in_db[$username])) {
            $user = $users_in_db[$username];
            $user_id = $user['id'];
            
            // Check if already encrypted
            if (preg_match('/^\$2[aby]\$/', $user['password'])) {
                echo "⊘ {$username}: Already encrypted, skipping...\n";
                $skipped_count++;
            } else {
                // Hash the plain-text password
                $hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);
                
                // Update database
                $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                $stmt = $conn->prepare($update_sql);
                
                if ($stmt) {
                    $stmt->bind_param("si", $hashed_password, $user_id);
                    if ($stmt->execute()) {
                        echo "✓ {$username}: Successfully encrypted\n";
                        echo "  Old hash: " . substr($user['password'], 0, 20) . "...\n";
                        echo "  New hash: " . substr($hashed_password, 0, 20) . "...\n\n";
                        $updated_count++;
                    } else {
                        echo "✗ {$username}: Update failed - " . $stmt->error . "\n";
                    }
                    $stmt->close();
                } else {
                    echo "✗ {$username}: Prepare failed - " . $conn->error . "\n";
                }
            }
        } else {
            echo "⊘ {$username}: User not found in database, skipping...\n";
        }
    }
    
    echo "\n=========================================\n";
    echo "Migration Summary\n";
    echo "=========================================\n";
    echo "Updated: {$updated_count}\n";
    echo "Skipped: {$skipped_count}\n";
    echo "\n✓ Password migration complete!\n";
    echo "\nYou can now test login with:\n";
    echo "  Admin: admin / admin1\n";
    echo "  Staff: staff1 / staff1\n";
    echo "  Staff: staff2 / staff2\n";
    
} else {
    echo "Error: Unable to fetch users from database\n";
    echo "Error: " . $conn->error . "\n";
}

$conn->close();
?>
