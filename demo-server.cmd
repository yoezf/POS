@echo off
rem Demo server on the demo database (db_pos_demo), port 8041. Your own data is not touched.
rem   demo-server.cmd            only this laptop:     http://127.0.0.1:8041
rem   demo-server.cmd 0.0.0.0    phones on the same WiFi open http://<IP laptop>:8041 (see ipconfig)
rem Before the event: php artisan pos:demo   (with DB_DATABASE=db_pos_demo). Between sessions: pos:demo --reset
cd /d "%~dp0public"
set DB_DATABASE=db_pos_demo
set SESSION_COOKIE=posdemo_session
if "%~1"=="" (set HOST=127.0.0.1) else (set HOST=%~1)
echo Server demo jalan di port 8041 (host %HOST%). Tutup jendela ini untuk berhenti.
php -S %HOST%:8041 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
