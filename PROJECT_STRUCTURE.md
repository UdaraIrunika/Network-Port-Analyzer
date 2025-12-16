# Network Port Analyzer - Project Structure

## 📁 Complete File Structure

```
network port analyzer/
│
├── 📄 index.php                    # Login page (entry point)
├── 📄 dashboard.php                # Main dashboard with scan interface
├── 📄 history.php                  # Scan history viewer
├── 📄 .htaccess                    # Apache URL rewriting & security headers
├── 📄 .gitignore                   # Git ignore patterns
├── 📄 README.md                    # Main project documentation
├── 📄 INSTALL.md                   # Detailed installation guide
├── 📄 SECURITY.md                  # Security guidelines & best practices
│
├── 📂 config/
│   └── 📄 config.php               # Application configuration (DB, security, paths)
│
├── 📂 backend/
│   ├── 📄 api.php                  # REST API handler (routing & endpoints)
│   ├── 📄 PortScanner.php          # Socket-based port scanning engine
│   ├── 📄 Database.php             # Database connection & query handler
│   ├── 📄 AuthManager.php          # Authentication, authorization, CSRF, rate limiting
│   └── 📄 ExportManager.php        # PDF/JSON/CSV export functionality
│
├── 📂 database/
│   └── 📄 schema.sql               # MySQL database schema with sample users
│
├── 📂 assets/
│   ├── 📂 css/
│   │   └── 📄 style.css            # Complete application styling
│   │
│   └── 📂 js/
│       ├── 📄 auth.js              # Login/logout functionality
│       ├── 📄 dashboard.js         # Scan control & results display
│       └── 📄 history.js           # History listing & management
│
├── 📂 exports/                     # Generated export files (PDF, JSON, CSV)
│   └── .gitkeep
│
└── 📂 logs/                        # Application & error logs
    └── .gitkeep
```

---

## 🔍 File Descriptions

### Frontend Files

#### **index.php** (Login Page)
- Entry point for the application
- User authentication form
- Legal disclaimer display
- Demo credentials shown
- Redirects to dashboard after login

#### **dashboard.php** (Main Dashboard)
- Scan configuration form
- Real-time scan progress display
- Results table with filtering
- Export buttons (JSON, CSV, PDF)
- User statistics cards

#### **history.php** (Scan History)
- Table of all previous scans
- View, export, and delete actions
- Sortable columns
- Admin sees all users' scans

---

### Backend Files

#### **backend/api.php** (REST API)
**Endpoints**:
- `POST /api/auth/login` - User login
- `POST /api/auth/logout` - User logout
- `GET /api/auth/status` - Check authentication
- `POST /api/scan/start` - Initiate port scan
- `GET /api/scan/status?id=X` - Get scan progress
- `POST /api/scan/stop?id=X` - Cancel running scan
- `GET /api/history/list` - Fetch scan history
- `DELETE /api/history/delete?id=X` - Delete scan record
- `GET /api/export/{format}?id=X` - Export results
- `GET /api/user/stats` - User statistics

**Features**:
- JSON request/response handling
- CORS headers for API access
- Error handling & HTTP status codes
- Authentication verification
- CSRF token validation

#### **backend/PortScanner.php** (Scanning Engine)
**Classes & Methods**:
```php
class PortScanner {
    validateTarget()           // IP/domain validation
    getPortRange($mode)        // Port list based on scan mode
    scanPort($port)            // Single port TCP scan
    detectService($socket)     // Banner grabbing & service detection
    parseServiceVersion()      // Extract version from banner
    batchScan($ports)          // Scan multiple ports with callback
    getScanSummary()          // Generate scan statistics
}
```

**Service Signatures**:
- FTP (21), SSH (22), Telnet (23)
- SMTP (25), DNS (53), HTTP (80)
- POP3 (110), IMAP (143), HTTPS (443)
- SMB (445), MySQL (3306), RDP (3389)
- PostgreSQL (5432), VNC (5900)
- MongoDB (27017), HTTP-Proxy (8080)

**Risk Classification**:
- Critical: Telnet, SMB
- High: FTP, RDP, MySQL, VNC
- Medium: SSH, SMTP, IMAP
- Low: DNS
- Info: HTTP, HTTPS

#### **backend/Database.php** (Database Handler)
**Methods**:
```php
class Database {
    getInstance()              // Singleton pattern
    getConnection()            // PDO connection
    query($sql, $params)       // Prepared statement execution
    fetchOne($sql, $params)    // Single row fetch
    fetchAll($sql, $params)    // Multiple rows fetch
    insert($sql, $params)      // Insert with last ID return
    beginTransaction()         // Transaction start
    commit()                   // Transaction commit
    rollback()                 // Transaction rollback
}
```

**Security**:
- Prepared statements (SQL injection prevention)
- PDO with exception mode
- Singleton pattern (single connection)
- Transaction support

