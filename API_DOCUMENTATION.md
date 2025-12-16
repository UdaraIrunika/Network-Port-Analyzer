# API Documentation - Network Port Analyzer

Base URL: `http://localhost/ALL_PROJECTS/network%20port%20analyzer/backend/api.php`

All API endpoints return JSON responses with the following structure:

```json
{
  "success": true|false,
  "data": {...}|null,
  "error": "Error message"|null
}
```

---

## 🔐 Authentication Endpoints

### POST /api/auth/login
Authenticate user and create session.

**Request:**
```json
{
  "username": "admin",
  "password": "Admin@123"
}
```

**Response (Success):**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@localhost",
      "full_name": "System Administrator",
      "role": "admin",
      "status": "active"
    }
  }
}
```

**Response (Error):**
```json
{
  "success": false,
  "error": "Invalid credentials"
}
```

**Status Codes:**
- `200` - Success
- `401` - Invalid credentials

---

### POST /api/auth/register
Register new user account.

**Request:**
```json
{
  "username": "newuser",
  "email": "user@example.com",
  "password": "SecurePass@123",
  "full_name": "John Doe"
}
```

**Response (Success):**
```json
{
  "success": true,
  "data": {
    "user_id": 3
  }
}
```

**Response (Error):**
```json
{
  "success": false,
  "error": "Username or email already exists"
}
```

**Password Requirements:**
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character

**Status Codes:**
- `200` - Success
- `400` - Validation error

---

### POST /api/auth/logout
Destroy current session.

**Request:** Empty body

**Response:**
```json
{
  "success": true
}
```

**Status Codes:**
- `200` - Success

---

### GET /api/auth/status
Check authentication status and get CSRF token.

**Response (Authenticated):**
```json
{
  "success": true,
  "data": {
    "authenticated": true,
    "user": {
      "id": 1,
      "username": "admin",
      "role": "admin"
    },
    "csrf_token": "abc123def456..."
  }
}
```

**Response (Not Authenticated):**
```json
{
  "success": true,
  "data": {
    "authenticated": false
  }
}
```

**Status Codes:**
- `200` - Always returns 200

---

## 🔍 Scan Endpoints

### POST /api/scan/start
Start a new port scan.

**Authentication:** Required  
**CSRF Protection:** Required

**Request:**
```json
{
  "target": "192.168.1.1",
  "mode": "quick",
  "port_range": "1-100,443,8080",
  "csrf_token": "abc123def456..."
}
```

**Parameters:**
- `target` (required): IP address or domain name
- `mode` (required): `quick`, `standard`, or `full`
- `port_range` (optional): Required if mode is `full`. Format: `1-100,443,8080-8090`
- `csrf_token` (required): CSRF token from `/api/auth/status`

**Response (Success):**
```json
{
  "success": true,
  "data": {
    "scan_id": 42,
    "summary": {
      "total": 17,
      "open": 3,
      "closed": 12,
      "filtered": 2,
      "services": {
        "HTTP": 2,
        "SSH": 1
      }
    },
    "results": [
      {
        "port": 22,
        "protocol": "tcp",
        "status": "open",
        "service": "SSH",
        "version": "OpenSSH_8.0",
        "banner": "SSH-2.0-OpenSSH_8.0",
        "risk_level": "Medium",
        "response_time": 45
      },
      {
        "port": 80,
        "protocol": "tcp",
        "status": "open",
        "service": "HTTP",
        "version": "Apache/2.4.41",
        "banner": "Server: Apache/2.4.41",
        "risk_level": "Info",
        "response_time": 23
      }
    ]
  }
}
```

**Response (Error):**
```json
{
  "success": false,
  "error": "Invalid target format"
}
```

**Possible Errors:**
- `Invalid CSRF token` - CSRF token missing or invalid
- `Rate limit exceeded` - Too many scans in short time
- `Invalid target format` - Target validation failed
- `Scanning private networks is restricted` - Non-admin scanning private IPs
- `No valid ports to scan` - Port range invalid

**Status Codes:**
- `200` - Success
- `400` - Validation error
- `401` - Not authenticated
- `403` - CSRF or authorization error
- `429` - Rate limit exceeded

**Rate Limiting:**
- Maximum 10 scans per hour per user (configurable)

---

### GET /api/scan/status?id={scanId}
Get scan progress and results.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID from start response

**Response:**
```json
{
  "success": true,
  "data": {
    "scan": {
      "id": 42,
      "user_id": 1,
      "target": "192.168.1.1",
      "target_type": "ipv4",
      "scan_mode": "quick",
      "scan_status": "completed",
      "total_ports": 17,
      "scanned_ports": 17,
      "open_ports": 3,
      "closed_ports": 12,
      "filtered_ports": 2,
      "started_at": "2025-01-15 14:30:22",
      "completed_at": "2025-01-15 14:30:45",
      "duration": 23
    },
    "results": [...]
  }
}
```

**Status Codes:**
- `200` - Success
- `401` - Not authenticated
- `403` - Access denied (not owner and not admin)
- `404` - Scan not found

---

### POST /api/scan/stop?id={scanId}
Stop a running scan.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID to stop

**Response:**
```json
{
  "success": true,
  "data": {
    "message": "Scan cancelled"
  }
}
```

**Status Codes:**
- `200` - Success
- `400` - Scan is not running
- `401` - Not authenticated
- `404` - Scan not found

---

## 📜 History Endpoints

### GET /api/history/list?limit={limit}&offset={offset}
Fetch scan history.

**Authentication:** Required

**Parameters:**
- `limit` (optional): Number of records (default: 50, max: 100)
- `offset` (optional): Pagination offset (default: 0)

**Response:**
```json
{
  "success": true,
  "data": {
    "history": [
      {
        "id": 42,
        "user_id": 1,
        "username": "admin",
        "target": "192.168.1.1",
        "target_type": "ipv4",
        "scan_mode": "quick",
        "scan_status": "completed",
        "total_ports": 17,
        "open_ports": 3,
        "closed_ports": 12,
        "filtered_ports": 2,
        "started_at": "2025-01-15 14:30:22",
        "completed_at": "2025-01-15 14:30:45",
        "duration": 23
      }
    ]
  }
}
```

**Notes:**
- Regular users see only their own scans
- Admins see all users' scans with username field

**Status Codes:**
- `200` - Success
- `401` - Not authenticated

---

### DELETE /api/history/delete?id={scanId}
Delete a scan record.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID to delete

**Response:**
```json
{
  "success": true,
  "data": {
    "message": "Scan deleted"
  }
}
```

**Notes:**
- Users can only delete their own scans
- Admins can delete any scan
- Deletes scan_history and all related scan_results (cascade)

**Status Codes:**
- `200` - Success
- `401` - Not authenticated
- `404` - Scan not found or access denied

---

## 📊 Export Endpoints

### GET /api/export/json?id={scanId}
Export scan results as JSON.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID to export

**Response:**
```json
{
  "success": true,
  "data": {
    "file": "/path/to/exports/scan_42_20250115_143045.json",
    "url": "http://localhost/.../exports/scan_42_20250115_143045.json"
  }
}
```

**Export File Structure:**
```json
{
  "scan_info": {
    "id": 42,
    "target": "192.168.1.1",
    "scan_mode": "quick",
    "started_at": "2025-01-15 14:30:22",
    "completed_at": "2025-01-15 14:30:45",
    "duration": "23s",
    "status": "completed"
  },
  "summary": {
    "total_ports": 17,
    "open": 3,
    "closed": 12,
    "filtered": 2
  },
  "results": [...],
  "exported_at": "2025-01-15 14:35:00",
  "tool": "Network Port Analyzer v1.0.0"
}
```

**Status Codes:**
- `200` - Success
- `401` - Not authenticated
- `403` - Access denied
- `404` - Scan not found

---

### GET /api/export/csv?id={scanId}
Export scan results as CSV.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID to export

**Response:**
```json
{
  "success": true,
  "data": {
    "file": "/path/to/exports/scan_42_20250115_143045.csv",
    "url": "http://localhost/.../exports/scan_42_20250115_143045.csv"
  }
}
```

**CSV Format:**
```csv
Scan Report - Network Port Analyzer
Target,192.168.1.1
Scan Mode,quick
Started,2025-01-15 14:30:22
...

