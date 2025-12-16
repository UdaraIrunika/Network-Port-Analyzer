# Network Port Analyzer

> **⚠️ FOR AUTHORIZED SECURITY TESTING ONLY**
> 
> This tool is designed for academic and authorized security testing purposes. Unauthorized port scanning may be illegal in your jurisdiction. Always ensure you have explicit permission before scanning any network or system.

## 📋 Project Overview

A comprehensive web-based network port analyzer for cybersecurity professionals and students. This tool performs TCP port scanning with service detection, risk assessment, and detailed reporting capabilities.

### Key Features

- ✅ **Target Validation**: IPv4, IPv6, and domain name support
- ✅ **Multiple Scan Modes**: Quick (common ports), Standard (top 100), Full (custom range)
- ✅ **Service Detection**: Banner grabbing and version identification
- ✅ **Risk Assessment**: Automatic risk level classification
- ✅ **Real-time Progress**: Live scan progress indicators
- ✅ **Export Options**: PDF, JSON, and CSV reports
- ✅ **Scan History**: Complete audit trail of all scans
- ✅ **User Authentication**: Secure login with role-based access
- ✅ **Rate Limiting**: Prevents abuse and overuse
- ✅ **Responsive UI**: Modern, mobile-friendly interface

  
### IMAGES
<img width="1919" height="959" alt="Screenshot 2025-12-17 004948" src="https://github.com/user-attachments/assets/139e9605-4cf5-4968-840c-3c3f742742d9" />
<img width="1918" height="939" alt="Screenshot 2025-12-17 013819" src="https://github.com/user-attachments/assets/5bcd0f5d-681a-4feb-ac6c-88821749ecd5" />
<img width="1904" height="960" alt="Screenshot 2025-12-17 013831" src="https://github.com/user-attachments/assets/62b8bee8-1fa9-4814-8008-b78a5971d5f0" />
<img width="1917" height="956" alt="Screenshot 2025-12-17 013858" src="https://github.com/user-attachments/assets/1a70c5d0-8ecc-45b5-aadd-4080f9a0ca78" />

## 🛠️ Tech Stack

- **Backend**: PHP 7.4+ (Socket-based scanning)
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Server**: Apache 2.4+ with mod_rewrite
- **Dependencies**: None (pure PHP implementation)

## 📦 Installation

### Prerequisites

- XAMPP / WAMP / LAMP stack
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled

### Step 1: Clone/Download Project

```bash
# Place the project in your htdocs directory
cd C:\xampp\htdocs\ALL_PROJECTS
# Or use the existing location: d:\XAMPP\htdocs\ALL_PROJECTS\network port analyzer
```

### Step 2: Database Setup

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database or use the SQL file:

```sql
-- Import the schema
mysql -u root -p < database/schema.sql
```

Or manually:
- Open `database/schema.sql` in phpMyAdmin
- Click "Import" and select the file
- Execute the SQL script

### Step 3: Configuration

