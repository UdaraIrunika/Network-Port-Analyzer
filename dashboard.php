<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/backend/AuthManager.php';

$auth = new AuthManager();
if (!$auth->isAuthenticated()) {
    header('Location: index.php');
    exit;
}
$currentUser = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Network Port Analyzer</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-brand">
            <i class="fas fa-shield-alt"></i>
            <span>Network Port Analyzer</span>
        </div>
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="history.php" class="nav-link">
                <i class="fas fa-history"></i> History
            </a>
            <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="admin.php" class="nav-link">
                <i class="fas fa-cog"></i> Admin
            </a>
            <?php endif; ?>
            <div class="nav-user">
                <i class="fas fa-user-circle"></i>
                <span id="username"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                <button id="logoutBtn" class="btn btn-sm btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <!-- Stats Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #3498db;">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div class="stat-content">
                    <h3 id="totalScans">0</h3>
                    <p>Total Scans</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #2ecc71;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3 id="completedScans">0</h3>
                    <p>Completed</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #e74c3c;">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-content">
                    <h3 id="openPorts">0</h3>
                    <p>Open Ports Found</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #f39c12;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3 id="avgDuration">0s</h3>
                    <p>Avg Duration</p>
                </div>
            </div>
        </div>
        
        <!-- Scan Form -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-search"></i> New Port Scan</h2>
            </div>
            <div class="card-body">
                <form id="scanForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="target">
                                <i class="fas fa-bullseye"></i> Target (IP Address or Domain)
                            </label>
                            <input type="text" id="target" name="target" 
                                   placeholder="e.g., 192.168.1.1 or example.com" 
                                   required>
                            <small>Enter the IP address or domain name to scan</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="scanMode">
                                <i class="fas fa-layer-group"></i> Scan Mode
                            </label>
                            <select id="scanMode" name="mode">
                                <option value="quick">Quick Scan (Common Ports)</option>
                                <option value="standard">Standard Scan (Top 100 Ports)</option>
                                <option value="full">Full Scan (Custom Range)</option>
                            </select>
                        </div>
                        
                        <div class="form-group" id="portRangeGroup" style="display: none;">
                            <label for="portRange">
                                <i class="fas fa-list-ol"></i> Custom Port Range
                            </label>
                            <input type="text" id="portRange" name="port_range" 
                                   placeholder="e.g., 1-100,443,8080-8090">
                            <small>Format: 1-100,443,8080-8090 (max 1000 ports)</small>
                        </div>
                    </div>
                    
                    <div class="disclaimer-box">
                        <input type="checkbox" id="acceptTerms" required>
                        <label for="acceptTerms">
                            I confirm that I have authorization to scan this target and understand that unauthorized scanning may be illegal.
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg" id="startScanBtn">
                            <i class="fas fa-play"></i> Start Scan
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" id="stopScanBtn" style="display: none;">
                            <i class="fas fa-stop"></i> Stop Scan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Scan Progress -->
        <div class="card" id="scanProgress" style="display: none;">
            <div class="card-header">
                <h2><i class="fas fa-spinner fa-spin"></i> Scanning in Progress</h2>
            </div>
            <div class="card-body">
                <div class="progress-info">
                    <p><strong>Target:</strong> <span id="progressTarget">-</span></p>
                    <p><strong>Mode:</strong> <span id="progressMode">-</span></p>
                    <p><strong>Status:</strong> <span id="progressStatus">Initializing...</span></p>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar" id="progressBar">
                        <span id="progressText">0%</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Results -->
        <div class="card" id="resultsCard" style="display: none;">
            <div class="card-header">
                <h2><i class="fas fa-chart-line"></i> Scan Results</h2>
                <div class="card-actions">
                    <button class="btn btn-sm btn-success" onclick="exportResults('json')">
                        <i class="fas fa-file-code"></i> JSON
                    </button>
                    <button class="btn btn-sm btn-success" onclick="exportResults('csv')">
                        <i class="fas fa-file-csv"></i> CSV
                    </button>
                    <button class="btn btn-sm btn-success" onclick="exportResults('pdf')">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <!-- Summary -->
                <div class="results-summary" id="resultsSummary"></div>
                
                <!-- Results Table -->
                <div class="table-container">
                    <table class="results-table" id="resultsTable">
                        <thead>
                            <tr>
                                <th>Port</th>
                                <th>Protocol</th>
                                <th>Status</th>
                                <th>Service</th>
                                <th>Version</th>
                                <th>Risk Level</th>
                                <th>Response Time</th>
                            </tr>
                        </thead>
                        <tbody id="resultsTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Network Port Analyzer v1.0.0 | For Authorized Security Testing Only</p>
    </footer>
    
    <script src="assets/js/darkmode.js"></script>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
