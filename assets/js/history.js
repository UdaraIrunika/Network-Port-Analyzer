// History JavaScript
// API endpoint relative to application root
const API_BASE = 'backend/api.php?endpoint=';

document.addEventListener('DOMContentLoaded', () => {
    checkAuth();
    loadHistory();
    
    document.getElementById('logoutBtn').addEventListener('click', handleLogout);
});

async function checkAuth() {
    try {
        const response = await fetch(API_BASE + 'auth/status');
        const data = await response.json();
        
        if (!data.success || !data.data.authenticated) {
            window.location.href = 'index.php';
            return;
        }
        
        const user = data.data.user;
        document.getElementById('username').textContent = user.username;
    } catch (error) {
        console.error('Auth check error:', error);
        window.location.href = 'index.php';
    }
}

async function handleLogout() {
    try {
        await fetch(API_BASE + 'auth/logout', { method: 'POST' });
        localStorage.removeItem('user');
        window.location.href = 'index.php';
    } catch (error) {
        console.error('Logout error:', error);
    }
}

async function loadHistory() {
    try {
        const response = await fetch(API_BASE + 'history/list?limit=50');
        const data = await response.json();
        
        if (data.success && data.data.history) {
            displayHistory(data.data.history);
        } else {
            document.getElementById('historyTableBody').innerHTML = 
                '<tr><td colspan="8" class="text-center">Failed to load history</td></tr>';
        }
    } catch (error) {
        console.error('History loading error:', error);
        document.getElementById('historyTableBody').innerHTML = 
            '<tr><td colspan="8" class="text-center">Error loading history</td></tr>';
    }
}

function displayHistory(history) {
    const tbody = document.getElementById('historyTableBody');
    
    if (history.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center">No scan history found</td></tr>';
        return;
    }
    
    tbody.innerHTML = '';
    
    history.forEach(scan => {
        const row = document.createElement('tr');
        
        const statusBadge = getStatusBadge(scan.scan_status);
        const formattedDate = new Date(scan.started_at).toLocaleString();
        
        row.innerHTML = `
            <td><strong>${scan.id}</strong></td>
            <td>${scan.target}</td>
            <td>${scan.scan_mode.toUpperCase()}</td>
            <td>${statusBadge}</td>
            <td><span class="badge badge-high">${scan.open_ports}</span></td>
            <td>${formattedDate}</td>
            <td>${scan.duration}s</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewScan(${scan.id})">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-success" onclick="exportScan(${scan.id}, 'json')">
                    <i class="fas fa-download"></i>
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteScan(${scan.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        
        tbody.appendChild(row);
    });
}

function getStatusBadge(status) {
    const badges = {
        'completed': '<span class="badge badge-low">COMPLETED</span>',
        'running': '<span class="badge badge-info">RUNNING</span>',
        'failed': '<span class="badge badge-critical">FAILED</span>',
        'cancelled': '<span class="badge badge-medium">CANCELLED</span>'
    };
    return badges[status] || '<span class="badge badge-info">' + status.toUpperCase() + '</span>';
}

async function viewScan(scanId) {
    // In a full implementation, you'd show scan details in a modal
    window.location.href = 'dashboard.php?scan=' + scanId;
}

async function exportScan(scanId, format) {
    try {
        const response = await fetch(API_BASE + 'export/' + format + '?id=' + scanId);
        const data = await response.json();
        
        if (data.success) {
            window.open(data.data.url, '_blank');
        } else {
            alert('Export failed: ' + data.error);
        }
    } catch (error) {
        console.error('Export error:', error);
        alert('Export failed.');
    }
}

async function deleteScan(scanId) {
    if (!confirm('Are you sure you want to delete this scan?')) {
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'history/delete?id=' + scanId, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (data.success) {
            loadHistory(); // Reload history
        } else {
            alert('Delete failed: ' + data.error);
        }
    } catch (error) {
        console.error('Delete error:', error);
        alert('Delete failed.');
    }
}
