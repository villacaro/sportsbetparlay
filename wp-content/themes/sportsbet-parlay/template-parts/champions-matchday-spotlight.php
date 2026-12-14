<?php
/**
 * Template Part: Portada Destacada #1 — UEFA Champions League + "Qué ver en el fútbol internacional hoy".
 *
 * - Destaca de primero la UEFA Champions League con logo oficial estilizado, imágenes fotográficas
 *   y reproductor de video interactivo con 3 fases por encuentro:
 *     1) Previa (antes del encuentro)
 *     2) En Vivo (durante el encuentro)
 *     3) Post-Partido (resumen y goles al terminar)
 * - Incluye la tabla completa "Qué ver en el fútbol internacional hoy" (Hora Venezuela VET, UTC-4)
 *   con escudos de cada club, estado automático en tiempo real y videos por fase para cada partido.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$img_base   = get_template_directory_uri() . '/assets/images/';
$ucl_logo   = $img_base . 'champions-league-logo.svg';
$ucl_bg_svg = $img_base . 'champions-hero-bg.svg';
$photo_main = $img_base . 'hero-futbol-main.jpg';
$photo_sub  = $img_base . 'hero-futbol-sub.jpg';
$photo_alt  = $img_base . 'hero-vinotinto.jpg';

// Fecha actual en Venezuela (UTC-4) para estado dinámico automático de cada partido.
$vet_tz   = new DateTimeZone( 'America/Caracas' );
$now_vet  = new DateTimeImmutable( 'now', $vet_tz );
$date_iso = $now_vet->format( 'Y-m-d' );
$dias_es  = array( 'Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado' );
$meses_es = array( 1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre' );
$today_es = sprintf(
	'%s %d de %s de %s',
	$dias_es[ (int) $now_vet->format( 'w' ) ] ?? 'Hoy',
	(int) $now_vet->format( 'j' ),
	$meses_es[ (int) $now_vet->format( 'n' ) ] ?? '',
	$now_vet->format( 'Y' )
);

/**
 * Helper local para construir datos de video por fase (incluye búsqueda + override manual de wp-admin).
 *
 * @return array{label: string, title: string, dur: string, query: string, url: string, embed_id: string}
 */
$build_phase_video = static function ( string $match_id, string $phase, string $label, string $title, string $dur, string $query ): array {
	$manual_id = class_exists( 'SBP_Matchday_Videos' ) ? SBP_Matchday_Videos::get_manual_video_id( $match_id, $phase ) : '';
	return array(
		'label'    => $label,
		'title'    => $title,
		'dur'      => $dur,
		'query'    => $query,
		'url'      => '' !== $manual_id
			? 'https://www.youtube.com/watch?v=' . $manual_id
			: 'https://www.youtube.com/results?search_query=' . rawurlencode( $query ),
		'embed_id' => $manual_id,
	);
};

/**
 * Helper local para renderizar escudo del club (ESPN CDN con respaldo heráldico automático sin enlaces rotos).
 */
$render_club_badge = static function ( string $name, string $abbr, string $color, string $logo_url = '', int $size = 26 ): void {
	if ( '' !== $logo_url ) :
		?>
		<img
			class="sbp-md-crest"
			src="<?php echo esc_url( $logo_url ); ?>"
			alt="<?php echo esc_attr( $name ); ?>"
			width="<?php echo (int) $size; ?>"
			height="<?php echo (int) $size; ?>"
			loading="lazy"
			onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}"
		/>
		<span class="sbp-md-shield" style="--club-bg:<?php echo esc_attr( $color ); ?>;width:<?php echo (int) $size; ?>px;height:<?php echo (int) $size; ?>px;display:none;" aria-hidden="true">
			<?php echo esc_html( $abbr ); ?>
		</span>
	<?php else : ?>
		<span class="sbp-md-shield" style="--club-bg:<?php echo esc_attr( $color ); ?>;width:<?php echo (int) $size; ?>px;height:<?php echo (int) $size; ?>px;" aria-hidden="true">
			<?php echo esc_html( $abbr ); ?>
		</span>
	<?php
	endif;
};

