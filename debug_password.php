<?php
echo "<h1>Password Debug</h1>";

// Include database config
require_once __DIR__ . '/backend/config/database.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Database Users:</h2>";

// Get all users
$result = $conn->query("SELECT id, username, email, password_hash, email_verified FROM users");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Password Hash</th>
            <th>Verified</th>
            <th>Test Password</th>
          </tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td style='font-size: 10px; word-break: break-all;'>" . $row['password_hash'] . "</td>";
        echo "<td>" . ($row['email_verified'] ? 'Yes' : 'No') . "</td>";
        
        // Test password verification
        $test_password = 'Test@123';  // The correct password
        $is_correct = password_verify($test_password, $row['password_hash']);
        
        echo "<td>";
        echo "Test@123: " . ($is_correct ? '✓ MATCHES' : '✗ NO MATCH') . "<br>";
        
        // Also test lowercase version
        $test_password_lower = 'test@123';
        $is_correct_lower = password_verify($test_password_lower, $row['password_hash']);
        echo "test@123: " . ($is_correct_lower ? '✓ MATCHES' : '✗ NO MATCH') . "<br>";
        
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "No users found in database.<br>";
    
    // Create a test user
    echo "<h3>Creating test user...</h3>";
    
    $username = 'testuser';
    $email = 'test@example.com';
    $password = 'Test@123';
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    $sql = "INSERT INTO users (username, email, password_hash, email_verified) 
            VALUES (?, ?, ?, 1)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $username, $email, $password_hash);
    
    if ($stmt->execute()) {
        echo "Test user created successfully!<br>";
        echo "Username: $username<br>";
        echo "Email: $email<br>";
        echo "Password: $password<br>";
        echo "Password Hash: $password_hash<br>";
        
        // Verify it works
        echo "<br>Verification test:<br>";
        echo "password_verify('Test@123', hash): " . (password_verify('Test@123', $password_hash) ? 'TRUE' : 'FALSE') . "<br>";
        echo "password_verify('test@123', hash): " . (password_verify('test@123', $password_hash) ? 'TRUE' : 'FALSE') . "<br>";
    } else {
        echo "Failed to create user: " . $conn->error;
    }
    
    $stmt->close();
}

echo "<hr>";

// Test the login process directly
echo "<h2>Direct Login Test</h2>";

// Test with the test user
$test_email = 'test@example.com';
$test_password = 'Test@123';

$stmt = $conn->prepare("SELECT id, username, email, password_hash, email_verified FROM users WHERE email = ? OR username = ?");
$stmt->bind_param("ss", $test_email, $test_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    echo "User found:<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Verified: " . ($user['email_verified'] ? 'Yes' : 'No') . "<br>";
    echo "Password Hash: " . $user['password_hash'] . "<br>";
    
    // Test password verification
    $password_match = password_verify($test_password, $user['password_hash']);
    echo "<br>Password Verification:<br>";
    echo "Input password: '$test_password'<br>";
    echo "Verification result: " . ($password_match ? '✓ PASSWORD CORRECT' : '✗ PASSWORD INCORRECT') . "<br>";
    
    // Also test lowercase
    $password_match_lower = password_verify('test@123', $user['password_hash']);
    echo "Input password (lowercase): 'test@123'<br>";
    echo "Verification result: " . ($password_match_lower ? '✓ PASSWORD CORRECT' : '✗ PASSWORD INCORRECT') . "<br>";
    
    if (!$password_match && !$password_match_lower) {
        echo "<br><strong>PROBLEM FOUND:</strong> Neither password matches!<br>";
        echo "The hash in database might be incorrect.<br>";
        
        // Let's create a new correct hash
        echo "<br>Creating new hash for 'Test@123':<br>";
        $new_hash = password_hash('Test@123', PASSWORD_BCRYPT);
        echo "New hash: $new_hash<br>";
        
        // Update the database
        $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_hash, $user['id']);
        
        if ($update_stmt->execute()) {
            echo "Database updated with new hash.<br>";
            
            // Verify it works now
            echo "New verification: " . (password_verify('Test@123', $new_hash) ? '✓ WORKS!' : '✗ STILL FAILS') . "<br>";
        }
        
        $update_stmt->close();
    }
} else {
    echo "No user found with email/username: $test_email<br>";
}

$stmt->close();
$conn->close();

echo "<hr>";

// Test password_hash function directly
echo "<h2>Password Hash Function Test</h2>";

$test_passwords = ['Test@123', 'test@123', 'Test123', 'test123'];
foreach ($test_passwords as $pwd) {
    $hash = password_hash($pwd, PASSWORD_BCRYPT);
    echo "Password: '$pwd'<br>";
    echo "Hash: $hash<br>";
    echo "Verify: " . (password_verify($pwd, $hash) ? '✓ OK' : '✗ FAIL') . "<br><br>";
}
?>