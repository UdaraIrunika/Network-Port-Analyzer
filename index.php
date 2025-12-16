<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Port Analyzer - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <i class="fas fa-shield-alt"></i>
                <h1>Network Port Analyzer</h1>
                <p>Authorized Security Testing Only</p>
            </div>
            
            <div class="disclaimer">
                <i class="fas fa-exclamation-triangle"></i>
                <p><strong>Legal Notice:</strong> This tool is for authorized security testing only. Unauthorized port scanning may be illegal in your jurisdiction.</p>
            </div>
            
            <form id="loginForm" class="auth-form">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username or Email
                    </label>
                    <input type="text" id="username" name="username" required autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </div>
                
                <div class="form-footer">
                    <p><a href="restepass.php">Forgot password?</a></p>
                </div>
                
                <div id="loginError" class="error-message" style="display: none;"></div>
                <div id="loginSuccess" class="success-message" style="display: none;"></div>
            </form>
            
            <div class="demo-credentials">
                <p><strong>Demo Credentials:</strong></p>
                <p>Username: <code>admin</code> | Password: <code>Admin@123</code></p>
                <p>Username: <code>testuser</code> | Password: <code>Test@123</code></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/darkmode.js"></script>
    <script src="assets/js/auth.js"></script>
</body>
</html>
