// Authentication JavaScript
// API endpoint relative to application root
const API_BASE = 'backend/api.php?endpoint=';

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    // Check if already logged in
    checkAuthStatus();
});

async function handleLogin(e) {
    e.preventDefault();
    
    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    
    const errorDiv = document.getElementById('loginError');
    const successDiv = document.getElementById('loginSuccess');
    
    errorDiv.style.display = 'none';
    successDiv.style.display = 'none';
    
    try {
        const response = await fetch(API_BASE + 'auth/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            successDiv.textContent = 'Login successful! Redirecting...';
            successDiv.style.display = 'block';
            
            // Store user info
            localStorage.setItem('user', JSON.stringify(data.data.user));
            
            setTimeout(() => {
                window.location.href = 'dashboard.php';
            }, 1000);
        } else {
            errorDiv.textContent = data.error || 'Login failed';
            errorDiv.style.display = 'block';
        }
    } catch (error) {
        errorDiv.textContent = 'Connection error. Please try again.';
        errorDiv.style.display = 'block';
        console.error('Login error:', error);
    }
}

async function checkAuthStatus() {
    try {
        const response = await fetch(API_BASE + 'auth/status');
        const data = await response.json();
        
        if (data.success && data.data.authenticated) {
            // Already logged in, redirect to dashboard
            if (window.location.pathname.includes('index.php') || 
                window.location.pathname.endsWith('/') ||
                window.location.pathname.includes('register.php')) {
                window.location.href = 'dashboard.php';
            }
        }
    } catch (error) {
        console.error('Auth check error:', error);
    }
}