Port,Protocol,Status,Service,Version,Risk Level,Response Time (ms),Banner
22,tcp,open,SSH,OpenSSH_8.0,Medium,45,"SSH-2.0-OpenSSH_8.0"
80,tcp,open,HTTP,Apache/2.4.41,Info,23,"Server: Apache/2.4.41"
```

**Status Codes:**
- `200` - Success
- `401` - Not authenticated
- `403` - Access denied
- `404` - Scan not found

---

### GET /api/export/pdf?id={scanId}
Export scan results as PDF report.

**Authentication:** Required

**Parameters:**
- `id` (required): Scan ID to export

**Response:**
```json
{
  "success": true,
  "data": {
    "file": "/path/to/exports/scan_42_20250115_143045.pdf",
    "url": "http://localhost/.../exports/scan_42_20250115_143045.pdf"
  }
}
```

**Notes:**
- Requires DomPDF library (optional)
- Falls back to HTML export if DomPDF not installed
- Professional formatted report with tables and styling

**Status Codes:**
- `200` - Success
- `401` - Not authenticated
- `403` - Access denied
- `404` - Scan not found
- `500` - Export generation failed

---

## 👤 User Endpoints

### GET /api/user/profile
Get current user profile.

**Authentication:** Required

**Response:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@localhost",
      "full_name": "System Administrator",
      "role": "admin",
      "status": "active",
      "created_at": "2025-01-15 10:00:00",
      "last_login": "2025-01-15 14:20:00"
    }
  }
}
```

