<?php
/**
 * Template Part: Columna Izquierda (Tecnología + Videos Deportivos + Más Noticias Deportivas)
 * emparejada con la Barra Lateral Derecha (Lo Más Resaltante de Deportes + Banner Vertical).
 * Equilibra perfectamente ambas columnas sin dejar espacios en blanco y sin repetir noticias.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

// 1. Noticias de Tecnología (6 artículos exclusivos).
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

foreach ( $q->posts as $tp ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $tp->ID;
}

// 2. Más Noticias Deportivas de Actualidad (4 artículos deportivos frescos con foto real sin repetir).
$more_sports_q = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 4,
		'post__not_in'   => $GLOBALS['sbp_shown_post_ids'],
		'tax_query'      => array(
			array(
				'taxonomy' => 'deporte',
				'field'    => 'slug',
				'terms'    => array( 'futbol', 'beisbol', 'baloncesto', 'tenis', 'formula-1', 'boxeo', 'mma-ufc', 'futbol-mexicano', 'futbol-argentino', 'futbol-brasileno' ),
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

foreach ( $more_sports_q->posts as $mp ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $mp->ID;
}

// 3. Videos y Resúmenes Deportivos (reproductor interactivo + miniaturas clicables).
$img_base = get_template_directory_uri() . '/assets/images/';
$videos   = array(
	array(
		'title'    => 'Lo Mejor de la Jornada: Goles, Polémicas y Análisis Táctico',
		'category' => 'Fútbol Mundial',
		'duration' => '04:18',
		'thumb'    => $img_base . 'hero-futbol-main.jpg',
		'query'    => 'resumen goles champions league laliga futbol hoy',
		'link'     => home_url( '/en-vivo/' ),
	),
	array(
		'title'    => 'Vinotinto Rumbo al Mundial: Entrenamiento y Claves Eliminatorias',
		'category' => 'FIFA / CONMEBOL',
		'duration' => '03:25',
		'thumb'    => $img_base . 'hero-vinotinto.jpg',
		'query'    => 'vinotinto venezuela eliminatorias goles resumen',
		'link'     => home_url( '/noticias/futbol/' ),
	),
	array(
		'title'    => 'Jonrones y Jugadas Espectaculares de MLB y LVBP Venezuela',
		'category' => 'Béisbol Pro',
		'duration' => '02:54',
		'thumb'    => $img_base . 'hero-beisbol-sub.jpg',
		'query'    => 'mlb lvbp mejores jugadas jonrones resumen',
		'link'     => home_url( '/noticias/beisbol/' ),
	),
	array(
		'title'    => 'Fórmula 1 y NBA: Velocidad Extrema y Triples Decisivos',
		'category' => 'Motor & NBA',
		'duration' => '03:40',
		'thumb'    => $img_base . 'hero-f1-sub.jpg',
		'query'    => 'formula 1 nba mejores jugadas highlights',
		'link'     => home_url( '/noticias/formula-1/' ),
	),
);
?>
<section class="sbp-section sbp-tech-section">
	<div class="sbp-tech-sidebar-layout">
		<div class="sbp-tech-main-col">
			<?php if ( $q->have_posts() ) : ?>
				<!-- Bloque 1: Tecnología (2 columnas × 3 filas) -->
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
			<?php endif; ?>

			<!-- Bloque 2: Videos y Resúmenes Deportivos (rellena la columna izquierda con contenido visual rico) -->
			<div class="sbp-video-hub" data-sbp-video-hub>
				<div class="sbp-video-hub__head">
					<div>
						<span class="sbp-badge sbp-badge--magenta">SPORTSBET TV · RESÚMENES Y JUGADAS</span>
						<h2 class="sbp-video-hub__title">Videos y Momentos Destacados</h2>
					</div>
					<a class="sbp-btn sbp-btn--sm sbp-btn--ghost" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
						Ver Cabina En Vivo →
					</a>
				</div>

				<div class="sbp-video-hub__layout">
					<!-- Video Protagonista Interactivo -->
					<div class="sbp-video-stage" data-video-stage>
						<img src="<?php echo esc_url( $videos[0]['thumb'] ); ?>" alt="<?php echo esc_attr( $videos[0]['title'] ); ?>" data-video-poster />
						<div class="sbp-video-stage__scrim">
							<span class="sbp-video-cat" data-video-cat><?php echo esc_html( $videos[0]['category'] ); ?></span>
							<a class="sbp-video-play-btn" href="<?php echo esc_url( 'https://www.youtube.com/results?search_query=' . rawurlencode( $videos[0]['query'] ) ); ?>" target="_blank" rel="noopener noreferrer" data-video-link aria-label="Reproducir video resumen">
								<span class="sbp-video-play-tri" aria-hidden="true"></span>
							</a>
							<div class="sbp-video-stage__info">
								<h3 data-video-title><?php echo esc_html( $videos[0]['title'] ); ?></h3>
								<div class="sbp-video-stage__foot">
									<span data-video-duration>Duración: <?php echo esc_html( $videos[0]['duration'] ); ?></span>
									<a href="<?php echo esc_url( $videos[0]['link'] ); ?>" data-video-section-link>Ir a cobertura completa &rsaquo;</a>
								</div>
							</div>
						</div>
					</div>

					<!-- Lista de Videos Clicables -->
					<div class="sbp-video-playlist">
						<?php foreach ( $videos as $v_idx => $vid ) : ?>
							<button
								type="button"
								class="sbp-video-item <?php echo 0 === $v_idx ? 'is-active' : ''; ?>"
								data-video-pick
								data-v-title="<?php echo esc_attr( $vid['title'] ); ?>"
								data-v-cat="<?php echo esc_attr( $vid['category'] ); ?>"
								data-v-dur="<?php echo esc_attr( $vid['duration'] ); ?>"
								data-v-thumb="<?php echo esc_url( $vid['thumb'] ); ?>"
								data-v-yt="<?php echo esc_url( 'https://www.youtube.com/results?search_query=' . rawurlencode( $vid['query'] ) ); ?>"
								data-v-link="<?php echo esc_url( $vid['link'] ); ?>"
							>
								<span class="sbp-video-item__thumb">
									<img src="<?php echo esc_url( $vid['thumb'] ); ?>" alt="" loading="lazy" />
									<span class="sbp-video-item__dur"><?php echo esc_html( $vid['duration'] ); ?></span>
								</span>
								<span class="sbp-video-item__text">
									<small><?php echo esc_html( $vid['category'] ); ?></small>
									<strong><?php echo esc_html( $vid['title'] ); ?></strong>
								</span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<?php if ( $more_sports_q->have_posts() ) : ?>
				<!-- Bloque 3: Más Noticias de Actualidad Deportiva (2 columnas × 2 filas) -->
				<div class="sbp-card sbp-tech-card">
					<div class="sbp-tech-head">
						<h2>Más Noticias Deportivas</h2>
						<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>">
							Ver Archivo Completo →
						</a>
					</div>

					<div class="sbp-tech-grid">
						<?php
						while ( $more_sports_q->have_posts() ) :
							$more_sports_q->the_post();
							$mpid   = (int) get_the_ID();
							$msport = sbp_get_post_sport( $mpid );
							$mimg   = sbp_get_editorial_image_url( $mpid, $msport['slug'] );
							?>
							<article class="sbp-tech-item">
								<a class="sbp-tech-item__thumb" href="<?php the_permalink(); ?>">
									<img src="<?php echo esc_url( $mimg ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
								</a>
								<div class="sbp-tech-item__body">
									<span class="sbp-latest-item__sport"><?php echo esc_html( $msport['name'] ); ?></span>
									<h3>
										<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									</h3>
									<div class="sbp-tech-item__meta">
										<span><?php echo esc_html( get_the_date( 'd M Y' ) ); ?> · 3 min lectura</span>
									</div>
								</div>
							</article>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<!-- Barra Lateral Derecha: Lo Más Resaltante de Deportes + Banner Promocional Vertical -->
		<aside class="sbp-sidebar-widgets">
			<?php get_template_part( 'template-parts/sidebar-latest-promo' ); ?>
		</aside>
	</div>
</section>
