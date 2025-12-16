# Security Guidelines for Network Port Analyzer

## ⚠️ Critical Security Considerations

This document outlines security best practices and limitations for the Network Port Analyzer application.

---

## 🔐 Authentication & Authorization

### Password Security
- All passwords are hashed using bcrypt (cost factor: 12)
- Passwords must contain: uppercase, lowercase, number, special character
- Minimum length: 8 characters
- **Action Required**: Change default credentials immediately after installation

### Session Management
- Sessions stored in database with expiry tracking
- Session regeneration on login to prevent fixation attacks
- CSRF tokens on all state-changing operations
- Session timeout: 1 hour (configurable)
- Secure cookie flags (HttpOnly, SameSite)

### Role-Based Access Control (RBAC)
- **Admin**: Full access, can scan private networks
- **Analyst**: Can scan public networks, view own history
- **User**: Basic scanning capabilities

---

## 🛡️ Input Validation & Sanitization

### Target Validation
```php
// IP address validation
filter_var($target, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)

// Domain name validation
preg_match('/^(?:[\w-]+\.)+[a-z]{2,}$/i', $target)
```

### Port Range Validation
- Ports must be between 1-65535
- Maximum 1000 ports per scan to prevent resource exhaustion
- Custom range format validated: `1-100,443,8080-8090`

### SQL Injection Prevention
- All database queries use prepared statements (PDO)
- No raw user input concatenated into SQL
- Example:
```php
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
```

### XSS Prevention
- All output escaped using `htmlspecialchars()`
- Content-Security-Policy headers set
- No inline JavaScript with user data

---

## 🚦 Rate Limiting

### Purpose
Prevents abuse, DoS attacks, and resource exhaustion

### Configuration
```php
define('MAX_SCAN_RATE', 10); // Max scans per hour per user
```

### Implementation
- Database-tracked per user
- Time window: 60 minutes (configurable)
- Returns 429 status code when limit exceeded

### Bypass Prevention
- IP address logged for auditing
- Cannot be circumvented by logout/login
- Admin accounts not exempt (by design)

---

## 🌐 Network Security

### Private IP Blocking
By default, regular users cannot scan private IP ranges:
- `127.0.0.0/8` (localhost)
- `10.0.0.0/8` (Private Class A)
- `172.16.0.0/12` (Private Class B)
- `192.168.0.0/16` (Private Class C)
- `::1/128` (IPv6 localhost)
- `fe80::/10` (IPv6 link-local)

**Admin Override**: Administrators can scan private networks for lab/testing purposes.

### Socket Security
```php
// Timeout prevents hanging connections
$socket = fsockopen($target, $port, $errno, $errstr, $timeout);

// Non-blocking mode for banner grabbing
stream_set_blocking($socket, false);
stream_set_timeout($socket, 2);
```

### Firewall Considerations
- Outbound connections required for scanning
- Ensure firewall allows PHP to make TCP connections
- Consider egress filtering for production

---

## 📊 Audit Logging

### What's Logged
- All login attempts (success/failure)
- Scan initiation and completion
- Target information (anonymized if needed)
- Export activities
- Administrative actions

### Log Storage
- Database table: `audit_logs`
- Includes: user_id, action, target, timestamp, IP, user agent

### Log Retention
- No automatic cleanup (implement as needed)
- Consider GDPR/privacy requirements
- Recommendation: 90-day retention for security logs

---

## 🔒 HTTPS & Transport Security

### Production Deployment
**CRITICAL**: Always use HTTPS in production

