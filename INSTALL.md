# Network Port Analyzer - Installation Guide

## 🚀 Quick Start (5 Minutes)

### Prerequisites Check
- ✅ XAMPP/WAMP/LAMP installed
- ✅ PHP 7.4+ (check: `php -v`)
- ✅ MySQL 5.7+ running
- ✅ Apache with mod_rewrite enabled

### Installation Steps

1. **Extract Project**
   - Place in: `C:\xampp\htdocs\ALL_PROJECTS\network port analyzer\`
   - Or your custom htdocs path

2. **Import Database**
   ```bash
   # Option A: Command line
   mysql -u root -p < database/schema.sql
   
   # Option B: phpMyAdmin
   # - Open http://localhost/phpmyadmin
   # - Import database/schema.sql
   ```

3. **Configure Application**
   - Open `config/config.php`
   - Verify database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'network_port_analyzer');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   ```

4. **Create Directories** (auto-created if missing)
   ```bash
   mkdir exports logs
   ```

5. **Access Application**
   - URL: `http://localhost/ALL_PROJECTS/network%20port%20analyzer/`
   - Login: `admin` / `Admin@123`

---

## 📋 Detailed Installation

### Step 1: System Requirements

#### Minimum Requirements
- **OS**: Windows 10, Linux (Ubuntu 18.04+), macOS 10.14+
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or MariaDB 10.3+
- **Apache**: 2.4+
- **RAM**: 512MB minimum (1GB recommended)
- **Disk**: 100MB free space

#### Required PHP Extensions
Check with `php -m`:
- pdo_mysql
- mysqli
- json
- sockets (for port scanning)
- session
- mbstring

#### Apache Modules
Check with `apache2ctl -M` or `httpd -M`:
- mod_rewrite (URL rewriting)
- mod_headers (security headers)

---

### Step 2: Download & Extract

#### Option A: Direct Placement
```bash
# Windows
cd C:\xampp\htdocs\ALL_PROJECTS
# Extract "network port analyzer" folder here

# Linux/Mac
cd /var/www/html/ALL_PROJECTS
# Extract "network port analyzer" folder here
```

#### Option B: Git Clone (if version controlled)
```bash
cd C:\xampp\htdocs\ALL_PROJECTS
git clone <repository-url> "network port analyzer"
```

#### Verify Structure
```
network port analyzer/
├── backend/
│   ├── api.php
│   ├── AuthManager.php
│   ├── Database.php
│   ├── ExportManager.php
│   └── PortScanner.php
├── config/
│   └── config.php
├── database/
│   └── schema.sql
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       ├── auth.js
│       ├── dashboard.js
│       └── history.js
├── exports/ (create if missing)
├── logs/ (create if missing)
├── index.php
├── dashboard.php
├── history.php
├── .htaccess
└── README.md
```

---

### Step 3: Database Setup

#### Method 1: MySQL Command Line
```bash
# Login to MySQL
mysql -u root -p

# Run these commands:
CREATE DATABASE network_port_analyzer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE network_port_analyzer;
SOURCE path/to/database/schema.sql;
EXIT;
```

#### Method 2: phpMyAdmin
1. Open http://localhost/phpmyadmin
2. Click "New" to create database
3. Name: `network_port_analyzer`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Import" tab
6. Choose `database/schema.sql`
7. Click "Go"

#### Method 3: MySQL Workbench
1. Connect to localhost
2. File → Run SQL Script
3. Select `database/schema.sql`
4. Execute

#### Verify Database
```sql
USE network_port_analyzer;
SHOW TABLES;
-- Should show: users, scan_history, scan_results, rate_limits, sessions, audit_logs

SELECT * FROM users;
-- Should show: admin and testuser accounts
```

---

### Step 4: Configuration

#### Edit `config/config.php`

1. **Database Configuration**
```php
// Update if using custom database name or credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'network_port_analyzer');
define('DB_USER', 'root');
define('DB_PASS', ''); // Change in production!
```

2. **Base URL Configuration**
```php
// Update based on your installation path
define('BASE_URL', 'http://localhost/ALL_PROJECTS/network%20port%20analyzer/');

// Examples for different setups:
// XAMPP default: http://localhost/network%20port%20analyzer/
// Custom domain: http://portscanner.local/
// Subdomain: http://scanner.yourdomain.com/
```

3. **Security Settings** (optional adjustments)
```php
// Increase for more concurrent scans
define('MAX_SCAN_RATE', 10); // Scans per hour

// Adjust socket timeout for slow networks
define('DEFAULT_TIMEOUT', 2); // Seconds

// Modify session timeout
define('SESSION_TIMEOUT', 3600); // 1 hour
```

