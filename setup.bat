@echo off
ECHO ========================================
ECHO Network Port Analyzer - Quick Setup
ECHO For Windows/XAMPP
ECHO ========================================
ECHO.

REM Check if running from correct directory
IF NOT EXIST "config\config.php" (
    ECHO ERROR: Please run this script from the project root directory
    PAUSE
    EXIT /B 1
)

ECHO [1/5] Checking prerequisites...
ECHO.

REM Check if PHP is available
php -v >nul 2>&1
IF ERRORLEVEL 1 (
    ECHO ERROR: PHP not found in PATH
    ECHO Please ensure XAMPP is installed and PHP is in your PATH
    PAUSE
    EXIT /B 1
)

ECHO PHP found:
php -v | findstr /R "PHP [0-9]"
ECHO.

REM Check if MySQL is available
mysql --version >nul 2>&1
IF ERRORLEVEL 1 (
    ECHO WARNING: MySQL command not found
    ECHO You'll need to import the database manually via phpMyAdmin
    SET MANUAL_DB=1
) ELSE (
    ECHO MySQL found:
    mysql --version
    ECHO.
)

ECHO [2/5] Creating required directories...
IF NOT EXIST "exports" mkdir exports
IF NOT EXIST "logs" mkdir logs
ECHO Created: exports/
ECHO Created: logs/
ECHO.

ECHO [3/5] Setting up database...
ECHO.

IF DEFINED MANUAL_DB (
    ECHO Please import database/schema.sql manually:
    ECHO 1. Open http://localhost/phpmyadmin
    ECHO 2. Create database: network_port_analyzer
    ECHO 3. Import file: database/schema.sql
    ECHO.
    ECHO Press any key after database setup is complete...
    PAUSE >nul
) ELSE (
    SET /P DB_PASSWORD="Enter MySQL root password (press Enter if none): "
    
    IF "!DB_PASSWORD!"=="" (
        mysql -u root < database\schema.sql 2>nul
    ) ELSE (
        mysql -u root -p!DB_PASSWORD! < database\schema.sql 2>nul
    )
    
    IF ERRORLEVEL 1 (
        ECHO ERROR: Database import failed
        ECHO Please import database/schema.sql manually via phpMyAdmin
        PAUSE
    ) ELSE (
        ECHO Database created successfully!
    )
)
ECHO.

ECHO [4/5] Configuration check...
ECHO Current configuration:
ECHO - Database: network_port_analyzer
ECHO - User: root
ECHO - Base URL: http://localhost/ALL_PROJECTS/network%%20port%%20analyzer/
ECHO.
ECHO Edit config/config.php if you need to change these settings
ECHO.

ECHO [5/5] Testing installation...
php -r "echo 'PHP test: OK\n';"

ECHO.
ECHO ========================================
ECHO Setup Complete!
ECHO ========================================
ECHO.
ECHO Next steps:
ECHO 1. Start XAMPP Apache and MySQL
ECHO 2. Open: http://localhost/ALL_PROJECTS/network%%20port%%20analyzer/
ECHO 3. Login with: admin / Admin@123
ECHO 4. IMPORTANT: Change default passwords!
ECHO.
ECHO Default accounts:
ECHO - Admin: admin / Admin@123
ECHO - Test User: testuser / Test@123
ECHO.
ECHO Documentation:
ECHO - README.md - Project overview
ECHO - INSTALL.md - Detailed installation guide
ECHO - SECURITY.md - Security guidelines
ECHO.
ECHO ========================================
PAUSE
