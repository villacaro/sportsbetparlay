<?php
/**
 * Template Part: Sección Editorial Especial de FÚTBOL estilo Revista Deportiva.
 * Distribución exacta:
 * - Izquierda: 2 tarjetas apiladas con foto + titular blanco sobre degradado
 * - Derecha: 1 gran nota destacada (foto arriba + autor + titular grande debajo + compartir)
 * - Fila inferior: 3 tarjetas horizontales (miniatura izquierda + titular y fecha derecha)
 * Consume exclusivamente noticias de `futbol` no repetidas (`$GLOBALS['sbp_shown_post_ids']`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

$q = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'post__not_in'   => $GLOBALS['sbp_shown_post_ids'],
		'tax_query'      => array(
			array(
				'taxonomy' => 'deporte',
				'field'    => 'slug',
				'terms'    => array( 'futbol' ),
			),
		),
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$items = $q->posts;
if ( count( $items ) < 3 ) {
	return;
}

foreach ( $items as $it ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $it->ID;
}

$lead         = $items[0];
$left_stack   = array_slice( $items, 1, 2 );
$bottom_strip = array_slice( $items, 3, 3 );
?>
<section class="sbp-section sbp-fmag-section">
	<div class="sbp-section-head">
		<div>
			<span class="sbp-badge sbp-badge--magenta">ESPECIAL FÚTBOL · COBERTURA EN VIVO</span>
			<h2 class="sbp-section-title" style="margin-top:6px;">⚽ Fútbol Mundial — LaLiga, Champions, Premier y FUTVE</h2>
		</div>
		<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/futbol/' ) ); ?>">
			Ver todo Fútbol →
		</a>
	</div>

	<div class="sbp-fmag-card">
		<div class="sbp-fmag-top">
			<!-- Columna Izquierda: 2 tarjetas apiladas con titular blanco sobre foto -->
			<div class="sbp-fmag-left">
				<?php foreach ( $left_stack as $st ) : ?>
					<?php $img = sbp_get_editorial_image_url( (int) $st->ID, 'futbol' ); ?>
					<div class="sbp-overlay-wrap">
						<a class="sbp-overlay-card sbp-fmag-overlay" href="<?php echo esc_url( get_permalink( $st->ID ) ); ?>">
							<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( get_the_title( $st->ID ) ); ?>" loading="lazy" />
							<div class="sbp-overlay-card__scrim">
								<h3 class="sbp-overlay-card__title sbp-fmag-overlay__title">
									<?php echo esc_html( get_the_title( $st->ID ) ); ?>
								</h3>
								<span class="sbp-overlay-card__kicker">
									Fútbol • <?php echo esc_html( get_the_date( 'd M Y', $st->ID ) ); ?> • 3 min lectura
								</span>
							</div>
						</a>
						<div class="sbp-overlay-share">
							<?php sbp_render_share_bar( (int) $st->ID, true ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Columna Derecha: Gran foto destacada + autor + titular grande debajo -->
			<?php $lead_img = sbp_get_editorial_image_url( (int) $lead->ID, 'futbol' ); ?>
			<article class="sbp-fmag-feature">
				<a class="sbp-fmag-feature__media" href="<?php echo esc_url( get_permalink( $lead->ID ) ); ?>">
					<img src="<?php echo esc_url( $lead_img ); ?>" alt="<?php echo esc_attr( get_the_title( $lead->ID ) ); ?>" loading="lazy" />
				</a>
				<div class="sbp-fmag-feature__body">
					<div class="sbp-fmag-author">
						<span class="sbp-fmag-author__dot">⚽</span>
						<span>Redacción Fútbol · Sportsbet Parlay</span>
					</div>
					<h3 class="sbp-fmag-feature__title">
						<a href="<?php echo esc_url( get_permalink( $lead->ID ) ); ?>">
							<?php echo esc_html( get_the_title( $lead->ID ) ); ?>
						</a>
					</h3>
					<div class="sbp-fmag-feature__foot">
						<span class="sbp-muted">Fútbol • <?php echo esc_html( get_the_date( 'd M Y', $lead->ID ) ); ?> • 4 min lectura</span>
						<?php sbp_render_share_bar( (int) $lead->ID, true ); ?>
					</div>
				</div>
			</article>
		</div>

		<?php if ( ! empty( $bottom_strip ) ) : ?>
			<!-- Fila Inferior: 3 notas horizontales con miniatura izquierda -->
			<div class="sbp-fmag-bottom">
				<?php foreach ( $bottom_strip as $bt ) : ?>
					<?php $bimg = sbp_get_editorial_image_url( (int) $bt->ID, 'futbol' ); ?>
					<article class="sbp-fmag-mini">
						<a class="sbp-fmag-mini__thumb" href="<?php echo esc_url( get_permalink( $bt->ID ) ); ?>">
							<img src="<?php echo esc_url( $bimg ); ?>" alt="<?php echo esc_attr( get_the_title( $bt->ID ) ); ?>" loading="lazy" />
						</a>
						<div class="sbp-fmag-mini__content">
							<h4>
								<a href="<?php echo esc_url( get_permalink( $bt->ID ) ); ?>">
									<?php echo esc_html( get_the_title( $bt->ID ) ); ?>
								</a>
							</h4>
							<div class="sbp-fmag-mini__meta">
								<span>Fútbol • <?php echo esc_html( get_the_date( 'd M', $bt->ID ) ); ?></span>
								<?php sbp_render_share_bar( (int) $bt->ID, true ); ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
