<?php
require_once '../includes/init.php';
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        exit;
    }
    
    $auth = new AuthFunctions();
    $session = new SessionManager();
    
    $email_username = $auth->sanitize($input['email_username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($email_username) || empty($password)) {
        $response['message'] = 'Please fill in all fields';
        echo json_encode($response);
        exit;
    }
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Find user by email or username
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, email_verified FROM users WHERE email = ? OR username = ?");
    $stmt->bind_param("ss", $email_username, $email_username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Check if email is verified
        if (!$user['email_verified']) {
            $response['message'] = 'Please verify your email before logging in.';
            echo json_encode($response);
            exit;
        }
        
        // Verify password
        if ($auth->verifyPassword($password, $user['password_hash'])) {
            $session->login($user['id'], $user['username'], $user['email']);
            
            $response['success'] = true;
            $response['message'] = 'Login successful!';
            $response['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ];
        } else {
            $response['message'] = 'Invalid credentials';
        }
    } else {
        $response['message'] = 'Invalid credentials';
    }
    
    $stmt->close();
}

echo json_encode($response);
?>