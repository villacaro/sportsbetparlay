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

// Priorizar noticias de Fútbol con fotografía real para la portada principal (1 destacada + 6 debajo).
$hero_query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 7,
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

if ( $hero_query->post_count < 7 ) {
	$hero_query = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 7,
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
				<a class="sbp-overlay-card sbp-overlay-card--big" href="<?php echo esc_url( get_permalink( $main->ID ) ); ?>">
					<img src="<?php echo esc_url( $main_img ); ?>" alt="<?php echo esc_attr( get_the_title( $main->ID ) ); ?>" loading="eager" />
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
				<?php foreach ( array_slice( $posts, 1, 6 ) as $sub ) : ?>
					<?php
					$sub_sport = sbp_get_post_sport( (int) $sub->ID );
					$sub_img   = sbp_get_editorial_image_url( (int) $sub->ID, $sub_sport['slug'] );
					?>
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
				<?php endforeach; ?>
			</div>
		</div>

		<aside class="sbp-sidebar-widgets">
			<?php
			get_template_part( 'template-parts/standings-widget' );

			// Widget compacto "Lo Más Impactante en IA" para equilibrar la columna derecha del Hero.
			$ai_candidates = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 16,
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

			$ai_picked = array();
			$ai_rest   = array();
			foreach ( $ai_candidates as $cand ) {
				$txt = strtolower( $cand->post_title . ' ' . $cand->post_excerpt );
				if ( preg_match( '/(\bia\b|\bai\b|inteligencia artificial|openai|chatgpt|gemini|claude|nvidia|robot|algoritm|modelo)/i', $txt ) ) {
					$ai_picked[] = $cand;
				} else {
					$ai_rest[] = $cand;
				}
			}
			$ai_final = array_slice( array_merge( $ai_picked, $ai_rest ), 0, 5 );
			if ( ! empty( $ai_final ) ) :
				foreach ( $ai_final as $af ) {
					$GLOBALS['sbp_shown_post_ids'][] = (int) $af->ID;
				}
				?>
				<div class="sbp-card sbp-ai-hero-widget">
					<div class="sbp-ai-hero-widget__head">
						<div>
							<span class="sbp-ai-kicker">IA · TENDENCIAS</span>
							<h3>Lo Más Impactante en IA</h3>
						</div>
						<a href="<?php echo esc_url( home_url( '/noticias/tecnologia/' ) ); ?>">Ver más &rsaquo;</a>
					</div>
					<div class="sbp-ai-hero-widget__list">
						<?php foreach ( $ai_final as $ai_post ) :
							$ai_id  = (int) $ai_post->ID;
							$ai_img = sbp_get_editorial_image_url( $ai_id, 'tecnologia' );
							?>
							<article class="sbp-ai-mini">
								<a class="sbp-ai-mini__thumb" href="<?php echo esc_url( get_permalink( $ai_id ) ); ?>">
									<img src="<?php echo esc_url( $ai_img ); ?>" alt="<?php echo esc_attr( get_the_title( $ai_id ) ); ?>" loading="lazy" />
								</a>
								<div class="sbp-ai-mini__body">
									<h4>
										<a href="<?php echo esc_url( get_permalink( $ai_id ) ); ?>">
											<?php echo esc_html( get_the_title( $ai_id ) ); ?>
										</a>
									</h4>
									<span>IA · <?php echo esc_html( get_the_date( 'd M', $ai_id ) ); ?></span>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</aside>
	</div>
</section>
