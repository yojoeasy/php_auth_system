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
    $token = $auth->sanitize($input['token'] ?? '');
    $new_password = $input['new_password'] ?? '';
    $confirm_password = $input['confirm_password'] ?? '';
    
    if (empty($token)) {
        $response['message'] = 'Invalid reset token';
        echo json_encode($response);
        exit;
    }
    
    if (empty($new_password)) {
        $response['message'] = 'New password is required';
        echo json_encode($response);
        exit;
    }
    
    $passwordCheck = $auth->validatePasswordStrength($new_password);
    if ($passwordCheck !== true) {
        $response['message'] = $passwordCheck;
        echo json_encode($response);
        exit;
    }
    
    if ($new_password !== $confirm_password) {
        $response['message'] = 'Passwords do not match';
        echo json_encode($response);
        exit;
    }
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Check if token exists and is valid
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $password_hash = $auth->hashPassword($new_password);
        
        // Update password and clear reset token
        $update_stmt = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
        $update_stmt->bind_param("si", $password_hash, $user['id']);
        
        if ($update_stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Password has been reset successfully. You can now login with your new password.';
        } else {
            $response['message'] = 'Failed to reset password. Please try again.';
        }
        
        $update_stmt->close();
    } else {
        $response['message'] = 'Invalid or expired reset token. Please request a new reset link.';
    }
    
    $stmt->close();
}

echo json_encode($response);
?>