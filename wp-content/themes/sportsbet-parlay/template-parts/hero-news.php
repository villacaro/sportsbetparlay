<?php
/**
 * Template Part: Bloque Hero Editorial (Noticia principal + 2 secundarias + Sidebar widgets).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

$hero_query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
		'meta_key'       => '_sbp_etiqueta_destacada',
		'orderby'        => array(
			'meta_value_num' => 'DESC',
			'date'           => 'DESC',
		),
	)
);

if ( ! $hero_query->have_posts() ) {
	$hero_query = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
		)
	);
}

$posts = $hero_query->posts;
?>
<section class="sbp-section">
	<div class="sbp-hero-grid">
		<?php if ( ! empty( $posts[0] ) ) : ?>
			<?php $main = $posts[0]; ?>
			<article class="sbp-article-card sbp-article-card--hero">
				<a href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>">
					<?php sbp_render_article_media( (int) $main->ID, 'large', true ); ?>
				</a>
				<div class="sbp-article-card__body">
					<span class="sbp-badge sbp-badge--magenta" style="align-self:flex-start;">Portada Destacada</span>
					<h1 class="sbp-article-card__title">
						<a href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>"><?php echo esc_html( get_the_title( $main->ID ) ); ?></a>
					</h1>
					<p class="sbp-article-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $main->ID ), 28 ) ); ?></p>
					<div class="sbp-article-card__meta">
						<span><?php echo esc_html( get_the_date( 'd M Y · H:i', $main->ID ) ); ?></span>
						<a href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>" style="color:#C81D77;font-weight:800;">Leer nota →</a>
					</div>
				</div>
			</article>
		<?php endif; ?>

		<div class="sbp-hero-stack">
			<?php foreach ( array_slice( $posts, 1, 2 ) as $sub ) : ?>
				<article class="sbp-article-card">
					<a href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>">
						<?php sbp_render_article_media( (int) $sub->ID, 'medium_large', false ); ?>
					</a>
					<div class="sbp-article-card__body">
						<h2 class="sbp-article-card__title">
							<a href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>"><?php echo esc_html( get_the_title( $sub->ID ) ); ?></a>
						</h2>
						<div class="sbp-article-card__meta">
							<span><?php echo esc_html( get_the_date( 'd M Y', $sub->ID ) ); ?></span>
							<a href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>" style="color:#C81D77;">Ver más →</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<aside class="sbp-sidebar-widgets">
			<?php get_template_part( 'template-parts/standings-widget' ); ?>
		</aside>
	</div>
</section>
