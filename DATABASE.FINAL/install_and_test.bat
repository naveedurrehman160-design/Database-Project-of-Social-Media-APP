@echo off
REM ==========================================
REM Complete Database Installation & Test
REM ==========================================

echo ==========================================
echo Subconscious Social - Database Test
echo ==========================================
echo.

REM Check if MySQL is running
echo Checking MySQL installation...
where mysql >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: MySQL is not installed or not in PATH
    echo.
    echo Please make sure MySQL/XAMPP is installed and running
    pause
    exit /b 1
)

echo MySQL found!
echo.

REM Set default user
set MYSQL_USER=root
set MYSQL_HOST=localhost

echo Using MySQL user: %MYSQL_USER%
echo.

REM Step 1: Create database and schema
echo ==========================================
echo Step 1: Creating Database Schema
echo ==========================================
echo Running schema.sql...
echo.

mysql -h %MYSQL_HOST% -u %MYSQL_USER% < "%~dp0schema.sql" 2>error.log

if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Failed to create database schema
    echo Check error.log for details
    type error.log
    pause
    exit /b 1
)

echo ✅ Database schema created successfully!
echo.

REM Step 2: Load seed data
echo ==========================================
echo Step 2: Loading Seed Data
echo ==========================================
echo Running seed_data.sql...
echo.

mysql -h %MYSQL_HOST% -u %MYSQL_USER% < "%~dp0seed_data.sql" 2>>error.log

if %ERRORLEVEL% NEQ 0 (
    echo WARNING: Some issues loading seed data
    echo Check error.log for details
    type error.log
) else (
    echo ✅ Seed data loaded successfully!
)
echo.

REM Step 3: Run tests
echo ==========================================
echo Step 3: Running Database Tests
echo ==========================================
echo Running test_database.sql...
echo.

mysql -h %MYSQL_HOST% -u %MYSQL_USER% -t < "%~dp0test_database.sql" > test_results.txt 2>>error.log

if %ERRORLEVEL% NEQ 0 (
    echo WARNING: Some tests may have failed
    echo Check error.log and test_results.txt for details
) else (
    echo ✅ All tests completed!
)
echo.

REM Display test results
echo ==========================================
echo Test Results Summary
echo ==========================================
type test_results.txt
echo.

REM Clean up error log if empty
for %%A in (error.log) do if %%~zA==0 del error.log

echo ==========================================
echo Database Installation Complete!
echo ==========================================
echo.
echo Database: subconscious_social
echo Host: %MYSQL_HOST%
echo User: %MYSQL_USER%
echo.
echo Demo Accounts (password: password123):
echo - sarah@gmail.com
echo - mike@gmail.com  
echo - emma@gmail.com
echo.
echo Files created:
echo - test_results.txt (test output)
if exist error.log echo - error.log (errors if any)
echo.
echo You can now start building your PHP backend!
echo.
pause
