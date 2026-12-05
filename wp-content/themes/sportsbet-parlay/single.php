<?php
/**
 * Vista de artículo deportivo individual (`single.php`) + noticias relacionadas.
 */

declare(strict_types=1);

get_header();
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php
		while ( have_posts() ) :
			the_post();
			$sport = sbp_get_post_sport( (int) get_the_ID() );
			?>
			<div class="sbp-article-layout">
				<article class="sbp-card" style="padding:24px;">
					<div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center;margin-bottom:14px;">
						<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
							<a class="sbp-badge sbp-badge--magenta" href="<?php echo esc_url( home_url( '/noticias/' . $sport['slug'] . '/' ) ); ?>">
								<?php echo esc_html( $sport['icon'] . ' ' . $sport['name'] ); ?>
							</a>
							<span class="sbp-muted"><?php echo esc_html( get_the_date( 'd \d\e F, Y · H:i' ) ); ?></span>
						</div>
						<?php sbp_render_share_bar( (int) get_the_ID(), false ); ?>
					</div>

					<h1 style="margin:0 0 16px;font-size:1.95rem;line-height:1.2;"><?php the_title(); ?></h1>

					<div style="border-radius:14px;overflow:hidden;margin-bottom:20px;">
						<?php sbp_render_article_media( (int) get_the_ID(), 'full', true ); ?>
					</div>

					<div class="sbp-article-content">
						<?php the_content(); ?>
					</div>

					<div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--sbp-border);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
						<strong style="font-size:0.9rem;">¿Te gustó esta noticia? Compártela ahora:</strong>
						<?php sbp_render_share_bar( (int) get_the_ID(), false ); ?>
					</div>
				</article>

				<aside class="sbp-sidebar-widgets">
					<?php get_template_part( 'template-parts/standings-widget' ); ?>
					<?php get_template_part( 'template-parts/sidebar-latest-promo' ); ?>
				</aside>
			</div>

			<?php
			$related = new WP_Query(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					'post__not_in'   => array( get_the_ID() ),
					'tax_query'      => array(
						array(
							'taxonomy' => 'deporte',
							'field'    => 'slug',
							'terms'    => $sport['slug'],
						),
					),
				)
			);
			if ( $related->have_posts() ) :
				?>
				<section class="sbp-section" style="margin-top:32px;">
					<h2 class="sbp-section-title">Noticias Relacionadas en <?php echo esc_html( $sport['name'] ); ?></h2>
					<div class="sbp-news-grid" style="margin-top:16px;">
						<?php
						while ( $related->have_posts() ) :
							$related->the_post();
							?>
							<article class="sbp-article-card">
								<a href="<?php the_permalink(); ?>">
									<?php sbp_render_article_media( (int) get_the_ID(), 'medium_large', false ); ?>
								</a>
								<div class="sbp-article-card__body">
									<h3 class="sbp-article-card__title">
										<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									</h3>
									<div class="sbp-article-card__meta">
										<span><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></span>
									</div>
								</div>
							</article>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</section>
			<?php endif; ?>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
