<?php
/**
 * Template Part: Bloque Destacado en Portada — Fútbol de América (Liga MX, Liga Argentina y Brasileirão).
 * 3 columnas iguales (México | Argentina | Brasil), cada una con:
 * - 1 tarjeta fotográfica protagonista arriba
 * - 3 noticias compactas horizontales debajo con foto HD única
 * - Garantía de cero artículos ni imágenes repetidas (`$GLOBALS['sbp_shown_post_ids']`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

$latam_leagues = array(
	array(
		'slug'  => 'futbol-mexicano',
		'code'  => 'MX',
		'color' => '#0F9D58',
		'title' => 'Fútbol Mexicano',
		'sub'   => 'Liga MX · Apertura y Clausura',
		'url'   => home_url( '/noticias/futbol-mexicano/' ),
	),
	array(
		'slug'  => 'futbol-argentino',
		'code'  => 'AR',
		'color' => '#0284C7',
		'title' => 'Fútbol Argentino',
		'sub'   => 'Liga Profesional · Copa Argentina',
		'url'   => home_url( '/noticias/futbol-argentino/' ),
	),
	array(
		'slug'  => 'futbol-brasileno',
		'code'  => 'BR',
		'color' => '#CA8A04',
		'title' => 'Fútbol Brasileño',
		'sub'   => 'Brasileirão · Copa do Brasil',
		'url'   => home_url( '/noticias/futbol-brasileno/' ),
	),
);

$columns_data = array();
foreach ( $latam_leagues as $lg ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'post__not_in'   => $GLOBALS['sbp_shown_post_ids'],
			'tax_query'      => array(
				array(
					'taxonomy' => 'deporte',
					'field'    => 'slug',
					'terms'    => array( $lg['slug'] ),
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

	$items = $q->posts;
	if ( count( $items ) < 4 ) {
		$exclude = array_merge( $GLOBALS['sbp_shown_post_ids'], wp_list_pluck( $items, 'ID' ) );
		$q_fill  = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 4 - count( $items ),
				'post__not_in'   => $exclude,
				'tax_query'      => array(
					array(
						'taxonomy' => 'deporte',
						'field'    => 'slug',
						'terms'    => array( $lg['slug'] ),
					),
				),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$items = array_merge( $items, $q_fill->posts );
	}

	if ( ! empty( $items ) ) {
		foreach ( $items as $it ) {
			$GLOBALS['sbp_shown_post_ids'][] = (int) $it->ID;
		}
		$lg['items']    = $items;
		$columns_data[] = $lg;
	}
}

if ( empty( $columns_data ) ) {
	return;
}
?>
<section class="sbp-section sbp-latam-section" id="futbol-america">
	<div class="sbp-section-head">
		<div>
			<span class="sbp-badge sbp-badge--magenta">FÚTBOL DE AMÉRICA · COBERTURA DESTACADA</span>
			<h2 class="sbp-section-title" style="margin-top:6px;">Fútbol Mexicano, Argentino y Brasileño</h2>
		</div>
		<div class="sbp-filter-pills">
			<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/futbol-mexicano/' ) ); ?>">Liga MX</a>
			<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/futbol-argentino/' ) ); ?>">Liga Argentina</a>
			<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/futbol-brasileno/' ) ); ?>">Brasileirão</a>
		</div>
	</div>

	<div class="sbp-latam-grid">
		<?php foreach ( $columns_data as $col ) :
			$lead      = $col['items'][0];
			$lead_img  = sbp_get_editorial_image_url( (int) $lead->ID, 'futbol' );
			$sub_items = array_slice( $col['items'], 1, 3 );
			?>
			<div class="sbp-latam-col">
				<div class="sbp-latam-col__head">
					<div class="sbp-latam-col__brand">
						<span class="sbp-latam-badge" style="background: <?php echo esc_attr( $col['color'] ); ?>;">
							<?php echo esc_html( $col['code'] ); ?>
						</span>
						<div>
							<h3><?php echo esc_html( $col['title'] ); ?></h3>
							<small><?php echo esc_html( $col['sub'] ); ?></small>
						</div>
					</div>
					<a class="sbp-latam-col__more" href="<?php echo esc_url( $col['url'] ); ?>">Ver todo &rsaquo;</a>
				</div>

				<a class="sbp-overlay-card sbp-latam-lead" href="<?php echo esc_url( get_permalink( $lead->ID ) ); ?>">
					<img src="<?php echo esc_url( $lead_img ); ?>" alt="<?php echo esc_attr( get_the_title( $lead->ID ) ); ?>" loading="lazy" />
					<div class="sbp-overlay-card__scrim">
						<h4 class="sbp-overlay-card__title sbp-latam-lead__title">
							<?php echo esc_html( get_the_title( $lead->ID ) ); ?>
						</h4>
						<span class="sbp-overlay-card__kicker">
							<?php echo esc_html( $col['title'] ); ?> · <?php echo esc_html( get_the_date( 'd M Y', $lead->ID ) ); ?>
						</span>
					</div>
				</a>

				<div class="sbp-latam-list">
					<?php foreach ( $sub_items as $st ) :
						$simg = sbp_get_editorial_image_url( (int) $st->ID, 'futbol' );
						?>
						<article class="sbp-latam-mini">
							<a class="sbp-latam-mini__thumb" href="<?php echo esc_url( get_permalink( $st->ID ) ); ?>">
								<img src="<?php echo esc_url( $simg ); ?>" alt="<?php echo esc_attr( get_the_title( $st->ID ) ); ?>" loading="lazy" />
							</a>
							<div class="sbp-latam-mini__body">
								<h5>
									<a href="<?php echo esc_url( get_permalink( $st->ID ) ); ?>">
										<?php echo esc_html( get_the_title( $st->ID ) ); ?>
									</a>
								</h5>
								<span><?php echo esc_html( get_the_date( 'd M Y', $st->ID ) ); ?></span>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
