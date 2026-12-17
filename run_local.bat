@echo off
setlocal
rem Rokto - run locally with one double-click
rem Put this file in the project folder (next to index.php)
rem Needs XAMPP installed in C:\xampp

set XAMPP=C:\xampp
set PORT=8000
cd /d "%~dp0"

if not exist "%XAMPP%\php\php.exe" (
  echo XAMPP not found in %XAMPP%. Change the XAMPP line at the top of this file.
  pause
  exit /b 1
)

rem 1. env.php for local run (only first time)
if not exist env.php (
  powershell -NoProfile -Command "(Get-Content env.example.php) -replace 'http://localhost/rokto-blood-bank','http://localhost:%PORT%' | Set-Content env.php"
  echo env.php created
)

rem 2. start MySQL if it is not running
tasklist /FI "IMAGENAME eq mysqld.exe" | find /I "mysqld.exe" >nul
if errorlevel 1 (
  echo Starting MySQL...
  start "MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
  timeout /t 6 /nobreak >nul
)

rem 3. database (safe to run every time)
"%XAMPP%\mysql\bin\mysql.exe" -u root < sql\install.sql
if errorlevel 1 (
  echo Database import failed. Is MySQL running? Is root password empty?
  pause
  exit /b 1
)
"%XAMPP%\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 blood_donation < sql\demo_donors.sql
echo Database ready (with demo donors)

rem 4. admin account (only first time)
if not exist logs\.admin_done (
  set /p ADMIN_EMAIL=Admin email: 
  set /p ADMIN_PHONE=Admin phone 01XXXXXXXXX: 
  call :makeadmin
)

rem 5. open the site and start the server
start "" http://localhost:%PORT%/
echo Site running at http://localhost:%PORT%/  (close this window to stop)
"%XAMPP%\php\php.exe" -S localhost:%PORT%
exit /b 0

:makeadmin
"%XAMPP%\php\php.exe" tools\create_admin.php %ADMIN_EMAIL% "Site Admin" %ADMIN_PHONE%
if not errorlevel 1 (
  echo done> logs\.admin_done
  echo Save the temporary password above. Press any key to continue.
  pause >nul
)
exit /b 0