// 1. BLOQUE DESTACADO #1: UEFA CHAMPIONS LEAGUE (Jornada 6 — Fase de Liga 2026/27).
$champions_matches = array(
	array(
		'id'           => 'ucl-bar-mci',
		'home'         => 'FC Barcelona',
		'away'         => 'Manchester City',
		'home_abbr'    => 'BAR',
		'away_abbr'    => 'MCI',
		'home_color'   => '#A50044',
		'away_color'   => '#38BDF8',
		'home_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/83.png',
		'away_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/382.png',
		'tournament'   => 'UEFA Champions League',
		'filter_key'   => 'champions',
		'stage'        => 'Fase de Liga · Jornada 6',
		'venue'        => 'Spotify Camp Nou, Barcelona',
		'channel'      => 'ESPN / Disney+ / Movistar+',
		'time_vet'     => 'Finalizado',
		'kickoff_iso'  => '',
		'default_phase'=> 'post',
		'score'        => '2 - 1',
		'summary'      => 'Triunfo azulgrana clave en casa para consolidar el liderato europeo bajo Hansi Flick.',
		'image'        => $photo_main,
		'videos'       => array(
			'pre'  => $build_phase_video( 'ucl-bar-mci', 'pre', 'Previa del Partido', 'Previa FC Barcelona vs Manchester City · Rueda de prensa, tácticas y llegada al estadio', '08:15', 'Barcelona vs Manchester City Champions League previa rueda de prensa Hansi Flick Guardiola' ),
			'live' => $build_phase_video( 'ucl-bar-mci', 'live', 'Durante el Encuentro', 'Seguimiento En Vivo · FC Barcelona vs Manchester City (Champions League)', 'EN VIVO', 'Barcelona vs Manchester City Champions League en directo narracion' ),
			'post' => $build_phase_video( 'ucl-bar-mci', 'post', 'Resumen Post-Partido', 'Resumen y Goles: FC Barcelona 2-1 Manchester City · UEFA Champions League', '06:42', 'Barcelona 2-1 Manchester City Champions League resumen goles highlights' ),
		),
	),
	array(
		'id'           => 'ucl-ars-rma',
		'home'         => 'Arsenal',
		'away'         => 'Real Madrid',
		'home_abbr'    => 'ARS',
		'away_abbr'    => 'RMA',
		'home_color'   => '#DC2626',
		'away_color'   => '#1D4ED8',
		'home_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/359.png',
		'away_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/86.png',
		'tournament'   => 'UEFA Champions League',
		'filter_key'   => 'champions',
		'stage'        => 'Fase de Liga · Jornada 6',
		'venue'        => 'Emirates Stadium, Londres',
		'channel'      => 'ESPN / Disney+ / Movistar+',
		'time_vet'     => 'Finalizado',
		'kickoff_iso'  => '',
		'default_phase'=> 'post',
		'score'        => '2 - 4',
		'summary'      => 'Exhibición blanca en Londres con doblete de Kylian Mbappé y tantos de Diomande y Bellingham.',
		'image'        => $photo_sub,
		'videos'       => array(
			'pre'  => $build_phase_video( 'ucl-ars-rma', 'pre', 'Previa del Partido', 'Previa Arsenal vs Real Madrid · Calentamiento y análisis en el Emirates Stadium', '07:20', 'Arsenal vs Real Madrid Champions League previa analisis' ),
			'live' => $build_phase_video( 'ucl-ars-rma', 'live', 'Durante el Encuentro', 'Directo y reacciones en vivo · Arsenal vs Real Madrid (Champions League)', 'EN VIVO', 'Arsenal vs Real Madrid Champions League en directo partido' ),
			'post' => $build_phase_video( 'ucl-ars-rma', 'post', 'Resumen Post-Partido', 'Resumen y Goles: Arsenal 2-4 Real Madrid · Doblete de Mbappé y gol de Bellingham', '07:14', 'Arsenal 2-4 Real Madrid Champions League resumen goles Mbappe Bellingham' ),
		),
	),
	array(
		'id'           => 'ucl-avl-psg',
		'home'         => 'Aston Villa',
		'away'         => 'PSG',
		'home_abbr'    => 'AVL',
		'away_abbr'    => 'PSG',
		'home_color'   => '#7F1D1D',
		'away_color'   => '#1E3A8A',
		'home_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/362.png',
		'away_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/160.png',
		'tournament'   => 'UEFA Champions League',
		'filter_key'   => 'champions',
		'stage'        => 'Fase de Liga · Jornada 6',
		'venue'        => 'Villa Park, Birmingham',
		'channel'      => 'ESPN / Disney+ / Movistar+',
		'time_vet'     => 'Finalizado',
		'kickoff_iso'  => '',
		'default_phase'=> 'post',
		'score'        => '1 - 1',
		'summary'      => 'Igualdad de alta intensidad en Villa Park antes de la cita intercontinental del campeón europeo.',
		'image'        => $photo_main,
		'videos'       => array(
			'pre'  => $build_phase_video( 'ucl-avl-psg', 'pre', 'Previa del Partido', 'Previa Aston Villa vs PSG · Claves tácticas en Villa Park', '05:45', 'Aston Villa vs PSG Champions League previa' ),
			'live' => $build_phase_video( 'ucl-avl-psg', 'live', 'Durante el Encuentro', 'Minuto a minuto en directo · Aston Villa vs PSG (UEFA Champions League)', 'EN VIVO', 'Aston Villa vs PSG Champions League en directo' ),
			'post' => $build_phase_video( 'ucl-avl-psg', 'post', 'Resumen Post-Partido', 'Resumen y Goles: Aston Villa 1-1 PSG · UEFA Champions League', '05:50', 'Aston Villa 1-1 PSG Champions League resumen goles highlights' ),
		),
	),
	array(
		'id'           => 'ucl-liv-por',
		'home'         => 'Liverpool',
		'away'         => 'FC Porto',
		'home_abbr'    => 'LIV',
		'away_abbr'    => 'POR',
		'home_color'   => '#B91C1C',
		'away_color'   => '#0369A1',
		'home_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/364.png',
		'away_logo'    => 'https://a.espncdn.com/i/teamlogos/soccer/500/437.png',
		'tournament'   => 'UEFA Champions League',
		'filter_key'   => 'champions',
		'stage'        => 'Fase de Liga · Jornada 6',
		'venue'        => 'Anfield, Liverpool',
		'channel'      => 'ESPN / Disney+ / Movistar+',
		'time_vet'     => 'Finalizado',
		'kickoff_iso'  => '',
		'default_phase'=> 'post',
		'score'        => '1 - 2',
		'summary'      => 'Sorpresa portuguesa en Anfield que aprieta la zona alta de la Fase de Liga.',
		'image'        => $photo_sub,
		'videos'       => array(
			'pre'  => $build_phase_video( 'ucl-liv-por', 'pre', 'Previa del Partido', 'Previa Liverpool vs FC Porto · Noche europea en Anfield', '05:10', 'Liverpool vs Porto Champions League previa Anfield' ),
			'live' => $build_phase_video( 'ucl-liv-por', 'live', 'Durante el Encuentro', 'Transmisión y análisis en vivo · Liverpool vs FC Porto', 'EN VIVO', 'Liverpool vs Porto Champions League en directo' ),
			'post' => $build_phase_video( 'ucl-liv-por', 'post', 'Resumen Post-Partido', 'Resumen y Goles: Liverpool 1-2 FC Porto · UEFA Champions League', '06:05', 'Liverpool 1-2 Porto Champions League resumen goles highlights' ),
		),
	),
);

