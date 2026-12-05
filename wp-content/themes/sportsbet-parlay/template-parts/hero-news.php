<?php
/**
 * Template Part: Bloque Hero Editorial (Exclusivo Fútbol / Portada Principal).
 * 1 gran foto destacada arriba + 3 tarjetas fotográficas debajo + iconos de compartir + Sidebar.
 * Registra todos los IDs mostrados en `$GLOBALS['sbp_shown_post_ids']` para evitar repeticiones.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

// Priorizar noticias de Fútbol con fotografía real para la portada principal.
$hero_query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 4,
		'tax_query'      => array(
			array(
				'taxonomy' => 'deporte',
				'field'    => 'slug',
				'terms'    => array( 'futbol' ),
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

if ( $hero_query->post_count < 4 ) {
	$hero_query = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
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
}

$posts = $hero_query->posts;
foreach ( $posts as $hp ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $hp->ID;
}
?>
<section class="sbp-section">
	<div class="sbp-showcase-layout">
		<div class="sbp-showcase-main">
			<?php if ( ! empty( $posts[0] ) ) : ?>
				<?php
				$main       = $posts[0];
				$main_sport = sbp_get_post_sport( (int) $main->ID );
				$main_img   = sbp_get_editorial_image_url( (int) $main->ID, $main_sport['slug'] );
				?>
				<div class="sbp-overlay-wrap">
					<a class="sbp-overlay-card sbp-overlay-card--big" href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>">
						<img src="<?php echo esc_url( $main_img ); ?>" alt="<?php echo esc_attr( get_the_title( $main->ID ) ); ?>" loading="eager" />
						<div class="sbp-overlay-card__scrim">
							<h1 class="sbp-overlay-card__title sbp-overlay-card__title--big">
								<?php echo esc_html( get_the_title( $main->ID ) ); ?>
							</h1>
							<span class="sbp-overlay-card__kicker">
								<?php echo esc_html( $main_sport['icon'] . ' ' . $main_sport['name'] ); ?> · <?php echo esc_html( get_the_date( 'd M Y', $main->ID ) ); ?>
							</span>
						</div>
					</a>
					<div class="sbp-overlay-share">
						<?php sbp_render_share_bar( (int) $main->ID, true ); ?>
					</div>
				</div>
			<?php endif; ?>

			<div class="sbp-showcase-subgrid">
				<?php foreach ( array_slice( $posts, 1, 3 ) as $sub ) : ?>
					<?php
					$sub_sport = sbp_get_post_sport( (int) $sub->ID );
					$sub_img   = sbp_get_editorial_image_url( (int) $sub->ID, $sub_sport['slug'] );
					?>
					<div class="sbp-overlay-wrap">
						<a class="sbp-overlay-card sbp-overlay-card--sub" href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>">
							<img src="<?php echo esc_url( $sub_img ); ?>" alt="<?php echo esc_attr( get_the_title( $sub->ID ) ); ?>" loading="lazy" />
							<div class="sbp-overlay-card__scrim">
								<h2 class="sbp-overlay-card__title">
									<?php echo esc_html( get_the_title( $sub->ID ) ); ?>
								</h2>
								<span class="sbp-overlay-card__kicker">
									<?php echo esc_html( $sub_sport['name'] ); ?>
								</span>
							</div>
						</a>
						<div class="sbp-overlay-share">
							<?php sbp_render_share_bar( (int) $sub->ID, true ); ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<aside class="sbp-sidebar-widgets">
			<?php get_template_part( 'template-parts/standings-widget' ); ?>
		</aside>
	</div>
</section>