#### **backend/AuthManager.php** (Security Manager)
**Authentication**:
```php
register($username, $email, $password)  // User registration
login($username, $password)             // User login
logout()                                // Session destruction
isAuthenticated()                       // Check login status
getCurrentUser()                        // Get user data
hasRole($role)                          // Role verification
```

**Security Features**:
```php
generateCSRFToken()                     // CSRF token generation
verifyCSRFToken($token)                 // CSRF validation
checkRateLimit($action)                 // Rate limiting
validateScanTarget($target)             // Target authorization
logAudit($userId, $action)              // Audit logging
```

**Password Requirements**:
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character

#### **backend/ExportManager.php** (Export Handler)
**Export Formats**:
```php
exportJSON($scan, $results)    // JSON format
exportCSV($scan, $results)     // CSV spreadsheet
exportPDF($scan, $results)     // PDF report (requires DomPDF)
```

**Export Contents**:
- Scan metadata (target, mode, duration)
- Summary statistics
- Detailed port results
- Risk assessments
- Timestamps and version info

---

### Configuration Files

#### **config/config.php**
**Database Settings**:
```php
DB_HOST, DB_NAME, DB_USER, DB_PASS
```

**Application Settings**:
```php
APP_NAME, APP_VERSION, BASE_URL
```

**Security Settings**:
```php
SESSION_TIMEOUT          // 3600 seconds (1 hour)
MAX_SCAN_RATE           // 10 scans per hour
CSRF_TOKEN_EXPIRY       // 3600 seconds
```

**Scanning Settings**:
```php
DEFAULT_TIMEOUT          // 2 seconds
MAX_PORTS_PER_SCAN      // 1000 ports
COMMON_PORTS            // Array of 17 common ports
```

**Scan Modes**:
```php
SCAN_MODE_QUICK         // Common ports only
SCAN_MODE_STANDARD      // Top 100 ports
SCAN_MODE_FULL          // Custom range
```

**Risk Levels**:
```php
RISK_CRITICAL, RISK_HIGH, RISK_MEDIUM, RISK_LOW, RISK_INFO
```

#### **.htaccess**
**Features**:
- URL rewriting for API endpoints
- Security headers (XSS, Frame, Content-Type)
- CSP (Content Security Policy)
- Directory browsing disabled
- Config file protection
- PHP settings (execution time, memory)

---

### Database Schema

#### **database/schema.sql**

**Tables**:

1. **users** - User accounts
   - id, username, email, password_hash
   - full_name, role, status
   - created_at, last_login

2. **scan_history** - Scan records
   - id, user_id, target, target_type
   - scan_mode, port_range, scan_status
   - total_ports, scanned_ports, open_ports
   - started_at, completed_at, duration

3. **scan_results** - Port scan details
   - id, scan_id, port, protocol
   - status, service, version, banner
   - risk_level, response_time

4. **rate_limits** - Rate limiting tracker
   - id, user_id, action_type
   - action_count, window_start

5. **sessions** - Active sessions
   - id, user_id, ip_address
   - user_agent, csrf_token
   - created_at, last_activity, expires_at

6. **audit_logs** - Security audit trail
   - id, user_id, action, target
   - details, ip_address, user_agent
   - created_at

**Default Users**:
- **admin** / Admin@123 (Admin role)
- **testuser** / Test@123 (Analyst role)

---

### Frontend Assets

#### **assets/css/style.css**
**Sections**:
- CSS Variables (colors, shadows)
- Reset & Base styles
- Navigation bar
- Card layouts
- Stats grid
- Forms & inputs
- Buttons (primary, success, danger)
- Progress bars
- Tables & badges
- Authentication pages
- Responsive design (mobile breakpoints)
- Animations & transitions

**Color Scheme**:
- Primary: #3498db (Blue)
- Secondary: #2c3e50 (Dark blue-gray)
- Success: #2ecc71 (Green)
- Danger: #e74c3c (Red)
- Warning: #f39c12 (Orange)

#### **assets/js/auth.js**
**Functions**:
```javascript
handleLogin(event)         // Login form submission
checkAuthStatus()          // Verify authentication
```

#### **assets/js/dashboard.js**
**Functions**:
```javascript
checkAuth()                // Authentication check
loadUserStats()            // Load dashboard statistics
handleScanSubmit()         // Start new scan
showScanProgress()         // Display progress bar
displayResults()           // Show scan results
exportResults(format)      // Trigger export
handleLogout()             // User logout
```

#### **assets/js/history.js**
**Functions**:
```javascript
loadHistory()              // Fetch scan history
displayHistory()           // Render history table
viewScan(id)               // View scan details
exportScan(id, format)     // Export historical scan
deleteScan(id)             // Delete scan record
```

---

