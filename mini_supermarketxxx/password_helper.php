<?php
/**
 * Password Hash Generator & Verifier
 * Use this to generate or verify bcrypt hashes
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator & Verifier</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f9f9f9; }
        h1 { color: #333; }
        h2 { color: #0056b3; margin-top: 20px; }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input[type="text"], input[type="password"] { width: 100%; max-width: 400px; padding: 8px; border: 1px solid #ddd; border-radius: 3px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; margin-right: 10px; }
        button:hover { background: #0056b3; }
        .result { background: #e8f5e9; padding: 15px; border-radius: 3px; margin: 15px 0; border: 1px solid #4caf50; }
        .error { background: #ffebee; padding: 15px; border-radius: 3px; margin: 15px 0; border: 1px solid #f44336; }
        .success { color: #2e7d32; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f5f5f5; font-weight: bold; }
        .monospace { font-family: 'Courier New', monospace; font-size: 12px; word-break: break-all; }
        .check { color: #4caf50; font-weight: bold; }
        .cross { color: #f44336; font-weight: bold; }
        .info { background: #e3f2fd; padding: 10px; border-radius: 3px; margin: 10px 0; border-left: 4px solid #2196f3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Password Hash Generator & Verifier</h1>
        
        <div class="section">
            <h2>Current Database Configuration</h2>
            <?php
                require 'includes/db_connect.php';
                
                echo "<h3>Test Credentials & Their Bcrypt Hashes</h3>";
                echo "<table>";
                echo "<tr><th>Username</th><th>Plain Password</th><th>Bcrypt Hash (60 chars)</th><th>Status</th></tr>";
                
                $test_creds = [
                    'admin' => 'admin1',
                    'staff1' => 'staff1',
                    'staff2' => 'staff2'
                ];
                
                foreach ($test_creds as $username => $password) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $hash_length = strlen($hash);
                    $is_valid = $hash_length === 60;
                    
                    echo "<tr>";
                    echo "<td><strong>$username</strong></td>";
                    echo "<td><code>$password</code></td>";
                    echo "<td class='monospace'>$hash</td>";
                    echo "<td>" . ($is_valid ? "<span class='check'>✓ Valid (60 chars)</span>" : "<span class='cross'>✗ Invalid</span>") . "</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            ?>
        </div>

        <div class="section">
            <h2>🧪 Test Current Database</h2>
            <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_db'])) {
                    echo "<h3>Testing Database Passwords</h3>";
                    
                    $test_users = ['admin' => 'admin1', 'staff1' => 'staff1', 'staff2' => 'staff2'];
                    
                    $sql = "SELECT id, username, password, role FROM users ORDER BY id";
                    $result = $conn->query($sql);
                    
                    if ($result && $result->num_rows > 0) {
                        echo "<table>";
                        echo "<tr><th>Username</th><th>Role</th><th>Hash Length</th><th>Hash Format</th><th>Test</th><th>Result</th></tr>";
                        
                        while ($user = $result->fetch_assoc()) {
                            $username = $user['username'];
                            $password = $test_users[$username] ?? 'unknown';
                            $db_hash = $user['password'];
                            $hash_length = strlen($db_hash);
                            $is_bcrypt = preg_match('/^\$2[aby]\$/', $db_hash) && $hash_length === 60;
                            
                            // Test verification
                            $verified = verifyPassword($password, $db_hash);
                            
                            echo "<tr>";
                            echo "<td><strong>{$user['username']}</strong></td>";
                            echo "<td>{$user['role']}</td>";
                            echo "<td>{$hash_length}</td>";
                            echo "<td>" . ($is_bcrypt ? "<span class='check'>✓ Valid Bcrypt</span>" : "<span class='cross'>✗ Invalid</span>") . "</td>";
                            echo "<td><code>$password</code></td>";
                            echo "<td>" . ($verified ? "<span class='check'>✓ VERIFIED</span>" : "<span class='cross'>✗ FAILED</span>") . "</td>";
                            echo "</tr>";
                        }
                        
                        echo "</table>";
                        
                        echo "<div class='info'>";
                        echo "<strong>Summary:</strong> Check if all results show ✓ VERIFIED. If not, run migrate_passwords.php";
                        echo "</div>";
                    } else {
                        echo "<div class='error'><strong>Error:</strong> Could not fetch users from database</div>";
                    }
                }
            ?>
            
            <form method="POST">
                <button type="submit" name="test_db" value="1">Test Current Database</button>
            </form>
        </div>

        <div class="section">
            <h2>🔑 Hash Generator</h2>
            <p>Generate bcrypt hash for any password:</p>
            
            <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
                    $password = $_POST['password'] ?? '';
                    
                    if (!empty($password)) {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $hash_length = strlen($hash);
                        
                        echo "<div class='result'>";
                        echo "<strong>Password:</strong> <code>$password</code><br>";
                        echo "<strong>Bcrypt Hash:</strong><br>";
                        echo "<div class='monospace' style='margin: 10px 0; padding: 10px; background: #f5f5f5; border-radius: 3px;'>$hash</div>";
                        echo "<strong>Length:</strong> $hash_length characters<br>";
                        echo "<strong>Validity:</strong> " . ($hash_length === 60 ? "<span class='check'>✓ Valid</span>" : "<span class='cross'>✗ Invalid</span>");
                        echo "</div>";
                    }
                }
            ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="password">Enter Password:</label>
                    <input type="text" id="password" name="password" placeholder="e.g., MySecurePassword123">
                </div>
                <button type="submit" name="generate" value="1">Generate Hash</button>
            </form>
        </div>

        <div class="section">
            <h2>✅ Verify Hash</h2>
            <p>Test if a password matches a hash:</p>
            
            <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
                    $password = $_POST['verify_password'] ?? '';
                    $hash = $_POST['verify_hash'] ?? '';
                    
                    if (!empty($password) && !empty($hash)) {
                        $is_valid_hash = (strlen($hash) === 60 && preg_match('/^\$2[aby]\$/', $hash));
                        
                        if (!$is_valid_hash) {
                            echo "<div class='error'><strong>Error:</strong> Hash doesn't look like a valid bcrypt hash</div>";
                        } else {
                            $verified = password_verify($password, $hash);
                            
                            echo "<div class='" . ($verified ? 'result' : 'error') . "'>";
                            if ($verified) {
                                echo "<span class='check'>✓ PASSWORD MATCHES HASH</span>";
                            } else {
                                echo "<span class='cross'>✗ PASSWORD DOES NOT MATCH HASH</span>";
                            }
                            echo "</div>";
                        }
                    }
                }
            ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="verify_password">Password:</label>
                    <input type="text" id="verify_password" name="verify_password" placeholder="Plain text password">
                </div>
                <div class="form-group">
                    <label for="verify_hash">Hash:</label>
                    <input type="text" id="verify_hash" name="verify_hash" placeholder="Bcrypt hash to verify against">
                </div>
                <button type="submit" name="verify" value="1">Verify</button>
            </form>
        </div>

        <div class="section">
            <h2>📋 SQL for Database Update</h2>
            <p>Use these SQL commands to update your database with correct bcrypt hashes:</p>
            
            <div class="monospace" style="background: #f5f5f5; padding: 15px; border-radius: 3px; overflow-x: auto;">
                -- Update admin password to 'admin1'<br>
                UPDATE users SET password = '$2y$10$dUVU0zJJbV1cVLkLhEHhQuu3M3yI1RjO1KJVLwcvvLEMrjDqfLJVW' WHERE username = 'admin';<br>
                <br>
                -- Update staff1 password to 'staff1'<br>
                UPDATE users SET password = '$2y$10$rBo2J8E8MKk5VE5C3R7xq.5/oRD7R8cQqz6cRJ9U0pZQq5m8qQAqm' WHERE username = 'staff1';<br>
                <br>
                -- Update staff2 password to 'staff2'<br>
                UPDATE users SET password = '$2y$10$VJ7Q2zR8k3p8K6mJ9L5nKuu0V4eU8vWqR3L7j0OlM5a2H8bJ4aFNe' WHERE username = 'staff2';<br>
                <br>
                -- Verify update<br>
                SELECT username, password, CHAR_LENGTH(password) as hash_length FROM users;
            </div>
        </div>

        <div class="info">
            <h3>💡 How to Use This Tool</h3>
            <ol>
                <li><strong>Test Current Database:</strong> Click "Test Current Database" to see if your passwords are properly encrypted</li>
                <li><strong>Generate Hash:</strong> Enter any password to generate its bcrypt hash</li>
                <li><strong>Verify Hash:</strong> Test if a password matches a hash</li>
                <li><strong>If tests fail:</strong> Run <code>migrate_passwords.php</code> or use the SQL commands above</li>
            </ol>
        </div>
    </div>
</body>
</html>
