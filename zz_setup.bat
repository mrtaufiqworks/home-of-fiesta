@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if not exist "%PHP%" (
  echo [X] PHP XAMPP tidak dijumpai di %PHP%
  pause & exit /b 1
)
echo [0] Pasang .env localhost (asal dari hosting disimpan sebagai .env.ASAL-DARI-HOSTING)...
pushd "hof_app"
if exist "zz_localhost_env.txt" (
  if exist ".env" if not exist ".env.ASAL-DARI-HOSTING" ren ".env" ".env.ASAL-DARI-HOSTING"
  copy /y "zz_localhost_env.txt" ".env" >nul
  "%PHP%" "%~dp0jana_kunci.php" ".env"
)
popd
if not exist "%MYSQL%" (
  echo [X] MySQL XAMPP tidak dijumpai di %MYSQL%
  pause & exit /b 1
)
"%MYSQL%" -u root -e "SELECT 1" >nul 2>nul
if errorlevel 1 (
  echo [X] MySQL belum berjalan. Buka XAMPP Control Panel dan tekan Start pada MySQL.
  pause & exit /b 1
)
echo [1] Cipta semula pangkalan data zz_hof (data dummy sahaja)...
"%MYSQL%" -u root -e "DROP DATABASE IF EXISTS `zz_hof`; CREATE DATABASE `zz_hof` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 ( echo [X] Gagal cipta DB & pause & exit /b 1 )
echo [2] Cipta jadual + data rujukan (migrations)...
"%PHP%" hof_app\bin\migrate.php
if errorlevel 1 ( echo [X] Migrate gagal & pause & exit /b 1 )
echo [3] Cipta akaun demo...
"%PHP%" hof_app\bin\zz-demo-seed.php
if errorlevel 1 ( echo [X] Akaun demo gagal & pause & exit /b 1 )
if not exist "hof_app\storage\mail_dev" mkdir "hof_app\storage\mail_dev"
if not exist "hof_app\storage\logs" mkdir "hof_app\storage\logs"
echo.
echo SIAP. Pastikan Apache Start, kemudian buka http://localhost/zz_hof/homeoffiesta.my/
start "" notepad "%CD%\zz_LOGIN-INFO.txt"
start "" http://localhost/zz_hof/homeoffiesta.my/
pause