**Status Codes:**
- `200` - Success
- `401` - Not authenticated

---

### GET /api/user/stats
Get user statistics.

**Authentication:** Required

**Response:**
```json
{
  "success": true,
  "data": {
    "stats": {
      "total_scans": 15,
      "completed_scans": 14,
      "total_open_ports": 47,
      "avg_duration": 28.5
    }
  }
}
```

**Status Codes:**
- `200` - Success
- `401` - Not authenticated

---

## 🔐 Security Headers

All API responses include security headers:

```
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
Content-Security-Policy: default-src 'self'; ...
```

---

## 🚫 Error Responses

### Standard Error Format
```json
{
  "success": false,
  "error": "Descriptive error message"
}
```

### Common HTTP Status Codes

| Code | Meaning | Common Causes |
|------|---------|---------------|
| 200 | Success | Request completed successfully |
| 400 | Bad Request | Invalid input, validation error |
| 401 | Unauthorized | Not logged in, session expired |
| 403 | Forbidden | CSRF error, insufficient permissions |
| 404 | Not Found | Resource doesn't exist |
| 405 | Method Not Allowed | Wrong HTTP method (GET vs POST) |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Server-side error |

---

## 📝 Usage Examples

### JavaScript (Fetch API)

```javascript
// Login
const login = async (username, password) => {
  const response = await fetch('/backend/api.php?endpoint=auth/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username, password })
  });
  return await response.json();
};

// Start Scan
const startScan = async (target, mode, csrfToken) => {
  const response = await fetch('/backend/api.php?endpoint=scan/start', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ target, mode, csrf_token: csrfToken })
  });
  return await response.json();
};

// Get History
const getHistory = async () => {
  const response = await fetch('/backend/api.php?endpoint=history/list?limit=20');
  return await response.json();
};
```

### cURL Examples

```bash
# Login
curl -X POST http://localhost/backend/api.php?endpoint=auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"Admin@123"}' \
  -c cookies.txt

# Start Scan (with session cookies)
curl -X POST http://localhost/backend/api.php?endpoint=scan/start \
  -H "Content-Type: application/json" \
  -b cookies.txt \
  -d '{"target":"192.168.1.1","mode":"quick","csrf_token":"..."}' 

# Get History
curl http://localhost/backend/api.php?endpoint=history/list \
  -b cookies.txt

# Export as JSON
curl http://localhost/backend/api.php?endpoint=export/json?id=42 \
  -b cookies.txt \
  -o scan_report.json
```

### Python Example

```python
import requests

BASE_URL = "http://localhost/backend/api.php"
session = requests.Session()

# Login
response = session.post(f"{BASE_URL}?endpoint=auth/login", json={
    "username": "admin",
    "password": "Admin@123"
})
print(response.json())

# Get CSRF token
response = session.get(f"{BASE_URL}?endpoint=auth/status")
csrf_token = response.json()['data']['csrf_token']

# Start scan
response = session.post(f"{BASE_URL}?endpoint=scan/start", json={
    "target": "192.168.1.1",
    "mode": "quick",
    "csrf_token": csrf_token
})
result = response.json()
print(f"Scan ID: {result['data']['scan_id']}")

# Get history
response = session.get(f"{BASE_URL}?endpoint=history/list")
print(response.json())
```

---

## ⚠️ Important Notes

1. **CSRF Protection**: All POST requests require a valid CSRF token
2. **Rate Limiting**: Maximum 10 scans per hour per user
3. **Session Management**: Sessions expire after 1 hour of inactivity
4. **Private IPs**: Regular users cannot scan private IP ranges (admin only)
5. **Port Limits**: Maximum 1000 ports per scan
6. **Timeout**: Scan timeout is 2 seconds per port
7. **Authentication**: Most endpoints require authentication
8. **Audit Logging**: All actions are logged for security

---

## 🔄 API Versioning

Current Version: **v1.0.0**

The API follows semantic versioning. Breaking changes will increment the major version number.

---

## 📞 Support

For API issues or questions:
- Check the documentation above
- Review code comments in `backend/api.php`
- Test with provided cURL examples
- Check browser console for errors

---

**Last Updated**: 2025-01-15
