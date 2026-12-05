<?php
/**
 * Template Part: Widgets Laterales de Noticias Más Resaltantes de Deportes + Banner Promocional.
 * - Muestra exclusivamente las noticias deportivas más resaltantes (excluye Tecnología),
 *   con etiqueta de deporte, miniatura única y sin repetir artículos ya mostrados.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$exclude_ids = array();
if ( ! empty( $GLOBALS['sbp_shown_post_ids'] ) && is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$exclude_ids = array_map( 'intval', $GLOBALS['sbp_shown_post_ids'] );
}
if ( is_singular( 'post' ) ) {
	$exclude_ids[] = (int) get_the_ID();
}

$sport_terms = array( 'futbol', 'beisbol', 'baloncesto', 'tenis', 'formula-1', 'boxeo', 'mma-ufc', 'futbol-americano', 'ciclismo', 'hipica' );

$latest_q = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'post__not_in'   => array_values( array_unique( $exclude_ids ) ),
		'tax_query'      => array(
			array(
				'taxonomy' => 'deporte',
				'field'    => 'slug',
				'terms'    => $sport_terms,
			),
		),
		'meta_query'     => array(
			array(
				'key'     => '_sbp_external_image',
				'value'   => '',
				'compare' => '!=',
			),
		),
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$latest_posts = $latest_q->posts;
foreach ( $latest_posts as $lp ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $lp->ID;
}

$logo_url = get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg';
?>
<div class="sbp-side-widgets-stack">
	<?php if ( ! empty( $latest_posts ) ) : ?>
		<div class="sbp-latest-widget">
			<div class="sbp-latest-widget__head">
				<span class="sbp-latest-widget__kicker">DEPORTES · DESTACADAS</span>
				<h3>Lo Más Resaltante de Deportes</h3>
			</div>
			<div class="sbp-latest-widget__list">
				<?php foreach ( $latest_posts as $lp ) :
					$pid   = (int) $lp->ID;
					$sport = sbp_get_post_sport( $pid );
					$img   = sbp_get_editorial_image_url( $pid, $sport['slug'] );
					?>
					<article class="sbp-latest-item">
						<a class="sbp-latest-item__thumb" href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
							<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( get_the_title( $pid ) ); ?>" loading="lazy" />
						</a>
						<div class="sbp-latest-item__body">
							<span class="sbp-latest-item__sport"><?php echo esc_html( $sport['name'] ); ?></span>
							<h4>
								<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>">
									<?php echo esc_html( get_the_title( $pid ) ); ?>
								</a>
							</h4>
							<span class="sbp-latest-item__meta">
								<?php echo esc_html( get_the_date( 'd M Y', $pid ) ); ?> · 3 min lectura
							</span>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- Banner Promocional Vertical Estilo Magazine -->
	<div class="sbp-promo-banner-card">
		<div class="sbp-promo-banner-card__orb" aria-hidden="true"></div>
		<div class="sbp-promo-banner-card__content">
			<span class="sbp-promo-banner-card__kicker">Nueva Generación Deportiva</span>
			<h3>Sportsbet Parlay En Vivo</h3>
			<p>Marcadores FIFA y por liga, cabina con narradores en tiempo real y resultados oficiales de El Arrejuntao.</p>
			<a class="sbp-promo-banner-card__btn" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
				Entrar Ahora
			</a>
		</div>
		<div class="sbp-promo-banner-card__mock">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="Sportsbet Parlay" width="140" height="42" loading="lazy" />
			<div class="sbp-promo-mock-rows">
				<span><strong>EN VIVO</strong> · LaLiga &amp; Champions</span>
				<span><strong>MLB / LVBP</strong> · Cobertura Diaria</span>
				<span><strong>EL ARREJUNTAO</strong> · 5 Sorteos</span>
			</div>
		</div>
	</div>
</div>
