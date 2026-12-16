@echo off
chcp 65001 >nul
rem Chay web bang PHP portable (tools\php) + MySQL rieng (cong 3307), khong can XAMPP.
rem May moi chua co MySQL: lan chay dau script tu tai MySQL 8.0 ban ZIP (~245MB) vao tools\mysql.
setlocal
set "ROOT=%~dp0"
set "PHPDIR=%ROOT%tools\php"
set "PHP=%PHPDIR%\php.exe"
set "DATADIR=%ROOT%tools\mysql-data"
set "SQLFILE=%ROOT%LTW BAI3\database\supplier_db.sql"
set "MYSQL_VER=8.0.45"
set "MYSQL_LOCAL=%ROOT%tools\mysql"
if not defined MYSQL_SYSTEM set "MYSQL_SYSTEM=C:\Program Files\MySQL\MySQL Server 8.0\bin"
if not defined DB_PORT set "DB_PORT=3307"
if not defined WEB_PORT set "WEB_PORT=8088"

if not exist "%PHP%" (
    echo Khong tim thay PHP tai %PHP%.
    pause & exit /b 1
)

rem ---------- 1. Thu vien Visual C++ - PHP va MySQL deu can ----------
if exist "%SystemRoot%\System32\vcruntime140_1.dll" if exist "%SystemRoot%\System32\msvcp140.dll" goto vcok
echo May chua co thu vien Visual C++ 2015-2022. Dang tai va cai dat...
curl.exe -L --fail -o "%TEMP%\vc_redist.x64.exe" "https://aka.ms/vs/17/release/vc_redist.x64.exe"
if errorlevel 1 (
    echo Tai Visual C++ that bai. Kiem tra mang roi chay lai.
    pause & exit /b 1
)
echo Windows se hoi quyen quan tri - hay bam Yes.
"%TEMP%\vc_redist.x64.exe" /install /passive /norestart
:vcok

rem ---------- 2. Tim MySQL: trong du an, tren may, hoac tu tai ve ----------
if exist "%MYSQL_LOCAL%\bin\mysqld.exe" (
    set "MYSQLBIN=%MYSQL_LOCAL%\bin"
    goto mysqlfound
)
if exist "%MYSQL_SYSTEM%\mysqld.exe" (
    set "MYSQLBIN=%MYSQL_SYSTEM%"
    goto mysqlfound
)
echo May chua co MySQL. Dang tai MySQL %MYSQL_VER% ban ZIP, khoang 245MB, chi tai 1 lan...
set "ZIP=%TEMP%\mysql-%MYSQL_VER%-winx64.zip"
curl.exe -L --fail -o "%ZIP%" "https://cdn.mysql.com/archives/mysql-8.0/mysql-%MYSQL_VER%-winx64.zip"
if errorlevel 1 curl.exe -L --fail -o "%ZIP%" "https://cdn.mysql.com/Downloads/MySQL-8.0/mysql-%MYSQL_VER%-winx64.zip"
if errorlevel 1 (
    echo Tai MySQL that bai. Kiem tra mang roi chay lai.
    pause & exit /b 1
)
echo Dang giai nen MySQL...
tar -xf "%ZIP%" -C "%ROOT%tools"
if errorlevel 1 (
    echo Giai nen MySQL that bai.
    pause & exit /b 1
)
move "%ROOT%tools\mysql-%MYSQL_VER%-winx64" "%MYSQL_LOCAL%" >nul
del "%ZIP%"
set "MYSQLBIN=%MYSQL_LOCAL%\bin"
:mysqlfound
echo Dung MySQL tai %MYSQLBIN%

rem ---------- 3. Tao du lieu MySQL lan dau ----------
if exist "%DATADIR%\mysql\" goto startdb
echo Lan dau chay: dang tao du lieu MySQL...
"%MYSQLBIN%\mysqld.exe" --no-defaults --initialize-insecure "--datadir=%DATADIR%" --console
if errorlevel 1 (
    echo Tao du lieu MySQL that bai.
    pause & exit /b 1
)

:startdb
echo Dang khoi dong MySQL tren cong %DB_PORT%...
start "MySQL %DB_PORT% - dong cua so nay de tat" /min "%MYSQLBIN%\mysqld.exe" --no-defaults "--datadir=%DATADIR%" --port=%DB_PORT% --mysqlx=OFF --console

set /a TRIES=0
:waitdb
"%MYSQLBIN%\mysqladmin.exe" -h 127.0.0.1 -P %DB_PORT% -u root --silent ping >nul 2>&1
if not errorlevel 1 goto dbready
set /a TRIES+=1
if %TRIES% geq 60 (
    echo MySQL khong khoi dong duoc sau 60 giay.
    pause & exit /b 1
)
timeout /t 1 /nobreak >nul
goto waitdb

:dbready
if exist "%DATADIR%\supplier_db\" goto startweb
echo Dang nap du lieu mau...
"%MYSQLBIN%\mysql.exe" -h 127.0.0.1 -P %DB_PORT% -u root --default-character-set=utf8mb4 < "%SQLFILE%"
if errorlevel 1 (
    echo Nap du lieu mau that bai.
    pause & exit /b 1
)

rem ---------- 4. Chay web ----------
:startweb
echo Web dang chay tai http://127.0.0.1:%WEB_PORT%  - dang nhap: admin / 123456
echo Nhan Ctrl+C de tat web.
if not defined NO_BROWSER start "" "http://127.0.0.1:%WEB_PORT%/"
"%PHP%" -c "%PHPDIR%\php.ini" -d "extension_dir=%PHPDIR%\ext" -S 127.0.0.1:%WEB_PORT% -t "%ROOT%LTW BAI3" "%ROOT%LTW BAI3\index.php"