1. Open `config/config.php`
2. Update database credentials if needed:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'network_port_analyzer');
define('DB_USER', 'root');
define('DB_PASS', ''); // Set your MySQL password
```

3. Update the base URL:

```php
define('BASE_URL', 'http://localhost/ALL_PROJECTS/network%20port%20analyzer/');
```

### Step 4: Create Required Directories

```bash
mkdir exports logs
chmod 755 exports logs
```

For Windows (optional, XAMPP handles permissions):
- Ensure `exports/` and `logs/` folders exist
- They will be created automatically on first use

### Step 5: Apache Configuration

Ensure `.htaccess` is working. If not, enable `mod_rewrite` in Apache:

1. Open `httpd.conf`
2. Uncomment: `LoadModule rewrite_module modules/mod_rewrite.so`
3. Change `AllowOverride None` to `AllowOverride All` for your directory
4. Restart Apache

### Step 6: Access the Application

Open your browser and navigate to:
```
http://localhost/ALL_PROJECTS/network%20port%20analyzer/
```

## 👤 Default Credentials

### Admin Account
- **Username**: `admin`
- **Password**: `Admin@123`

### Test User Account
- **Username**: `testuser`
- **Password**: `Test@123`

> **⚠️ IMPORTANT**: Change these passwords immediately after installation!

## 🚀 Usage Guide

### 1. Login
- Navigate to the application URL
- Enter your credentials
- Accept the legal disclaimer

### 2. Start a Scan

1. Enter target IP address or domain name
2. Choose scan mode:
   - **Quick**: Scans ~17 common ports (fast)
   - **Standard**: Scans top 100 ports (balanced)
   - **Full**: Custom port range (flexible)
3. For full scan, specify port range (e.g., `1-1000,8080-8090`)
4. Accept the authorization terms
5. Click "Start Scan"

### 3. Monitor Progress
- Real-time progress bar shows scan status
- View ports being discovered live
- Stop scan at any time if needed

### 4. Review Results
- View detailed results table with:
  - Port number and protocol
  - Open/Closed/Filtered status
  - Detected service and version
  - Risk level assessment
  - Response times

### 5. Export Reports
- Click export buttons for:
  - **JSON**: Machine-readable format
  - **CSV**: Spreadsheet compatible
  - **PDF**: Professional report (requires DomPDF)

### 6. View History
- Access scan history from navigation
- Review past scans
- Re-export previous results
- Delete old scans

## 🔒 Security Features

### Authentication
- Secure password hashing (bcrypt)
- Session management with database storage
- CSRF token protection on all forms
- Session timeout after inactivity

### Input Validation
- IP address and domain validation
- Port range validation (1-65535)
- SQL injection prevention (prepared statements)
- XSS protection (output escaping)

### Rate Limiting
- Maximum 10 scans per hour per user
- Configurable limits in `config.php`
- Prevents abuse and system overload

### Authorization
- Role-based access control (Admin, Analyst, User)
- Admins can scan private networks
- Regular users restricted from internal IPs

### Audit Logging
- All actions logged to database
- User IP and user agent tracking
- Complete audit trail for compliance

## ⚙️ Configuration Options

Edit `config/config.php` to customize:

### Scanning Settings
```php
define('DEFAULT_TIMEOUT', 2);        // Socket timeout in seconds
define('MAX_PORTS_PER_SCAN', 1000);  // Maximum ports per scan
```

### Security Settings
```php
define('SESSION_TIMEOUT', 3600);     // Session timeout (1 hour)
define('MAX_SCAN_RATE', 10);         // Max scans per hour
define('CSRF_TOKEN_EXPIRY', 3600);   // CSRF token expiry
```

### Common Ports
Modify `COMMON_PORTS` array to add/remove ports for quick scan mode.

## 📊 Database Schema

### Tables

1. **users**: User accounts and authentication
2. **scan_history**: Complete scan records
3. **scan_results**: Individual port scan results
4. **rate_limits**: Rate limiting tracking
5. **sessions**: Active user sessions
6. **audit_logs**: Security audit trail

## 🧪 Testing

### Test Scanning Scenarios

1. **Scan localhost**:
   - Target: `127.0.0.1`
   - Mode: Quick
   - Should detect services running on your machine

2. **Scan public domain**:
   - Target: `scanme.nmap.org` (authorized for testing)
   - Mode: Standard
   - Should detect web services

3. **Custom port range**:
   - Target: Your authorized server
   - Mode: Full
   - Range: `80,443,8000-8100`

### Security Testing

- Test rate limiting by scanning multiple times
- Test CSRF protection by modifying tokens
- Test authentication by accessing pages without login

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Failed**
- Check MySQL is running
- Verify credentials in `config.php`
- Ensure database exists

**2. 404 Error on API Calls**
- Check `.htaccess` is working
- Enable `mod_rewrite` in Apache
- Verify `AllowOverride All` is set

**3. Scan Timeout**
- Increase `DEFAULT_TIMEOUT` in config
- Check firewall isn't blocking connections
- Verify target is reachable

**4. Permission Denied**
- Ensure `exports/` and `logs/` folders exist
- Set proper permissions (755 on Linux)
- Check PHP has write access

**5. Private IP Scanning Blocked**
- Only admins can scan private networks by default
- Login as admin or modify `validateScanTarget()` in `AuthManager.php`

## 📚 API Documentation

### Authentication Endpoints

**POST** `/api/auth/login`
```json
{
  "username": "admin",
  "password": "Admin@123"
}
```

**POST** `/api/auth/logout`
```json
{}
```

**GET** `/api/auth/status`
- Returns authentication status and CSRF token

### Scan Endpoints

**POST** `/api/scan/start`
```json
{
  "target": "192.168.1.1",
  "mode": "quick",
  "port_range": "1-100",
  "csrf_token": "..."
}
```

**GET** `/api/scan/status?id=123`
- Returns scan progress and results

**POST** `/api/scan/stop?id=123`
- Stops running scan

### History Endpoints

**GET** `/api/history/list?limit=50&offset=0`
- Returns scan history

**DELETE** `/api/history/delete?id=123`
- Deletes scan record

### Export Endpoints

**GET** `/api/export/json?id=123`
**GET** `/api/export/csv?id=123`
**GET** `/api/export/pdf?id=123`
- Exports scan results in specified format

## 🎓 Academic Use

This project is designed for:
- Cybersecurity course projects
- Network security labs
- Penetration testing training
- Security research and education

### Learning Objectives

- Understanding TCP/IP networking
- Socket programming concepts
- Service banner grabbing
- Web application security
- Database design and security
- RESTful API development

## ⚖️ Legal & Ethical Considerations

### Legal Notice

**Unauthorized port scanning is illegal in many jurisdictions.** This tool should only be used:

1. On systems you own
2. On systems you have written authorization to test
3. In controlled lab environments
4. On explicitly authorized testing targets (e.g., scanme.nmap.org)

### Ethical Guidelines

- Always obtain written permission before scanning
- Respect network policies and terms of service
- Use minimal scanning intensity to avoid disruption
- Report vulnerabilities responsibly
- Never use for malicious purposes

### Disclaimer

The authors and contributors of this project are not responsible for any misuse or damage caused by this tool. Users assume all legal and ethical responsibility for their actions.

## 🤝 Contributing

This is an academic project. If you're extending it:

1. Maintain security best practices
2. Add comprehensive comments
3. Update documentation
4. Follow existing code style
5. Test thoroughly before committing

## 📝 License

This project is for **educational purposes only**. 

Free to use for academic and authorized security testing with proper attribution.

## 📞 Support

For issues or questions:
- Check troubleshooting section above
- Review code comments for implementation details
- Consult PHP and MySQL documentation
- uiindustryprivetlimited@gmail.com
- +94764353012(Owner of the UIDD)

## 🔄 Version History

### v1.0.0 (2025-01-15)
- Initial release
- Basic port scanning functionality
- Service detection and banner grabbing
- User authentication and authorization
- Export functionality (JSON, CSV, PDF)
- Responsive web interface
- Rate limiting and security features

## 🎯 Future Enhancements

Possible extensions for advanced projects:
- UDP port scanning
- OS fingerprinting
- Vulnerability detection
- Parallel/threaded scanning
- WebSocket real-time updates
- Advanced reporting with charts
- Integration with vulnerability databases
- API key authentication for automation

---

**⚠️ Remember: With great power comes great responsibility. Use this tool ethically and legally.**
