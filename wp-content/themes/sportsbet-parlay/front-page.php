<?php
/**
 * Portada principal modular de Sportsbet Parlay (`front-page.php`).
 */

declare(strict_types=1);

get_header();

$sport_sections = array(
	'futbol'    => array( 'label' => 'Fútbol', 'icon' => '⚽' ),
	'beisbol'   => array( 'label' => 'Béisbol', 'icon' => '⚾' ),
	'tenis'     => array( 'label' => 'Tenis', 'icon' => '🎾' ),
	'formula-1' => array( 'label' => 'Fórmula 1', 'icon' => '🏎️' ),
);
?>
<main class="sbp-main">
	<div class="sbp-container">
		<?php
		// 1. Bloque Hero Editorial + Sidebar (Tabla de posiciones + Próximo sorteo).
		get_template_part( 'template-parts/hero-news' );

		// 1B. Tablero de Resultados Oficiales por Liga (Champions, Premier, LaLiga EA Sports actualizados a la fecha).
		get_template_part( 'template-parts/league-results' );

		// 2. Módulo Destacado de Loterías (Fase 1).
		get_template_part( 'template-parts/lottery-quickplay' );

		// 3. Secciones de Noticias por Deporte (4 tarjetas por sección).
		foreach ( $sport_sections as $slug => $meta ) :
			$q = new WP_Query(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					'tax_query'      => array(
						array(
							'taxonomy' => 'deporte',
							'field'    => 'slug',
							'terms'    => $slug,
						),
					),
				)
			);
			if ( ! $q->have_posts() ) {
				continue;
			}
			?>
			<section class="sbp-section">
				<div class="sbp-section-head">
					<h2 class="sbp-section-title"><?php echo esc_html( $meta['icon'] . ' ' . $meta['label'] ); ?></h2>
					<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/' . $slug . '/' ) ); ?>">
						Ver todas de <?php echo esc_html( $meta['label'] ); ?> →
					</a>
				</div>
				<div class="sbp-news-grid">
					<?php
					while ( $q->have_posts() ) :
						$q->the_post();
						?>
						<article class="sbp-article-card">
							<a href="<?php the_permalink(); ?>">
								<?php sbp_render_article_media( (int) get_the_ID(), 'medium_large', false ); ?>
							</a>
							<div class="sbp-article-card__body">
								<h3 class="sbp-article-card__title">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h3>
								<p class="sbp-article-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
								<div class="sbp-article-card__meta">
									<span><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></span>
									<a href="<?php the_permalink(); ?>" style="color:#C81D77;">Leer →</a>
								</div>
							</div>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</section>
			<?php
		endforeach;

		// 4. Banner de Expansión Casino (Fase 2).
		get_template_part( 'template-parts/casino-teaser' );
		?>
	</div>
</main>

<?php
get_footer();
