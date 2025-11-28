<?php
/**
 * User Class
 * Handles user authentication, registration, and user management
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Register a new user
     */
    public function register($username, $email, $password, $fullName, $role = 'user') {
        try {
            // Validate input
            $errors = $this->validateRegistration($username, $email, $password, $fullName);
            if (!empty($errors)) {
                return ['success' => false, 'errors' => $errors];
            }
            
            // Check if username or email already exists
            if ($this->usernameExists($username)) {
                return ['success' => false, 'errors' => ['Username already exists']];
            }
            
            if ($this->emailExists($email)) {
                return ['success' => false, 'errors' => ['Email already exists']];
            }
            
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $sql = "INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)";
            $result = $this->db->execute($sql, [$username, $email, $passwordHash, $fullName, $role]);
            
            if ($result > 0) {
                $userId = $this->db->lastInsertId();
                return ['success' => true, 'user_id' => $userId, 'message' => 'User registered successfully'];
            } else {
                return ['success' => false, 'errors' => ['Failed to create user account']];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['Registration failed: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Authenticate user login
     */
    public function login($username, $password) {
        try {
            // Get user by username or email
            $sql = "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1";
            $user = $this->db->fetch($sql, [$username, $username]);
            
            if (!$user) {
                return ['success' => false, 'error' => 'Invalid username or password'];
            }
            
            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                return ['success' => false, 'error' => 'Invalid username or password'];
            }
            
            // Create session
            $this->createSession($user);
            
            return ['success' => true, 'user' => $user, 'message' => 'Login successful'];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Login failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        session_unset();
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['username']);
    }
    
    /**
     * Get current logged in user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $sql = "SELECT * FROM users WHERE id = ? AND is_active = 1";
        return $this->db->fetch($sql, [$_SESSION['user_id']]);
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        $sql = "SELECT * FROM users WHERE id = ?";
        return $this->db->fetch($sql, [$userId]);
    }
    
    /**
     * Get all users
     */
    public function getAllUsers() {
        $sql = "SELECT id, username, email, full_name, role, created_at, is_active FROM users ORDER BY full_name";
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $email, $fullName) {
        try {
            $sql = "UPDATE users SET email = ?, full_name = ? WHERE id = ?";
            $result = $this->db->execute($sql, [$email, $fullName, $userId]);
            
            if ($result > 0) {
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'error' => 'No changes made'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Update failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Change user password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Get current user
            $user = $this->getUserById($userId);
            if (!$user) {
                return ['success' => false, 'error' => 'User not found'];
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                return ['success' => false, 'error' => 'Current password is incorrect'];
            }
            
            // Validate new password
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'error' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
            }
            
            // Hash new password
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
            $result = $this->db->execute($sql, [$passwordHash, $userId]);
            
            if ($result > 0) {
                return ['success' => true, 'message' => 'Password changed successfully'];
            } else {
                return ['success' => false, 'error' => 'Failed to update password'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Password change failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($permission) {
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }
        
        switch ($permission) {
            case 'admin':
                return $user['role'] === 'admin';
            case 'manage_bugs':
                return in_array($user['role'], ['admin', 'tester']);
            case 'create_bugs':
                return in_array($user['role'], ['admin', 'tester', 'user']);
            default:
                return false;
        }
    }
    
    /**
     * Create user session
     */
    private function createSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Validate registration data
     */
    private function validateRegistration($username, $email, $password, $fullName) {
        $errors = [];
        
        if (empty($username) || strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters long';
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address';
        }
        
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
        }
        
        if (empty($fullName) || strlen($fullName) < 2) {
            $errors[] = 'Full name must be at least 2 characters long';
        }
        
        return $errors;
    }
    
    /**
     * Check if username exists
     */
    private function usernameExists($username) {
        $sql = "SELECT id FROM users WHERE username = ?";
        $result = $this->db->fetch($sql, [$username]);
        return !empty($result);
    }
    
    /**
     * Check if email exists
     */
    private function emailExists($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $result = $this->db->fetch($sql, [$email]);
        return !empty($result);
    }
}
?>

