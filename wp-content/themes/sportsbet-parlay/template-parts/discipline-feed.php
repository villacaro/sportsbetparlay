<?php
/**
 * Template Part: Feed Editorial Estilo ESPN por Disciplina Deportiva.
 * - Nota principal destacada arriba (gran foto limpia + titular bold + resumen + tiempo y fuente)
 * - Lista vertical de tarjetas horizontales (foto izquierda a ras de borde + titular + resumen + tiempo/fuente)
 * - Garantía estricta de CERO imágenes repetidas en la misma página.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_query;

$current_term = get_queried_object();
$current_slug = ( $current_term instanceof WP_Term ) ? $current_term->slug : '';
$page_title   = ( $current_term instanceof WP_Term ) ? $current_term->name : 'Todas las Noticias';
$liga_param   = isset( $_GET['liga'] ) ? sanitize_text_field( wp_unslash( $_GET['liga'] ) ) : '';
$liga_label   = '' !== $liga_param ? ucwords( str_replace( '-', ' ', $liga_param ) ) : '';

$disciplines = array(
	''                 => 'Todas',
	'futbol'           => 'Fútbol',
	'futbol-mexicano'  => 'Liga MX',
	'futbol-argentino' => 'Liga Argentina',
	'futbol-brasileno' => 'Brasileirão',
	'beisbol'          => 'Béisbol',
	'baloncesto'       => 'Básquetbol',
	'futbol-americano' => 'F. Americano',
	'tenis'            => 'Tenis',
	'formula-1'        => 'Fórmula 1',
	'boxeo'            => 'Boxeo',
	'mma-ufc'          => 'MMA / UFC',
	'ciclismo'         => 'Ciclismo',
	'hipica'           => 'Hípica',
	'esports'          => 'eSports',
	'tecnologia'       => 'Tecnología',
);

$raw_posts = ( $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) ) ? $wp_query->posts : array();

// Ordenar para priorizar las noticias con foto real única propia, manteniendo orden cronológico dentro de cada grupo.
$with_photo    = array();
$without_photo = array();

foreach ( $raw_posts as $p ) {
	$pid      = (int) $p->ID;
	$has_real = false;
	if ( has_post_thumbnail( $pid ) ) {
		$thumb = (string) get_the_post_thumbnail_url( $pid, 'large' );
		if ( function_exists( 'sbp_is_valid_image_url' ) ? sbp_is_valid_image_url( $thumb ) : '' !== $thumb ) {
			$has_real = true;
		}
	}
	if ( ! $has_real ) {
		$ext = (string) get_post_meta( $pid, '_sbp_external_image', true );
		if ( '' !== $ext && ( function_exists( 'sbp_is_valid_image_url' ) ? sbp_is_valid_image_url( $ext ) : true ) ) {
			$has_real = true;
		}
	}
	if ( $has_real ) {
		$with_photo[] = $p;
	} else {
		$without_photo[] = $p;
	}
}

$ordered_posts   = array_merge( $with_photo, $without_photo );
$used_image_urls = array();

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}
foreach ( $ordered_posts as $op ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $op->ID;
}

/**
 * Devuelve una URL de imagen estrictamente única para esta página de archivo (o '' si no queda ninguna foto sin repetir).
 */
$pick_unique_image = static function ( int $post_id, string $sport_slug ) use ( &$used_image_urls ): string {
	// 1. Imagen destacada de WordPress.
	if ( has_post_thumbnail( $post_id ) ) {
		$url = (string) get_the_post_thumbnail_url( $post_id, 'large' );
		if ( '' !== $url && sbp_is_valid_image_url( $url ) && ! isset( $used_image_urls[ $url ] ) ) {
			$used_image_urls[ $url ] = true;
			return $url;
		}
	}

	// 2. Foto real externa del feed (_sbp_external_image).
	$ext = (string) get_post_meta( $post_id, '_sbp_external_image', true );
	if ( '' !== $ext && sbp_is_valid_image_url( $ext ) && ! isset( $used_image_urls[ $ext ] ) ) {
		$used_image_urls[ $ext ] = true;
		return esc_url( $ext );
	}

	// 3. Fallback local de la disciplina — permitido como máximo UNA vez por imagen para jamás repetir fotos.
	$base     = get_template_directory_uri() . '/assets/images/';
	$title_lc = strtolower( (string) get_the_title( $post_id ) );
	if ( false !== strpos( $title_lc, 'vinotinto' ) || ( 'futbol' === $sport_slug && false !== strpos( $title_lc, 'venezuela' ) ) ) {
		$vino = $base . 'hero-vinotinto.jpg';
		if ( ! isset( $used_image_urls[ $vino ] ) ) {
			$used_image_urls[ $vino ] = true;
			return $vino;
		}
	}

	$strict_map = array(
		'futbol'           => array( 'hero-futbol-main.jpg', 'hero-futbol-sub.jpg', 'hero-vinotinto.jpg' ),
		'beisbol'          => array( 'hero-beisbol-sub.jpg' ),
		'tenis'            => array( 'hero-tenis-sub.jpg' ),
		'golf'             => array( 'hero-tenis-sub.jpg' ),
		'atletismo'        => array( 'hero-futbol-sub.jpg' ),
		'formula-1'        => array( 'hero-f1-sub.jpg' ),
		'motogp'           => array( 'hero-f1-sub.jpg' ),
		'nascar-indycar'   => array( 'hero-f1-sub.jpg' ),
		'baloncesto'       => array( 'hero-baloncesto-sub.jpg' ),
		'futbol-americano' => array( 'hero-baloncesto-sub.jpg' ),
		'voleibol'         => array( 'hero-baloncesto-sub.jpg' ),
		'boxeo'            => array( 'hero-combate-sub.jpg' ),
		'mma-ufc'          => array( 'hero-combate-sub.jpg' ),
		'hipica'           => array( 'hero-hipica-sub.jpg' ),
		'ciclismo'         => array( 'hero-hipica-sub.jpg' ),
		'esports'          => array( 'hero-f1-sub.jpg' ),
	);

	foreach ( ( $strict_map[ $sport_slug ] ?? array() ) as $file ) {
		$cand = $base . $file;
		if ( ! isset( $used_image_urls[ $cand ] ) ) {
			$used_image_urls[ $cand ] = true;
			return $cand;
		}
	}

	return '';
};

