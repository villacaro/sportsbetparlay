<?php
/**
 * Template Part: Bloques Pareados de a Dos Cards Iguales por Categoría Deportiva.
 * Garantiza:
 * - Cada sección muestra ÚNICAMENTE noticias de su propia disciplina.
 * - Cero noticias repetidas (`post__not_in` global).
 * - Iconos de compartir en cada tarjeta destacada.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

$paired_blocks = array(
	// Par 1: Béisbol | Tenis & Golf
	array(
		array(
			'title' => '⚾ Béisbol',
			'sub'   => 'MLB · LVBP',
			'terms' => array( 'beisbol' ),
			'link'  => home_url( '/noticias/beisbol/' ),
		),
		array(
			'title' => '🎾 Tenis & Individuales',
			'sub'   => 'Grand Slam · ATP · WTA · Golf',
			'terms' => array( 'tenis', 'golf', 'atletismo' ),
			'link'  => home_url( '/noticias/tenis/' ),
		),
	),
	// Par 2: Fórmula 1 y Motor | Baloncesto & NFL
	array(
		array(
			'title' => '🏎️ Fórmula 1 y Motor',
			'sub'   => 'F1 · MotoGP · NASCAR · IndyCar',
			'terms' => array( 'formula-1', 'motogp', 'nascar-indycar' ),
			'link'  => home_url( '/noticias/formula-1/' ),
		),
		array(
			'title' => '🏀 Baloncesto & NFL',
			'sub'   => 'NBA · Euroliga · NFL · Voleibol',
			'terms' => array( 'baloncesto', 'futbol-americano', 'voleibol' ),
			'link'  => home_url( '/noticias/baloncesto/' ),
		),
	),
	// Par 3: Deportes de Combate | Hípica, Ciclismo & eSports
	array(
		array(
			'title' => '🥊 Deportes de Combate',
			'sub'   => 'Boxeo Mundial · MMA / UFC',
			'terms' => array( 'boxeo', 'mma-ufc' ),
			'link'  => home_url( '/noticias/boxeo/' ),
		),
		array(
			'title' => '🏇 Ciclismo, Hípica & eSports',
			'sub'   => 'Grandes Vueltas · Clásico del Caribe · eSports',
			'terms' => array( 'ciclismo', 'hipica', 'esports' ),
			'link'  => home_url( '/noticias/ciclismo/' ),
		),
	),
);

foreach ( $paired_blocks as $pair ) :
	?>
	<section class="sbp-section">
		<div class="sbp-paired-showcases">
			<?php foreach ( $pair as $block ) : ?>
				<?php
				// Primero priorizamos noticias con foto real de esta disciplina y no repetidas.
				$q = new WP_Query(
					array(
						'post_type'      => 'post',
						'post_status'    => 'publish',
						'posts_per_page' => 4,
						'post__not_in'   => $GLOBALS['sbp_shown_post_ids'],
						'tax_query'      => array(
							array(
								'taxonomy' => 'deporte',
								'field'    => 'slug',
								'terms'    => $block['terms'],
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

				$items = $q->posts;
				// Completar hasta 4 con el resto de artículos exclusivos de esa misma disciplina (sin repetir IDs).
				if ( count( $items ) < 4 ) {
					$exclude = array_merge( $GLOBALS['sbp_shown_post_ids'], wp_list_pluck( $items, 'ID' ) );
					$q_fill  = new WP_Query(
						array(
							'post_type'      => 'post',
							'post_status'    => 'publish',
							'posts_per_page' => 4 - count( $items ),
							'post__not_in'   => $exclude,
							'tax_query'      => array(
								array(
									'taxonomy' => 'deporte',
									'field'    => 'slug',
									'terms'    => $block['terms'],
								),
							),
							'orderby'        => 'date',
							'order'          => 'DESC',
						)
					);
					$items = array_merge( $items, $q_fill->posts );
				}

				if ( empty( $items ) ) {
					continue;
				}

				foreach ( $items as $it ) {
					$GLOBALS['sbp_shown_post_ids'][] = (int) $it->ID;
				}

				$lead       = $items[0];
				$lead_sport = sbp_get_post_sport( (int) $lead->ID );
				$lead_img   = sbp_get_editorial_image_url( (int) $lead->ID, $lead_sport['slug'] );
				?>
				<div class="sbp-paired-col">
					<div class="sbp-paired-col__head">
						<div>
							<h2 class="sbp-section-title" style="font-size:1.25rem;"><?php echo esc_html( $block['title'] ); ?></h2>
							<small class="sbp-muted"><?php echo esc_html( $block['sub'] ); ?></small>
						</div>
						<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( $block['link'] ); ?>">Ver más →</a>
					</div>

					<div class="sbp-overlay-wrap">
						<a class="sbp-overlay-card sbp-overlay-card--pair-big" href="<?php echo esc_url( get_permalink( $lead->ID ) ); ?>">
							<img src="<?php echo esc_url( $lead_img ); ?>" alt="<?php echo esc_attr( get_the_title( $lead->ID ) ); ?>" loading="lazy" />
							<div class="sbp-overlay-card__scrim">
								<h3 class="sbp-overlay-card__title sbp-overlay-card__title--pair-big">
									<?php echo esc_html( get_the_title( $lead->ID ) ); ?>
								</h3>
								<span class="sbp-overlay-card__kicker">
									<?php echo esc_html( $lead_sport['name'] ); ?> · <?php echo esc_html( get_the_date( 'd M Y', $lead->ID ) ); ?>
								</span>
							</div>
						</a>
						<div class="sbp-overlay-share">
							<?php sbp_render_share_bar( (int) $lead->ID, true ); ?>
						</div>
					</div>

					<div class="sbp-paired-subgrid">
						<?php foreach ( array_slice( $items, 1, 3 ) as $sub ) : ?>
							<?php
							$sub_sport = sbp_get_post_sport( (int) $sub->ID );
							$sub_img   = sbp_get_editorial_image_url( (int) $sub->ID, $sub_sport['slug'] );
							?>
							<div class="sbp-overlay-wrap">
								<a class="sbp-overlay-card sbp-overlay-card--pair-sub" href="<?php echo esc_url( get_permalink( $sub->ID ) ); ?>">
									<img src="<?php echo esc_url( $sub_img ); ?>" alt="<?php echo esc_attr( get_the_title( $sub->ID ) ); ?>" loading="lazy" />
									<div class="sbp-overlay-card__scrim" style="padding:10px 11px;">
										<h4 class="sbp-overlay-card__title sbp-overlay-card__title--mini">
											<?php echo esc_html( get_the_title( $sub->ID ) ); ?>
										</h4>
										<span class="sbp-overlay-card__kicker" style="font-size:0.68rem;">
											<?php echo esc_html( $sub_sport['name'] ); ?>
										</span>
									</div>
								</a>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
endforeach;

if ( class_exists( 'SBP_Sports_CPT' ) ) :
	$catalog = SBP_Sports_CPT::get_sports_catalog();
	?>
	<section class="sbp-section">
		<div class="sbp-card sbp-directory-card">
			<div class="sbp-section-head" style="margin-bottom:16px;">
				<div>
					<span class="sbp-badge sbp-badge--magenta">COBERTURA MUNDIAL · 16 DISCIPLINAS</span>
					<h2 class="sbp-section-title" style="margin-top:6px;">Explora Todas las Categorías Deportivas</h2>
				</div>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>">Archivo Completo →</a>
			</div>
			<div class="sbp-directory-grid">
				<?php foreach ( $catalog as $group ) : ?>
					<div class="sbp-directory-group">
						<h3><?php echo esc_html( $group['group_label'] ); ?></h3>
						<ul>
							<?php foreach ( $group['sports'] as $slug => $meta ) : ?>
								<li>
									<a href="<?php echo esc_url( home_url( '/noticias/' . $slug . '/' ) ); ?>">
										<strong><?php echo esc_html( $meta['icon'] . ' ' . $meta['name'] ); ?></strong>
										<span><?php echo esc_html( $meta['note'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
