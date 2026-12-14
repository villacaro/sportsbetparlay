@echo off
setlocal
echo ================================================================
echo   Empaquetando Sportsbet Parlay (Tema + Plugin) para WordPress
echo ================================================================
cd /d "%~dp0"
if not exist "dist" mkdir "dist"

powershell -NoProfile -ExecutionPolicy Bypass -Command "Compress-Archive -Path 'wp-content\themes\sportsbet-parlay' -DestinationPath 'dist\sportsbet-parlay-theme.zip' -Force; Compress-Archive -Path 'wp-content\plugins\sportsbet-core' -DestinationPath 'dist\sportsbet-core-plugin.zip' -Force"

if %ERRORLEVEL% EQU 0 (
  echo.
  echo [OK] Archivos generados correctamente en:
  echo   - %~dp0dist\sportsbet-parlay-theme.zip
  echo   - %~dp0dist\sportsbet-core-plugin.zip
) else (
  echo.
  echo [ERROR] No se pudieron generar los archivos .zip.
)
echo.
pause
