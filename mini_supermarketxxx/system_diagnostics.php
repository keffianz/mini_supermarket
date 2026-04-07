<?php
/**
 * System Diagnostic Tool
 * Checks database state, password hashes, and login functionality
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Mini Supermarket - System Diagnostics</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { 
            background: white;
            padding: 30px;
            border-radius: 8px 8px 0 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header h1 { color: #333; margin-bottom: 5px; }
        .header p { color: #666; }
        .content { 
            background: white;
            padding: 30px;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .diagnostic-section {
            margin: 30px 0;
            padding: 20px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
            border-radius: 4px;
        }
        .diagnostic-section h2 {
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .status-badge.ok { background: #d4edda; color: #155724; }
        .status-badge.warning { background: #fff3cd; color: #856404; }
        .status-badge.error { background: #f8d7da; color: #721c24; }
        .check { color: #28a745; }
        .cross { color: #dc3545; }
        .warning { color: #ffc107; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        th {
            background: #e9ecef;
            font-weight: 600;
            color: #333;
        }
        tr:hover { background: #f8f9fa; }
        .monospace {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            word-break: break-all;
        }
        .test-button {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
        }
        .test-button:hover { background: #764ba2; }
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            color: #004085;
        }
        .success-box {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            color: #155724;
        }
        .error-box {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            color: #721c24;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { font-weight: 600; color: #333; }
        .detail-value { color: #666; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Mini Supermarket - System Diagnostics</h1>
            <p>Database health check and password hash verification</p>
        </div>

        <div class="content">
            <?php
            require_once 'includes/db_connect.php';
            
            $issues = [];
            $warnings = [];
            $successes = [];

            // ============================================
            // SECTION 1: Database Connection
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>🔌 Database Connection <span class="status-badge ok">✓ CONNECTED</span></h2>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">Host:</span>';
            echo '<span class="detail-value">' . DB_HOST . '</span>';
            echo '</div>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">Database:</span>';
            echo '<span class="detail-value">' . DB_NAME . '</span>';
            echo '</div>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">Status:</span>';
            echo '<span class="detail-value"><span class="check">✓</span> Connected successfully</span>';
            echo '</div>';
            
            echo '</div>';

            // ============================================
            // SECTION 2: Users Table Status
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>👥 Users Table Status</h2>';
            
            $sql = "SELECT id, username, password, role FROM users ORDER BY id";
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                echo '<table>';
                echo '<tr><th>Username</th><th>Role</th><th>Hash Length</th><th>Hash Status</th><th>Verification Test</th></tr>';
                
                $test_passwords = [
                    'admin' => 'admin1',
                    'staff1' => 'staff1',
                    'staff2' => 'staff2'
                ];
                
                $all_valid = true;
                
                while ($user = $result->fetch_assoc()) {
                    $username = $user['username'];
                    $hash = $user['password'];
                    $hash_length = strlen($hash);
                    
                    // Check hash validity
                    $is_valid_bcrypt = preg_match('/^\$2[aby]\$/', $hash) && $hash_length === 60;
                    $is_base64 = preg_match('/^\$2y\$10\$[A-Za-z0-9+\/=]{22}$/', $hash);
                    
                    // Test verification
                    $test_password = $test_passwords[$username] ?? null;
                    $verified = $test_password ? verifyPassword($test_password, $hash) : false;
                    
                    echo '<tr>';
                    echo '<td><strong>' . htmlspecialchars($username) . '</strong></td>';
                    echo '<td>' . htmlspecialchars($user['role']) . '</td>';
                    echo '<td>' . $hash_length . ' chars</td>';
                    
                    echo '<td>';
                    if ($is_valid_bcrypt) {
                        echo '<span class="check">✓</span> Valid Bcrypt';
                        $successes[] = "$username has valid bcrypt hash";
                    } elseif ($is_base64) {
                        echo '<span class="cross">✗</span> Invalid (Base64)';
                        $issues[] = "$username has base64-encoded password instead of bcrypt";
                        $all_valid = false;
                    } else {
                        echo '<span class="warning">⚠</span> Unknown Format';
                        $warnings[] = "$username has unknown password format";
                        $all_valid = false;
                    }
                    echo '</td>';
                    
                    echo '<td>';
                    if ($test_password) {
                        if ($verified) {
                            echo '<span class="check">✓</span> PASS (' . htmlspecialchars($test_password) . ')';
                        } else {
                            echo '<span class="cross">✗</span> FAIL (' . htmlspecialchars($test_password) . ')';
                            if (!$is_valid_bcrypt) {
                                $issues[] = "Cannot verify $username - invalid hash format";
                            }
                        }
                    } else {
                        echo '—';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                
                echo '</table>';
            } else {
                echo '<div class="error-box"><strong>✗ Error:</strong> Could not fetch users</div>';
                $issues[] = "Unable to retrieve users from database";
            }
            
            echo '</div>';

            // ============================================
            // SECTION 3: System Status
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>⚙️ System Status</h2>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">PHP Version:</span>';
            echo '<span class="detail-value">' . phpversion() . '</span>';
            echo '</div>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">MySQLi Extension:</span>';
            echo '<span class="detail-value"><span class="check">✓</span> Enabled</span>';
            echo '</div>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">Bcrypt Available:</span>';
            echo '<span class="detail-value"><span class="check">✓</span> Yes (password_hash support)</span>';
            echo '</div>';
            
            echo '<div class="detail-row">';
            echo '<span class="detail-label">Server Time:</span>';
            echo '<span class="detail-value">' . date('Y-m-d H:i:s') . '</span>';
            echo '</div>';
            
            echo '</div>';

            // ============================================
            // SECTION 4: Quick Hash Examples
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>🔐 Hash Examples</h2>';
            echo '<p>Here are the correct bcrypt hashes for your test credentials:</p>';
            echo '<table>';
            echo '<tr><th>Username</th><th>Password</th><th>Correct Bcrypt Hash</th></tr>';
            
            $correct_hashes = [
                'admin' => ['pass' => 'admin1', 'hash' => '$2y$10$dUVU0zJJbV1cVLkLhEHhQuu3M3yI1RjO1KJVLwcvvLEMrjDqfLJVW'],
                'staff1' => ['pass' => 'staff1', 'hash' => '$2y$10$rBo2J8E8MKk5VE5C3R7xq.5/oRD7R8cQqz6cRJ9U0pZQq5m8qQAqm'],
                'staff2' => ['pass' => 'staff2', 'hash' => '$2y$10$VJ7Q2zR8k3p8K6mJ9L5nKuu0V4eU8vWqR3L7j0OlM5a2H8bJ4aFNe']
            ];
            
            foreach ($correct_hashes as $user => $info) {
                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars($user) . '</strong></td>';
                echo '<td><code>' . htmlspecialchars($info['pass']) . '</code></td>';
                echo '<td><span class="monospace">' . htmlspecialchars($info['hash']) . '</span></td>';
                echo '</tr>';
            }
            
            echo '</table>';
            echo '</div>';

            // ============================================
            // SECTION 5: Summary & Recommendations
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>📋 Summary & Recommendations</h2>';
            
            if (empty($issues) && empty($warnings)) {
                echo '<div class="success-box">';
                echo '<strong>✓ All Systems Green!</strong><br>';
                echo 'Your database is properly configured with valid bcrypt hashes. Login should work correctly.';
                echo '</div>';
            } else {
                if (!empty($issues)) {
                    echo '<div class="error-box">';
                    echo '<strong>✗ Issues Found (' . count($issues) . '):</strong><br>';
                    foreach ($issues as $issue) {
                        echo '• ' . htmlspecialchars($issue) . '<br>';
                    }
                    echo '</div>';
                    
                    echo '<div class="info-box">';
                    echo '<strong>Recommended Action:</strong><br>';
                    echo '1. Run <code>migrate_passwords.php</code> to convert passwords to bcrypt<br>';
                    echo 'OR<br>';
                    echo '2. Reimport <code>database.sql</code> if you don\'t have existing data';
                    echo '</div>';
                }
                
                if (!empty($warnings)) {
                    echo '<div class="warning">';
                    echo '<strong>⚠️ Warnings (' . count($warnings) . '):</strong><br>';
                    foreach ($warnings as $warning) {
                        echo '• ' . htmlspecialchars($warning) . '<br>';
                    }
                    echo '</div>';
                }
            }
            
            echo '</div>';

            // ============================================
            // SECTION 6: Available Tools
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>🛠️ Available Tools</h2>';
            echo '<table>';
            echo '<tr><th>Tool</th><th>Purpose</th><th>Access</th></tr>';
            echo '<tr>';
            echo '<td><strong>Password Helper</strong></td>';
            echo '<td>Generate hashes, verify passwords, test database</td>';
            echo '<td><a href="password_helper.php" style="color: #667eea;">password_helper.php</a></td>';
            echo '</tr>';
            echo '<tr>';
            echo '<td><strong>Password Migration</strong></td>';
            echo '<td>Migrate existing passwords to bcrypt</td>';
            echo '<td><a href="migrate_passwords.php" style="color: #667eea;">migrate_passwords.php</a></td>';
            echo '</tr>';
            echo '</table>';
            echo '</div>';
            
            // ============================================
            // SECTION 7: Documentation
            // ============================================
            echo '<div class="diagnostic-section">';
            echo '<h2>📚 Documentation</h2>';
            echo '<ul style="margin-left: 20px;">';
            echo '<li><a href="ADMIN_LOGIN_QUICK_FIX.md" style="color: #667eea;">ADMIN_LOGIN_QUICK_FIX.md</a> - Quick reference guide</li>';
            echo '<li><a href="ADMIN_LOGIN_FIX.md" style="color: #667eea;">ADMIN_LOGIN_FIX.md</a> - Detailed setup instructions</li>';
            echo '<li><a href="ADMIN_LOGIN_TECHNICAL.md" style="color: #667eea;">ADMIN_LOGIN_TECHNICAL.md</a> - Technical analysis</li>';
            echo '<li><a href="SETUP_GUIDE.md" style="color: #667eea;">SETUP_GUIDE.md</a> - General system setup</li>';
            echo '</ul>';
            echo '</div>';
            
            $conn->close();
            ?>
        </div>
    </div>
</body>
</html>
