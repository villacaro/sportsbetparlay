<?php
/**
 * Template Name: Partidos en Vivo
 * Plantilla dedicada para `/en-vivo/`.
 * - En modo `?vista=posiciones` (desde el botón "Ver todo" de Posiciones):
 *   omite el banner gigante de En Vivo y divide la pantalla en 2 columnas simultáneas:
 *   Izquierda: Centro de Marcadores y Calendario + Tablas de Posiciones y Rankings
 *   Derecha:   Pronósticos para Parley — Picks Recomendados + Simulador de Parley.
 */

declare(strict_types=1);

get_header();

$is_split_view = isset( $_GET['vista'] ) && 'posiciones' === sanitize_key( wp_unslash( $_GET['vista'] ) );
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php if ( $is_split_view ) : ?>
			<div class="sbp-split-live-parley">
				<!-- Columna Izquierda (50%): Centro de Marcadores y Calendario + Tablas de Posiciones -->
				<div class="sbp-split-live-parley__left">
					<?php echo do_shortcode( '[sbp_live_scoreboard]' ); ?>
				</div>

				<!-- Columna Derecha (50%): Pronósticos para Parley — Picks Recomendados + Simulador -->
				<div class="sbp-split-live-parley__right">
					<?php
					set_query_var( 'sbp_parlay_compact', true );
					get_template_part( 'template-parts/parlay-picks' );
					set_query_var( 'sbp_parlay_compact', false );
					?>
				</div>
			</div>
		<?php else : ?>
			<?php echo do_shortcode( '[sbp_live_scoreboard]' ); ?>
			<?php get_template_part( 'template-parts/league-results' ); ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
