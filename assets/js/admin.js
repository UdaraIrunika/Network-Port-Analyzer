// Admin Panel JavaScript
const API_BASE = 'backend/api.php?endpoint=';

let currentTab = 'users';
let allUsers = [];
let allScans = [];

document.addEventListener('DOMContentLoaded', () => {
    initTabs();
    loadAdminStats();
    loadUsers();
    
    // Logout
    document.getElementById('logoutBtn').addEventListener('click', logout);
    
    // Filters
    document.getElementById('userSearch').addEventListener('input', filterUsers);
    document.getElementById('roleFilter').addEventListener('change', filterUsers);
    document.getElementById('statusFilter').addEventListener('change', filterUsers);
    
    document.getElementById('scanSearch').addEventListener('input', filterScans);
    document.getElementById('scanUserFilter').addEventListener('change', filterScans);
    document.getElementById('scanStatusFilter').addEventListener('change', filterScans);
    
    document.getElementById('auditSearch').addEventListener('input', filterAuditLogs);
    document.getElementById('auditActionFilter').addEventListener('change', filterAuditLogs);
    document.getElementById('auditDateFilter').addEventListener('change', filterAuditLogs);
    
    // Forms
    document.getElementById('editUserForm').addEventListener('submit', saveUserEdit);
    document.getElementById('resetPasswordForm').addEventListener('submit', resetPassword);
    document.getElementById('settingsForm').addEventListener('submit', saveSettings);
});

// Tab navigation
function initTabs() {
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;
            switchTab(tab);
        });
    });
}

function switchTab(tab) {
    currentTab = tab;
    
    // Update buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.tab === tab) {
            btn.classList.add('active');
        }
    });
    
    // Update content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById('tab-' + tab).classList.add('active');
    
    // Load data for tab
    switch (tab) {
        case 'users':
            if (allUsers.length === 0) loadUsers();
            break;
        case 'scans':
            loadScans();
            break;
        case 'audit':
            loadAuditLogs();
            break;
        case 'settings':
            loadSettings();
            break;
    }
}

// Load admin statistics
async function loadAdminStats() {
    try {
        const response = await fetch(API_BASE + 'admin/stats');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('statUsers').textContent = data.data.total_users || 0;
            document.getElementById('statScans').textContent = data.data.total_scans || 0;
            document.getElementById('statOpenPorts').textContent = data.data.total_open_ports || 0;
            document.getElementById('statSessions').textContent = data.data.active_sessions || 0;
        }
    } catch (error) {
        console.error('Failed to load stats:', error);
    }
}

// User Management
async function loadUsers() {
    try {
        const response = await fetch(API_BASE + 'admin/users');
        const data = await response.json();
        
        if (data.success) {
            allUsers = data.data.users;
            renderUsers(allUsers);
        }
    } catch (error) {
        console.error('Failed to load users:', error);
        document.getElementById('usersTableBody').innerHTML = 
            '<tr><td colspan="8" style="text-align: center; color: #f44336;">Failed to load users</td></tr>';
    }
}

function renderUsers(users) {
    const tbody = document.getElementById('usersTableBody');
    
    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #999;">No users found</td></tr>';
        return;
    }
    
    tbody.innerHTML = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td><strong>${escapeHtml(user.username)}</strong></td>
            <td>${escapeHtml(user.email)}</td>
            <td>${escapeHtml(user.full_name || '-')}</td>
            <td><span class="badge badge-${user.role}">${user.role}</span></td>
            <td><span class="badge badge-${user.status}">${user.status}</span></td>
            <td>${formatDate(user.last_login) || 'Never'}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-small btn-edit" onclick="editUser(${user.id})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn-small btn-reset" onclick="openResetPassword(${user.id}, '${escapeHtml(user.username)}')">
                        <i class="fas fa-key"></i> Reset
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function filterUsers() {
    const search = document.getElementById('userSearch').value.toLowerCase();
    const role = document.getElementById('roleFilter').value;
    const status = document.getElementById('statusFilter').value;
    
    let filtered = allUsers.filter(user => {
        const matchSearch = !search || 
            user.username.toLowerCase().includes(search) ||
            user.email.toLowerCase().includes(search) ||
            (user.full_name && user.full_name.toLowerCase().includes(search));
        
        const matchRole = !role || user.role === role;
        const matchStatus = !status || user.status === status;
        
        return matchSearch && matchRole && matchStatus;
    });
    
    renderUsers(filtered);
}

