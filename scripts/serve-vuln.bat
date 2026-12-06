@echo off
setlocal EnableExtensions EnableDelayedExpansion
REM =============================================================
REM  MODE VULNERABLE - HANYA UNTUK LOCALHOST (Windows CMD).
REM  JANGAN diekspos ke jaringan/internet.
REM
REM  Pemakaian:  scripts\serve-vuln.bat
REM  Hentikan :  tekan tombol apa saja setelah verifikasi,
REM              atau Ctrl+C di jendela server.
REM
REM  .env TIDAK diubah. ENABLE_VULN_ROUTES hanya untuk proses ini.
REM =============================================================

cd /d "%~dp0.."

set "HOST=127.0.0.1"
set "PORT=8001"
set "BASE=http://%HOST%:%PORT%"

REM ---------- fail-closed: tolak argumen yang mengarah ke jaringan ----------
if not "%~1"=="" (
    for %%A in (%*) do (
        echo %%~A | findstr /C:"0.0.0.0" >nul && (
            echo DITOLAK: host 0.0.0.0 tidak diizinkan. Mode vulnerable hanya loopback.
            exit /b 1
        )
        echo %%~A | findstr /C:"--host" >nul && (
            echo DITOLAK: argumen --host tidak diizinkan; host dikunci ke %HOST%.
            exit /b 1
        )
    )
)

where php >nul 2>nul || (
    echo DITOLAK: php tidak ditemukan di PATH.
    exit /b 1
)

REM ---------- port harus bebas ----------
curl -s -o nul --max-time 1 "%BASE%/" >nul 2>nul && (
    echo DITOLAK: port %PORT% sudah dipakai. Hentikan server lain dulu.
    exit /b 1
)

echo ===============================================================
echo  MODE VULNERABLE - HANYA UNTUK LOCALHOST.
echo  JANGAN diekspos ke jaringan/internet.
echo  SQLi, XSS, IDOR, dan password plaintext aktif di /vuln/*.
echo ===============================================================
echo  Alamat : %BASE%
echo  Batas  : %HOST% (loopback), port %PORT%
echo  .env   : tidak diubah
echo ===============================================================

php artisan config:clear >nul 2>nul

REM Jalankan server di proses terpisah agar bisa diverifikasi.
set "ENABLE_VULN_ROUTES=true"
powershell -NoProfile -Command ^
  "$p = Start-Process -FilePath 'php' -ArgumentList 'artisan','serve','--host=%HOST%','--port=%PORT%' -PassThru -WindowStyle Hidden; $p.Id | Out-File -Encoding ascii '%TEMP%\perpustakaan_vuln.pid'" || (
    echo GAGAL: tidak bisa menjalankan php artisan serve.
    exit /b 1
)

set /p SERVER_PID=<"%TEMP%\perpustakaan_vuln.pid"
echo Menunggu server siap (pid %SERVER_PID%)...

set "READY=0"
for /L %%i in (1,1,40) do (
    if !READY!==0 (
        for /f %%c in ('curl -s -o nul -w "%%{http_code}" --max-time 1 "%BASE%/vuln/test" 2^>nul') do (
            if "%%c"=="200" set "READY=1"
        )
        if !READY!==0 %SystemRoot%\System32\timeout.exe /t 1 /nobreak >nul
    )
)

if "!READY!"=="0" (
    echo GAGAL: server tidak merespons /vuln/test dalam 20 detik.
    taskkill /PID %SERVER_PID% /T /F >nul 2>nul
    exit /b 1
)

for /f %%c in ('curl -s -o nul -w "%%{http_code}" "%BASE%/secure/login"') do set "SECURE_LOGIN=%%c"

echo.
echo Verifikasi:
echo   GET /vuln/test    -^> 200
echo   GET /secure/login -^> !SECURE_LOGIN!  (harus 200)
echo.
echo Buka: %BASE%/vuln/login
setlocal DisableDelayedExpansion
echo Akun uji: fadil@perpus.test / fadil12345678
endlocal
echo.
echo Tekan tombol apa saja untuk menghentikan server...
pause >nul

echo Menghentikan server...
taskkill /PID %SERVER_PID% /T /F >nul 2>nul
del "%TEMP%\perpustakaan_vuln.pid" >nul 2>nul
endlocal
