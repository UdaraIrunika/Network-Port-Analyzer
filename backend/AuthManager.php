<?php
/**
 * Authentication and Security Manager
 * Handles user authentication, authorization, CSRF protection, and rate limiting
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';

class AuthManager {
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Register new user
     */
    public function register($username, $email, $password, $fullName = null) {
        // Validate input
        if (!$this->validateUsername($username)) {
            return ['success' => false, 'error' => 'Invalid username format'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid email format'];
        }
        
        if (!$this->validatePassword($password)) {
            return ['success' => false, 'error' => 'Password must be at least 8 characters with uppercase, lowercase, number, and special character'];
        }
        
        // Check if user exists
        $existing = $this->db->fetchOne(
            "SELECT id FROM users WHERE username = ? OR email = ?",
            [$username, $email]
        );
        
        if ($existing) {
            return ['success' => false, 'error' => 'Username or email already exists'];
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Insert user
        try {
            $userId = $this->db->insert(
                "INSERT INTO users (username, email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, 'user', 'active')",
                [$username, $email, $passwordHash, $fullName]
            );
            
            $this->logAudit($userId, 'user_registered', $username);
            
            return ['success' => true, 'user_id' => $userId];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Registration failed'];
        }
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        // Get user
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'",
            [$username, $username]
        );
        
        if (!$user) {
            $this->logAudit(null, 'login_failed', $username);
            return ['success' => false, 'error' => 'Invalid credentials'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->logAudit($user['id'], 'login_failed', $username);
            return ['success' => false, 'error' => 'Invalid credentials'];
        }
        
        // Update last login
        $this->db->query(
            "UPDATE users SET last_login = NOW() WHERE id = ?",
            [$user['id']]
        );
        
        // Create session
        $this->createSession($user);
        
        $this->logAudit($user['id'], 'login_success', $username);
        
        return ['success' => true, 'user' => $this->sanitizeUser($user)];
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logAudit($_SESSION['user_id'], 'logout', $_SESSION['username']);
            
            // Remove session from database
            $this->db->query(
                "DELETE FROM sessions WHERE id = ?",
                [session_id()]
            );
        }
        
        // Destroy session
        $_SESSION = [];
        session_destroy();
        
        return ['success' => true];
    }
    
    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
            return false;
        }
        
        // Verify session in database
        $session = $this->db->fetchOne(
            "SELECT * FROM sessions WHERE id = ? AND user_id = ? AND expires_at > NOW()",
            [session_id(), $_SESSION['user_id']]
        );
        
        if (!$session) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $this->db->query(
            "UPDATE sessions SET last_activity = NOW() WHERE id = ?",
            [session_id()]
        );
        
        return true;
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
        
        return $this->sanitizeUser($user);
    }
    
    /**
     * Check user role
     */
    public function hasRole($role) {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === $role;
    }
    
    /**
     * Create user session
     */
    private function createSession($user) {
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['session_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['created_at'] = time();
        
        // Store session in database
        $this->db->query(
            "INSERT INTO sessions (id, user_id, ip_address, user_agent, csrf_token, expires_at) 
             VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE 
             ip_address = VALUES(ip_address),
             user_agent = VALUES(user_agent),
             csrf_token = VALUES(csrf_token),
             expires_at = VALUES(expires_at)",
            [
                session_id(),
                $user['id'],
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                $_SESSION['csrf_token'],
                SESSION_TIMEOUT
            ]
        );
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Rate limiting check
     */
    public function checkRateLimit($actionType, $limit = MAX_SCAN_RATE, $windowMinutes = 60) {
        if (!$this->isAuthenticated()) {
            return ['allowed' => false, 'error' => 'Not authenticated'];
        }
        
        $userId = $_SESSION['user_id'];
        
        // Clean old entries
        $this->db->query(
            "DELETE FROM rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL ? MINUTE)",
            [$windowMinutes]
        );
        
        // Get current count
        $count = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM rate_limits 
             WHERE user_id = ? AND action_type = ? AND window_start > DATE_SUB(NOW(), INTERVAL ? MINUTE)",
            [$userId, $actionType, $windowMinutes]
        );
        
        if ($count['count'] >= $limit) {
            return [
                'allowed' => false,
                'error' => "Rate limit exceeded. Maximum $limit actions per hour.",
                'current' => $count['count'],
                'limit' => $limit
            ];
        }
        
        // Record action
        $this->db->insert(
            "INSERT INTO rate_limits (user_id, action_type, action_count) VALUES (?, ?, 1)",
            [$userId, $actionType]
        );
        
        return [
            'allowed' => true,
            'current' => $count['count'] + 1,
            'limit' => $limit
        ];
    }
    
    /**
     * Validate username format
     */
    private function validateUsername($username) {
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
    }
    
    /**
     * Validate password strength
     */
    private function validatePassword($password) {
        return strlen($password) >= 8 &&
               preg_match('/[A-Z]/', $password) &&
               preg_match('/[a-z]/', $password) &&
               preg_match('/[0-9]/', $password) &&
               preg_match('/[^A-Za-z0-9]/', $password);
    }
    
    /**
     * Sanitize user data for output
     */
    private function sanitizeUser($user) {
        if (!$user) return null;
        
        unset($user['password_hash']);
        return $user;
    }
    
    /**
     * Log audit event
     */
    public function logAudit($userId, $action, $target = null, $details = null) {
        $this->db->insert(
            "INSERT INTO audit_logs (user_id, action, target, details, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                $userId,
                $action,
                $target,
                $details,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]
        );
    }
    
    /**
     * Validate target input
     */
    public function validateScanTarget($target) {
        // Check for localhost/private IPs (block by default for safety)
        $privateRanges = [
            '127.0.0.0/8',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '::1/128',
            'fe80::/10'
        ];
        
        $ip = $target;
        if (!filter_var($target, FILTER_VALIDATE_IP)) {
            $ip = gethostbyname($target);
        }
        
        // Allow admin to scan private ranges
        if ($this->hasRole('admin')) {
            return true;
        }
        
        // Block private IPs for non-admin users
        foreach ($privateRanges as $range) {
            if ($this->ipInRange($ip, $range)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Check if IP is in range
     */
    private function ipInRange($ip, $range) {
        if (strpos($range, '/') === false) {
            return $ip === $range;
        }
        
        list($subnet, $mask) = explode('/', $range);
        
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ip_long = ip2long($ip);
            $subnet_long = ip2long($subnet);
            $mask_long = -1 << (32 - (int)$mask);
            
            return ($ip_long & $mask_long) === ($subnet_long & $mask_long);
        }
        
        // IPv6 check (simplified)
        return false;
    }
}
