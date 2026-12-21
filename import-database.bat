@echo off
setlocal
set "DB=dbgable"
set "BIN=C:\xampp\mysql\bin"
set "SQL=%~dp0dbgable.sql"
set "OPT=-u root --default-character-set=utf8mb4"

if not exist "%BIN%\mysql.exe" echo XAMPP MySQL not found in %BIN% & goto end
if not exist "%SQL%" echo Cannot find %SQL% & goto end
"%BIN%\mysql.exe" %OPT% -e "SELECT 1" >nul
if errorlevel 1 echo Start MySQL in the XAMPP Control Panel first. & goto end

echo This will REPLACE your local "%DB%" database with dbgable.sql
set "OK="
set /p OK=Type Y to continue: 
if /i not "%OK%"=="Y" goto end

"%BIN%\mysql.exe" %OPT% -e "USE %DB%" >nul 2>&1
if errorlevel 1 goto import

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd-HHmmss"') do set "STAMP=%%i"
set "BACKUP=%~dp0backup-%DB%-%STAMP%.sql"
"%BIN%\mysqldump.exe" %OPT% --routines --result-file="%BACKUP%" %DB%
if errorlevel 1 echo Backup failed, nothing was changed. & goto end
echo Old database saved to %BACKUP%

:import
"%BIN%\mysql.exe" %OPT% -e "DROP DATABASE IF EXISTS %DB%; CREATE DATABASE %DB% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 echo Could not recreate the database. & goto end
"%BIN%\mysql.exe" %OPT% %DB% < "%SQL%"
if errorlevel 1 echo Import FAILED. See the error above. & goto end
echo Done! Database is up to date.

:end
pause
