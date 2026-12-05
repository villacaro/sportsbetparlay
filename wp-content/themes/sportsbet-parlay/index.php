<?php
/**
 * Archivo principal de noticias (`/noticias/` y fallback general).
 */

declare(strict_types=1);

get_header();
get_template_part( 'template-parts/discipline-feed' );
get_footer();
