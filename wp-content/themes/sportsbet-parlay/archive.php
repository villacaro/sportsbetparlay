<?php
/**
 * Plantilla de archivo por deporte (`/noticias/futbol/`, `/beisbol/`, `/tenis/`, `/formula-1/`).
 */

declare(strict_types=1);

get_header();

$current_term = get_queried_object();
$current_slug = ( $current_term instanceof WP_Term ) ? $current_term->slug : '';
$sports       = array(
	''          => 'Todas',
	'futbol'    => '⚽ Fútbol',
	'beisbol'   => '⚾ Béisbol',
	'tenis'     => '🎾 Tenis',
	'formula-1' => '🏎️ Fórmula 1',
);
?>
<main class="sbp-main">
	<div class="sbp-container">
		<div class="sbp-section-head">
			<h1 class="sbp-section-title"><?php echo esc_html( single_term_title( '', false ) ?: 'Noticias Deportivas' ); ?></h1>
			<div class="sbp-filter-pills">
				<?php foreach ( $sports as $slug => $label ) : ?>
					<?php $url = '' === $slug ? home_url( '/noticias/' ) : home_url( '/noticias/' . $slug . '/' ); ?>
					<a class="sbp-pill <?php echo $current_slug === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="sbp-news-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article class="sbp-article-card">
						<a href="<?php the_permalink(); ?>">
							<?php sbp_render_article_media( (int) get_the_ID(), 'medium_large', false ); ?>
						</a>
						<div class="sbp-article-card__body">
							<h2 class="sbp-article-card__title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h2>
							<p class="sbp-article-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
							<div class="sbp-article-card__meta">
								<span><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></span>
								<a href="<?php the_permalink(); ?>" style="color:#C81D77;">Leer nota →</a>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:28px;">
				<?php the_posts_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="sbp-card"><p>No hay artículos publicados en esta categoría todavía.</p></div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
