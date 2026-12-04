@echo off
title Sportsbet Parlay - Servidor WordPress Local
set NODE_OPTIONS=--use-system-ca
echo Iniciando WordPress 6.7 (PHP 8.2) para Sportsbet Parlay en http://localhost:8085 ...
echo.
npx.cmd -y @wp-playground/cli server --port=8085 --wp=6.7 --php=8.2 --mount-dir "%~dp0wp-content\themes\sportsbet-parlay" /wordpress/wp-content/themes/sportsbet-parlay --mount-dir "%~dp0wp-content\plugins\sportsbet-core" /wordpress/wp-content/plugins/sportsbet-core --blueprint="%~dp0blueprint.json"
pause
