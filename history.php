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
    <title>Scan History - Network Port Analyzer</title>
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
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="history.php" class="nav-link active">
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
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-history"></i> Scan History</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="results-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Target</th>
                                <th>Mode</th>
                                <th>Status</th>
                                <th>Open Ports</th>
                                <th>Started</th>
                                <th>Duration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody">
                            <tr>
                                <td colspan="8" class="text-center">Loading...</td>
                            </tr>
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
    <script src="assets/js/history.js"></script>
</body>
</html>