function editUser(userId) {
    const user = allUsers.find(u => u.id === userId);
    if (!user) return;
    
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUserRole').value = user.role;
    document.getElementById('editUserStatus').value = user.status;
    
    openModal('editUserModal');
}

async function saveUserEdit(e) {
    e.preventDefault();
    
    const userId = document.getElementById('editUserId').value;
    const role = document.getElementById('editUserRole').value;
    const status = document.getElementById('editUserStatus').value;
    
    try {
        const response = await fetch(API_BASE + 'admin/user/update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, role, status })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('User updated successfully');
            closeModal('editUserModal');
            loadUsers();
            loadAdminStats();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Failed to update user');
        console.error(error);
    }
}

function openResetPassword(userId, username) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    openModal('resetPasswordModal');
}

async function resetPassword(e) {
    e.preventDefault();
    
    const userId = document.getElementById('resetUserId').value;
    const password = document.getElementById('newPassword').value;
    const confirm = document.getElementById('confirmPassword').value;
    
    if (password !== confirm) {
        alert('Passwords do not match');
        return;
    }
    
    if (password.length < 8) {
        alert('Password must be at least 8 characters');
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'admin/user/reset-password', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Password reset successfully');
            closeModal('resetPasswordModal');
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Failed to reset password');
        console.error(error);
    }
}

// Scan Management
async function loadScans() {
    try {
        const response = await fetch(API_BASE + 'admin/scans?limit=100');
        const data = await response.json();
        
        if (data.success) {
            allScans = data.data.scans;
            renderScans(allScans);
            populateScanUserFilter(allScans);
        }
    } catch (error) {
        console.error('Failed to load scans:', error);
        document.getElementById('scansTableBody').innerHTML = 
            '<tr><td colspan="9" style="text-align: center; color: #f44336;">Failed to load scans</td></tr>';
    }
}

