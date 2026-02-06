<?php
require_once '../includes/init.php';
require_once '../includes/db_connect.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        $response['message'] = 'Invalid verification token';
        echo json_encode($response);
        exit;
    }
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Check if token exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE verification_token = ? AND email_verified = FALSE");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Mark email as verified and clear token
        $update_stmt = $conn->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE id = ?");
        $update_stmt->bind_param("i", $user['id']);
        
        if ($update_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Email verified successfully! You can now login to your account.';
        } else {
            $response['message'] = 'Failed to verify email. Please try again.';
        }
        
        $update_stmt->close();
    } else {
        $response['message'] = 'Invalid or expired verification token.';
    }
    
    $stmt->close();
} else {
    $response['message'] = 'Invalid request method';
}

// Display result as HTML for browser
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .success {
            color: #28a745;
        }
        .error {
            color: #dc3545;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #5a67d8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Email Verification</h1>
        <p class="<?php echo $response['success'] ? 'success' : 'error'; ?>">
            <?php echo $response['message']; ?>
        </p>
        <?php if ($response['success']): ?>
            <a href="<?php echo BASE_URL; ?>/frontend/pages/login.html" class="btn">Go to Login</a>
        <?php else: ?>
            <a href="<?php echo BASE_URL; ?>/frontend/pages/signup.html" class="btn">Go to Signup</a>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
// Also output JSON for API calls
header('Content-Type: application/json');
echo json_encode($response);
?>