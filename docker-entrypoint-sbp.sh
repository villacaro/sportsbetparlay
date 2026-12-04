#!/usr/bin/env bash
set -euo pipefail

# 1. Configurar puerto dinámico asignado por Railway (por defecto 80)
APP_PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${APP_PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2. Mapear variables de MySQL gestionado de Railway -> WordPress
if [ -n "${MYSQLHOST:-}" ]; then
  export WORDPRESS_DB_HOST="${MYSQLHOST}:${MYSQLPORT:-3306}"
fi
if [ -n "${MYSQLDATABASE:-}" ]; then
  export WORDPRESS_DB_NAME="${MYSQLDATABASE}"
fi
if [ -n "${MYSQLUSER:-}" ]; then
  export WORDPRESS_DB_USER="${MYSQLUSER}"
fi
if [ -n "${MYSQLPASSWORD:-}" ]; then
  export WORDPRESS_DB_PASSWORD="${MYSQLPASSWORD}"
fi

# 3. Soporte HTTPS detrás del proxy inverso de Railway y URL pública dinámica
SITE_URL="${WP_SITE_URL:-}"
if [ -z "${SITE_URL}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
  SITE_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
fi
if [ -z "${SITE_URL}" ]; then
  SITE_URL="http://localhost:${APP_PORT}"
fi

export WORDPRESS_CONFIG_EXTRA="
if (isset(\$_SERVER['HTTP_X_FORWARDED_PROTO']) && \$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    \$_SERVER['HTTPS'] = 'on';
}
if (!empty(\$_SERVER['HTTP_HOST'])) {
    \$scheme = (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('WP_HOME', \$scheme . '://' . \$_SERVER['HTTP_HOST']);
    define('WP_SITEURL', \$scheme . '://' . \$_SERVER['HTTP_HOST']);
}
"

# 4. Inicializar archivos core de WordPress y wp-config.php usando el entrypoint oficial
docker-entrypoint.sh true

# 5. Sincronizar tema Sportsbet Parlay y plugin Sportsbet Core
mkdir -p /var/www/html/wp-content/themes /var/www/html/wp-content/plugins
cp -r /usr/src/sbp/themes/sportsbet-parlay /var/www/html/wp-content/themes/
cp -r /usr/src/sbp/plugins/sportsbet-core /var/www/html/wp-content/plugins/
chown -R www-data:www-data /var/www/html/wp-content

# 6. Esperar conexión con MySQL (máx. 60 segundos)
echo "[Sportsbet Parlay] Verificando conexión a MySQL (${WORDPRESS_DB_HOST:-db})..."
php -r '
$hostSpec = getenv("WORDPRESS_DB_HOST") ?: "localhost:3306";
$parts = explode(":", $hostSpec, 2);
$host = $parts[0];
$port = isset($parts[1]) ? (int)$parts[1] : 3306;
$user = getenv("WORDPRESS_DB_USER") ?: "root";
$pass = getenv("WORDPRESS_DB_PASSWORD") ?: "";
$db   = getenv("WORDPRESS_DB_NAME") ?: "railway";
for ($i = 1; $i <= 30; $i++) {
    $conn = @mysqli_init();
    if ($conn && @$conn->real_connect($host, $user, $pass, $db, $port)) {
        echo "[Sportsbet Parlay] Conexión MySQL exitosa.\n";
        $conn->close();
        exit(0);
    }
    echo "[Sportsbet Parlay] Esperando MySQL ($i/30)...\n";
    sleep(2);
}
echo "[Sportsbet Parlay] Advertencia: no se pudo confirmar MySQL antes de iniciar Apache.\n";
exit(0);
'

# 7. Instalación automática en primer arranque (idempotente)
if ! wp core is-installed --path=/var/www/html --allow-root >/dev/null 2>&1; then
  echo "[Sportsbet Parlay] Instalando WordPress en ${SITE_URL}..."
  wp core install \
    --path=/var/www/html \
    --url="${SITE_URL}" \
    --title="Sportsbet Parlay" \
    --admin_user="${WP_ADMIN_USER:-admin}" \
    --admin_password="${WP_ADMIN_PASSWORD:-Sportsbet2026!}" \
    --admin_email="${WP_ADMIN_EMAIL:-admin@sportbetparley.com}" \
    --skip-email \
    --allow-root || true
fi

wp option update blogname "Sportsbet Parlay" --path=/var/www/html --allow-root || true
wp option update blogdescription "Noticias Deportivas, Partidos en Vivo y Taquilla de Loterías" --path=/var/www/html --allow-root || true
wp option update users_can_register 1 --path=/var/www/html --allow-root || true
wp rewrite structure "/%postname%/" --hard --path=/var/www/html --allow-root || true
wp theme activate sportsbet-parlay --path=/var/www/html --allow-root || true
wp plugin activate sportsbet-core --path=/var/www/html --allow-root || true
wp eval 'if (class_exists("SBP_Activator")) { SBP_Activator::activate(); }' --path=/var/www/html --allow-root || true
wp rewrite flush --hard --path=/var/www/html --allow-root || true

echo "[Sportsbet Parlay] WordPress listo en puerto ${APP_PORT}. Iniciando Apache..."
exec "$@"
