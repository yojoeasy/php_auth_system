<?php
class AuthFunctions {
    private $db;
    
    public function __construct() {
        $dbInstance = Database::getInstance();
        $this->db = $dbInstance->getConnection();
    }
    
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public function userExists($email, $username = null) {
        $query = "SELECT id FROM users WHERE email = ?";
        $params = [$email];
        $types = "s";
        
        if ($username !== null) {
            $query .= " OR username = ?";
            $params[] = $username;
            $types .= "s";
        }
        
        $stmt = $this->db->prepare($query);
        if ($username !== null) {
            $stmt->bind_param($types, ...$params);
        } else {
            $stmt->bind_param($types, $params[0]);
        }
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }
    
    public function sanitize($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags(trim($input)));
    }
    
    public function validatePasswordStrength($password) {
        if (strlen($password) < 8) {
            return "Password must be at least 8 characters long";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            return "Password must contain at least one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            return "Password must contain at least one number";
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return "Password must contain at least one special character";
        }
        return true;
    }
    
    public function sendVerificationEmail($email, $token) {
        // In production, implement actual email sending
        // For now, we'll log it or return the link
        $verification_link = BASE_URL . "/backend/api/verify-email.php?token=" . $token;
        
        // Simulate email sending
        error_log("Verification email to $email: $verification_link");
        
        return $verification_link;
    }
    
    public function sendResetEmail($email, $token) {
        $reset_link = BASE_URL . "/frontend/pages/reset-password.html?token=" . $token;
        
        // Simulate email sending
        error_log("Reset email to $email: $reset_link");
        
        return $reset_link;
    }
}
?>