// 2. AGENDA INTERNACIONAL DE HOY ("Qué ver en el fútbol internacional hoy" — Hora Venezuela VET, UTC-4).
$today_matches = array(
	array(
		'id'          => 'hoy-liv-lee',
		'home'        => 'Liverpool',
		'away'        => 'Leeds United',
		'home_abbr'   => 'LIV',
		'away_abbr'   => 'LEE',
		'home_color'  => '#C8102E',
		'away_color'  => '#1D428A',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/364.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/357.png',
		'tournament'  => 'Premier League',
		'filter_key'  => 'premier',
		'stage'       => 'Premier League · Jornada de Hoy',
		'venue'       => 'Anfield, Liverpool',
		'channel'     => 'ESPN / Disney+ Premium',
		'time_vet'    => '11:00 a. m.',
		'kickoff_hm'  => '11:00',
		'score'       => '',
		'summary'     => 'Los Reds buscan recuperarse en Anfield tras su tropiezo europeo frente a un Leeds combativo.',
		'image'       => $photo_sub,
	),
	array(
		'id'          => 'hoy-psg-pfc',
		'home'        => 'PSG',
		'away'        => 'Paris FC',
		'home_abbr'   => 'PSG',
		'away_abbr'   => 'PFC',
		'home_color'  => '#004170',
		'away_color'  => '#1B365D',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/160.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/2458.png',
		'tournament'  => 'Ligue 1',
		'filter_key'  => 'ligue1',
		'stage'       => 'Derbi de París · Ligue 1',
		'venue'       => 'Parc des Princes, París',
		'channel'     => 'ESPN / Disney+',
		'time_vet'    => '12:15 p. m.',
		'kickoff_hm'  => '12:15',
		'score'       => '',
		'summary'     => 'Choque capitalino en el Parque de los Príncipes antes del viaje del PSG a la Final Intercontinental.',
		'image'       => $photo_main,
	),
	array(
		'id'          => 'hoy-pal-msd',
		'home'        => 'Palmeiras',
		'away'        => 'Mamelodi Sundowns',
		'home_abbr'   => 'PAL',
		'away_abbr'   => 'MSD',
		'home_color'  => '#006437',
		'away_color'  => '#EAB308',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/2029.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/15729.png',
		'tournament'  => 'Copa Intercontinental FIFA',
		'filter_key'  => 'fifa',
		'stage'       => 'Copa Challenger FIFA · Doha',
		'venue'       => 'Estadio Jassim Bin Hamad, Catar',
		'channel'     => 'FIFA+ / DSports',
		'time_vet'    => '1:00 p. m.',
		'kickoff_hm'  => '13:00',
		'score'       => '',
		'summary'     => 'Campeón de Libertadores vs. Campeón de África por el boleto a la gran Final frente al PSG.',
		'image'       => $photo_alt,
	),
	array(
		'id'          => 'hoy-mci-che',
		'home'        => 'Manchester City',
		'away'        => 'Chelsea',
		'home_abbr'   => 'MCI',
		'away_abbr'   => 'CHE',
		'home_color'  => '#38BDF8',
		'away_color'  => '#034694',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/382.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/363.png',
		'tournament'  => 'Premier League',
		'filter_key'  => 'premier',
		'stage'       => 'Partidazo · Premier League',
		'venue'       => 'Etihad Stadium, Mánchester',
		'channel'     => 'ESPN / Disney+ Premium',
		'time_vet'    => '1:30 p. m.',
		'kickoff_hm'  => '13:30',
		'score'       => '',
		'summary'     => 'Duelo de titanes en el Etihad con impacto directo en la pelea por la zona Champions.',
		'image'       => $photo_main,
	),
	array(
		'id'          => 'hoy-mal-bar',
		'home'        => 'Málaga',
		'away'        => 'FC Barcelona',
		'home_abbr'   => 'MAL',
		'away_abbr'   => 'BAR',
		'home_color'  => '#0284C7',
		'away_color'  => '#A50044',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/99.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/83.png',
		'tournament'  => 'LaLiga',
		'filter_key'  => 'laliga',
		'stage'       => 'LaLiga EA Sports · Jornada 16',
		'venue'       => 'Estadio La Rosaleda, Málaga',
		'channel'     => 'ESPN / Disney+ / Movistar+',
		'time_vet'    => '1:30 p. m.',
		'kickoff_hm'  => '13:30',
		'score'       => '',
		'summary'     => 'El Barça líder defiende su racha de 9 victorias seguidas en su regreso a La Rosaleda.',
		'image'       => $photo_sub,
	),
	array(
		'id'          => 'hoy-aln-als',
		'home'        => 'Al-Nassr',
		'away'        => 'Al-Shabab',
		'home_abbr'   => 'ALN',
		'away_abbr'   => 'ALS',
		'home_color'  => '#EAB308',
		'away_color'  => '#111827',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/817.png',
		'away_logo'   => '',
		'tournament'  => 'Saudi Pro League',
		'filter_key'  => 'otros',
		'stage'       => 'Derbi de Riad · Saudi Pro League',
		'venue'       => 'Al-Awwal Park, Riad',
		'channel'     => 'DAZN / FOX Deportes',
		'time_vet'    => '1:30 p. m.',
		'kickoff_hm'  => '13:30',
		'score'       => '',
		'summary'     => 'Clásico vibrante de Riad con estrellas internacionales en acción por la cima saudí.',
		'image'       => $photo_main,
	),
	array(
		'id'          => 'hoy-bet-rac',
		'home'        => 'Real Betis',
		'away'        => 'Racing de Santander',
		'home_abbr'   => 'BET',
		'away_abbr'   => 'RAC',
		'home_color'  => '#0BB363',
		'away_color'  => '#15803D',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/244.png',
		'away_logo'   => '',
		'tournament'  => 'LaLiga',
		'filter_key'  => 'laliga',
		'stage'       => 'LaLiga EA Sports · Jornada 16',
		'venue'       => 'Estadio Benito Villamarín, Sevilla',
		'channel'     => 'DSports / DAZN / Movistar+',
		'time_vet'    => '4:00 p. m.',
		'kickoff_hm'  => '16:00',
		'score'       => '',
		'summary'     => 'Ambiente eléctrico en Heliópolis con ambos clubes peleando puntos vitales en España.',
		'image'       => $photo_sub,
	),
	array(
		'id'          => 'hoy-ros-riv',
		'home'        => 'Rosario Central',
		'away'        => 'River Plate',
		'home_abbr'   => 'ROS',
		'away_abbr'   => 'RIV',
		'home_color'  => '#1D4ED8',
		'away_color'  => '#DC2626',
		'home_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/12.png',
		'away_logo'   => 'https://a.espncdn.com/i/teamlogos/soccer/500/16.png',
		'tournament'  => 'Final del Clausura (Argentina)',
		'filter_key'  => 'otros',
		'stage'       => 'Gran Final · Torneo Clausura Argentina',
		'venue'       => 'Estadio Único Diego Armando Maradona, La Plata',
		'channel'     => 'ESPN Premium / TNT Sports / Disney+',
		'time_vet'    => '6:00 p. m.',
		'kickoff_hm'  => '18:00',
		'score'       => '',
		'summary'     => 'Todo o nada por el título argentino y el boleto directo a la próxima Copa Libertadores.',
		'image'       => $photo_alt,
	),
);