4. **Error Reporting**
```php
// Development: Keep enabled
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Production: Disable (after testing)
// error_reporting(0);
// ini_set('display_errors', 0);
```

---

### Step 5: Apache Configuration

#### Check mod_rewrite
```bash
# Windows (XAMPP)
httpd -M | findstr rewrite

# Linux
apache2ctl -M | grep rewrite

# Should show: rewrite_module (shared)
```

#### Enable mod_rewrite (if not enabled)

**Windows (XAMPP)**:
1. Open `C:\xampp\apache\conf\httpd.conf`
2. Find and uncomment:
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
3. Find all `AllowOverride None` and change to:
   ```apache
   AllowOverride All
   ```
4. Restart Apache

**Linux (Ubuntu/Debian)**:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

**Linux (CentOS/RHEL)**:
```bash
sudo vi /etc/httpd/conf/httpd.conf
# Change AllowOverride None to AllowOverride All
sudo systemctl restart httpd
```

#### Verify .htaccess Working
1. Create test file: `test.txt` with content: "Test"
2. Add to `.htaccess`:
   ```apache
   <Files "test.txt">
       Order allow,deny
       Deny from all
   </Files>
   ```
3. Try accessing: `http://localhost/.../test.txt`
4. Should get 403 Forbidden (working!)
5. Remove test directives

---

### Step 6: Permissions & Directories

#### Create Required Directories
```bash
# Windows (PowerShell)
New-Item -ItemType Directory -Path "exports", "logs" -Force

# Linux/Mac
mkdir -p exports logs
chmod 755 exports logs
```

#### Set Permissions (Linux/Mac only)
```bash
# Make writable by Apache
sudo chown -R www-data:www-data exports logs

# Or if using different user
sudo chown -R apache:apache exports logs

# Verify
ls -la
# Should show: drwxr-xr-x www-data www-data exports/
```

#### Windows Permissions
- Right-click `exports` folder
- Properties → Security
- Ensure "Users" have Write permissions
- Apply to subfolders

---

### Step 7: Testing Installation

#### 1. Access Application
Open browser: `http://localhost/ALL_PROJECTS/network%20port%20analyzer/`

Expected: Login page with legal disclaimer

#### 2. Test Login
- Username: `admin`
- Password: `Admin@123`

Expected: Redirect to dashboard

#### 3. Test Quick Scan
- Target: `127.0.0.1`
- Mode: Quick Scan
- Accept terms
- Click "Start Scan"

Expected: Scan completes, shows open ports (if any)

#### 4. Test Export
- After scan completes
- Click "JSON" export button

Expected: JSON file downloads

#### 5. Test History
- Click "History" in navigation

Expected: Shows previous scan

---

## 🔧 Troubleshooting

### Problem: "Database connection failed"

**Solution**:
```bash
# Check MySQL running
# Windows
net start mysql

# Linux
sudo systemctl start mysql

# Verify credentials in config.php
# Test connection:
php -r "new PDO('mysql:host=localhost;dbname=network_port_analyzer', 'root', '');"
```

---

### Problem: "404 Not Found" on API calls

**Solution**:
1. Check `.htaccess` exists in root folder
2. Verify mod_rewrite enabled:
   ```bash
   # Windows
   httpd -M | findstr rewrite
   
   # Linux
   apache2ctl -M | grep rewrite
   ```
3. Check Apache config allows `.htaccess`:
   ```apache
   AllowOverride All
   ```
4. Restart Apache

---

### Problem: "Permission denied" when exporting

**Solution**:
```bash
# Linux/Mac
sudo chmod 755 exports
sudo chown www-data:www-data exports

# Windows
# Right-click exports → Properties → Security
# Grant "Write" to Users group
```

---

### Problem: "Scan timeout" or "Connection refused"

**Solutions**:
1. **Increase timeout**:
   ```php
   // config/config.php
   define('DEFAULT_TIMEOUT', 5); // Increase from 2
   ```

2. **Check firewall**:
   ```bash
   # Windows
   netsh advfirewall show allprofiles
   
   # Linux
   sudo ufw status
   # Allow if needed:
   sudo ufw allow out 80,443,22,21/tcp
   ```

3. **Test connectivity**:
   ```bash
   telnet scanme.nmap.org 80
   # Should connect
   ```

---

### Problem: "CSRF token mismatch"

