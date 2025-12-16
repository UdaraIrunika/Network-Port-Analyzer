// Dashboard JavaScript
// API endpoint relative to application root
const API_BASE = 'backend/api.php?endpoint=';
let currentScanId = null;
let csrfToken = null;

document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    checkAuth();
    
    // Load user stats
    loadUserStats();
    
    // Setup event listeners
    setupEventListeners();
});

async function checkAuth() {
    try {
        const response = await fetch(API_BASE + 'auth/status');
        const data = await response.json();
        
        if (!data.success || !data.data.authenticated) {
            window.location.href = 'index.php';
            return;
        }
        
        // Set user info
        const user = data.data.user;
        document.getElementById('username').textContent = user.username;
        csrfToken = data.data.csrf_token;
        
        // Store user
        localStorage.setItem('user', JSON.stringify(user));
    } catch (error) {
        console.error('Auth check error:', error);
        window.location.href = 'index.php';
    }
}

function setupEventListeners() {
    // Logout button
    document.getElementById('logoutBtn').addEventListener('click', handleLogout);
    
    // Scan form
    document.getElementById('scanForm').addEventListener('submit', handleScanSubmit);
    
    // Scan mode change
    document.getElementById('scanMode').addEventListener('change', (e) => {
        const portRangeGroup = document.getElementById('portRangeGroup');
        if (e.target.value === 'full') {
            portRangeGroup.style.display = 'block';
        } else {
            portRangeGroup.style.display = 'none';
        }
    });
    
    // Stop scan button
    document.getElementById('stopScanBtn').addEventListener('click', handleStopScan);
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

async function loadUserStats() {
    try {
        const response = await fetch(API_BASE + 'user/stats');
        const data = await response.json();
        
        if (data.success && data.data.stats) {
            const stats = data.data.stats;
            document.getElementById('totalScans').textContent = stats.total_scans || 0;
            document.getElementById('completedScans').textContent = stats.completed_scans || 0;
            document.getElementById('openPorts').textContent = stats.total_open_ports || 0;
            document.getElementById('avgDuration').textContent = Math.round(stats.avg_duration || 0) + 's';
        }
    } catch (error) {
        console.error('Stats loading error:', error);
    }
}

async function handleScanSubmit(e) {
    e.preventDefault();
    
    const target = document.getElementById('target').value;
    const mode = document.getElementById('scanMode').value;
    const portRange = document.getElementById('portRange').value;
    const acceptTerms = document.getElementById('acceptTerms').checked;
    
    if (!acceptTerms) {
        alert('You must accept the terms to proceed.');
        return;
    }
    
    // Prepare scan data
    const scanData = {
        target: target,
        mode: mode,
        csrf_token: csrfToken
    };
    
    if (mode === 'full' && portRange) {
        scanData.port_range = portRange;
    }
    
    // Show progress
    showScanProgress(target, mode);
    
    try {
        const response = await fetch(API_BASE + 'scan/start', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(scanData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentScanId = data.data.scan_id;
            displayResults(data.data);
            loadUserStats(); // Refresh stats
        } else {
            alert('Scan failed: ' + data.error);
            hideScanProgress();
        }
    } catch (error) {
        console.error('Scan error:', error);
        alert('Scan failed. Please try again.');
        hideScanProgress();
    }
}

let scanProgressInterval = null;

function showScanProgress(target, mode) {
    document.getElementById('startScanBtn').style.display = 'none';
    document.getElementById('stopScanBtn').style.display = 'inline-flex';
    
    const progressCard = document.getElementById('scanProgress');
    progressCard.style.display = 'block';
    
    document.getElementById('progressTarget').textContent = target;
    document.getElementById('progressMode').textContent = mode.toUpperCase();
    document.getElementById('progressStatus').textContent = 'Scanning...';
    
    // Poll server for actual progress
    scanProgressInterval = setInterval(async () => {
        if (!currentScanId) return;
        
        try {
            const response = await fetch(API_BASE + 'scan/status?id=' + currentScanId);
            const data = await response.json();
            
            if (data.success && data.data.scan) {
                const scan = data.data.scan;
                const progress = scan.total_ports > 0 
                    ? Math.round((scan.scanned_ports / scan.total_ports) * 100) 
                    : 0;
                
                const progressBar = document.getElementById('progressBar');
                progressBar.style.width = progress + '%';
                document.getElementById('progressText').textContent = progress + '%';
                document.getElementById('progressStatus').textContent = 
                    `Scanned ${scan.scanned_ports} of ${scan.total_ports} ports`;
                
                if (scan.scan_status === 'completed' || scan.scan_status === 'failed') {
                    clearInterval(scanProgressInterval);
                    if (scan.scan_status === 'completed') {
                        displayResults(data.data);
                    } else {
                        alert('Scan failed: ' + (scan.error_message || 'Unknown error'));
                        hideScanProgress();
                    }
                }
            }
        } catch (error) {
            console.error('Progress poll error:', error);
        }
    }, 1000); // Poll every second
}

function hideScanProgress() {
    if (scanProgressInterval) {
        clearInterval(scanProgressInterval);
        scanProgressInterval = null;
    }
    document.getElementById('startScanBtn').style.display = 'inline-flex';
    document.getElementById('stopScanBtn').style.display = 'none';
    document.getElementById('scanProgress').style.display = 'none';
}

async function handleStopScan() {
    if (!currentScanId) return;
    
    try {
        await fetch(API_BASE + 'scan/stop?id=' + currentScanId, {
            method: 'POST'
        });
        
        hideScanProgress();
        alert('Scan stopped.');
    } catch (error) {
        console.error('Stop scan error:', error);
    }
}

function displayResults(data) {
    hideScanProgress();
    
    const resultsCard = document.getElementById('resultsCard');
    resultsCard.style.display = 'block';
    
    // Display summary
    const summary = data.summary;
    const summaryHTML = `
        <div class="summary-item">
            <h4>${summary.total}</h4>
            <p>Total Ports</p>
        </div>
        <div class="summary-item">
            <h4 style="color: var(--danger-color);">${summary.open}</h4>
            <p>Open</p>
        </div>
        <div class="summary-item">
            <h4 style="color: var(--light-text);">${summary.closed}</h4>
            <p>Closed</p>
        </div>
        <div class="summary-item">
            <h4 style="color: var(--warning-color);">${summary.filtered}</h4>
            <p>Filtered</p>
        </div>
    `;
    document.getElementById('resultsSummary').innerHTML = summaryHTML;
    
    // Display results table
    const results = data.results;
    const tbody = document.getElementById('resultsTableBody');
    tbody.innerHTML = '';
    
    results.forEach(result => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><strong>${result.port}</strong></td>
            <td>${result.protocol.toUpperCase()}</td>
            <td><span class="badge badge-${result.status}">${result.status.toUpperCase()}</span></td>
            <td>${result.service || 'Unknown'}</td>
            <td>${result.version || 'N/A'}</td>
            <td><span class="badge badge-${result.risk_level.toLowerCase()}">${result.risk_level}</span></td>
            <td>${result.response_time}ms</td>
        `;
        tbody.appendChild(row);
    });
    
    // Scroll to results
    resultsCard.scrollIntoView({ behavior: 'smooth' });
}

async function exportResults(format) {
    if (!currentScanId) {
        alert('No scan results to export.');
        return;
    }
    
    try {
        // Show loading state
        const button = event.target.closest('button');
        if (button) {
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            button.disabled = true;
            
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.disabled = false;
            }, 3000);
        }
        
        const response = await fetch(API_BASE + 'export/' + format + '?id=' + currentScanId);
        const data = await response.json();
        
        if (data.success) {
            // Create and trigger download link
            const link = document.createElement('a');
            link.href = data.data.url;
            link.download = `scan_report_${currentScanId}.${format}`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            showNotification(`${format.toUpperCase()} report generated successfully!`, 'success');
        } else {
            showNotification('Export failed: ' + data.error, 'error');
        }
    } catch (error) {
        console.error('Export error:', error);
        showNotification('Export failed. Please try again.', 'error');
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10000;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.3s ease;
    `;
    notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i> ${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
