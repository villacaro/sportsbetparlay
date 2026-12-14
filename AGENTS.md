# Reglas Permanentes de SEO y Calidad — Sportsbet Parlay (`sportsbetparlay.com`)

Todo agente que modifique archivos dentro de `sportsbet-parlay/` debe respetar estrictamente estas reglas para evitar regresiones en Google Search Console:

1. **Enlaces parametrizados:** Cualquier enlace `<a>` en el tema o plugin que lleve `?liga=`, `?vista=`, `?modo=` o parámetros de filtro debe incluir `rel="nofollow"`.
2. **Canonicals y Sitemap:** Nunca eliminar ni desactivar `SBP_SEO_Manager` (`wp-content/plugins/sportsbet-core/includes/class-seo.php`) ni `SBP_SEO_Guardian` (`wp-content/plugins/sportsbet-core/includes/class-seo-guardian.php`).
3. **Noindex coherente:** Nunca añadir `noindex` a páginas públicas editoriales ni incluir páginas `noindex` (`mi-cuenta`, `administrativo`, CPTs internos `sbp_match`, `sbp_lottery_draw`, `sbp_casino_game`) dentro de `/wp-sitemap.xml`.
4. **Sin cadenas de redirección:** Cualquier redirección nueva debe resolverse en un único salto 301 hacia la URL canónica final (con HTTPS y barra final consistente).
5. **Empaquetado:** Al modificar archivos en `wp-content/themes/sportsbet-parlay/` o `wp-content/plugins/sportsbet-core/`, actualizar `SBP_THEME_VERSION` en `functions.php` cuando cambie CSS/JS y recordar al usuario regenerar los `.zip` con `empaquetar_dist.bat` o desplegar en DigitalOcean.
