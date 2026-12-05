<?php
/**
 * Template Part: Sección Editorial de TECNOLOGÍA (Grilla limpia 2 columnas × 3 filas con foto a la izquierda).
 * Consume exclusivamente artículos de `tecnologia` sin repetir entradas ya mostradas.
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
				'terms'    => array( 'tecnologia' ),
			),
		),
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

if ( ! $q->have_posts() ) {
	return;
}

foreach ( $q->posts as $tp ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $tp->ID;
}
?>
<section class="sbp-section sbp-tech-section">
	<div class="sbp-tech-sidebar-layout">
		<div class="sbp-card sbp-tech-card">
			<div class="sbp-tech-head">
				<h2>Tecnología</h2>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/tecnologia/' ) ); ?>">
					Ver más Tecnología →
				</a>
			</div>

			<div class="sbp-tech-grid">
				<?php
				while ( $q->have_posts() ) :
					$q->the_post();
					$img = sbp_get_editorial_image_url( (int) get_the_ID(), 'tecnologia' );
					?>
					<article class="sbp-tech-item">
						<a class="sbp-tech-item__thumb" href="<?php the_permalink(); ?>">
							<img src="<?php echo esc_url( $img ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
						</a>
						<div class="sbp-tech-item__body">
							<h3>
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
							<div class="sbp-tech-item__meta">
								<span>Tecnología · <?php echo esc_html( get_the_date( 'd M' ) ); ?> · 4 min lectura</span>
							</div>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>

		<!-- Widgets Laterales: Últimas Noticias + Banner Promocional Vertical -->
		<aside class="sbp-sidebar-widgets">
			<?php get_template_part( 'template-parts/sidebar-latest-promo' ); ?>
		</aside>
	</div>
</section>
