<?php
require_once '../includes/init.php';
require_once '../includes/session.php';

$session = new SessionManager();
$session->logout();

$response = [
    'success' => true,
    'message' => 'Logged out successfully'
];

echo json_encode($response);
?>