1. Obtain SSL/TLS certificate (Let's Encrypt recommended)
2. Update `.htaccess`:
```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [L,R=301]
```

3. Update `config.php`:
```php
ini_set('session.cookie_secure', 1); // HTTPS only
define('BASE_URL', 'https://yourdomain.com/path/');
```

### Security Headers
Already implemented in `.htaccess`:
```apache
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Content-Security-Policy "default-src 'self'; ..."
```

---

## 🗂️ File Security

### Protected Files
`.htaccess` prevents direct access to:
- `config/config.php`
- `.env` files
- Database credentials

### Upload Security
- No file upload functionality (by design)
- If adding uploads: validate type, size, extension
- Store outside web root or use content-disposition

### Export Files
- Stored in `exports/` directory
- Filenames include random components: `scan_123_20250116_143022.json`
- Recommendation: Add authentication check before serving exports

---

## 🧪 Known Limitations

### 1. Socket-Based Scanning
- **Speed**: Slower than native tools (nmap, masscan)
- **Accuracy**: Basic service detection only
- **Resource Usage**: PHP not optimized for network scanning

### 2. No UDP Support
- Only TCP ports scanned
- DNS, SNMP, etc. not detected via UDP

### 3. Banner Grabbing
- Simple implementation
- May not detect all services correctly
- Some services don't provide banners

### 4. Concurrent Scans
- No multi-threading (PHP limitation)
- Sequential port scanning
- Long full scans (1000+ ports)

### 5. Firewall Detection
- Cannot reliably distinguish between closed and filtered ports
- Timeouts treated as filtered (may be incorrect)

---

## 🚨 Security Recommendations

### Development Environment
✅ Enable error reporting for debugging
✅ Use default credentials for testing
✅ Allow localhost scanning

### Production Environment
⚠️ **CRITICAL ACTIONS**:

1. **Change Default Credentials**
```sql
UPDATE users SET password_hash = ? WHERE username = 'admin';
```

2. **Disable Error Display**
```php
ini_set('display_errors', 0);
error_reporting(0);
```

3. **Enable HTTPS**
- Obtain SSL certificate
- Force HTTPS redirects
- Set secure cookie flag

4. **Restrict Database Access**
```php
define('DB_USER', 'port_scanner_user'); // Not root!
define('DB_PASS', 'strong_random_password');
```

5. **Implement Monitoring**
- Monitor `audit_logs` for suspicious activity
- Set up alerts for excessive scan attempts
- Track failed login attempts

6. **Backup Strategy**
- Regular database backups
- Export scan history periodically
- Test restore procedures

7. **Network Segmentation**
- Deploy in DMZ if internet-facing
- Restrict to internal network if possible
- Use VPN for remote access

---

## 🔍 Vulnerability Assessment

### Potential Risks

| Risk | Severity | Mitigation |
|------|----------|------------|
| Unauthorized scanning | High | Authentication, rate limiting, audit logs |
| Resource exhaustion | Medium | Port limit, timeout, rate limiting |
| Information disclosure | Medium | Private IP blocking, admin-only features |
| Session hijacking | Medium | Secure cookies, HTTPS, session regeneration |
| SQL injection | Low | Prepared statements throughout |
| XSS attacks | Low | Output escaping, CSP headers |
| CSRF attacks | Low | Token validation on all POST requests |

### Regular Security Tasks
- [ ] Update PHP to latest stable version
- [ ] Patch MySQL/MariaDB regularly
- [ ] Review audit logs weekly
- [ ] Monitor failed login attempts
- [ ] Check for unauthorized scans
- [ ] Update dependencies (if using Composer)
- [ ] Rotate CSRF secrets periodically

---

## 📜 Legal & Compliance

### Legal Requirements
- Display legal disclaimer before use ✅
- Require explicit authorization checkbox ✅
- Log all scanning activity ✅
- Implement user agreements (add as needed)

### GDPR Considerations
If storing personal data:
- Implement data export functionality
- Allow account deletion
- Add privacy policy
- Obtain consent for data processing

### Academic Use
- Clearly mark as educational tool
- Restrict to lab environments
- Obtain institutional approval
- Follow university ethics guidelines

---

## 🆘 Incident Response

### If Unauthorized Scanning Detected
1. **Immediate Actions**:
   - Suspend user account
   - Review audit logs
   - Check target system for impact
   - Document incident

2. **Investigation**:
   - Identify source IP
   - Review scan history
   - Determine authorization status
   - Contact system owner if needed

3. **Remediation**:
   - Strengthen access controls
   - Review rate limits
   - Update security policies
   - Report to authorities if necessary

### If System Compromised
1. Take offline immediately
2. Preserve logs and evidence
3. Change all credentials
4. Review all user accounts
5. Audit all scans in database
6. Restore from clean backup
7. Conduct security review

---

## 📚 Additional Resources

### Security Testing Tools
- OWASP ZAP: Web application security testing
- Burp Suite: Manual security assessment
- sqlmap: SQL injection testing (ethical use only)

### Best Practices
- OWASP Top 10: https://owasp.org/www-project-top-ten/
- PHP Security Guide: https://phptherightway.com/#security
- CWE Top 25: https://cwe.mitre.org/top25/

### Compliance Frameworks
- PCI DSS: Payment card security
- NIST Cybersecurity Framework
- ISO 27001: Information security management

---

## ✅ Security Checklist

Before deployment, verify:

- [ ] Default credentials changed
- [ ] HTTPS enabled and enforced
- [ ] Database user has minimal privileges
- [ ] Error display disabled in production
- [ ] Session security configured (`cookie_secure=1`)
- [ ] Rate limiting tested and working
- [ ] Audit logging verified
- [ ] Backup strategy implemented
- [ ] Security headers configured
- [ ] Legal disclaimer displayed
- [ ] Authorization checkbox required
- [ ] Private IP blocking working (non-admin)
- [ ] Export files not publicly accessible
- [ ] Input validation tested
- [ ] CSRF protection verified

---

**Remember**: Security is an ongoing process, not a one-time setup. Regular reviews and updates are essential.

**Last Updated**: 2025-01-15
