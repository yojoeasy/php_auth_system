<?php
require_once '../includes/init.php';
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        exit;
    }
    
    $auth = new AuthFunctions();
    
    $username = $auth->sanitize($input['username'] ?? '');
    $email = $auth->sanitize($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $confirm_password = $input['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!$auth->validateEmail($email)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } else {
        $passwordCheck = $auth->validatePasswordStrength($password);
        if ($passwordCheck !== true) {
            $errors[] = $passwordCheck;
        }
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check if user exists
    if ($auth->userExists($email, $username)) {
        $errors[] = 'Email or username already exists';
    }
    
    if (!empty($errors)) {
        $response['message'] = implode(', ', $errors);
        echo json_encode($response);
        exit;
    }
    
    // Hash password and create verification token
    $password_hash = $auth->hashPassword($password);
    $verification_token = $auth->generateToken();
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, verification_token) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $password_hash, $verification_token);
    
    if ($stmt->execute()) {
        // Send verification email
        $verification_link = $auth->sendVerificationEmail($email, $verification_token);
        
        $response['success'] = true;
        $response['message'] = 'Registration successful! Please check your email to verify your account.';
        $response['user_id'] = $stmt->insert_id;
        $response['verification_link'] = $verification_link; // For demo only
    } else {
        $response['message'] = 'Registration failed. Please try again.';
    }
    
    $stmt->close();
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>