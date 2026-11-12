@echo off
rem Demo server on the demo database (db_pos_demo), port 8041. Your own data is not touched.
rem   demo-server.cmd            only this laptop:     http://127.0.0.1:8041
rem   demo-server.cmd 0.0.0.0    phones on the same WiFi open http://<IP laptop>:8041 (see ipconfig)
rem Before the event: php artisan pos:demo   (with DB_DATABASE=db_pos_demo). Between sessions: pos:demo --reset
cd /d "%~dp0public"
set DB_DATABASE=db_pos_demo
set SESSION_COOKIE=posdemo_session
if "%~1"=="" (set HOST=127.0.0.1) else (set HOST=%~1)
rem PHP on Windows often has no CA bundle, so HTTPS calls (QRIS, Tanya AI) fail with "cURL error 60".
rem Use one that is already on this computer; the check stays ON. A Linux server does not need this.
set CA=
if exist "%USERPROFILE%\.config\herd\config\php\cacert.pem" set CA=%USERPROFILE%\.config\herd\config\php\cacert.pem
if not defined CA if exist "C:\laragon\etc\ssl\cacert.pem" set CA=C:\laragon\etc\ssl\cacert.pem
set PHPCA=
if defined CA set PHPCA=-d curl.cainfo="%CA%" -d openssl.cafile="%CA%"
echo Server demo jalan di port 8041 (host %HOST%). Tutup jendela ini untuk berhenti.
php %PHPCA% -S %HOST%:8041 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
