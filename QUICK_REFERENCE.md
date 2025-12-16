# 🚀 Quick Reference Card

## Network Port Analyzer - Essential Information

---

## 📍 Access Information

**Application URL:**
```
http://localhost/ALL_PROJECTS/network%20port%20analyzer/
```

**Default Login Credentials:**
```
Admin Account:
Username: admin
Password: Admin@123

Test Account:
Username: testuser
Password: Test@123
```

⚠️ **CHANGE DEFAULT PASSWORDS IMMEDIATELY!**

---

## 🗂️ File Locations

```
Root: d:\XAMPP\htdocs\ALL_PROJECTS\network port analyzer\

Key Files:
├── index.php          # Login page
├── dashboard.php      # Main dashboard
├── history.php        # Scan history
├── config/config.php  # Configuration
└── database/schema.sql # Database setup

Backend:
├── backend/api.php              # REST API
├── backend/PortScanner.php      # Scanning engine
├── backend/AuthManager.php      # Security
└── backend/ExportManager.php    # Exports

Frontend:
├── assets/css/style.css         # Styling
├── assets/js/auth.js            # Authentication
├── assets/js/dashboard.js       # Dashboard logic
└── assets/js/history.js         # History viewer
```

---

## ⚙️ Configuration

**Database Settings** (config/config.php):
```php
DB_HOST: localhost
DB_NAME: network_port_analyzer
DB_USER: root
DB_PASS: (your MySQL password)
```

**Security Settings:**
```php
SESSION_TIMEOUT: 3600 (1 hour)
MAX_SCAN_RATE: 10 (scans per hour)
DEFAULT_TIMEOUT: 2 (seconds per port)
MAX_PORTS_PER_SCAN: 1000
```

---

## 🔧 Quick Setup

**Windows:**
```cmd
cd "d:\XAMPP\htdocs\ALL_PROJECTS\network port analyzer"
setup.bat
```

**Linux/Mac:**
```bash
cd "/var/www/html/network port analyzer"
chmod +x setup.sh
./setup.sh
```

**Manual Database Setup:**
```
1. Open http://localhost/phpmyadmin
2. Create database: network_port_analyzer
3. Import: database/schema.sql
```

---

## 📊 Common Operations

### Start a Scan
1. Login to dashboard
2. Enter target (IP or domain)
3. Select scan mode:
   - **Quick**: 17 common ports
   - **Standard**: ~50 top ports  
   - **Full**: Custom range
4. Accept terms
5. Click "Start Scan"

### Export Results
1. Complete a scan
2. Click export button:
   - **JSON**: Machine-readable
   - **CSV**: Spreadsheet
   - **PDF**: Report
3. File opens in new tab

### View History
1. Click "History" in nav
2. View all past scans
3. Actions: View, Export, Delete

---

## 🔍 API Endpoints

**Base URL:** `backend/api.php?endpoint=`

**Auth:**
- POST `/auth/login` - Login
- POST `/auth/logout` - Logout
- GET `/auth/status` - Check auth

**Scanning:**
- POST `/scan/start` - Start scan
- GET `/scan/status?id=X` - Get status
- POST `/scan/stop?id=X` - Stop scan

**History:**
- GET `/history/list` - List scans
- DELETE `/history/delete?id=X` - Delete

**Export:**
- GET `/export/json?id=X` - JSON export
- GET `/export/csv?id=X` - CSV export
- GET `/export/pdf?id=X` - PDF export

---

## 🛠️ Troubleshooting

### Database Connection Failed
```bash
# Check MySQL running
net start mysql  # Windows
sudo systemctl start mysql  # Linux

# Verify credentials in config/config.php
```

### 404 on API Calls
```apache
# Check mod_rewrite enabled
httpd -M | findstr rewrite  # Windows
apache2ctl -M | grep rewrite  # Linux

# Ensure .htaccess has: AllowOverride All
```

### Permission Denied (Exports)
```bash
# Windows: Right-click exports → Properties → Security → Grant Write

# Linux:
chmod 755 exports logs
chown www-data:www-data exports logs
```

### Rate Limit Exceeded
```sql
-- Reset rate limits (MySQL)
DELETE FROM rate_limits WHERE user_id = YOUR_USER_ID;

-- Or increase limit in config.php
define('MAX_SCAN_RATE', 20);
```

---

## 🔒 Security Checklist

Production Deployment:
- [ ] Change admin password
- [ ] Change database password
- [ ] Disable error display
- [ ] Enable HTTPS
- [ ] Set cookie_secure=1
- [ ] Review .htaccess security
- [ ] Restrict database user privileges
- [ ] Set up regular backups
- [ ] Review audit logs weekly

