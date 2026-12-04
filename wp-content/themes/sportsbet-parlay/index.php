<?php
/**
 * Archivo principal de noticias (`/noticias/` y fallback general).
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<div class="sbp-section-head">
			<h1 class="sbp-section-title">Noticias Deportivas</h1>
			<div class="sbp-filter-pills">
				<a class="sbp-pill is-active" href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>">Todas</a>
				<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/futbol/' ) ); ?>">⚽ Fútbol</a>
				<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/beisbol/' ) ); ?>">⚾ Béisbol</a>
				<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/tenis/' ) ); ?>">🎾 Tenis</a>
				<a class="sbp-pill" href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">🏎️ Fórmula 1</a>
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
								<a href="<?php the_permalink(); ?>" style="color:#C81D77;">Leer →</a>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:28px;">
				<?php the_posts_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="sbp-card"><p>No se encontraron noticias publicadas.</p></div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
