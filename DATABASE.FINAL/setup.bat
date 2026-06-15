@echo off
REM ==========================================
REM MySQL Database Setup Script
REM Subconscious Social Application
REM PAKISTANI DATA ONLY
REM ==========================================

echo ==========================================
echo Subconscious Social - Database Setup
echo ==========================================
echo.

REM Check if MySQL is installed
where mysql >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: MySQL is not installed or not in PATH
    echo Please install MySQL and add it to your PATH
    pause
    exit /b 1
)

echo MySQL found!
echo.

REM Prompt for MySQL credentials
set /p MYSQL_USER="Enter MySQL username (default: root): "
if "%MYSQL_USER%"=="" set MYSQL_USER=root

echo.
echo Enter MySQL password for user '%MYSQL_USER%' (press Enter if no password):

REM Create the database and tables
echo.
echo Step 1: Creating database and tables...
mysql -u %MYSQL_USER% -p < "%~dp0schema.sql"

if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Failed to create database schema
    pause
    exit /b 1
)

echo Database schema created successfully!
echo.

REM Ask if user wants to load seed data
set /p LOAD_SEED="Do you want to load Pakistani sample data? (Y/N): "

if /i "%LOAD_SEED%"=="Y" (
    echo.
    echo Step 2: Loading Pakistani seed data...
    echo NOTE: This will DELETE all old data and load fresh Pakistani data!
    mysql -u %MYSQL_USER% -p < "%~dp0seed_data.sql"
    
    if %ERRORLEVEL% NEQ 0 (
        echo WARNING: Failed to load seed data
    ) else (
        echo Seed data loaded successfully!
        echo.
        echo Pakistani users created with password: password123
        echo - atif_ijaz (Atif Ijaz)
        echo - farhan_saeed (Farhan Saeed)
        echo - hashir_mustafa (Hashir Mustafa)
        echo - ayesha_khan (Ayesha Khan)
        echo - bilal_ahmed (Bilal Ahmed)
        echo - zainab_ali (Zainab Ali)
        echo - usman_malik (Usman Malik)
        echo - sana_hassan (Sana Hassan)
        echo - admin (Admin Account)
    )
)

echo.
echo ==========================================
echo Database setup complete!
echo ==========================================
echo.
echo Database Name: subconscious_social
echo.
echo Next steps:
echo 1. Copy all PHP files to XAMPP htdocs folder
echo 2. Test login with: atif_ijaz / password123
echo 3. Each user will see their own profile!
echo.
pause