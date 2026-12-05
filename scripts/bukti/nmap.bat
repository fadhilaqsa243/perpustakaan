@echo off
setlocal
REM Pindai port VM dari Windows: scripts\bukti\nmap.bat <ip-vm>
if "%~1"=="" (
    echo Pemakaian: scripts\bukti\nmap.bat ^<ip-vm^>
    exit /b 1
)
where nmap >nul 2>nul || (
    echo nmap tidak ditemukan. Install dari https://nmap.org/download.html
    exit /b 1
)
echo %USERNAME%@%COMPUTERNAME% - %DATE% %TIME%
nmap -Pn -p 22,80,443,3306,5432,6379,8000,8080,9000 %1
endlocal