## 🔄 Data Flow

### Scan Process Flow

```
User Input (dashboard.php)
    ↓
JavaScript (dashboard.js)
    ↓
POST /api/scan/start (api.php)
    ↓
AuthManager: Verify auth, CSRF, rate limit
    ↓
PortScanner: Validate target
    ↓
Database: Create scan_history record
    ↓
PortScanner: batchScan() loops through ports
    ↓
For each port:
    scanPort() → fsockopen()
    detectService() → banner grabbing
    Database: Insert scan_results
    Update progress callback
    ↓
Database: Update scan_history (completed)
    ↓
Return results to API
    ↓
JSON response to JavaScript
    ↓
displayResults() renders table
```

### Authentication Flow

```
Login Form (index.php)
    ↓
POST /api/auth/login (api.php)
    ↓
AuthManager: Verify credentials
    ↓
password_verify() against database hash
    ↓
Create session in database
    ↓
Generate CSRF token
    ↓
Set PHP session variables
    ↓
Return user data + token
    ↓
Store in localStorage
    ↓
Redirect to dashboard.php
```

---

## 🔐 Security Layers

### Layer 1: Input Validation
- IP address format validation
- Port range validation
- SQL injection prevention (prepared statements)
- XSS prevention (output escaping)

### Layer 2: Authentication
- Bcrypt password hashing
- Session management
- Login tracking

### Layer 3: Authorization
- Role-based access control
- Private IP blocking (non-admin)
- Scan ownership verification

### Layer 4: CSRF Protection
- Token generation per session
- Token validation on POST requests
- Token expiry after 1 hour

### Layer 5: Rate Limiting
- 10 scans per hour per user
- Database-tracked windows
- Cannot be bypassed by logout

### Layer 6: Audit Logging
- All actions logged
- IP address tracking
- User agent recording
- Timestamp logging

---

## 📊 Key Metrics

### Performance
- Scan Speed: ~50ms per port
- Concurrent Scans: Sequential (PHP limitation)
- Max Ports: 1000 per scan
- Timeout: 2 seconds per port

### Capacity
- Users: Unlimited (database limited)
- Scans: Unlimited (storage limited)
- Results: Stored indefinitely (cleanup needed)
- Exports: Stored indefinitely

---

## 🛠️ Customization Points

### Adding New Services
Edit `backend/PortScanner.php`:
```php
private $serviceSignatures = [
    9200 => ['name' => 'Elasticsearch', 'probe' => '', 'risk' => RISK_HIGH],
    // Add more...
];
```

### Changing Scan Modes
Edit `config/config.php`:
```php
define('COMMON_PORTS', [21, 22, 80, 443, 3306]); // Modify list
```

### Adjusting Rate Limits
Edit `config/config.php`:
```php
define('MAX_SCAN_RATE', 20); // Increase from 10
```

### Adding User Roles
Edit `database/schema.sql`:
```sql
role ENUM('admin', 'analyst', 'user', 'auditor') -- Add roles
```

Then update `AuthManager.php` role checking logic.

---

## 📚 Technology Stack Details

### Backend Technologies
- **PHP 7.4+**: Server-side logic
- **PDO**: Database abstraction
- **fsockopen()**: TCP socket connections
- **password_hash()**: Bcrypt hashing

### Frontend Technologies
- **HTML5**: Semantic markup
- **CSS3**: Flexbox, Grid, Variables
- **Vanilla JavaScript**: No frameworks
- **Fetch API**: AJAX requests

### Database
- **MySQL 5.7+** / **MariaDB 10.3+**
- **InnoDB Engine**: Transactions, foreign keys
- **UTF8MB4**: Unicode support

### Server
- **Apache 2.4+**: Web server
- **mod_rewrite**: URL rewriting
- **mod_headers**: Security headers

---

## 🔄 Maintenance

### Regular Tasks
- Review `audit_logs` weekly
- Clean old `scan_results` (30+ days)
- Backup database monthly
- Update PHP/MySQL as needed
- Monitor `logs/error.log`

### Cleanup Queries
```sql
-- Delete scans older than 90 days
DELETE FROM scan_history WHERE started_at < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Clean expired sessions
DELETE FROM sessions WHERE expires_at < NOW();

-- Reset rate limits (weekly)
DELETE FROM rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL 7 DAY);
```

---

## 📝 Development Notes

### Code Style
- PSR-2 compliant PHP code
- camelCase for methods
- PascalCase for classes
- snake_case for database columns

### Comments
- PHPDoc for all methods
- Inline comments for complex logic
- Security notes where applicable

### Testing
- Test all scan modes
- Test authentication flows
- Test error handling
- Test rate limiting
- Test exports

---

This project structure provides a complete, production-ready network port analyzer with comprehensive security features and documentation. All components are modular and well-documented for easy maintenance and extension.
