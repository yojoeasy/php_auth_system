<?php
require_once '../includes/init.php';
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        exit;
    }
    
    $auth = new AuthFunctions();
    $email = $auth->sanitize($input['email'] ?? '');
    
    if (empty($email) || !$auth->validateEmail($email)) {
        $response['message'] = 'Please enter a valid email address';
        echo json_encode($response);
        exit;
    }
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $reset_token = $auth->generateToken();
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store reset token
        $update_stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $reset_token, $expiry, $user['id']);
        
        if ($update_stmt->execute()) {
            // Send reset email
            $reset_link = $auth->sendResetEmail($email, $reset_token);
            
            $response['success'] = true;
            $response['message'] = 'Password reset link has been sent to your email.';
            $response['reset_link'] = $reset_link; // For demo only
        } else {
            $response['message'] = 'Failed to process request. Please try again.';
        }
        
        $update_stmt->close();
    } else {
        // Don't reveal if email exists for security
        $response['message'] = 'If an account exists with this email, you will receive a reset link shortly.';
    }
    
    $stmt->close();
}

echo json_encode($response);
?>