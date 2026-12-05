<?php
/**
 * Portada principal modular de Sportsbet Parlay (`front-page.php`).
 */

declare(strict_types=1);

get_header();

// Registro global de entradas ya mostradas en portada para no repetir ninguna noticia entre secciones.
$GLOBALS['sbp_shown_post_ids'] = array();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php
		// 1. Bloque Hero Principal (Fútbol / Destacadas: 1 grande + 3 debajo + Sidebar Posiciones & El Arrejuntao).
		get_template_part( 'template-parts/hero-news' );

		// 1B. Sección Especial de Fútbol estilo Revista (2 apiladas izquierda + 1 destacada derecha + 3 miniaturas abajo).
		get_template_part( 'template-parts/futbol-magazine' );

		// 2. Bloques Pareados de a Dos Cards Iguales por Categoría (Béisbol | Tenis, F1 | Baloncesto/NFL, Combate | Ciclismo/Hípica/eSports + Directorio 16 deportes).
		get_template_part( 'template-parts/paired-sport-showcases' );

		// 3. Tablero de Resultados Oficiales por Liga (Champions, Premier, LaLiga EA Sports actualizados a la fecha).
		get_template_part( 'template-parts/league-results' );

		// 3B. Sección Editorial de Tecnología (2 columnas × 3 filas con miniatura a la izquierda).
		get_template_part( 'template-parts/tech-section' );

		// 4. Módulo Destacado de El Arrejuntao (Producto único autorizado — Fase 1).
		get_template_part( 'template-parts/lottery-quickplay' );

		// 5. Banner de Expansión Casino (Fase 2).
		get_template_part( 'template-parts/casino-teaser' );
		?>
	</div>
</main>

<?php
get_footer();
