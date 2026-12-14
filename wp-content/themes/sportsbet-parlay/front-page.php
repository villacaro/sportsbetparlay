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
		// 00. DESTACADO #1 EN PORTADA: UEFA Champions League (Logo + Imágenes + Videos Pre/En Vivo/Post) + Agenda "Qué ver en el fútbol internacional hoy".
		get_template_part( 'template-parts/champions-matchday-spotlight' );

		// 0. Lo Más Resaltante de Hoy — 5 titulares deportivos clave del día (dinámico y variado).
		get_template_part( 'template-parts/sunday-agenda' );

		// 1. Bloque Hero Principal (Noticias más resaltantes de hoy: 1 grande + 6 debajo + Sidebar Posiciones e IA).
		get_template_part( 'template-parts/hero-news' );

		// 1B. Sección Especial de Fútbol estilo Revista (2 apiladas izquierda + 1 destacada derecha + 3 miniaturas abajo).
		get_template_part( 'template-parts/futbol-magazine' );

		// 1C. Bloque Destacado Fútbol de América: Liga MX (México), Liga Profesional (Argentina) y Brasileirão (Brasil).
		get_template_part( 'template-parts/latam-futbol-showcase' );

		// 2. Bloques Pareados de a Dos Cards Iguales por Categoría (Béisbol | Tenis, F1 | Baloncesto/NFL, Combate | Ciclismo/Hípica/eSports + Directorio 16 deportes).
		get_template_part( 'template-parts/paired-sport-showcases' );

		// 3. Tablero de Resultados Oficiales por Liga (FIFA / Selecciones, LaLiga, Champions, Premier, MLB, NBA).
		get_template_part( 'template-parts/league-results' );

		// 3A. Centro Deportivo En Vivo + Cabina de Comentaristas (justo debajo de Resultados Oficiales / FIFA).
		get_template_part( 'template-parts/live-studio' );

		// 3A2. Sección de Pronósticos para Parley + Calculadora interactiva de logros.
		get_template_part( 'template-parts/parlay-picks' );

		// 3B. Sección Editorial de Tecnología + Videos + Más Noticias + Widgets Laterales.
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