// Enriquecer cada partido de hoy con sus 3 videos (Previa, En Vivo, Post-Partido) y estado calculado en hora VET.
foreach ( $today_matches as &$tm ) {
	$kickoff_dt  = new DateTimeImmutable( $date_iso . ' ' . $tm['kickoff_hm'] . ':00', $vet_tz );
	$diff_min    = (int) floor( ( $now_vet->getTimestamp() - $kickoff_dt->getTimestamp() ) / 60 );
	$auto_phase  = 'pre';
	$status_text = 'PREVIA · ' . $tm['time_vet'];

	if ( $diff_min >= 0 && $diff_min <= 125 ) {
		$auto_phase  = 'live';
		$status_text = 'EN VIVO AHORA';
	} elseif ( $diff_min > 125 ) {
		$auto_phase  = 'post';
		$status_text = 'FINALIZADO · RESUMEN';
	}

	$pair                = $tm['home'] . ' vs ' . $tm['away'];
	$tm['kickoff_iso']   = $kickoff_dt->format( DATE_ATOM );
	$tm['default_phase'] = $auto_phase;
	$tm['status_text']   = $status_text;
	$tm['videos']        = array(
		'pre'  => $build_phase_video(
			$tm['id'],
			'pre',
			'Previa del Encuentro',
			sprintf( 'Previa %s · Alineaciones, última hora y rueda de prensa (%s)', $pair, $tm['tournament'] ),
			'PREVIA',
			$pair . ' hoy previa alineaciones ultima hora ' . $tm['tournament']
		),
		'live' => $build_phase_video(
			$tm['id'],
			'live',
			'Durante el Encuentro',
			sprintf( '%s EN VIVO · Seguimiento en directo y minuto a minuto (%s)', $pair, $tm['tournament'] ),
			'EN VIVO',
			$pair . ' en vivo directo hoy ' . $tm['tournament']
		),
		'post' => $build_phase_video(
			$tm['id'],
			'post',
			'Post-Partido (Resumen)',
			sprintf( 'Resumen y Goles: %s · Mejores jugadas al terminar el partido (%s)', $pair, $tm['tournament'] ),
			'RESUMEN',
			$pair . ' resumen goles highlights hoy ' . $tm['tournament']
		),
	);
}
unset( $tm );