/**
 * Formatea meta estilo ESPN ("hace 2h · Redacción Sportsbet Parlay").
 */
$format_meta = static function ( WP_Post $p ): string {
	$ts     = get_post_timestamp( $p );
	$diff   = $ts ? max( 60, time() - $ts ) : 3600;
	if ( $diff < 3600 ) {
		$ago = max( 1, (int) floor( $diff / 60 ) ) . 'm';
	} elseif ( $diff < 86400 ) {
		$ago = (int) floor( $diff / 3600 ) . 'h';
	} else {
		$ago = (int) floor( $diff / 86400 ) . 'd';
	}
	$source = (string) get_post_meta( $p->ID, '_sbp_source_name', true );
	if ( '' === $source ) {
		$source = 'Redacción Sportsbet Parlay';
	}
	return $ago . ' · ' . $source;
};
?>
<main class="sbp-main">
	<div class="sbp-container">
		<div class="sbp-discipline-top">
			<div>
				<h1 class="sbp-section-title" style="margin:0;">
					<?php echo esc_html( $page_title ); ?>
					<?php if ( '' !== $liga_label ) : ?>
						<span class="sbp-discipline-liga">/ <?php echo esc_html( $liga_label ); ?></span>
					<?php endif; ?>
				</h1>
			</div>
			<div class="sbp-filter-pills sbp-discipline-pills">
				<?php foreach ( $disciplines as $slug => $label ) : ?>
					<?php $url = '' === $slug ? home_url( '/noticias/' ) : home_url( '/noticias/' . $slug . '/' ); ?>
					<a class="sbp-pill <?php echo $current_slug === $slug ? 'is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<?php
		if ( 'formula-1' === $current_slug ) {
			get_template_part( 'template-parts/f1-season-hub' );
		}
		?>

		<?php if ( ! empty( $ordered_posts ) ) : ?>
			<div class="sbp-discipline-layout">
				<!-- Columna Principal: Feed Editorial Estilo ESPN (1 Nota Grande + Tarjetas Horizontales sin fotos repetidas) -->
				<div class="sbp-espn-feed">
					<?php
					foreach ( $ordered_posts as $index => $post_item ) :
						$pid       = (int) $post_item->ID;
						$sport     = sbp_get_post_sport( $pid );
						$img_url   = $pick_unique_image( $pid, $sport['slug'] );
						$permalink = get_permalink( $pid );
						$title     = get_the_title( $pid );
						$raw_exc   = $post_item->post_excerpt ?: wp_strip_all_tags( $post_item->post_content );
						$excerpt   = wp_trim_words( $raw_exc, 24 );
						$meta_str  = $format_meta( $post_item );
						?>

						<?php if ( 0 === $index ) : ?>
							<!-- TARJETA PRINCIPAL DESTACADA (Estilo ESPN Lead Card) -->
							<article class="sbp-espn-lead">
								<?php if ( '' !== $img_url ) : ?>
									<a class="sbp-espn-lead__media" href="<?php echo esc_url( $permalink ); ?>">
										<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="eager" />
									</a>
								<?php endif; ?>
								<div class="sbp-espn-lead__body">
									<h2 class="sbp-espn-lead__title">
										<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
									</h2>
									<?php if ( '' !== $excerpt ) : ?>
										<p class="sbp-espn-lead__excerpt"><?php echo esc_html( $excerpt ); ?></p>
									<?php endif; ?>
									<div class="sbp-espn-meta"><?php echo esc_html( $meta_str ); ?></div>
								</div>
							</article>
						<?php else : ?>
							<!-- TARJETA HORIZONTAL DE NOTICIA (Foto izquierda a ras + texto limpio a la derecha) -->
							<article class="sbp-espn-story <?php echo '' === $img_url ? 'sbp-espn-story--text' : ''; ?>">
								<?php if ( '' !== $img_url ) : ?>
									<a class="sbp-espn-story__media" href="<?php echo esc_url( $permalink ); ?>">
										<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
									</a>
								<?php endif; ?>
								<div class="sbp-espn-story__body">
									<h2 class="sbp-espn-story__title">
										<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
									</h2>
									<?php if ( '' !== $excerpt ) : ?>
										<p class="sbp-espn-story__excerpt"><?php echo esc_html( $excerpt ); ?></p>
									<?php endif; ?>
									<div class="sbp-espn-meta"><?php echo esc_html( $meta_str ); ?></div>
								</div>
							</article>
						<?php endif; ?>
					<?php endforeach; ?>

					<div class="sbp-espn-pagination">
						<?php the_posts_pagination(); ?>
					</div>
				</div>

				<!-- Barra Lateral Derecha: Posiciones + Próximo Sorteo El Arrejuntao + Últimas Noticias y Banner -->
				<aside class="sbp-sidebar-widgets">
					<?php get_template_part( 'template-parts/standings-widget' ); ?>
					<?php get_template_part( 'template-parts/sidebar-latest-promo' ); ?>
				</aside>
			</div>
		<?php else : ?>
			<div class="sbp-card">
				<p>No hay artículos publicados en esta disciplina todavía.</p>
			</div>
		<?php endif; ?>
	</div>
</main>
