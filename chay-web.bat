@echo off
chcp 65001 >nul
rem Chay web bang PHP portable (tools\php) + MySQL rieng (cong 3307), khong can XAMPP.
set "PHPDIR=%~dp0tools\php"
set "PHP=%PHPDIR%\php.exe"
set "MYSQLBIN=C:\Program Files\MySQL\MySQL Server 8.0\bin"
set "DATADIR=%~dp0tools\mysql-data"
set "SQLFILE=%~dp0LTW BAI3\database\supplier_db.sql"

if not exist "%PHP%" (
    echo Khong tim thay PHP tai %PHP%.
    pause & exit /b 1
)
if not exist "%MYSQLBIN%\mysqld.exe" (
    echo Khong tim thay MySQL Server 8.0 tai %MYSQLBIN%.
    pause & exit /b 1
)

if exist "%DATADIR%\mysql\" goto startdb
echo Lan dau chay: dang tao du lieu MySQL...
"%MYSQLBIN%\mysqld.exe" --no-defaults --initialize-insecure "--datadir=%DATADIR%" --console
if errorlevel 1 (
    echo Tao du lieu MySQL that bai.
    pause & exit /b 1
)

:startdb
echo Dang khoi dong MySQL tren cong 3307...
start "MySQL 3307 - dong cua so nay de tat" /min "%MYSQLBIN%\mysqld.exe" --no-defaults "--datadir=%DATADIR%" --port=3307 --mysqlx=OFF --console

set /a TRIES=0
:waitdb
"%MYSQLBIN%\mysqladmin.exe" -h 127.0.0.1 -P 3307 -u root --silent ping >nul 2>&1
if not errorlevel 1 goto dbready
set /a TRIES+=1
if %TRIES% geq 30 (
    echo MySQL khong khoi dong duoc sau 30 giay.
    pause & exit /b 1
)
timeout /t 1 /nobreak >nul
goto waitdb

:dbready
if exist "%DATADIR%\supplier_db\" goto startweb
echo Dang nap du lieu mau...
"%MYSQLBIN%\mysql.exe" -h 127.0.0.1 -P 3307 -u root --default-character-set=utf8mb4 < "%SQLFILE%"
if errorlevel 1 (
    echo Nap du lieu mau that bai.
    pause & exit /b 1
)

:startweb
set DB_PORT=3307
echo Web dang chay tai http://127.0.0.1:8088  - dang nhap: admin / 123456
echo Nhan Ctrl+C de tat web.
start "" msedge http://127.0.0.1:8088/
"%PHP%" -c "%PHPDIR%\php.ini" -d "extension_dir=%PHPDIR%\ext" -S 127.0.0.1:8088 -t "%~dp0LTW BAI3" "%~dp0LTW BAI3\index.php"
