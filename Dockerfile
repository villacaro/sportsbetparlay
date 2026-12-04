FROM wordpress:6.7-php8.2-apache

# Instalar WP-CLI para aprovisionamiento automático de WordPress, tema y plugin
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

# Habilitar mod_rewrite para permalinks limpios (/noticias/futbol/, /loterias/, etc.)
RUN a2enmod rewrite headers

# Guardar el código fuente del tema y plugin para sincronizarlo en el arranque
COPY wp-content/themes/sportsbet-parlay /usr/src/sbp/themes/sportsbet-parlay
COPY wp-content/plugins/sportsbet-core /usr/src/sbp/plugins/sportsbet-core

# Script de arranque compatible con Railway (PORT dinámico, MySQL gestionado y HTTPS proxy)
COPY docker-entrypoint-sbp.sh /usr/local/bin/docker-entrypoint-sbp.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint-sbp.sh \
    && chmod +x /usr/local/bin/docker-entrypoint-sbp.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/docker-entrypoint-sbp.sh"]
CMD ["apache2-foreground"]
