@echo off
setlocal
echo ================================================================
echo   Sportsbet Parlay — Empaquetar y Subir Cambios a GitHub (main)
echo ================================================================
cd /d "%~dp0"

echo [1/3] Regenerando archivos dist\*.zip ...
if not exist "dist" mkdir "dist"
powershell -NoProfile -ExecutionPolicy Bypass -Command "Compress-Archive -Path 'wp-content\themes\sportsbet-parlay' -DestinationPath 'dist\sportsbet-parlay-theme.zip' -Force; Compress-Archive -Path 'wp-content\plugins\sportsbet-core' -DestinationPath 'dist\sportsbet-core-plugin.zip' -Force"

echo.
echo [2/3] Preparando commit en Git (%CD%) ...
git status -s
git add .
git commit -m "Portada Champions + videos embebidos + SEO Manager y Guardian 24/7"

echo.
echo [3/3] Subiendo a GitHub (origin main) ...
git push origin main

if %ERRORLEVEL% EQU 0 (
  echo.
  echo [OK] Todo subido correctamente a GitHub!
  echo Ahora en tu Droplet de DigitalOcean ejecuta:
  echo   cd sportsbetparlay ^&^& git pull ^&^& docker compose -f docker-compose.prod.yml up -d --build
) else (
  echo.
  echo [AVISO] Revisa los mensajes anteriores si Git pidio autenticacion o no habia cambios nuevos.
)
echo.
pause
