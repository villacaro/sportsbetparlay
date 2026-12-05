<?php
/**
 * Template Part: Bloque Hero Editorial estilo Portal Deportivo Premium.
 * Estructura: 1 gran foto destacada con titular superpuesto arriba + 3 tarjetas fotográficas debajo
 * y barra lateral derecha con Posiciones + Próximo Sorteo de El Arrejuntao.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

$hero_query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 4,
		'meta_key'       => '_sbp_etiqueta_destacada',
		'orderby'        => array(
			'meta_value_num' => 'DESC',
			'date'           => 'DESC',
		),
	)
);

if ( $hero_query->post_count < 4 ) {
	$hero_query = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

$posts         = $hero_query->posts;
$photo_pool    = class_exists( 'SBP_Live_Feed' ) ? SBP_Live_Feed::get_editorial_photos() : array();
$photo_cursors = array();

$resolve_hero_img = static function ( WP_Post $post, int $slot ) use ( $photo_pool, &$photo_cursors ): string {
	if ( has_post_thumbnail( $post->ID ) ) {
		return (string) get_the_post_thumbnail_url( $post->ID, 'large' );
	}
	$external_img = (string) get_post_meta( $post->ID, '_sbp_external_image', true );
	if ( '' !== $external_img ) {
		return esc_url( $external_img );
	}
	$base = get_template_directory_uri() . '/assets/images/';
	if ( 0 === $slot ) {
		return $base . 'hero-futbol-main.jpg';
	}
	$sport = sbp_get_post_sport( (int) $post->ID );
	$slug  = $sport['slug'];
	if ( 'beisbol' === $slug ) {
		return $base . 'hero-beisbol-sub.jpg';
	}
	if ( 'formula-1' === $slug ) {
		return $base . 'hero-f1-sub.jpg';
	}
	if ( 1 === $slot ) {
		return $base . 'hero-futbol-sub.jpg';
	}
	return $base . 'banner-champions.jpg';
};
?>
<section class="sbp-section">
	<div class="sbp-showcase-layout">
		<div class="sbp-showcase-main">
			<?php if ( ! empty( $posts[0] ) ) : ?>
				<?php
				$main       = $posts[0];
				$main_sport = sbp_get_post_sport( (int) $main->ID );
				$main_img   = $resolve_hero_img( $main, 0 );
				?>
				<a class="sbp-overlay-card sbp-overlay-card--big sbp-media--<?php echo esc_attr( sanitize_html_class( $main_sport['slug'] ) ); ?>" href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>">
					<?php if ( '' !== $main_img ) : ?>
						<img src="<?php echo esc_url( $main_img ); ?>" alt="<?php echo esc_attr( get_the_title( $main->ID ) ); ?>" loading="eager" />
					<?php else : ?>
						<div class="sbp-media__artwork" aria-hidden="true">
							<span class="sbp-media__icon"><?php echo esc_html( $main_sport['icon'] ); ?></span>
						</div>
					<?php endif; ?>
					<div class="sbp-overlay-card__scrim">
						<h1 class="sbp-overlay-card__title sbp-overlay-card__title--big">
							<?php echo esc_html( get_the_title( $main->ID ) ); ?>
						</h1>
						<span class="sbp-overlay-card__kicker">
							<?php echo esc_html( $main_sport['name'] ); ?> · <?php echo esc_html( get_the_date( 'd M Y', $main->ID ) ); ?>
						</span>
					</div>
				</a>
			<?php endif; ?>

			<div class="sbp-showcase-subgrid">
				<?php foreach ( array_slice( $posts, 1, 3 ) as $i => $sub ) : ?>
					<?php
					$sub_sport = sbp_get_post_sport( (int) $sub->ID );
					$sub_img   = $resolve_hero_img( $sub, $i + 1 );
					?>
					<a class="sbp-overlay-card sbp-overlay-card--sub sbp-media--<?php echo esc_attr( sanitize_html_class( $sub_sport['slug'] ) ); ?>" href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>">
						<?php if ( '' !== $sub_img ) : ?>
							<img src="<?php echo esc_url( $sub_img ); ?>" alt="<?php echo esc_attr( get_the_title( $sub->ID ) ); ?>" loading="lazy" />
						<?php else : ?>
							<div class="sbp-media__artwork" aria-hidden="true">
								<span class="sbp-media__icon"><?php echo esc_html( $sub_sport['icon'] ); ?></span>
							</div>
						<?php endif; ?>
						<div class="sbp-overlay-card__scrim">
							<h2 class="sbp-overlay-card__title">
								<?php echo esc_html( get_the_title( $sub->ID ) ); ?>
							</h2>
							<span class="sbp-overlay-card__kicker">
								<?php echo esc_html( $sub_sport['name'] ); ?>
							</span>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<aside class="sbp-sidebar-widgets">
			<?php get_template_part( 'template-parts/standings-widget' ); ?>
		</aside>
	</div>
</section>
