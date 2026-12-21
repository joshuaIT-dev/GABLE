@echo off
setlocal
set "DB=dbgable"
set "BIN=C:\xampp\mysql\bin"
set "SQL=%~dp0dbgable.sql"
set "TMPSQL=%~dp0dbgable.tmp"

"%BIN%\mysqldump.exe" -u root --default-character-set=utf8mb4 --routines --result-file="%TMPSQL%" %DB%
if errorlevel 1 goto failed
move /y "%TMPSQL%" "%SQL%" >nul
if errorlevel 1 goto failed
echo Saved to %SQL%. Now commit and push it.
goto end

:failed
echo Export FAILED. Is MySQL running in XAMPP?
if exist "%TMPSQL%" del "%TMPSQL%"

:end
pause
