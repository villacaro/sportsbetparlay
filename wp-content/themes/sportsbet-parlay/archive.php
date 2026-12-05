<?php
/**
 * Plantilla de archivo por disciplina deportiva (`/noticias/futbol/`, `/beisbol/`, `/tenis/`, `/formula-1/`, etc.).
 */

declare(strict_types=1);

get_header();
get_template_part( 'template-parts/discipline-feed' );
get_footer();
