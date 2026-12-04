#!/usr/bin/env bash
# ==============================================================================
# Sportsbet Parlay — Despliegue 100% Local / Autogestionado en DigitalOcean
# Ubuntu 22.04 / 24.04 Droplet (Docker + MySQL 8.0 local + WordPress 6.7 PHP 8.2)
# ==============================================================================
set -euo pipefail

echo "=== [1/4] Verificando Docker y Docker Compose ==="
if ! command -v docker >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sh
  systemctl enable --now docker
fi

echo "=== [2/4] Preparando archivo .env de producción ==="
if [ ! -f .env ]; then
  cp .env.production.example .env
  RAND_DB=$(openssl rand -hex 12)
  RAND_ROOT=$(openssl rand -hex 14)
  sed -i "s|MYSQL_PASSWORD=.*|MYSQL_PASSWORD=${RAND_DB}|" .env
  sed -i "s|MYSQL_ROOT_PASSWORD=.*|MYSQL_ROOT_PASSWORD=${RAND_ROOT}|" .env
  PUBLIC_IP=$(curl -fsSL ifconfig.me || echo "localhost")
  sed -i "s|WP_SITE_URL=.*|WP_SITE_URL=http://${PUBLIC_IP}|" .env
  echo "Archivo .env creado automáticamente con claves MySQL seguras."
fi

echo "=== [3/4] Construyendo imagen WordPress y levantando MySQL 8.0 local ==="
docker compose -f docker-compose.prod.yml up -d --build

echo "=== [4/4] Verificando servicios ==="
docker compose -f docker-compose.prod.yml ps

echo ""
echo "¡Sportsbet Parlay desplegado en tu Droplet de DigitalOcean!"
echo "Revisa tus credenciales en .env y abre tu IP pública o dominio en el navegador."
