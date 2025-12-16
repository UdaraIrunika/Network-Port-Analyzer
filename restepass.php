<?php
/**
 * Temporary Password Reset Utility
 * Use only for emergency admin resets, then delete this file.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/backend/Database.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($username === '' || $password === '' || $confirm === '') {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        try {
            $db = Database::getInstance();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->query('UPDATE users SET password_hash = ? WHERE username = ?', [$hash, $username]);
            $message = 'Password reset for user: ' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        } catch (Exception $e) {
            $error = 'Error resetting password. Check logs.';
            error_log('restepass.php error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password (Temporary Tool)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .wrap { max-width: 420px; margin: 60px auto; background: #fff; border: 1px solid #ddd; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 24px; }
        h1 { margin-top: 0; font-size: 20px; }
        .alert { padding: 10px 12px; border-radius: 4px; margin-bottom: 12px; }
        .alert.error { background: #fdecea; color: #b71c1c; border: 1px solid #f5c6cb; }
        .alert.success { background: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }
        label { display: block; margin: 10px 0 4px; font-weight: 600; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { margin-top: 14px; width: 100%; padding: 10px; background: #1976d2; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
        button:hover { background: #0f5ca8; }
        .note { margin-top: 14px; font-size: 12px; color: #555; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>Reset Password</h1>
        <p class="note">Emergency use only. Delete this file after resetting the account.</p>
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
            <div class="alert success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form method="post">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>

            <label for="password">New Password</label>
            <input type="password" id="password" name="password" required>

            <label for="confirm">Confirm Password</label>
            <input type="password" id="confirm" name="confirm" required>

            <button type="submit">Reset Password</button>
        </form>
    </div>
</body>
</html>
