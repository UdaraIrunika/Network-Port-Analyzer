// Dark Mode Toggle
document.addEventListener('DOMContentLoaded', () => {
    // Check for saved theme preference or default to light mode
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    if (currentTheme === 'dark') {
        document.body.classList.add('dark-mode');
    }
    
    // Create dark mode toggle button
    const darkModeToggle = document.createElement('button');
    darkModeToggle.className = 'dark-mode-toggle';
    darkModeToggle.innerHTML = `
        <i class="fas fa-sun sun-icon"></i>
        <i class="fas fa-moon moon-icon"></i>
    `;
    darkModeToggle.setAttribute('aria-label', 'Toggle dark mode');
    darkModeToggle.title = 'Toggle dark mode';
    
    // Find nav-user and insert toggle before it
    const navUser = document.querySelector('.nav-user');
    if (navUser) {
        navUser.parentNode.insertBefore(darkModeToggle, navUser);
    }
    
    // Toggle dark mode
    darkModeToggle.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        
        // Save theme preference
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark');
        } else {
            localStorage.setItem('theme', 'light');
        }
    });
});