**Solution**:
1. Clear browser cache and cookies
2. Logout and login again
3. Check session storage:
   ```sql
   SELECT * FROM sessions;
   DELETE FROM sessions WHERE expires_at < NOW();
   ```

---

### Problem: "Rate limit exceeded"

**Solution**:
1. **Wait 1 hour**, or
2. **Reset rate limits** (admin):
   ```sql
   DELETE FROM rate_limits WHERE user_id = YOUR_USER_ID;
   ```
3. **Adjust limit** in `config.php`:
   ```php
   define('MAX_SCAN_RATE', 20); // Increase from 10
   ```

---

### Problem: Blank page / White screen

**Solutions**:
1. **Enable error display**:
   ```php
   // Add to top of index.php temporarily
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

2. **Check PHP error log**:
   ```bash
   # Linux
   tail -f /var/log/apache2/error.log
   
   # Windows (XAMPP)
   notepad C:\xampp\apache\logs\error.log
   ```

3. **Check PHP version**:
   ```bash
   php -v
   # Must be 7.4 or higher
   ```

---

## 🔒 Post-Installation Security

### Immediate Actions

1. **Change Admin Password**
   ```sql
   -- Generate new hash (PHP 7.4+)
   -- php -r "echo password_hash('YourNewPassword', PASSWORD_BCRYPT);"
   
   UPDATE users 
   SET password_hash = 'YOUR_NEW_HASH_HERE'
   WHERE username = 'admin';
   ```

2. **Update Database Password**
   ```sql
   -- In MySQL
   ALTER USER 'root'@'localhost' IDENTIFIED BY 'new_strong_password';
   FLUSH PRIVILEGES;
   
   -- Update config.php
   define('DB_PASS', 'new_strong_password');
   ```

3. **Restrict Database User** (Production)
   ```sql
   CREATE USER 'port_scanner'@'localhost' IDENTIFIED BY 'strong_password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON network_port_analyzer.* TO 'port_scanner'@'localhost';
   FLUSH PRIVILEGES;
   
   -- Update config.php
   define('DB_USER', 'port_scanner');
   define('DB_PASS', 'strong_password');
   ```

4. **Disable Error Display** (Production)
   ```php
   // config/config.php
   error_reporting(0);
   ini_set('display_errors', 0);
   ini_set('log_errors', 1);
   ```

---

## 🌐 Production Deployment

### 1. Domain Setup
```apache
# Apache VirtualHost
<VirtualHost *:80>
    ServerName scanner.yourdomain.com
    DocumentRoot /var/www/html/network_port_analyzer
    
    <Directory /var/www/html/network_port_analyzer>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/scanner_error.log
    CustomLog ${APACHE_LOG_DIR}/scanner_access.log combined
</VirtualHost>
```

### 2. SSL Certificate (Let's Encrypt)
```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache

# Obtain certificate
sudo certbot --apache -d scanner.yourdomain.com

# Auto-renewal
sudo certbot renew --dry-run
```

### 3. Update Configuration
```php
// config/config.php
define('BASE_URL', 'https://scanner.yourdomain.com/');
ini_set('session.cookie_secure', 1); // HTTPS only
```

### 4. Force HTTPS
```apache
# .htaccess (add at top)
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [L,R=301]
```

---

## ✅ Installation Checklist

- [ ] XAMPP/Apache installed and running
- [ ] MySQL/MariaDB installed and running
- [ ] PHP 7.4+ verified (`php -v`)
- [ ] Project files extracted to htdocs
- [ ] Database created and schema imported
- [ ] config.php updated with correct settings
- [ ] mod_rewrite enabled and tested
- [ ] .htaccess working
- [ ] exports/ and logs/ directories created
- [ ] Permissions set (Linux/Mac)
- [ ] Application accessible in browser
- [ ] Admin login successful
- [ ] Test scan completed
- [ ] Export functionality working
- [ ] Default passwords changed
- [ ] Security checklist reviewed

---

## 📞 Need Help?

### Debug Information
When asking for help, provide:
1. PHP version: `php -v`
2. Apache version: `httpd -v`
3. MySQL version: `mysql -V`
4. Operating system
5. Error messages from:
   - Apache error log
   - PHP error log
   - Browser console (F12)

### Common Support Resources
- PHP Documentation: https://php.net/manual/
- Apache Documentation: https://httpd.apache.org/docs/
- MySQL Documentation: https://dev.mysql.com/doc/

---

**Installation Complete!** 🎉

You're ready to start scanning. Remember to use this tool ethically and only on authorized targets.
