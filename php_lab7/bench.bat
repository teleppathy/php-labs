@echo off
chcp 65001 >nul
rem ================================================================
rem  Навантажувальне тестування Apache Bench (Windows / XAMPP)
rem  Використання:  bench.bat [BASE_URL] [назва_етапу]
rem  Приклади:      bench.bat http://localhost/practicum07 noindex
rem                 bench.bat http://localhost/practicum07 index
rem  Результати зберігаються в теці results\
rem
rem  ab.exe шукається автоматично:
rem    1) змінна середовища AB (якщо задана: set AB=D:\шлях\до\ab.exe)
rem    2) <XAMPP>\apache\bin\ab.exe відносно папки проєкту (XAMPP\htdocs\проєкт)
rem    3) C:\xampp\apache\bin\ab.exe
rem ================================================================
setlocal

set "BASE=http://localhost/practicum07"
set "STAGE=run"
if not "%~1"=="" set "BASE=%~1"
if not "%~2"=="" set "STAGE=%~2"

if not defined AB if exist "%~dp0..\..\apache\bin\ab.exe" set "AB=%~dp0..\..\apache\bin\ab.exe"
if not defined AB if exist "C:\xampp\apache\bin\ab.exe" set "AB=C:\xampp\apache\bin\ab.exe"

if not defined AB (
    echo Не вдалося знайти ab.exe.
    echo Вкажіть шлях вручну перед запуском, наприклад:
    echo     set AB=D:\Programs\xampp\apache\bin\ab.exe
    echo ^(у PowerShell:  $env:AB = "D:\Programs\xampp\apache\bin\ab.exe"^)
    exit /b 1
)

echo Використовую: %AB%
if not exist results mkdir results

call :run list_slow   "%BASE%/api.php?resource=articles&mode=slow"
call :run list_fast   "%BASE%/api.php?resource=articles&mode=fast"
call :run recent_slow "%BASE%/api.php?resource=articles&recent=5&mode=slow"
call :run recent_fast "%BASE%/api.php?resource=articles&recent=5&mode=fast"

echo.
echo Повні результати збережено в теці results\
endlocal
exit /b 0

:run
echo.
echo ===== %~1 =====
"%AB%" -n 200 -c 20 %2 > "results\%STAGE%_%~1.txt"
findstr /C:"Requests per second" /C:"Time per request" /C:"Failed requests" "results\%STAGE%_%~1.txt"
exit /b 0
