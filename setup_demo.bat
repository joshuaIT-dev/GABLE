@echo off
setlocal EnableExtensions
cd /d "%~dp0"
title GABLE demo setup - development only

rem --- find PHP: PATH first, then the XAMPP folder that contains this project ---
set "PHP="
where php >nul 2>nul && set "PHP=php"
for %%I in ("%~dp0..\..\..") do set "XROOT=%%~fI"
if not defined PHP if exist "%XROOT%\php\php.exe" set "PHP=%XROOT%\php\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP goto nophp
if not exist "tools\migrate.php" goto notroot

:menu
cls
echo ==================================================
echo   GABLE demo setup - development only
echo ==================================================
echo   Before you start:
echo     - Apache and MySQL are running in XAMPP
echo     - full_system.sql is imported into your database
echo     - your private config.php is in place
echo.
echo   1  Run database migrations
echo   2  Create demo accounts
echo   3  Add leaderboard demo data
echo   4  Do 1, 2 and 3 in order
echo   5  Reset a password
echo   6  Open the XAMPP Control Panel
echo   7  Exit
echo.
set "choice="
set /p "choice=Choose 1-7: "
if "%choice%"=="1" goto c1
if "%choice%"=="2" goto c2
if "%choice%"=="3" goto c3
if "%choice%"=="4" goto c4
if "%choice%"=="5" goto c5
if "%choice%"=="6" goto c6
if "%choice%"=="7" goto done
goto menu

:c1
call :needconfig || goto pause_menu
call :run migrate.php
goto pause_menu

:c2
call :needconfig || goto pause_menu
call :confirm || goto pause_menu
call :run seed_demo.php
goto pause_menu

:c3
call :needconfig || goto pause_menu
call :confirm || goto pause_menu
call :run seed_leaderboard.php
goto pause_menu

:c4
call :needconfig || goto pause_menu
call :confirm || goto pause_menu
call :run migrate.php || goto pause_menu
call :run seed_demo.php || goto pause_menu
call :run seed_leaderboard.php
goto pause_menu

:c5
call :needconfig || goto pause_menu
set "role="
set "num="
set "pw="
set /p "role=Account type (admin, instructor or student): "
set /p "num=Login ID number: "
set /p "pw=New password (press Enter for Demo#2026): "
if defined pw goto reset_with_pw
"%PHP%" tools\reset_password.php %role% %num%
goto pause_menu
:reset_with_pw
"%PHP%" tools\reset_password.php %role% %num% "%pw%"
goto pause_menu

:c6
if exist "%XROOT%\xampp-control.exe" (
  start "" "%XROOT%\xampp-control.exe"
) else (
  echo The XAMPP Control Panel was not found next to this project. Open it from the Start menu.
)
goto pause_menu

:pause_menu
echo.
pause
goto menu

rem ---------- helpers ----------
:needconfig
"%PHP%" -r "require 'assets/php/config.php'; echo 'CONFIG_OK';" > "%TEMP%\gable_check.txt" 2>&1
findstr /c:"CONFIG_OK" "%TEMP%\gable_check.txt" >nul
if errorlevel 1 (
  echo.
  echo The project configuration could not be loaded:
  type "%TEMP%\gable_check.txt"
  echo.
  echo Create your private config first. See HANDOFF_mood_semester_history.md.
  exit /b 1
)
exit /b 0

:confirm
echo.
echo This adds demo data to the database named in your private config.
echo Only use it on a development database, never on real data.
set "ok="
set /p "ok=Type YES to continue: "
if /i "%ok%"=="YES" exit /b 0
echo Cancelled.
exit /b 1

:run
echo.
echo --- php tools\%~1 ---
"%PHP%" "tools\%~1"
set "rc=%errorlevel%"
echo.
if not "%rc%"=="0" echo That step reported a problem. Read the message above.
exit /b %rc%

:nophp
echo PHP was not found.
echo Open the XAMPP Control Panel, click Shell, and run setup_demo.bat from there,
echo or add the XAMPP php folder to your PATH.
pause
exit /b 1

:notroot
echo Run this file from the project folder, the one that contains the tools folder.
pause
exit /b 1

:done
endlocal
exit /b 0
