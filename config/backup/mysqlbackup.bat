@echo off

set "backupDir=D:\laragon\laragon\www\Ambarawa\config\backup"
set "mysqlDir=D:\laragon\laragon\bin\mysql\mysql-8.0.30-winx64\bin"

for /f "tokens=1-3 delims=/- " %%a in ("%date%") do set "tgl=%%c-%%b-%%a"
set "jam=%time:~0,2%-%time:~3,2%"
set "jam=%jam: =0%"

"%mysqlDir%\mysqldump.exe" -u adm_backup -padmin123 new_deadlock > "%backupDir%\backup_%tgl%_%jam%.sql"

endlocal