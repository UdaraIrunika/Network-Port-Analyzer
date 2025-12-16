<?php
/**
 * REST API Handler
 * Provides endpoints for port scanning, history, and exports
 * For Authorized Security Testing Only
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/AuthManager.php';
require_once __DIR__ . '/PortScanner.php';
require_once __DIR__ . '/ExportManager.php';

class API {
    
    private $db;
    private $auth;
    private $method;
    private $endpoint;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new AuthManager();
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->endpoint = $_GET['endpoint'] ?? '';
        
        // CORS headers (adjust in production)
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
        
        if ($this->method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Route request to appropriate handler
     */
    public function handleRequest() {
        try {
            $parts = explode('/', trim($this->endpoint, '/'));
            $resource = $parts[0] ?? '';
            $action = $parts[1] ?? '';
            
            switch ($resource) {
                case 'auth':
                    return $this->handleAuth($action);
                
                case 'scan':
                    return $this->handleScan($action);
                
                case 'history':
                    return $this->handleHistory($action);
                
                case 'export':
                    return $this->handleExport($action);
                
                case 'user':
                    return $this->handleUser($action);
                
                case 'admin':
                    return $this->handleAdmin($action);
                
                default:
                    return $this->error('Invalid endpoint', 404);
            }
        } catch (Exception $e) {
            error_log("API Error: " . $e->getMessage());
            return $this->error('Internal server error', 500);
        }
    }
    
    /**
     * Handle authentication endpoints
     */
    private function handleAuth($action) {
        switch ($action) {
            case 'login':
                if ($this->method !== 'POST') {
                    return $this->error('Method not allowed', 405);
                }
                
                $data = $this->getInput();
                $result = $this->auth->login($data['username'] ?? '', $data['password'] ?? '');
                
                if ($result['success']) {
                    return $this->success($result);
                } else {
                    return $this->error($result['error'], 401);
                }
            
            case 'register':
                if ($this->method !== 'POST') {
                    return $this->error('Method not allowed', 405);
                }
                
                $data = $this->getInput();
                $result = $this->auth->register(
                    $data['username'] ?? '',
                    $data['email'] ?? '',
                    $data['password'] ?? '',
                    $data['full_name'] ?? null
                );
                
                if ($result['success']) {
                    return $this->success($result);
                } else {
                    return $this->error($result['error'], 400);
                }
            
            case 'logout':
                $result = $this->auth->logout();
                return $this->success($result);
            
            case 'status':
                if ($this->auth->isAuthenticated()) {
                    return $this->success([
                        'authenticated' => true,
                        'user' => $this->auth->getCurrentUser(),
                        'csrf_token' => $this->auth->generateCSRFToken()
                    ]);
                } else {
                    return $this->success(['authenticated' => false]);
                }
            
            default:
                return $this->error('Invalid auth action', 404);
        }
    }
    
    /**
     * Handle scan endpoints
     */
    private function handleScan($action) {
        // Require authentication
        if (!$this->auth->isAuthenticated()) {
            return $this->error('Authentication required', 401);
        }
        
        switch ($action) {
            case 'start':
                if ($this->method !== 'POST') {
                    return $this->error('Method not allowed', 405);
                }
                
                // Verify CSRF token
                $data = $this->getInput();
                if (!$this->auth->verifyCSRFToken($data['csrf_token'] ?? '')) {
                    return $this->error('Invalid CSRF token', 403);
                }
                
                // Check rate limit
                $rateCheck = $this->auth->checkRateLimit('scan');
                if (!$rateCheck['allowed']) {
                    return $this->error($rateCheck['error'], 429);
                }
                
                return $this->startScan($data);
            
            case 'status':
                $scanId = $_GET['id'] ?? 0;
                return $this->getScanStatus($scanId);
            
            case 'stop':
                $scanId = $_GET['id'] ?? 0;
                return $this->stopScan($scanId);
            
            default:
                return $this->error('Invalid scan action', 404);
        }
    }
    
    /**
     * Start a new scan
     */
    private function startScan($data) {
        $target = $data['target'] ?? '';
        $mode = $data['mode'] ?? SCAN_MODE_QUICK;
        $customRange = $data['port_range'] ?? null;
        
        // Validate target
        $scanner = new PortScanner($target);
        $validation = $scanner->validateTarget();
        
        if (!$validation['valid']) {
            return $this->error($validation['error'], 400);
        }
        
        // Check if target is allowed
        if (!$this->auth->validateScanTarget($target)) {
            return $this->error('Scanning private networks is restricted', 403);
        }
        
        // Get ports to scan
        $ports = $scanner->getPortRange($mode, $customRange);
        
        if (empty($ports)) {
            return $this->error('No valid ports to scan', 400);
        }
        
        // Create scan record
        $user = $this->auth->getCurrentUser();
        $scanId = $this->db->insert(
            "INSERT INTO scan_history (user_id, target, target_type, scan_mode, port_range, scan_status, total_ports, ip_address) 
             VALUES (?, ?, ?, ?, ?, 'running', ?, ?)",
            [
                $user['id'],
                $target,
                $validation['type'],
                $mode,
                $customRange,
                count($ports),
                $_SERVER['REMOTE_ADDR'] ?? null
            ]
        );
        
        // Log audit
        $this->auth->logAudit($user['id'], 'scan_started', $target, json_encode(['mode' => $mode, 'ports' => count($ports)]));
        
        // Perform scan
        $results = $scanner->batchScan($ports, function($scanned, $total, $result) use ($scanId) {
            // Update progress
            $this->db->query(
                "UPDATE scan_history SET scanned_ports = ? WHERE id = ?",
                [$scanned, $scanId]
            );
            
            // Save result if port is open
            if ($result['status'] === 'open' || $result['status'] === 'filtered') {
                $this->db->insert(
                    "INSERT INTO scan_results (scan_id, port, protocol, status, service, version, banner, risk_level, response_time) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $scanId,
                        $result['port'],
                        $result['protocol'],
                        $result['status'],
                        $result['service'],
                        $result['version'],
                        $result['banner'],
                        $result['risk_level'],
                        $result['response_time']
                    ]
                );
            }
        });
        
        // Calculate summary
        $summary = $scanner->getScanSummary($results);
        
        // Update scan record
        $this->db->query(
            "UPDATE scan_history 
             SET scan_status = 'completed', 
                 completed_at = NOW(), 
                 duration = TIMESTAMPDIFF(SECOND, started_at, NOW()),
                 open_ports = ?,
                 closed_ports = ?,
                 filtered_ports = ?
             WHERE id = ?",
            [$summary['open'], $summary['closed'], $summary['filtered'], $scanId]
        );
        
        // Log completion
        $this->auth->logAudit($user['id'], 'scan_completed', $target, json_encode($summary));
        
        return $this->success([
            'scan_id' => $scanId,
            'summary' => $summary,
            'results' => array_filter($results, function($r) {
                return $r['status'] !== 'closed';
            })
        ]);
    }
    
    /**
     * Get scan status
     */
    private function getScanStatus($scanId) {
        $scan = $this->db->fetchOne(
            "SELECT * FROM scan_history WHERE id = ?",
            [$scanId]
        );
        
        if (!$scan) {
            return $this->error('Scan not found', 404);
        }
        
        // Check permission
        $user = $this->auth->getCurrentUser();
        if ($scan['user_id'] != $user['id'] && !$this->auth->hasRole('admin')) {
            return $this->error('Access denied', 403);
        }
        
        // Get results
        $results = $this->db->fetchAll(
            "SELECT * FROM scan_results WHERE scan_id = ? ORDER BY port ASC",
            [$scanId]
        );
        
        return $this->success([
            'scan' => $scan,
            'results' => $results
        ]);
    }
    
    /**
     * Stop a running scan
     */
    private function stopScan($scanId) {
        $user = $this->auth->getCurrentUser();
        
        $scan = $this->db->fetchOne(
            "SELECT * FROM scan_history WHERE id = ? AND user_id = ?",
            [$scanId, $user['id']]
        );
        
        if (!$scan) {
            return $this->error('Scan not found', 404);
        }
        
        if ($scan['scan_status'] !== 'running') {
            return $this->error('Scan is not running', 400);
        }
        
        $this->db->query(
            "UPDATE scan_history SET scan_status = 'cancelled', completed_at = NOW() WHERE id = ?",
            [$scanId]
        );
        
        $this->auth->logAudit($user['id'], 'scan_cancelled', $scan['target']);
        
        return $this->success(['message' => 'Scan cancelled']);
    }
    
    /**
     * Handle history endpoints
     */
    private function handleHistory($action) {
        if (!$this->auth->isAuthenticated()) {
            return $this->error('Authentication required', 401);
        }
        
        $user = $this->auth->getCurrentUser();
        
        switch ($action) {
            case 'list':
                $limit = (int)($_GET['limit'] ?? 50);
                $offset = (int)($_GET['offset'] ?? 0);
                
                $query = "SELECT * FROM scan_history WHERE user_id = ? ORDER BY started_at DESC LIMIT ? OFFSET ?";
                $params = [$user['id'], $limit, $offset];
                
                if ($this->auth->hasRole('admin')) {
                    $query = "SELECT sh.*, u.username FROM scan_history sh 
                              LEFT JOIN users u ON sh.user_id = u.id 
                              ORDER BY sh.started_at DESC LIMIT ? OFFSET ?";
                    $params = [$limit, $offset];
                }
                
                $history = $this->db->fetchAll($query, $params);
                
                return $this->success(['history' => $history]);
            
            case 'delete':
                $scanId = $_GET['id'] ?? 0;
                
                $this->db->query(
                    "DELETE FROM scan_history WHERE id = ? AND user_id = ?",
                    [$scanId, $user['id']]
                );
                
                return $this->success(['message' => 'Scan deleted']);
            
            default:
                return $this->error('Invalid history action', 404);
        }
    }
    
    /**
     * Handle export endpoints
     */
    private function handleExport($action) {
        if (!$this->auth->isAuthenticated()) {
            return $this->error('Authentication required', 401);
        }
        
        $scanId = $_GET['id'] ?? 0;
        $format = $action; // pdf, json, csv
        
        $user = $this->auth->getCurrentUser();
        
        // Get scan data
        $scan = $this->db->fetchOne(
            "SELECT * FROM scan_history WHERE id = ?",
            [$scanId]
        );
        
        if (!$scan) {
            return $this->error('Scan not found', 404);
        }
        
        // Check permission
        if ($scan['user_id'] != $user['id'] && !$this->auth->hasRole('admin')) {
            return $this->error('Access denied', 403);
        }
        
        // Get results
        $results = $this->db->fetchAll(
            "SELECT * FROM scan_results WHERE scan_id = ? ORDER BY port ASC",
            [$scanId]
        );
        
        $exporter = new ExportManager();
        
        try {
            switch ($format) {
                case 'json':
                    $file = $exporter->exportJSON($scan, $results);
                    break;
                
                case 'csv':
                    $file = $exporter->exportCSV($scan, $results);
                    break;
                
                case 'pdf':
                    $file = $exporter->exportPDF($scan, $results);
                    break;
                
                default:
                    return $this->error('Invalid export format', 400);
            }
            
            $this->auth->logAudit($user['id'], 'export_' . $format, $scan['target']);
            
            return $this->success(['file' => $file, 'url' => BASE_URL . 'exports/' . basename($file)]);
        } catch (Exception $e) {
            return $this->error('Export failed: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Handle user endpoints
     */
    private function handleUser($action) {
        if (!$this->auth->isAuthenticated()) {
            return $this->error('Authentication required', 401);
        }
        
        switch ($action) {
            case 'profile':
                return $this->success(['user' => $this->auth->getCurrentUser()]);
            
            case 'stats':
                $user = $this->auth->getCurrentUser();
                
                $stats = $this->db->fetchOne(
                    "SELECT 
                        COUNT(*) as total_scans,
                        SUM(CASE WHEN scan_status = 'completed' THEN 1 ELSE 0 END) as completed_scans,
                        SUM(open_ports) as total_open_ports,
                        AVG(duration) as avg_duration
                     FROM scan_history 
                     WHERE user_id = ?",
                    [$user['id']]
                );
                
                return $this->success(['stats' => $stats]);
            
            default:
                return $this->error('Invalid user action', 404);
        }
    }
    
    /**
     * Handle admin endpoints
     */
    private function handleAdmin($action) {
        // Require authentication and admin role
        if (!$this->auth->isAuthenticated()) {
            return $this->error('Authentication required', 401);
        }
        
        if (!$this->auth->hasRole('admin')) {
            return $this->error('Admin access required', 403);
        }
        
        switch ($action) {
            case 'stats':
                return $this->getAdminStats();
            
            case 'users':
                return $this->getUsers();
            
            case 'user/update':
                return $this->updateUser();
            
            case 'user/reset-password':
                return $this->resetUserPassword();
            
            case 'scans':
                return $this->getAllScans();
            
            case 'scan/delete':
                return $this->deleteScan();
            
            case 'audit-logs':
                return $this->getAuditLogs();
            
            case 'settings':
                if ($this->method === 'GET') {
                    return $this->getSettings();
                } else {
                    return $this->updateSettings();
                }
            
            default:
                return $this->error('Invalid admin action', 404);
        }
    }
    
    /**
     * Get admin statistics
     */
    private function getAdminStats() {
        $stats = [];
        
        // Total users
        $stats['total_users'] = $this->db->fetchOne("SELECT COUNT(*) as count FROM users")['count'];
        
        // Total scans
        $stats['total_scans'] = $this->db->fetchOne("SELECT COUNT(*) as count FROM scan_history")['count'];
        
        // Total open ports found
        $stats['total_open_ports'] = $this->db->fetchOne("SELECT SUM(open_ports) as count FROM scan_history")['count'] ?? 0;
        
        // Active sessions
        $stats['active_sessions'] = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM sessions WHERE expires_at > NOW()"
        )['count'];
        
        return $this->success($stats);
    }
    
    /**
     * Get all users with filters
     */
    private function getUsers() {
        $role = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $sql = "SELECT id, username, email, full_name, role, status, created_at, last_login FROM users WHERE 1=1";
        $params = [];
        
        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        if ($search) {
            $sql .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $users = $this->db->fetchAll($sql, $params);
        
        return $this->success(['users' => $users]);
    }
    
    /**
     * Update user role or status
     */
    private function updateUser() {
        if ($this->method !== 'PUT' && $this->method !== 'POST') {
            return $this->error('Method not allowed', 405);
        }
        
        $data = $this->getInput();
        $userId = $data['user_id'] ?? 0;
        $role = $data['role'] ?? null;
        $status = $data['status'] ?? null;
        
        if (!$userId) {
            return $this->error('User ID required', 400);
        }
        
        // Prevent self-modification
        $currentUser = $this->auth->getCurrentUser();
        if ($userId == $currentUser['id']) {
            return $this->error('Cannot modify your own account', 400);
        }
        
        $updates = [];
        $params = [];
        
        if ($role && in_array($role, ['admin', 'analyst', 'user'])) {
            $updates[] = "role = ?";
            $params[] = $role;
        }
        
        if ($status && in_array($status, ['active', 'inactive', 'suspended'])) {
            $updates[] = "status = ?";
            $params[] = $status;
        }
        
        if (empty($updates)) {
            return $this->error('No valid updates provided', 400);
        }
        
        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $this->db->query($sql, $params);
        
        $this->auth->logAudit($currentUser['id'], 'user_updated', 'User ID: ' . $userId, json_encode($data));
        
        return $this->success(['message' => 'User updated successfully']);
    }
    
    /**
     * Reset user password (admin function)
     */
    private function resetUserPassword() {
        if ($this->method !== 'POST') {
            return $this->error('Method not allowed', 405);
        }
        
        $data = $this->getInput();
        $userId = $data['user_id'] ?? 0;
        $newPassword = $data['password'] ?? '';
        
        if (!$userId || !$newPassword) {
            return $this->error('User ID and password required', 400);
        }
        
        if (strlen($newPassword) < 8) {
            return $this->error('Password must be at least 8 characters', 400);
        }
        
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        
        $this->db->query("UPDATE users SET password_hash = ? WHERE id = ?", [$hash, $userId]);
        
        $currentUser = $this->auth->getCurrentUser();
        $this->auth->logAudit($currentUser['id'], 'password_reset', 'User ID: ' . $userId);
        
        return $this->success(['message' => 'Password reset successfully']);
    }
    
    /**
     * Get all scans with filters
     */
    private function getAllScans() {
        $userId = $_GET['user_id'] ?? '';
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        $limit = (int)($_GET['limit'] ?? 100);
        
        $sql = "SELECT sh.*, u.username 
                FROM scan_history sh 
                LEFT JOIN users u ON sh.user_id = u.id 
                WHERE 1=1";
        $params = [];
        
        if ($userId) {
            $sql .= " AND sh.user_id = ?";
            $params[] = $userId;
        }
        
        if ($status) {
            $sql .= " AND sh.scan_status = ?";
            $params[] = $status;
        }
        
        if ($search) {
            $sql .= " AND sh.target LIKE ?";
            $params[] = '%' . $search . '%';
        }
        
        $sql .= " ORDER BY sh.started_at DESC LIMIT ?";
        $params[] = $limit;
        
        $scans = $this->db->fetchAll($sql, $params);
        
        return $this->success(['scans' => $scans]);
    }
    
    /**
     * Delete any scan (admin function)
     */
    private function deleteScan() {
        if ($this->method !== 'DELETE' && $this->method !== 'POST') {
            return $this->error('Method not allowed', 405);
        }
        
        $scanId = $_GET['id'] ?? 0;
        
        if (!$scanId) {
            return $this->error('Scan ID required', 400);
        }
        
        $this->db->query("DELETE FROM scan_history WHERE id = ?", [$scanId]);
        
        $currentUser = $this->auth->getCurrentUser();
        $this->auth->logAudit($currentUser['id'], 'scan_deleted', 'Scan ID: ' . $scanId);
        
        return $this->success(['message' => 'Scan deleted successfully']);
    }
    
    /**
     * Get audit logs with filters
     */
    private function getAuditLogs() {
        $action = $_GET['action'] ?? '';
        $search = $_GET['search'] ?? '';
        $date = $_GET['date'] ?? '';
        $limit = (int)($_GET['limit'] ?? 100);
        
        $sql = "SELECT al.*, u.username 
                FROM audit_logs al 
                LEFT JOIN users u ON al.user_id = u.id 
                WHERE 1=1";
        $params = [];
        
        if ($action) {
            $sql .= " AND al.action = ?";
            $params[] = $action;
        }
        
        if ($search) {
            $sql .= " AND (al.target LIKE ? OR al.details LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($date) {
            $sql .= " AND DATE(al.created_at) = ?";
            $params[] = $date;
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $logs = $this->db->fetchAll($sql, $params);
        
        return $this->success(['logs' => $logs]);
    }
    
    /**
     * Get current settings
     */
    private function getSettings() {
        $settings = [
            'max_scan_rate' => MAX_SCAN_RATE,
            'session_timeout' => SESSION_TIMEOUT,
            'default_timeout' => DEFAULT_TIMEOUT,
            'max_ports_per_scan' => MAX_PORTS_PER_SCAN
        ];
        
        return $this->success($settings);
    }
    
    /**
     * Update settings (writes to config file)
     */
    private function updateSettings() {
        if ($this->method !== 'POST' && $this->method !== 'PUT') {
            return $this->error('Method not allowed', 405);
        }
        
        $data = $this->getInput();
        
        // Note: In a real app, you'd store these in database or write to config
        // For now, return success (settings are defined in config.php)
        
        $currentUser = $this->auth->getCurrentUser();
        $this->auth->logAudit($currentUser['id'], 'settings_updated', null, json_encode($data));
        
        return $this->success([
            'message' => 'Settings updated successfully',
            'note' => 'Note: To persist changes, update config/config.php manually'
        ]);
    }
    
    /**
     * Get JSON input
     */
    private function getInput() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }
    
    /**
     * Success response
     */
    private function success($data, $code = 200) {
        http_response_code($code);
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        exit;
    }
    
    /**
     * Error response
     */
    private function error($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        exit;
    }
}

// Initialize and handle request
$api = new API();
$api->handleRequest();
