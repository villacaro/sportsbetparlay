<?php
/**
 * Template Part: Lo Más Resaltante de Hoy (Portada Dinámica de Noticias Deportivas).
 * Selecciona automáticamente los 5 titulares deportivos más destacados del día de hoy
 * de forma variada (Liga MX / Univision-TUDN, Fútbol / FOX Deportes, NBA / ESPN, NFL, MARCA)
 * y registra sus IDs en `$GLOBALS['sbp_shown_post_ids']` para evitar duplicados en el Hero.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $GLOBALS['sbp_shown_post_ids'] ) || ! is_array( $GLOBALS['sbp_shown_post_ids'] ) ) {
	$GLOBALS['sbp_shown_post_ids'] = array();
}

$now_ts = (int) current_time( 'timestamp' );
$dias   = array( 'DOMINGO', 'LUNES', 'MARTES', 'MIÉRCOLES', 'JUEVES', 'VIERNES', 'SÁBADO' );
$meses  = array( 1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL', 5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO', 9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE' );
$today_es = sprintf(
	'%s %d DE %s %s',
	$dias[ (int) gmdate( 'w', $now_ts ) ] ?? 'HOY',
	(int) gmdate( 'j', $now_ts ),
	$meses[ (int) gmdate( 'n', $now_ts ) ] ?? '',
	gmdate( 'Y', $now_ts )
);

// Obtiene noticias deportivas frescas del día (excluyendo tecnología, eSports y F1/GP para la franja principal).
$candidates = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 90,
		'post__not_in'   => $GLOBALS['sbp_shown_post_ids'],
		'tax_query'      => array(
			array(
				'taxonomy' => 'deporte',
				'field'    => 'slug',
				'terms'    => array( 'futbol-mexicano', 'futbol', 'baloncesto', 'futbol-americano', 'beisbol', 'boxeo', 'mma-ufc', 'tenis', 'futbol-argentino' ),
			),
		),
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$priority_sources = array(
	'Univision / TUDN',
	'ESPN Deportes',
	'ESPN México',
	'FOX Deportes',
	'MARCA',
	'MARCA México',
);

// Ordena priorizando noticias de las 4 cadenas principales dentro de las últimas 36 horas, manteniendo recencia.
$cutoff_ts = $now_ts - ( 36 * HOUR_IN_SECONDS );
usort(
	$candidates,
	static function ( WP_Post $a, WP_Post $b ) use ( $priority_sources, $cutoff_ts ): int {
		$ta   = (int) strtotime( $a->post_date );
		$tb   = (int) strtotime( $b->post_date );
		$sa   = (string) get_post_meta( $a->ID, '_sbp_source_name', true );
		$sb   = (string) get_post_meta( $b->ID, '_sbp_source_name', true );
		$pa   = ( $ta >= $cutoff_ts && in_array( $sa, $priority_sources, true ) ) ? 1 : 0;
		$pb   = ( $tb >= $cutoff_ts && in_array( $sb, $priority_sources, true ) ) ? 1 : 0;
		if ( $pa !== $pb ) {
			return $pb <=> $pa;
		}
		return $tb <=> $ta;
	}
);

// Selecciona 5 noticias resaltantes cubriendo deportes y medios variados (1 por disciplina objetivo).
$slot_targets = array(
	array( 'futbol-mexicano' ),
	array( 'futbol' ),
	array( 'baloncesto' ),
	array( 'futbol-americano' ),
	array( 'beisbol', 'boxeo', 'mma-ufc', 'tenis', 'futbol-argentino', 'futbol' ),
);

$picked      = array();
$picked_ids  = array();
$used_source = array();

foreach ( $slot_targets as $allowed_sports ) {
	$chosen = null;
	// Primera pasada: disciplina objetivo + medio no repetido todavía.
	foreach ( $candidates as $cand ) {
		if ( isset( $picked_ids[ $cand->ID ] ) ) {
			continue;
		}
		$sp  = sbp_get_post_sport( (int) $cand->ID );
		$src = (string) get_post_meta( $cand->ID, '_sbp_source_name', true );
		if ( in_array( $sp['slug'], $allowed_sports, true ) && empty( $used_source[ $src ] ) ) {
			$chosen = $cand;
			break;
		}
	}
	// Segunda pasada: disciplina objetivo aunque el medio ya haya aparecido.
	if ( ! $chosen ) {
		foreach ( $candidates as $cand ) {
			if ( isset( $picked_ids[ $cand->ID ] ) ) {
				continue;
			}
			$sp = sbp_get_post_sport( (int) $cand->ID );
			if ( in_array( $sp['slug'], $allowed_sports, true ) ) {
				$chosen = $cand;
				break;
			}
		}
	}
	if ( $chosen ) {
		$picked[]                = $chosen;
		$picked_ids[ $chosen->ID ] = true;
		$src_label               = (string) get_post_meta( $chosen->ID, '_sbp_source_name', true );
		if ( '' !== $src_label ) {
			$used_source[ $src_label ] = true;
		}
	}
}

// Completa hasta 5 tarjetas si faltara alguna disciplina.
if ( count( $picked ) < 5 ) {
	foreach ( $candidates as $cand ) {
		if ( count( $picked ) >= 5 ) {
			break;
		}
		if ( isset( $picked_ids[ $cand->ID ] ) ) {
			continue;
		}
		$picked[]                = $cand;
		$picked_ids[ $cand->ID ] = true;
	}
}

foreach ( $picked as $pk ) {
	$GLOBALS['sbp_shown_post_ids'][] = (int) $pk->ID;
}

if ( empty( $picked ) ) {
	return;
}

$short_sport_tags = array(
	'futbol-mexicano'  => 'LIGA MX',
	'futbol'           => 'FÚTBOL',
	'futbol-argentino' => 'FÚTBOL ARG',
	'baloncesto'       => 'NBA',
	'futbol-americano' => 'NFL',
	'beisbol'          => 'BÉISBOL',
	'boxeo'            => 'BOXEO',
	'mma-ufc'          => 'UFC · MMA',
	'tenis'            => 'TENIS',
);
$short_source_tags = array(
	'Univision / TUDN' => 'UNIVISION',
	'ESPN Deportes'    => 'ESPN',
	'ESPN México'      => 'ESPN MX',
	'FOX Deportes'     => 'FOX',
	'MARCA México'     => 'MARCA MX',
	'MARCA'            => 'MARCA',
	'Diario AS'        => 'DIARIO AS',
	'AS México'        => 'AS MX',
	'Meridiano'        => 'MERIDIANO',
	'Meridiano.net'    => 'MERIDIANO',
);
?>
<section class="sbp-section sbp-agenda-section" id="resaltantes-hoy" aria-label="Noticias deportivas más resaltantes de hoy">
	<div class="sbp-agenda-card">
		<div class="sbp-agenda-head">
			<div>
				<span class="sbp-badge sbp-badge--magenta">LO MÁS RESALTANTE DE HOY · <?php echo esc_html( $today_es ); ?></span>
				<h2 class="sbp-agenda-title">Las Noticias Deportivas Más Destacadas del Día</h2>
			</div>
			<div class="sbp-agenda-links">
				<a class="sbp-btn sbp-btn--sm sbp-btn--green" href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Ver Pronósticos Parley &rsaquo;</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">Marcadores En Vivo &rsaquo;</a>
			</div>
		</div>

		<div class="sbp-agenda-grid">
			<?php foreach ( $picked as $item ) :
				$sp        = sbp_get_post_sport( (int) $item->ID );
				$sport_tag = $short_sport_tags[ $sp['slug'] ] ?? mb_strtoupper( $sp['name'], 'UTF-8' );
				$src_name  = trim( (string) get_post_meta( $item->ID, '_sbp_source_name', true ) );
				$src_short = $short_source_tags[ $src_name ] ?? mb_strtoupper( $src_name, 'UTF-8' );
				$tag_text  = '' !== $src_short ? ( $sport_tag . ' · ' . $src_short ) : $sport_tag;
				$raw_exc   = trim( wp_strip_all_tags( (string) $item->post_excerpt ) );
				if ( '' === $raw_exc || $raw_exc === trim( $item->post_title ) ) {
					$raw_exc = sprintf( 'Cobertura actualizada hoy (%s) en %s.', get_the_date( 'H:i', $item->ID ), '' !== $src_name ? $src_name : 'Sportsbet Parlay' );
				}
				$desc = wp_trim_words( $raw_exc, 18 );
				?>
				<a class="sbp-agenda-item" href="<?php echo esc_url( get_permalink( $item->ID ) ); ?>">
					<span class="sbp-agenda-item__tag">
						<?php echo esc_html( $tag_text ); ?>
					</span>
					<h3 class="sbp-agenda-item__title"><?php echo esc_html( get_the_title( $item->ID ) ); ?></h3>
					<p class="sbp-agenda-item__desc"><?php echo esc_html( $desc ); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