function renderScans(scans) {
    const tbody = document.getElementById('scansTableBody');
    
    if (scans.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: #999;">No scans found</td></tr>';
        return;
    }
    
    tbody.innerHTML = scans.map(scan => `
        <tr>
            <td>${scan.id}</td>
            <td>${escapeHtml(scan.username)}</td>
            <td>${escapeHtml(scan.target)}</td>
            <td><span class="badge">${scan.scan_mode}</span></td>
            <td><span class="badge badge-${scan.scan_status}">${scan.scan_status}</span></td>
            <td>${scan.open_ports || 0}</td>
            <td>${formatDate(scan.started_at)}</td>
            <td>${scan.duration ? scan.duration + 's' : '-'}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-small btn-edit" onclick="exportScan(${scan.id}, 'json')">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <button class="btn-small btn-delete" onclick="deleteScan(${scan.id})">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function populateScanUserFilter(scans) {
    const uniqueUsers = [...new Set(scans.map(s => s.username))];
    const select = document.getElementById('scanUserFilter');
    
    select.innerHTML = '<option value="">All Users</option>' + 
        uniqueUsers.map(user => `<option value="${escapeHtml(user)}">${escapeHtml(user)}</option>`).join('');
}

function filterScans() {
    const search = document.getElementById('scanSearch').value.toLowerCase();
    const user = document.getElementById('scanUserFilter').value;
    const status = document.getElementById('scanStatusFilter').value;
    
    let filtered = allScans.filter(scan => {
        const matchSearch = !search || scan.target.toLowerCase().includes(search);
        const matchUser = !user || scan.username === user;
        const matchStatus = !status || scan.scan_status === status;
        
        return matchSearch && matchUser && matchStatus;
    });
    
    renderScans(filtered);
}

async function deleteScan(scanId) {
    if (!confirm('Delete this scan? This action cannot be undone.')) return;
    
    try {
        const response = await fetch(API_BASE + 'admin/scan/delete?id=' + scanId, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Scan deleted successfully');
            loadScans();
            loadAdminStats();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Failed to delete scan');
        console.error(error);
    }
}

async function exportScan(scanId, format) {
    try {
        const response = await fetch(API_BASE + 'export/' + format + '?id=' + scanId);
        const data = await response.json();
        
        if (data.success && data.data.url) {
            window.open(data.data.url, '_blank');
        } else {
            alert('Export failed');
        }
    } catch (error) {
        alert('Failed to export');
        console.error(error);
    }
}

// Audit Logs
async function loadAuditLogs() {
    const action = document.getElementById('auditActionFilter').value;
    const search = document.getElementById('auditSearch').value;
    const date = document.getElementById('auditDateFilter').value;
    
    let url = API_BASE + 'admin/audit-logs?limit=100';
    if (action) url += '&action=' + action;
    if (search) url += '&search=' + encodeURIComponent(search);
    if (date) url += '&date=' + date;
    
    try {
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            renderAuditLogs(data.data.logs);
        }
    } catch (error) {
        console.error('Failed to load audit logs:', error);
        document.getElementById('auditLogsContainer').innerHTML = 
            '<p style="text-align: center; color: #f44336;">Failed to load audit logs</p>';
    }
}

function renderAuditLogs(logs) {
    const container = document.getElementById('auditLogsContainer');
    
    if (logs.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-clipboard-list"></i><p>No audit logs found</p></div>';
        return;
    }
    
    container.innerHTML = logs.map(log => `
        <div class="log-entry">
            <strong>${formatDate(log.created_at)}</strong> - 
            <strong>${escapeHtml(log.username || 'System')}</strong> - 
            ${escapeHtml(log.action)}<br>
            ${log.target ? 'Target: ' + escapeHtml(log.target) + '<br>' : ''}
            ${log.ip_address ? 'IP: ' + escapeHtml(log.ip_address) : ''}
        </div>
    `).join('');
}

function filterAuditLogs() {
    loadAuditLogs();
}

// Settings
async function loadSettings() {
    try {
        const response = await fetch(API_BASE + 'admin/settings');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('maxScanRate').value = data.data.max_scan_rate;
            document.getElementById('sessionTimeout').value = data.data.session_timeout;
            document.getElementById('socketTimeout').value = data.data.default_timeout;
            document.getElementById('maxPorts').value = data.data.max_ports_per_scan;
        }
    } catch (error) {
        console.error('Failed to load settings:', error);
    }
}

async function saveSettings(e) {
    e.preventDefault();
    
    const settings = {
        max_scan_rate: parseInt(document.getElementById('maxScanRate').value),
        session_timeout: parseInt(document.getElementById('sessionTimeout').value),
        default_timeout: parseInt(document.getElementById('socketTimeout').value),
        max_ports_per_scan: parseInt(document.getElementById('maxPorts').value)
    };
    
    try {
        const response = await fetch(API_BASE + 'admin/settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(settings)
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Settings saved\n\n' + (data.data.note || ''));
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Failed to save settings');
        console.error(error);
    }
}

// System Info - Download logs
function downloadLogs() {
    alert('Logs download functionality requires server-side implementation.\nFor now, check logs/ directory on the server.');
}

// Utilities
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

async function logout() {
    await fetch(API_BASE + 'auth/logout', { method: 'POST' });
    window.location.href = 'index.php';
}

function formatDate(dateString) {
    if (!dateString) return null;
    const date = new Date(dateString);
    return date.toLocaleString();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