// El encuentro inicial en el reproductor protagonista es el destacado #1 de UEFA Champions League.
$initial = $champions_matches[0];
$init_ph = $initial['default_phase'];
$init_vd = $initial['videos'][ $init_ph ];
?>
<section class="sbp-section sbp-ucl-spotlight" id="champions-agenda-hoy" data-sbp-matchday-hub aria-label="UEFA Champions League y Fútbol Internacional Hoy">
	<!-- =====================================================================
	     BLOQUE 1 (PRIMERO): UEFA CHAMPIONS LEAGUE — LOGO, IMÁGENES Y VIDEOS
	     ===================================================================== -->
	<div class="sbp-ucl-hero" style="background-image:url('<?php echo esc_url( $ucl_bg_svg ); ?>');">
		<div class="sbp-ucl-hero__header">
			<div class="sbp-ucl-hero__brand">
				<img
					src="<?php echo esc_url( $ucl_logo ); ?>"
					alt="UEFA Champions League"
					class="sbp-ucl-hero__logo"
					width="220"
					height="61"
					loading="eager"
				/>
				<div class="sbp-ucl-hero__badges">
					<span class="sbp-ucl-pill sbp-ucl-pill--star">★ DESTACADO #1 · PORTADA</span>
					<span class="sbp-ucl-pill">TEMPORADA 2026/27 · FASE DE LIGA</span>
				</div>
			</div>

			<div class="sbp-ucl-hero__actions">
				<span class="sbp-ucl-clock" data-vet-clock>
					<i class="sbp-live-dot" aria-hidden="true"></i>
					Hora Venezuela: <strong><?php echo esc_html( $now_vet->format( 'g:i a' ) ); ?></strong>
				</span>
				<a class="sbp-btn sbp-btn--sm sbp-ucl-btn-primary" href="<?php echo esc_url( home_url( '/en-vivo/?liga=champions' ) ); ?>" rel="nofollow">
					Resultados Champions &rsaquo;
				</a>
			</div>
		</div>

		<div class="sbp-ucl-stage-grid">
			<!-- Columna Izquierda: Reproductor Interactivo por Encuentro (Previa · En Vivo · Post-Partido) -->
			<div class="sbp-ucl-player" data-md-player>
				<div class="sbp-ucl-player__media">
					<img
						src="<?php echo esc_url( $initial['image'] ); ?>"
						alt="<?php echo esc_attr( $initial['home'] . ' vs ' . $initial['away'] ); ?>"
						class="sbp-ucl-player__img"
						data-md-poster
						loading="eager"
					/>
					<div class="sbp-ucl-player__scrim">
						<div class="sbp-ucl-player__topmeta">
							<span class="sbp-ucl-player__tourney" data-md-tourney>
								<?php echo esc_html( $initial['tournament'] . ' · ' . $initial['stage'] ); ?>
							</span>
							<span class="sbp-ucl-player__status is-<?php echo esc_attr( $init_ph ); ?>" data-md-status-badge>
								<?php echo 'live' === $init_ph ? '● EN VIVO' : ( 'post' === $init_ph ? '✓ FINALIZADO · RESUMEN' : '⏱ PREVIA ACTIVA' ); ?>
							</span>
						</div>

						<!-- Duelo Visual con Escudos + Marcador/Hora + Botón Play -->
						<div class="sbp-ucl-player__center">
							<div class="sbp-ucl-versus">
								<div class="sbp-ucl-versus__team">
									<span class="sbp-ucl-versus__crest-wrap" data-md-home-crest>
										<?php $render_club_badge( $initial['home'], $initial['home_abbr'], $initial['home_color'], $initial['home_logo'], 44 ); ?>
									</span>
									<strong data-md-home-name><?php echo esc_html( $initial['home'] ); ?></strong>
								</div>

								<div class="sbp-ucl-versus__mid">
									<button
										type="button"
										class="sbp-ucl-play-circle"
										data-md-play-inline
										aria-label="Reproducir video del encuentro aquí mismo"
										title="Reproducir video embebido en portada"
									>
										<span class="sbp-ucl-play-tri" aria-hidden="true"></span>
									</button>
									<span class="sbp-ucl-versus__score" data-md-score>
										<?php echo esc_html( '' !== $initial['score'] ? $initial['score'] : $initial['time_vet'] ); ?>
									</span>
								</div>

								<div class="sbp-ucl-versus__team">
									<span class="sbp-ucl-versus__crest-wrap" data-md-away-crest>
										<?php $render_club_badge( $initial['away'], $initial['away_abbr'], $initial['away_color'], $initial['away_logo'], 44 ); ?>
									</span>
									<strong data-md-away-name><?php echo esc_html( $initial['away'] ); ?></strong>
								</div>
							</div>
						</div>

						<div class="sbp-ucl-player__bottom">
							<h2 class="sbp-ucl-player__title" data-md-video-title>
								<?php echo esc_html( $init_vd['title'] ); ?>
							</h2>
							<p class="sbp-ucl-player__summary" data-md-summary>
								<?php echo esc_html( $initial['summary'] ); ?>
							</p>
							<div class="sbp-ucl-player__venue">
								<span data-md-venue>🏟️ <?php echo esc_html( $initial['venue'] ); ?></span>
								<span data-md-channel>📺 <?php echo esc_html( $initial['channel'] ); ?></span>
							</div>
						</div>
					</div>

					<!-- Capa de Reproductor YouTube Embebido HD (se activa al pulsar ▶) -->
					<div class="sbp-ucl-embed" data-md-embed-wrap hidden>
						<div class="sbp-ucl-embed__bar">
							<span class="sbp-ucl-embed__caption" data-md-embed-caption>Reproduciendo video del encuentro...</span>
							<div class="sbp-ucl-embed__tools">
								<a
									class="sbp-ucl-embed__yt"
									href="<?php echo esc_url( $init_vd['url'] ); ?>"
									target="_blank"
									rel="noopener noreferrer"
									data-md-embed-ext
								>
									Abrir en YouTube ↗
								</a>
								<button type="button" class="sbp-ucl-embed__close" data-md-embed-close aria-label="Cerrar reproductor">
									✕ Cerrar
								</button>
							</div>
						</div>
						<div class="sbp-ucl-embed__frame" data-md-embed-frame></div>
					</div>
				</div>

				<!-- Selector de 3 Fases de Video por Encuentro (Previa · Durante el Partido · Post-Partido) -->
				<div class="sbp-ucl-phases" role="tablist" aria-label="Fases de video del encuentro">
					<button
						type="button"
						class="sbp-ucl-phase-btn <?php echo 'pre' === $init_ph ? 'is-active' : ''; ?>"
						data-md-phase="pre"
						aria-selected="<?php echo 'pre' === $init_ph ? 'true' : 'false'; ?>"
					>
						<span class="sbp-ucl-phase-btn__kicker">1. ANTES</span>
						<strong>🎬 Video Previa</strong>
					</button>
					<button
						type="button"
						class="sbp-ucl-phase-btn <?php echo 'live' === $init_ph ? 'is-active' : ''; ?>"
						data-md-phase="live"
						aria-selected="<?php echo 'live' === $init_ph ? 'true' : 'false'; ?>"
					>
						<span class="sbp-ucl-phase-btn__kicker">2. ENCUENTRO</span>
						<strong>🔴 En Vivo / Directo</strong>
					</button>
					<button
						type="button"
						class="sbp-ucl-phase-btn <?php echo 'post' === $init_ph ? 'is-active' : ''; ?>"
						data-md-phase="post"
						aria-selected="<?php echo 'post' === $init_ph ? 'true' : 'false'; ?>"
					>
						<span class="sbp-ucl-phase-btn__kicker">3. AL TERMINAR</span>
						<strong>🏆 Resumen y Goles</strong>
					</button>
				</div>

				<div class="sbp-ucl-player__footer">
					<div class="sbp-ucl-player__cta-group">
						<button type="button" class="sbp-btn sbp-btn--sm sbp-ucl-watch-cta" data-md-play-inline>
							▶ Reproducir Aquí: <span data-md-watch-label><?php echo esc_html( $init_vd['label'] ); ?></span>
						</button>
						<a
							class="sbp-ucl-ghost-link"
							href="<?php echo esc_url( $init_vd['url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							data-md-watch-btn
						>
							YouTube ↗
						</a>
					</div>
					<div class="sbp-ucl-player__links">
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<a class="sbp-ucl-ghost-link" href="<?php echo esc_url( admin_url( 'options-general.php?page=sbp-matchday-videos' ) ); ?>" rel="nofollow">⚙️ Editar Videos</a>
						<?php endif; ?>
						<a class="sbp-ucl-ghost-link" href="#cabina-en-vivo">🎙️ Cabina En Vivo</a>
						<a class="sbp-ucl-ghost-link" href="#que-ver-hoy">📅 Agenda Hoy (8)</a>
					</div>
				</div>
			</div>

			<!-- Columna Derecha: Tarjetas Fotográficas de UEFA Champions League -->
			<div class="sbp-ucl-cards-col">
				<div class="sbp-ucl-cards-col__head">
					<h3>Partidos Destacados · UEFA Champions League</h3>
					<span>Clic para ver previa, encuentro y resumen</span>
				</div>

				<div class="sbp-ucl-cards-list">
					<?php foreach ( $champions_matches as $idx => $cm ) :
						$payload = wp_json_encode( $cm );
						?>
						<button
							type="button"
							class="sbp-ucl-match-card <?php echo 0 === $idx ? 'is-active' : ''; ?>"
							data-md-select
							data-md-match="<?php echo esc_attr( (string) $payload ); ?>"
						>
							<span class="sbp-ucl-match-card__thumb">
								<img src="<?php echo esc_url( $cm['image'] ); ?>" alt="" loading="lazy" />
								<span class="sbp-ucl-match-card__play">▶</span>
								<span class="sbp-ucl-match-card__badge">UCL</span>
							</span>

							<span class="sbp-ucl-match-card__body">
								<span class="sbp-ucl-match-card__stage"><?php echo esc_html( $cm['stage'] ); ?></span>
								<span class="sbp-ucl-match-card__duel">
									<span class="sbp-ucl-mini-team">
										<?php $render_club_badge( $cm['home'], $cm['home_abbr'], $cm['home_color'], $cm['home_logo'], 20 ); ?>
										<span><?php echo esc_html( $cm['home'] ); ?></span>
									</span>
									<strong class="sbp-ucl-mini-score"><?php echo esc_html( $cm['score'] ); ?></strong>
									<span class="sbp-ucl-mini-team">
										<?php $render_club_badge( $cm['away'], $cm['away_abbr'], $cm['away_color'], $cm['away_logo'], 20 ); ?>
										<span><?php echo esc_html( $cm['away'] ); ?></span>
									</span>
								</span>
								<span class="sbp-ucl-match-card__tags">
									<em>Previa</em>
									<em>Encuentro</em>
									<em class="is-hi">Resumen y Goles</em>
								</span>
							</span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>

	<!-- =====================================================================
	     BLOQUE 2: "QUÉ VER EN EL FÚTBOL INTERNACIONAL HOY" (HORA VENEZUELA)
	     ===================================================================== -->
	<div class="sbp-intl-board" id="que-ver-hoy">
		<div class="sbp-intl-board__head">
			<div>
				<span class="sbp-intl-board__kicker">
					<span class="sbp-live-dot" aria-hidden="true"></span>
					AGENDA INTERNACIONAL · <?php echo esc_html( mb_strtoupper( $today_es, 'UTF-8' ) ); ?>
				</span>
				<h2 class="sbp-intl-board__title">Qué ver en el fútbol internacional hoy</h2>
			</div>

			<div class="sbp-intl-filters" role="tablist" aria-label="Filtrar agenda por torneo">
				<button type="button" class="sbp-intl-filter is-active" data-md-filter="all">Todos (8)</button>
				<button type="button" class="sbp-intl-filter" data-md-filter="premier">Premier League</button>
				<button type="button" class="sbp-intl-filter" data-md-filter="laliga">LaLiga</button>
				<button type="button" class="sbp-intl-filter" data-md-filter="fifa">Intercontinental FIFA</button>
				<button type="button" class="sbp-intl-filter" data-md-filter="ligue1">Ligue 1</button>
				<button type="button" class="sbp-intl-filter" data-md-filter="otros">Otros</button>
			</div>
		</div>

		<div class="sbp-intl-table-wrap">
			<table class="sbp-intl-table">
				<thead>
					<tr>
						<th scope="col">Partido</th>
						<th scope="col">Torneo</th>
						<th scope="col">Hora (Venezuela)</th>
						<th scope="col" class="sbp-intl-col-videos">Video del Encuentro (Previa · En Vivo · Post)</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $today_matches as $tm ) :
						$payload = wp_json_encode( $tm );
						$ph      = $tm['default_phase'];
						?>
						<tr
							class="sbp-intl-row is-phase-<?php echo esc_attr( $ph ); ?>"
							data-md-row
							data-md-filter-key="<?php echo esc_attr( $tm['filter_key'] ); ?>"
							data-md-kickoff="<?php echo esc_attr( $tm['kickoff_iso'] ); ?>"
							data-md-match="<?php echo esc_attr( (string) $payload ); ?>"
						>
							<td class="sbp-intl-cell-match" data-label="Partido">
								<button type="button" class="sbp-intl-match-trigger" data-md-select data-md-match="<?php echo esc_attr( (string) $payload ); ?>">
									<span class="sbp-intl-team">
										<?php $render_club_badge( $tm['home'], $tm['home_abbr'], $tm['home_color'], $tm['home_logo'], 24 ); ?>
										<span class="sbp-intl-team__name"><?php echo esc_html( $tm['home'] ); ?></span>
									</span>
									<span class="sbp-intl-vs">vs.</span>
									<span class="sbp-intl-team">
										<?php $render_club_badge( $tm['away'], $tm['away_abbr'], $tm['away_color'], $tm['away_logo'], 24 ); ?>
										<span class="sbp-intl-team__name"><?php echo esc_html( $tm['away'] ); ?></span>
									</span>
								</button>
							</td>

							<td class="sbp-intl-cell-tourney" data-label="Torneo">
								<span class="sbp-intl-tourney-name"><?php echo esc_html( $tm['tournament'] ); ?></span>
								<small class="sbp-intl-venue-sub"><?php echo esc_html( $tm['venue'] ); ?></small>
							</td>

							<td class="sbp-intl-cell-time" data-label="Hora (Venezuela)">
								<strong class="sbp-intl-time"><?php echo esc_html( $tm['time_vet'] ); ?></strong>
								<span class="sbp-intl-state is-<?php echo esc_attr( $ph ); ?>" data-md-row-state>
									<?php echo 'live' === $ph ? '● EN VIVO' : ( 'post' === $ph ? '✓ Finalizado' : 'Previa' ); ?>
								</span>
							</td>

							<td class="sbp-intl-cell-videos" data-label="Videos">
								<div class="sbp-intl-vbtns">
									<button
										type="button"
										class="sbp-intl-vbtn <?php echo 'pre' === $ph ? 'is-recommended' : ''; ?>"
										data-md-select-phase="pre"
										data-md-match="<?php echo esc_attr( (string) $payload ); ?>"
										title="Ver video previa de <?php echo esc_attr( $tm['home'] . ' vs ' . $tm['away'] ); ?>"
									>
										🎬 Previa
									</button>
									<button
										type="button"
										class="sbp-intl-vbtn sbp-intl-vbtn--live <?php echo 'live' === $ph ? 'is-recommended' : ''; ?>"
										data-md-select-phase="live"
										data-md-match="<?php echo esc_attr( (string) $payload ); ?>"
										title="Ver partido en vivo <?php echo esc_attr( $tm['home'] . ' vs ' . $tm['away'] ); ?>"
									>
										🔴 En Vivo
									</button>
									<button
										type="button"
										class="sbp-intl-vbtn sbp-intl-vbtn--post <?php echo 'post' === $ph ? 'is-recommended' : ''; ?>"
										data-md-select-phase="post"
										data-md-match="<?php echo esc_attr( (string) $payload ); ?>"
										title="Ver resumen y goles al terminar <?php echo esc_attr( $tm['home'] . ' vs ' . $tm['away'] ); ?>"
									>
										🏆 Resumen
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
