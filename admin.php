<?php
/**
 * Admin Panel
 * Manage Users, Scans, Audit Logs, Settings
 * For Authorized Administrators Only
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/backend/AuthManager.php';

$auth = new AuthManager();

// Check authentication and admin role
if (!$auth->isAuthenticated()) {
    header('Location: index.php');
    exit;
}

$user = $auth->getCurrentUser();
if ($user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Network Port Analyzer</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .admin-header { 
            background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%); 
            color: white; 
            padding: 35px; 
            border-radius: 16px; 
            margin-bottom: 30px;
            box-shadow: 0 10px 25px rgba(14, 165, 233, 0.35);
        }
        .admin-header h1 { margin: 0; font-size: 32px; font-weight: 700; }
        .admin-header p { margin: 12px 0 0; opacity: 0.95; font-size: 16px; }
        
        .tabs { 
            display: flex; 
            gap: 8px; 
            margin-bottom: 24px; 
            border-bottom: 2px solid #e2e8f0; 
            background: white;
            padding: 8px;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .tab-button { 
            background: transparent; 
            border: none; 
            padding: 14px 24px; 
            font-size: 15px; 
            cursor: pointer; 
            color: #64748b; 
            font-weight: 600; 
            transition: all 0.3s ease; 
            position: relative;
            border-radius: 8px;
        }
        .tab-button:hover { 
            color: #0ea5e9; 
            background: #f0f9ff;
        }
        .tab-button.active { 
            color: #0ea5e9; 
            background: #e0f2fe;
        }
        .tab-button.active::after { 
            content: ''; 
            position: absolute; 
            bottom: -10px; 
            left: 0; 
            right: 0; 
            height: 3px; 
            background: #0ea5e9;
            border-radius: 3px 3px 0 0;
        }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.4s ease; }
        
        @keyframes fadeIn { 
            from { opacity: 0; transform: translateY(15px); } 
            to { opacity: 1; transform: translateY(0); } 
        }
        
        .card { 
            background: white; 
            border-radius: 12px; 
            padding: 28px; 
            margin-bottom: 24px; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
            border: 1px solid #f1f5f9;
        }
        .card h2 { 
            margin: 0 0 24px; 
            font-size: 22px; 
            color: #1e293b; 
            font-weight: 700;
        }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); 
            gap: 24px; 
            margin-bottom: 32px; 
        }
        .stat-card { 
            background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%); 
            color: white; 
            padding: 28px; 
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.4);
        }
        .stat-card h3 { 
            margin: 0; 
            font-size: 13px; 
            opacity: 0.9; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            font-weight: 600;
        }
        .stat-card .value { 
            font-size: 36px; 
            font-weight: 800; 
            margin: 12px 0; 
        }
        .stat-card .icon { 
            font-size: 42px; 
            opacity: 0.25; 
            float: right; 
        }
        
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        .data-table th { 
            background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%); 
            padding: 14px 16px; 
            text-align: left; 
            font-weight: 600; 
            color: white; 
            border: none;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .data-table th:first-child { border-radius: 8px 0 0 0; }
        .data-table th:last-child { border-radius: 0 8px 0 0; }
        .data-table td { 
            padding: 14px 16px; 
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
        }
        .data-table tbody tr { transition: all 0.2s ease; }
        .data-table tbody tr:hover { 
            background: #f8fafc; 
            transform: scale(1.005);
        }
        
        .badge { 
            display: inline-block; 
            padding: 5px 12px; 
            border-radius: 6px; 
            font-size: 12px; 
            font-weight: 600; 
        }
        .badge-admin { background: #f43f5e; color: white; }
        .badge-analyst { background: #0ea5e9; color: white; }
        .badge-user { background: #10b981; color: white; }
        .badge-active { background: #10b981; color: white; }
        .badge-inactive { background: #94a3b8; color: white; }
        .badge-suspended { background: #ef4444; color: white; }
        
        .action-buttons { display: flex; gap: 6px; }
        .btn-small { 
            padding: 7px 14px; 
            font-size: 13px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            font-weight: 600;
        }
        .btn-edit { background: #0ea5e9; color: white; }
        .btn-edit:hover { background: #0284c7; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3); }
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); }
        .btn-reset { background: #f59e0b; color: white; }
        .btn-reset:hover { background: #d97706; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3); }
        
        .filters { 
            display: flex; 
            gap: 16px; 
            margin-bottom: 24px; 
            flex-wrap: wrap; 
        }
        .filters input, .filters select { 
            padding: 11px 14px; 
            border: 2px solid #e2e8f0; 
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .filters input:focus, .filters select:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        
        .form-group { margin-bottom: 24px; }
        .form-group label { 
            display: block; 
            margin-bottom: 10px; 
            font-weight: 600; 
            color: #1e293b; 
            font-size: 15px;
        }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 11px 14px; 
            border: 2px solid #e2e8f0; 
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            right: 0; 
            bottom: 0; 
            background: rgba(0,0,0,0.6); 
            z-index: 1000; 
            align-items: center; 
            justify-content: center;
            backdrop-filter: blur(4px);
        }
        .modal.active { display: flex; }
        .modal-content { 
            background: white; 
            padding: 32px; 
            border-radius: 16px; 
            max-width: 520px; 
            width: 90%; 
            max-height: 90vh; 
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .modal-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 24px; 
        }
        .modal-header h3 { 
            margin: 0; 
            font-size: 22px;
            color: #1e293b;
            font-weight: 700;
        }
        .close-modal { 
            background: none; 
            border: none; 
            font-size: 28px; 
            cursor: pointer; 
            color: #94a3b8;
            transition: color 0.3s ease;
        }
        .close-modal:hover { color: #1e293b; }
        
        .log-entry { 
            padding: 12px; 
            background: #f0f9ff; 
            border-left: 4px solid #0ea5e9; 
            margin-bottom: 12px; 
            font-family: 'Courier New', monospace; 
            font-size: 13px;
            border-radius: 6px;
        }
        .log-entry.error { border-color: #ef4444; background: #fef2f2; }
        .log-entry.warning { border-color: #f59e0b; background: #fffbeb; }
        
        .empty-state { 
            text-align: center; 
            padding: 80px 20px; 
            color: #94a3b8; 
        }
        .empty-state i { 
            font-size: 72px; 
            margin-bottom: 24px; 
            opacity: 0.3; 
        }
        
        .btn-logout {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-logout:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-shield-alt"></i>
                Network Port Analyzer
            </div>
            <div class="nav-menu">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="history.php"><i class="fas fa-history"></i> History</a>
                <a href="admin.php" class="active"><i class="fas fa-cog"></i> Admin</a>
                <div class="nav-user">
                    <i class="fas fa-user-shield"></i>
                    <span><?php echo htmlspecialchars($user['username']); ?></span>
                    <button id="logoutBtn" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-tools"></i> System Administration</h1>
            <p>Manage users, scans, audit logs, and system settings</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <i class="fas fa-users icon"></i>
                <h3>Total Users</h3>
                <div class="value" id="statUsers">-</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-radar icon"></i>
                <h3>Total Scans</h3>
                <div class="value" id="statScans">-</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-folder-open icon"></i>
                <h3>Open Ports Found</h3>
                <div class="value" id="statOpenPorts">-</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock icon"></i>
                <h3>Active Sessions</h3>
                <div class="value" id="statSessions">-</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-button active" data-tab="users"><i class="fas fa-users"></i> Users</button>
            <button class="tab-button" data-tab="scans"><i class="fas fa-radar"></i> All Scans</button>
            <button class="tab-button" data-tab="audit"><i class="fas fa-clipboard-list"></i> Audit Logs</button>
            <button class="tab-button" data-tab="settings"><i class="fas fa-cog"></i> Settings</button>
            <button class="tab-button" data-tab="system"><i class="fas fa-server"></i> System Info</button>
        </div>

        <!-- Users Tab -->
        <div class="tab-content active" id="tab-users">
            <div class="card">
                <h2>User Management</h2>
                <div class="filters">
                    <input type="text" id="userSearch" placeholder="Search users..." style="flex: 1;">
                    <select id="roleFilter">
                        <option value="">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="analyst">Analyst</option>
                        <option value="user">User</option>
                    </select>
                    <select id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <tr><td colspan="8" style="text-align: center;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Scans Tab -->
        <div class="tab-content" id="tab-scans">
            <div class="card">
                <h2>All Scans</h2>
                <div class="filters">
                    <input type="text" id="scanSearch" placeholder="Search target..." style="flex: 1;">
                    <select id="scanUserFilter">
                        <option value="">All Users</option>
                    </select>
                    <select id="scanStatusFilter">
                        <option value="">All Status</option>
                        <option value="completed">Completed</option>
                        <option value="running">Running</option>
                        <option value="failed">Failed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Target</th>
                                <th>Mode</th>
                                <th>Status</th>
                                <th>Open Ports</th>
                                <th>Started</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="scansTableBody">
                            <tr><td colspan="9" style="text-align: center;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Audit Logs Tab -->
        <div class="tab-content" id="tab-audit">
            <div class="card">
                <h2>Audit Logs</h2>
                <div class="filters">
                    <input type="text" id="auditSearch" placeholder="Search logs..." style="flex: 1;">
                    <select id="auditActionFilter">
                        <option value="">All Actions</option>
                        <option value="login">Login</option>
                        <option value="logout">Logout</option>
                        <option value="scan_started">Scan Started</option>
                        <option value="scan_completed">Scan Completed</option>
                        <option value="user_created">User Created</option>
                        <option value="user_updated">User Updated</option>
                    </select>
                    <input type="date" id="auditDateFilter">
                </div>
                <div id="auditLogsContainer" style="max-height: 600px; overflow-y: auto;">
                    <p style="text-align: center; color: #999;">Loading audit logs...</p>
                </div>
            </div>
        </div>

        <!-- Settings Tab -->
        <div class="tab-content" id="tab-settings">
            <div class="card">
                <h2>System Settings</h2>
                <form id="settingsForm">
                    <div class="form-group">
                        <label>Max Scans Per Hour (Rate Limit)</label>
                        <input type="number" id="maxScanRate" min="1" max="100" value="10">
                        <small style="color: #666;">Maximum number of scans a user can perform per hour</small>
                    </div>
                    <div class="form-group">
                        <label>Session Timeout (seconds)</label>
                        <input type="number" id="sessionTimeout" min="300" max="86400" value="3600">
                        <small style="color: #666;">Idle time before user is logged out (3600 = 1 hour)</small>
                    </div>
                    <div class="form-group">
                        <label>Default Socket Timeout (seconds)</label>
                        <input type="number" id="socketTimeout" min="1" max="30" value="2">
                        <small style="color: #666;">Timeout for port connection attempts</small>
                    </div>
                    <div class="form-group">
                        <label>Max Ports Per Scan</label>
                        <input type="number" id="maxPorts" min="1" max="65535" value="1000">
                        <small style="color: #666;">Maximum number of ports allowed in a single scan</small>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </form>
            </div>
        </div>

        <!-- System Info Tab -->
        <div class="tab-content" id="tab-system">
            <div class="card">
                <h2>System Information</h2>
                <table class="data-table">
                    <tr>
                        <th>Property</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td>Application Version</td>
                        <td><?php echo APP_VERSION; ?></td>
                    </tr>
                    <tr>
                        <td>PHP Version</td>
                        <td><?php echo phpversion(); ?></td>
                    </tr>
                    <tr>
                        <td>Server Software</td>
                        <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                    </tr>
                    <tr>
                        <td>Database</td>
                        <td><?php echo DB_NAME; ?> @ <?php echo DB_HOST; ?></td>
                    </tr>
                    <tr>
                        <td>Base URL</td>
                        <td><?php echo BASE_URL; ?></td>
                    </tr>
                    <tr>
                        <td>Timezone</td>
                        <td><?php echo date_default_timezone_get(); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="card">
                <h2>Error Logs</h2>
                <button class="btn btn-primary" onclick="downloadLogs()">
                    <i class="fas fa-download"></i> Download Error Log
                </button>
                <div id="errorLogsPreview" style="margin-top: 20px; max-height: 400px; overflow-y: auto; background: #f5f5f5; padding: 15px; border-radius: 4px; font-family: monospace; font-size: 12px;">
                    <p style="color: #999;">Click download to view logs</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal" id="editUserModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User</h3>
                <button class="close-modal" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form id="editUserForm">
                <input type="hidden" id="editUserId">
                <div class="form-group">
                    <label>Role</label>
                    <select id="editUserRole">
                        <option value="user">User</option>
                        <option value="analyst">Analyst</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="editUserStatus">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal" id="resetPasswordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reset User Password</h3>
                <button class="close-modal" onclick="closeModal('resetPasswordModal')">&times;</button>
            </div>
            <form id="resetPasswordForm">
                <input type="hidden" id="resetUserId">
                <p>Username: <strong id="resetUsername"></strong></p>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" id="newPassword" required minlength="8">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" id="confirmPassword" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        </div>
    </div>

    <script src="assets/js/darkmode.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>