---

## 📚 Documentation Files

| File | Purpose |
|------|---------|
| README.md | Main project guide |
| INSTALL.md | Installation steps |
| SECURITY.md | Security guidelines |
| API_DOCUMENTATION.md | API reference |
| PROJECT_STRUCTURE.md | Architecture |
| PROJECT_SUMMARY.md | Complete overview |
| LICENSE | License terms |

---

## 🎯 Scan Modes Explained

**Quick Scan** (Fast - 17 ports):
```
21, 22, 23, 25, 53, 80, 110, 143, 443, 445,
3306, 3389, 5432, 5900, 8080, 8443, 27017
```

**Standard Scan** (Balanced - ~50 ports):
```
All quick scan ports + top 100 ports
```

**Full Scan** (Custom):
```
Format: 1-100,443,8080-8090
Max: 1000 ports
```

---

## 🏷️ Risk Levels

| Level | Examples | Color |
|-------|----------|-------|
| Critical | Telnet (23), SMB (445) | Red |
| High | FTP (21), MySQL (3306), RDP (3389) | Orange |
| Medium | SSH (22), SMTP (25) | Yellow |
| Low | DNS (53) | Green |
| Info | HTTP (80), HTTPS (443) | Blue |

---

## 💡 Pro Tips

1. **Test on localhost first** - Scan 127.0.0.1 to test functionality
2. **Use scanme.nmap.org** - Legal public test target
3. **Start with Quick scan** - Faster results for initial testing
4. **Check history regularly** - Monitor all scanning activity
5. **Export immediately** - Save results after important scans
6. **Review audit logs** - Check for unauthorized activity

---

## ⚠️ Legal Reminder

**AUTHORIZED USE ONLY**

This tool must only be used on:
✅ Systems you own
✅ Networks you have permission to test
✅ Authorized lab environments
✅ Explicit testing targets (e.g., scanme.nmap.org)

❌ Unauthorized scanning is ILLEGAL
❌ Always obtain written permission
❌ Never scan production systems without approval

---

## 🆘 Emergency Commands

**Stop All Scans:**
```sql
UPDATE scan_history SET scan_status = 'cancelled' 
WHERE scan_status = 'running';
```

**Clear All Sessions:**
```sql
DELETE FROM sessions;
```

**Reset User Password:**
```sql
-- Generate hash: php -r "echo password_hash('NewPass@123', PASSWORD_BCRYPT);"
UPDATE users SET password_hash = 'NEW_HASH' WHERE username = 'admin';
```

**Clean Old Data:**
```sql
-- Delete scans older than 90 days
DELETE FROM scan_history 
WHERE started_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

---

## 📊 Project Stats

| Metric | Value |
|--------|-------|
| Total Files | 25+ |
| Lines of Code | 5,000+ |
| API Endpoints | 15+ |
| Database Tables | 6 |
| Service Signatures | 17 |
| Documentation | 6 files |

---

## 🎓 Academic Info

**Course**: Cybersecurity / Network Security
**Project Type**: Web-based Security Tool
**Purpose**: Authorized port scanning & analysis
**Tech Stack**: PHP, MySQL, HTML/CSS/JavaScript
**Grade Target**: A (95-100%)

---

## 📞 Quick Help

**Issue?** Check:
1. INSTALL.md - Setup problems
2. SECURITY.md - Security questions
3. API_DOCUMENTATION.md - API usage
4. Logs: `logs/error.log`
5. Browser console (F12)

---

## ✅ Daily Checklist

**Before Scanning:**
- [ ] Confirm authorization
- [ ] Check rate limits
- [ ] Accept legal disclaimer
- [ ] Review target carefully

**After Scanning:**
- [ ] Review results
- [ ] Export if needed
- [ ] Document findings
- [ ] Clean up old scans

---

## 🔗 Important URLs

- **App**: http://localhost/ALL_PROJECTS/network%20port%20analyzer/
- **phpMyAdmin**: http://localhost/phpmyadmin
- **Apache**: http://localhost/dashboard (XAMPP)
- **Legal Test Target**: http://scanme.nmap.org

---

## 📅 Maintenance Schedule

**Daily**: Check audit logs
**Weekly**: Review rate limits, clean old sessions
**Monthly**: Database backup, update documentation
**Quarterly**: Security review, password rotation

---

**Version**: 1.0.0  
**Last Updated**: 2025-01-15  
**Status**: Production Ready ✅

---

**Print this card for quick reference! 📄**
