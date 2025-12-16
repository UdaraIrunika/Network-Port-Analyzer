#!/bin/bash

# Network Port Analyzer - Quick Setup Script for Linux/Mac

echo "========================================"
echo "Network Port Analyzer - Quick Setup"
echo "For Linux/Mac/LAMP Stack"
echo "========================================"
echo ""

# Check if running from correct directory
if [ ! -f "config/config.php" ]; then
    echo "ERROR: Please run this script from the project root directory"
    exit 1
fi

echo "[1/5] Checking prerequisites..."
echo ""

# Check PHP
if ! command -v php &> /dev/null; then
    echo "ERROR: PHP not found"
    echo "Please install PHP 7.4 or higher"
    exit 1
fi

echo "PHP found:"
php -v | head -n 1
echo ""

# Check MySQL
if ! command -v mysql &> /dev/null; then
    echo "WARNING: MySQL command not found"
    echo "You'll need to import the database manually"
    MANUAL_DB=1
else
    echo "MySQL found:"
    mysql --version
    echo ""
fi

echo "[2/5] Creating required directories..."
mkdir -p exports logs
chmod 755 exports logs

# If running as root or with sudo, set proper ownership
if [ "$EUID" -eq 0 ]; then
    chown -R www-data:www-data exports logs 2>/dev/null || chown -R apache:apache exports logs 2>/dev/null
fi

echo "Created: exports/"
echo "Created: logs/"
echo ""

echo "[3/5] Setting up database..."
echo ""

if [ -n "$MANUAL_DB" ]; then
    echo "Please import database/schema.sql manually"
    echo "1. Login to MySQL"
    echo "2. CREATE DATABASE network_port_analyzer;"
    echo "3. USE network_port_analyzer;"
    echo "4. SOURCE $(pwd)/database/schema.sql;"
    echo ""
    read -p "Press Enter after database setup is complete..."
else
    read -p "Enter MySQL root password (press Enter if none): " -s DB_PASSWORD
    echo ""
    
    if [ -z "$DB_PASSWORD" ]; then
        mysql -u root < database/schema.sql 2>/dev/null
    else
        mysql -u root -p"$DB_PASSWORD" < database/schema.sql 2>/dev/null
    fi
    
    if [ $? -eq 0 ]; then
        echo "Database created successfully!"
    else
        echo "ERROR: Database import failed"
        echo "Please import database/schema.sql manually"
    fi
fi
echo ""

echo "[4/5] Configuration check..."
echo "Current configuration:"
echo "- Database: network_port_analyzer"
echo "- User: root"
echo "- Base URL: http://localhost/network%20port%20analyzer/"
echo ""
echo "Edit config/config.php if you need to change these settings"
echo ""

echo "[5/5] Testing installation..."
php -r "echo 'PHP test: OK\n';"

# Check Apache
if command -v apache2ctl &> /dev/null; then
    echo "Apache found"
    if apache2ctl -M 2>/dev/null | grep -q rewrite_module; then
        echo "mod_rewrite: enabled"
    else
        echo "WARNING: mod_rewrite not enabled"
        echo "Run: sudo a2enmod rewrite && sudo systemctl restart apache2"
    fi
elif command -v httpd &> /dev/null; then
    echo "Apache found"
    if httpd -M 2>/dev/null | grep -q rewrite_module; then
        echo "mod_rewrite: enabled"
    else
        echo "WARNING: mod_rewrite not enabled"
    fi
fi

echo ""
echo "========================================"
echo "Setup Complete!"
echo "========================================"
echo ""
echo "Next steps:"
echo "1. Start Apache and MySQL"
echo "2. Open: http://localhost/network%20port%20analyzer/"
echo "3. Login with: admin / Admin@123"
echo "4. IMPORTANT: Change default passwords!"
echo ""
echo "Default accounts:"
echo "- Admin: admin / Admin@123"
echo "- Test User: testuser / Test@123"
echo ""
echo "Documentation:"
echo "- README.md - Project overview"
echo "- INSTALL.md - Detailed installation guide"
echo "- SECURITY.md - Security guidelines"
echo ""
echo "========================================"
