@echo off
chcp 65001 >nul
setlocal
set "SRC=C:\Backups\emdadat"
set "DST=E:\emdadat_backups"

if not exist "%SRC%" (
  echo المجلد %SRC% غير موجود.
  pause
  exit /b 1
)

if not exist "E:\" (
  echo محرك E: غير متاح من هذا الجهاز.
  pause
  exit /b 1
)

if not exist "%DST%" mkdir "%DST%"

for /f "tokens=*" %%F in ('dir /b /o-d "%SRC%\backup-*.zip" 2^>nul') do (
  copy /Y "%SRC%\%%F" "%DST%\" >nul
  echo تم نسخ %%F إلى %DST%
  goto :done
)

echo لا توجد نسخ احتياطية بعد.

:done
pause
