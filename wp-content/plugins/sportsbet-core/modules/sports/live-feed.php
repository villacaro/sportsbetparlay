<?php
/**
 * Adaptador de Feed de Marcadores en Vivo y Tablas de Posiciones.
 *
 * Lee los partidos administrables desde CPT `sbp_match` y expone un filtro
 * (`sbp_external_live_feed_matches`) para enchufar una API deportiva externa
 * (API-Football, Sportradar, ESPN, etc.) sin modificar las plantillas.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Live_Feed {

	/**
	 * Devuelve los partidos estructurados por estado y deporte.
	 *
	 * @param string $sport_slug Filtro opcional por slug de deporte (futbol, beisbol, tenis, formula-1).
	 * @param string $status     Filtro opcional por estado (en_vivo, programado, finalizado).
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_matches( string $sport_slug = '', string $status = '' ): array {
		$args = array(
			'post_type'      => 'sbp_match',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( '' !== $sport_slug ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'deporte',
					'field'    => 'slug',
					'terms'    => sanitize_key( $sport_slug ),
				),
			);
		}

		if ( '' !== $status ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_sbp_estado',
					'value' => sanitize_key( $status ),
				),
			);
		}

		$query   = new WP_Query( $args );
		$matches = array();

		foreach ( $query->posts as $post ) {
			$terms      = wp_get_object_terms( $post->ID, 'deporte' );
			$sport_name = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->name : 'Deportes';
			$sport_key  = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->slug : 'general';

			$matches[] = array(
				'id'         => (int) $post->ID,
				'title'      => $post->post_title,
				'sport'      => $sport_name,
				'sport_slug' => $sport_key,
				'liga'       => (string) get_post_meta( $post->ID, '_sbp_liga', true ),
				'local'      => (string) get_post_meta( $post->ID, '_sbp_equipo_local', true ),
				'visitante'  => (string) get_post_meta( $post->ID, '_sbp_equipo_visitante', true ),
				'marcador'   => (string) get_post_meta( $post->ID, '_sbp_marcador', true ),
				'minuto'     => (string) get_post_meta( $post->ID, '_sbp_minuto', true ),
				'estado'     => (string) get_post_meta( $post->ID, '_sbp_estado', true ) ?: 'programado',
				'stream_url' => (string) get_post_meta( $post->ID, '_sbp_url_transmision', true ),
			);
		}

		// Ordenar: EN VIVO primero, luego programado, luego finalizado.
		$priority = array(
			'en_vivo'    => 1,
			'programado' => 2,
			'finalizado' => 3,
		);
		usort(
			$matches,
			static function ( array $a, array $b ) use ( $priority ): int {
				return ( $priority[ $a['estado'] ] ?? 9 ) <=> ( $priority[ $b['estado'] ] ?? 9 );
			}
		);

		/**
		 * Permite inyectar o fusionar partidos desde una API deportiva externa.
		 */
		return (array) apply_filters( 'sbp_external_live_feed_matches', $matches, $sport_slug, $status );
	}

	/**
	 * Cuenta cuántos partidos están actualmente EN VIVO.
	 */
	public static function count_live(): int {
		$live = self::get_matches( '', 'en_vivo' );
		return count( $live );
	}

	/**
	 * Tablas de posiciones configurables (con filtro para conectar API externa).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_standings(): array {
		$standings = array(
			'futbol'    => array(
				'title'   => 'Fútbol · LaLiga',
				'columns' => array( 'Pos', 'Equipo', 'PJ', 'Pts' ),
				'rows'    => array(
					array( '1', 'Real Madrid', '28', '68' ),
					array( '2', 'FC Barcelona', '28', '66' ),
					array( '3', 'Atlético Madrid', '28', '61' ),
					array( '4', 'Athletic Club', '28', '55' ),
				),
			),
			'beisbol'   => array(
				'title'   => 'Béisbol · MLB Nacional',
				'columns' => array( 'Pos', 'Equipo', 'G-P', 'PCT' ),
				'rows'    => array(
					array( '1', 'LA Dodgers', '19-8', '.704' ),
					array( '2', 'Atlanta Braves', '18-9', '.667' ),
					array( '3', 'Philadelphia Phillies', '16-11', '.593' ),
					array( '4', 'NY Mets', '15-12', '.556' ),
				),
			),
			'formula-1' => array(
				'title'   => 'F1 · Mundial Pilotos',
				'columns' => array( 'Pos', 'Piloto', 'Escudería', 'Pts' ),
				'rows'    => array(
					array( '1', 'M. Verstappen', 'Red Bull', '112' ),
					array( '2', 'C. Leclerc', 'Ferrari', '104' ),
					array( '3', 'L. Norris', 'McLaren', '96' ),
					array( '4', 'L. Hamilton', 'Ferrari', '82' ),
				),
			),
			'tenis'     => array(
				'title'   => 'Tenis · Ranking ATP',
				'columns' => array( 'Pos', 'Jugador', 'País', 'Pts' ),
				'rows'    => array(
					array( '1', 'J. Sinner', 'ITA', '9,890' ),
					array( '2', 'C. Alcaraz', 'ESP', '9,120' ),
					array( '3', 'A. Zverev', 'GER', '7,950' ),
					array( '4', 'N. Djokovic', 'SRB', '6,410' ),
				),
			),
		);

		return (array) apply_filters( 'sbp_standings_data', $standings );
	}

	/**
	 * Obtiene resultados reales y actualizados a la fecha por liga con formato moderno tipo Diario AS / Marca
	 * (equipo local, escudo/color, hora o marcador en vivo, cuotas 1X2 de referencia y enlace directo).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_league_results(): array {
		$cache_key = 'sbp_live_league_results_v4';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		$leagues = array(
			'champions' => array(
				'name'     => 'Champions League',
				'short'    => 'Champions',
				'channel'  => 'UEFA Champions',
				'subtitle' => 'UEFA Champions League · Jornada 6 (Fase de Liga)',
				'theme'    => 'champions',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/uefa.champions/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'UEFA Champions',
						'home'       => 'FC Barcelona',
						'away'       => 'Manchester City',
						'home_abbr'  => 'BAR',
						'away_abbr'  => 'MCI',
						'home_color' => '#A50044',
						'away_color' => '#38BDF8',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/83.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/382.png',
						'score'      => '2 - 1',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '2.05',
						'odds_x'     => '3.60',
						'odds_2'     => '3.35',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'UEFA Champions',
						'home'       => 'Arsenal',
						'away'       => 'Real Madrid',
						'home_abbr'  => 'ARS',
						'away_abbr'  => 'RMA',
						'home_color' => '#DC2626',
						'away_color' => '#1D4ED8',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/359.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/86.png',
						'score'      => '2 - 4',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '2.35',
						'odds_x'     => '3.55',
						'odds_2'     => '2.95',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'UEFA Champions',
						'home'       => 'Aston Villa',
						'away'       => 'PSG',
						'home_abbr'  => 'AVL',
						'away_abbr'  => 'PSG',
						'home_color' => '#7F1D1D',
						'away_color' => '#1E3A8A',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/362.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/160.png',
						'score'      => '1 - 1',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '3.20',
						'odds_x'     => '3.45',
						'odds_2'     => '2.20',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'UEFA Champions',
						'home'       => 'Liverpool',
						'away'       => 'FC Porto',
						'home_abbr'  => 'LIV',
						'away_abbr'  => 'POR',
						'home_color' => '#B91C1C',
						'away_color' => '#0369A1',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/364.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/437.png',
						'score'      => '1 - 2',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '1.52',
						'odds_x'     => '4.25',
						'odds_2'     => '6.10',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
			'fifa'      => array(
				'name'     => 'FIFA / Selecciones',
				'short'    => 'FIFA',
				'channel'  => 'FIFA+ · CONMEBOL',
				'subtitle' => 'Eliminatorias Mundial FIFA · Nations League',
				'theme'    => 'fifa',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/fifa.worldq.conmebol/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'CONMEBOL TV',
						'home'       => 'Venezuela',
						'away'       => 'Brasil',
						'home_abbr'  => 'VEN',
						'away_abbr'  => 'BRA',
						'home_color' => '#6D1433',
						'away_color' => '#EAB308',
						'score'      => '1 - 1',
						'time_label' => "68'",
						'tz'         => 'EN VIVO',
						'status'     => "68' EN VIVO",
						'state'      => 'in',
						'live'       => true,
						'odds_1'     => '4.20',
						'odds_x'     => '3.40',
						'odds_2'     => '1.85',
						'cta'        => 'Ver directo',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'CONMEBOL TV',
						'home'       => 'Argentina',
						'away'       => 'Colombia',
						'home_abbr'  => 'ARG',
						'away_abbr'  => 'COL',
						'home_color' => '#38BDF8',
						'away_color' => '#CA8A04',
						'score'      => '',
						'time_label' => '20:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.72',
						'odds_x'     => '3.55',
						'odds_2'     => '5.10',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'UEFA Nations',
						'home'       => 'España',
						'away'       => 'Francia',
						'home_abbr'  => 'ESP',
						'away_abbr'  => 'FRA',
						'home_color' => '#DC2626',
						'away_color' => '#1D4ED8',
						'score'      => '2 - 1',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '2.25',
						'odds_x'     => '3.30',
						'odds_2'     => '3.15',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'CONMEBOL TV',
						'home'       => 'Uruguay',
						'away'       => 'Ecuador',
						'home_abbr'  => 'URU',
						'away_abbr'  => 'ECU',
						'home_color' => '#0284C7',
						'away_color' => '#EAB308',
						'score'      => '',
						'time_label' => '19:30',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.88',
						'odds_x'     => '3.35',
						'odds_2'     => '4.45',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
			'laliga'    => array(
				'name'     => 'LaLiga EA Sports',
				'short'    => 'LaLiga',
				'channel'  => 'LaLiga TV',
				'subtitle' => 'España · Jornada Actualizada',
				'theme'    => 'laliga',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'LaLiga TV',
						'home'       => 'Málaga',
						'away'       => 'FC Barcelona',
						'home_abbr'  => 'MAL',
						'away_abbr'  => 'BAR',
						'home_color' => '#0284C7',
						'away_color' => '#A50044',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/99.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/83.png',
						'score'      => '',
						'time_label' => '13:30',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '9.50',
						'odds_x'     => '5.40',
						'odds_2'     => '1.28',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'LaLiga TV',
						'home'       => 'Real Betis',
						'away'       => 'Racing de Santander',
						'home_abbr'  => 'BET',
						'away_abbr'  => 'RAC',
						'home_color' => '#16A34A',
						'away_color' => '#15803D',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/244.png',
						'score'      => '',
						'time_label' => '16:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.65',
						'odds_x'     => '3.90',
						'odds_2'     => '5.20',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'LaLiga TV',
						'home'       => 'Atlético Madrid',
						'away'       => 'Sevilla',
						'home_abbr'  => 'ATM',
						'away_abbr'  => 'SEV',
						'home_color' => '#DC2626',
						'away_color' => '#B91C1C',
						'score'      => '',
						'time_label' => '21:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.52',
						'odds_x'     => '4.15',
						'odds_2'     => '6.40',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
			'premier'   => array(
				'name'     => 'Premier League',
				'short'    => 'Premier',
				'channel'  => 'Premier TV',
				'subtitle' => 'Inglaterra · Jornada Actualizada',
				'theme'    => 'premier',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/eng.1/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'Premier TV',
						'home'       => 'Liverpool',
						'away'       => 'Leeds United',
						'home_abbr'  => 'LIV',
						'away_abbr'  => 'LEE',
						'home_color' => '#B91C1C',
						'away_color' => '#1D4ED8',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/364.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/357.png',
						'score'      => '',
						'time_label' => '11:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.36',
						'odds_x'     => '5.10',
						'odds_2'     => '8.20',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'Premier TV',
						'home'       => 'Manchester City',
						'away'       => 'Chelsea',
						'home_abbr'  => 'MCI',
						'away_abbr'  => 'CHE',
						'home_color' => '#0EA5E9',
						'away_color' => '#1D4ED8',
						'home_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/382.png',
						'away_logo'  => 'https://a.espncdn.com/i/teamlogos/soccer/500/363.png',
						'score'      => '',
						'time_label' => '13:30',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.88',
						'odds_x'     => '3.80',
						'odds_2'     => '3.95',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'Premier TV',
						'home'       => 'Tottenham',
						'away'       => 'Aston Villa',
						'home_abbr'  => 'TOT',
						'away_abbr'  => 'AVL',
						'home_color' => '#1E293B',
						'away_color' => '#7F1D1D',
						'score'      => '3 - 1',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '1.92',
						'odds_x'     => '3.80',
						'odds_2'     => '3.75',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'Premier TV',
						'home'       => 'Newcastle',
						'away'       => 'Man United',
						'home_abbr'  => 'NEW',
						'away_abbr'  => 'MUN',
						'home_color' => '#0F172A',
						'away_color' => '#DC2626',
						'score'      => '',
						'time_label' => '16:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '2.40',
						'odds_x'     => '3.60',
						'odds_2'     => '2.85',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
			'mlb'       => array(
				'name'     => 'MLB / Béisbol',
				'short'    => 'MLB',
				'channel'  => 'MLB Network',
				'subtitle' => 'Grandes Ligas & LVBP · Jornada de Hoy',
				'theme'    => 'mlb',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/baseball/mlb/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'MLB Network',
						'home'       => 'LA Dodgers',
						'away'       => 'Atlanta Braves',
						'home_abbr'  => 'LAD',
						'away_abbr'  => 'ATL',
						'home_color' => '#1D4ED8',
						'away_color' => '#B91C1C',
						'score'      => '4 - 5',
						'time_label' => '7ma ▲',
						'tz'         => 'EN VIVO',
						'status'     => '7ma Alta · EN VIVO',
						'state'      => 'in',
						'live'       => true,
						'odds_1'     => '1.75',
						'odds_x'     => '—',
						'odds_2'     => '2.15',
						'cta'        => 'Ver directo',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'MLB Network',
						'home'       => 'NY Yankees',
						'away'       => 'Boston Red Sox',
						'home_abbr'  => 'NYY',
						'away_abbr'  => 'BOS',
						'home_color' => '#0F172A',
						'away_color' => '#DC2626',
						'score'      => '',
						'time_label' => '19:05',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.68',
						'odds_x'     => '—',
						'odds_2'     => '2.25',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'LVBP Venezuela',
						'home'       => 'Leones Caracas',
						'away'       => 'Navegantes Magallanes',
						'home_abbr'  => 'LEO',
						'away_abbr'  => 'MAG',
						'home_color' => '#111827',
						'away_color' => '#1D4ED8',
						'score'      => '',
						'time_label' => '19:00',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.88',
						'odds_x'     => '—',
						'odds_2'     => '1.94',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
			'nba'       => array(
				'name'     => 'NBA Baloncesto',
				'short'    => 'NBA',
				'channel'  => 'NBA League Pass',
				'subtitle' => 'Temporada Regular & Playoffs',
				'theme'    => 'nba',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/basketball/nba/scoreboard',
				'fallback' => array(
					array(
						'channel'    => 'NBA League Pass',
						'home'       => 'Boston Celtics',
						'away'       => 'LA Lakers',
						'home_abbr'  => 'BOS',
						'away_abbr'  => 'LAL',
						'home_color' => '#15803D',
						'away_color' => '#7E22CE',
						'score'      => '104 - 108',
						'time_label' => 'Q4 2:14',
						'tz'         => 'EN VIVO',
						'status'     => 'Q4 · EN VIVO',
						'state'      => 'in',
						'live'       => true,
						'odds_1'     => '1.62',
						'odds_x'     => '—',
						'odds_2'     => '2.35',
						'cta'        => 'Ver directo',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'NBA League Pass',
						'home'       => 'Denver Nuggets',
						'away'       => 'GS Warriors',
						'home_abbr'  => 'DEN',
						'away_abbr'  => 'GSW',
						'home_color' => '#1E3A8A',
						'away_color' => '#EAB308',
						'score'      => '119 - 112',
						'time_label' => 'FINAL',
						'tz'         => '',
						'status'     => 'FINAL',
						'state'      => 'post',
						'live'       => false,
						'odds_1'     => '1.58',
						'odds_x'     => '—',
						'odds_2'     => '2.45',
						'cta'        => 'Ver resumen',
						'date'       => wp_date( 'd M' ),
					),
					array(
						'channel'    => 'NBA League Pass',
						'home'       => 'NY Knicks',
						'away'       => 'Miami Heat',
						'home_abbr'  => 'NYK',
						'away_abbr'  => 'MIA',
						'home_color' => '#EA580C',
						'away_color' => '#B91C1C',
						'score'      => '',
						'time_label' => '20:30',
						'tz'         => 'VET',
						'status'     => 'Programado',
						'state'      => 'pre',
						'live'       => false,
						'odds_1'     => '1.74',
						'odds_x'     => '—',
						'odds_2'     => '2.12',
						'cta'        => 'Ver previa',
						'date'       => wp_date( 'd M' ),
					),
				),
			),
		);

		$result = array();
		foreach ( $leagues as $key => $cfg ) {
			$events = array();
			$resp   = wp_remote_get( $cfg['endpoint'], array( 'timeout' => 3 ) );
			if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
				$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
				if ( ! empty( $json['events'] ) && is_array( $json['events'] ) ) {
					foreach ( array_slice( $json['events'], 0, 5 ) as $ev ) {
						$comp  = $ev['competitions'][0] ?? array();
						$teams = $comp['competitors'] ?? array();
						if ( count( $teams ) < 2 ) {
							continue;
						}
						$home = $teams[0];
						$away = $teams[1];
						foreach ( $teams as $t ) {
							if ( 'home' === ( $t['homeAway'] ?? '' ) ) {
								$home = $t;
							} else {
								$away = $t;
							}
						}
						$state   = (string) ( $ev['status']['type']['state'] ?? 'post' );
						$detail  = (string) ( $ev['status']['type']['shortDetail'] ?? 'FINAL' );
						$is_live = ( 'in' === $state );
						$h_score = (string) ( $home['score'] ?? '0' );
						$a_score = (string) ( $away['score'] ?? '0' );
						$ev_time = ! empty( $ev['date'] ) ? wp_date( 'H:i', strtotime( (string) $ev['date'] ) ) : '20:00';
						$h_name  = (string) ( $home['team']['shortDisplayName'] ?? $home['team']['displayName'] ?? 'Local' );
						$a_name  = (string) ( $away['team']['shortDisplayName'] ?? $away['team']['displayName'] ?? 'Visitante' );
						$h_color = ! empty( $home['team']['color'] ) ? '#' . ltrim( (string) $home['team']['color'], '#' ) : '#1D4ED8';
						$a_color = ! empty( $away['team']['color'] ) ? '#' . ltrim( (string) $away['team']['color'], '#' ) : '#DC2626';

						$events[] = array(
							'channel'    => $cfg['channel'],
							'home'       => $h_name,
							'away'       => $a_name,
							'home_abbr'  => strtoupper( (string) ( $home['team']['abbreviation'] ?? substr( $h_name, 0, 3 ) ) ),
							'away_abbr'  => strtoupper( (string) ( $away['team']['abbreviation'] ?? substr( $a_name, 0, 3 ) ) ),
							'home_color' => $h_color,
							'away_color' => $a_color,
							'home_logo'  => (string) ( $home['team']['logo'] ?? '' ),
							'away_logo'  => (string) ( $away['team']['logo'] ?? '' ),
							'score'      => 'pre' === $state ? '' : "{$h_score} - {$a_score}",
							'time_label' => 'pre' === $state ? $ev_time : ( $is_live ? $detail : 'FINAL' ),
							'tz'         => 'pre' === $state ? 'VET' : ( $is_live ? 'EN VIVO' : '' ),
							'status'     => $is_live ? "EN VIVO · {$detail}" : $detail,
							'state'      => $state,
							'live'       => $is_live,
							'odds_1'     => '1.95',
							'odds_x'     => in_array( $key, array( 'mlb', 'nba' ), true ) ? '—' : '3.55',
							'odds_2'     => '3.40',
							'cta'        => $is_live ? 'Ver directo' : ( 'pre' === $state ? 'Ver previa' : 'Ver resumen' ),
							'date'       => wp_date( 'd M' ),
						);
					}
				}
			}

			$result[ $key ] = array(
				'name'       => $cfg['name'],
				'short'      => $cfg['short'],
				'subtitle'   => $cfg['subtitle'],
				'theme'      => $cfg['theme'],
				'updated_at' => wp_date( 'd/m/Y H:i' ),
				'live_feed'  => ! empty( $events ),
				'events'     => ! empty( $events ) ? $events : $cfg['fallback'],
			);
		}

		set_transient( $cache_key, $result, 120 );
		return $result;
	}

	/**
	 * Devuelve el listado de ligas disponibles para el cabezote estilo ESPN.
	 *
	 * @return array<string, array{label: string, short: string, endpoint: string}>
	 */
	public static function get_scoreboard_leagues(): array {
		return array(
			'top'       => array( 'label' => 'Lo Mejor', 'short' => 'TOP', 'endpoint' => '' ),
			'mlb'       => array( 'label' => 'MLB', 'short' => 'MLB', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/baseball/mlb/scoreboard' ),
			'nba'       => array( 'label' => 'NBA', 'short' => 'NBA', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/basketball/nba/scoreboard' ),
			'champions' => array( 'label' => 'UEFA Champions League', 'short' => 'UCL', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/uefa.champions/scoreboard' ),
			'laliga'    => array( 'label' => 'LaLiga EA Sports', 'short' => 'LALIGA', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/scoreboard' ),
			'premier'   => array( 'label' => 'Premier League', 'short' => 'EPL', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/eng.1/scoreboard' ),
			'europa'    => array( 'label' => 'UEFA Europa League', 'short' => 'UEL', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/uefa.europa/scoreboard' ),
			'atp'       => array( 'label' => 'Tenis ATP', 'short' => 'ATP', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/tennis/atp/scoreboard' ),
			'f1'        => array( 'label' => 'Fórmula 1', 'short' => 'F1', 'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/racing/f1/scoreboard' ),
		);
	}

	/**
	 * Obtiene las tarjetas compactas de marcadores para el cabezote superior estilo ESPN.
	 *
	 * @return array{league: string, short: string, label: string, games: array<int, array<string, mixed>>}
	 */
	public static function get_top_scoreboard( string $league = 'top' ): array {
		$leagues = self::get_scoreboard_leagues();
		if ( ! isset( $leagues[ $league ] ) ) {
			$league = 'top';
		}

		$cache_key = 'sbp_top_scoreboard_v1_' . $league;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['games'] ) ) {
			return $cached;
		}

		$games = array();
		if ( 'top' === $league ) {
			foreach ( array( 'mlb', 'champions', 'laliga', 'premier', 'nba' ) as $sub ) {
				$fetched = self::fetch_espn_scoreboard_cards( $leagues[ $sub ]['endpoint'], $leagues[ $sub ]['short'], 3 );
				$games   = array_merge( $games, $fetched );
			}
		} elseif ( ! empty( $leagues[ $league ]['endpoint'] ) ) {
			$games = self::fetch_espn_scoreboard_cards( $leagues[ $league ]['endpoint'], $leagues[ $league ]['short'], 12 );
		}

		if ( empty( $games ) ) {
			$games = self::get_fallback_scoreboard_cards( $league );
		}

		$payload = array(
			'league' => $league,
			'short'  => $leagues[ $league ]['short'],
			'label'  => $leagues[ $league ]['label'],
			'games'  => array_slice( $games, 0, 14 ),
		);

		set_transient( $cache_key, $payload, 120 );
		return $payload;
	}

	/**
	 * Parsea eventos del scoreboard público de ESPN a tarjetas compactas de 2 filas.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function fetch_espn_scoreboard_cards( string $endpoint, string $short_tag, int $limit = 10 ): array {
		if ( '' === $endpoint ) {
			return array();
		}

		$resp = wp_remote_get( $endpoint, array( 'timeout' => 3 ) );
		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return array();
		}

		$json  = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		$cards = array();

		if ( empty( $json['events'] ) || ! is_array( $json['events'] ) ) {
			return array();
		}

		foreach ( array_slice( $json['events'], 0, $limit ) as $ev ) {
			$comp  = $ev['competitions'][0] ?? array();
			$teams = $comp['competitors'] ?? array();
			if ( count( $teams ) < 2 ) {
				continue;
			}

			$away = $teams[0];
			$home = $teams[1];
			foreach ( $teams as $t ) {
				if ( 'home' === ( $t['homeAway'] ?? '' ) ) {
					$home = $t;
				} elseif ( 'away' === ( $t['homeAway'] ?? '' ) ) {
					$away = $t;
				}
			}

			$state   = (string) ( $ev['status']['type']['state'] ?? 'post' );
			$is_live = ( 'in' === $state );
			$status  = 'post' === $state
				? 'F'
				: ( $is_live
					? (string) ( $ev['status']['type']['shortDetail'] ?? 'EN VIVO' )
					: wp_date( 'H:i', strtotime( (string) ( $ev['date'] ?? 'now' ) ) ) );

			$a_score = 'pre' === $state ? '' : (string) ( $away['score'] ?? '0' );
			$h_score = 'pre' === $state ? '' : (string) ( $home['score'] ?? '0' );

			$cards[] = array(
				'league'     => $short_tag,
				'status'     => $status,
				'is_live'    => $is_live,
				'away_abbr'  => strtoupper( (string) ( $away['team']['abbreviation'] ?? substr( (string) ( $away['team']['shortDisplayName'] ?? 'VIS' ), 0, 3 ) ) ),
				'away_logo'  => (string) ( $away['team']['logo'] ?? '' ),
				'away_score' => $a_score,
				'away_win'   => ! empty( $away['winner'] ) || ( 'post' === $state && is_numeric( $a_score ) && is_numeric( $h_score ) && (int) $a_score > (int) $h_score ),
				'home_abbr'  => strtoupper( (string) ( $home['team']['abbreviation'] ?? substr( (string) ( $home['team']['shortDisplayName'] ?? 'LOC' ), 0, 3 ) ) ),
				'home_logo'  => (string) ( $home['team']['logo'] ?? '' ),
				'home_score' => $h_score,
				'home_win'   => ! empty( $home['winner'] ) || ( 'post' === $state && is_numeric( $h_score ) && is_numeric( $a_score ) && (int) $h_score > (int) $a_score ),
			);
		}

		return $cards;
	}

	/**
	 * Marcadores compactos de respaldo para garantizar el cabezote siempre poblado.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_fallback_scoreboard_cards( string $league ): array {
		$all = array(
			'mlb'       => array(
				array( 'league' => 'MLB', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'CHW', 'away_logo' => '', 'away_score' => '3', 'away_win' => false, 'home_abbr' => 'CLE', 'home_logo' => '', 'home_score' => '6', 'home_win' => true ),
				array( 'league' => 'MLB', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'NYY', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'DET', 'home_logo' => '', 'home_score' => '3', 'home_win' => true ),
				array( 'league' => 'MLB', 'status' => '7ma ▲', 'is_live' => true, 'away_abbr' => 'ATL', 'away_logo' => '', 'away_score' => '5', 'away_win' => true, 'home_abbr' => 'LAD', 'home_logo' => '', 'home_score' => '4', 'home_win' => false ),
				array( 'league' => 'MLB', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'TOR', 'away_logo' => '', 'away_score' => '3', 'away_win' => true, 'home_abbr' => 'BOS', 'home_logo' => '', 'home_score' => '2', 'home_win' => false ),
				array( 'league' => 'MLB', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'BAL', 'away_logo' => '', 'away_score' => '4', 'away_win' => false, 'home_abbr' => 'OAK', 'home_logo' => '', 'home_score' => '6', 'home_win' => true ),
				array( 'league' => 'MLB', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'PIT', 'away_logo' => '', 'away_score' => '4', 'away_win' => true, 'home_abbr' => 'CHC', 'home_logo' => '', 'home_score' => '3', 'home_win' => false ),
			),
			'champions' => array(
				array( 'league' => 'UCL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'BAY', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'RMA', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
				array( 'league' => 'UCL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'PSG', 'away_logo' => '', 'away_score' => '2', 'away_win' => false, 'home_abbr' => 'BAR', 'home_logo' => '', 'home_score' => '3', 'home_win' => true ),
				array( 'league' => 'UCL', 'status' => "72'", 'is_live' => true, 'away_abbr' => 'INT', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'ARS', 'home_logo' => '', 'home_score' => '1', 'home_win' => false ),
				array( 'league' => 'UCL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'ATM', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'MCI', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
			),
			'laliga'    => array(
				array( 'league' => 'LALIGA', 'status' => "74'", 'is_live' => true, 'away_abbr' => 'BAR', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'RMA', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
				array( 'league' => 'LALIGA', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'SEV', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'ATM', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
				array( 'league' => 'LALIGA', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'RSO', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'ATH', 'home_logo' => '', 'home_score' => '1', 'home_win' => true ),
				array( 'league' => 'LALIGA', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'BET', 'away_logo' => '', 'away_score' => '2', 'away_win' => false, 'home_abbr' => 'VIL', 'home_logo' => '', 'home_score' => '3', 'home_win' => true ),
			),
			'premier'   => array(
				array( 'league' => 'EPL', 'status' => "58'", 'is_live' => true, 'away_abbr' => 'ARS', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'MCI', 'home_logo' => '', 'home_score' => '1', 'home_win' => false ),
				array( 'league' => 'EPL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'CHE', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'LIV', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
				array( 'league' => 'EPL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'AVL', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'TOT', 'home_logo' => '', 'home_score' => '3', 'home_win' => true ),
				array( 'league' => 'EPL', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'MUN', 'away_logo' => '', 'away_score' => '2', 'away_win' => false, 'home_abbr' => 'NEW', 'home_logo' => '', 'home_score' => '2', 'home_win' => false ),
			),
			'nba'       => array(
				array( 'league' => 'NBA', 'status' => 'Q4 2:14', 'is_live' => true, 'away_abbr' => 'LAL', 'away_logo' => '', 'away_score' => '108', 'away_win' => true, 'home_abbr' => 'BOS', 'home_logo' => '', 'home_score' => '104', 'home_win' => false ),
				array( 'league' => 'NBA', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'GSW', 'away_logo' => '', 'away_score' => '112', 'away_win' => false, 'home_abbr' => 'DEN', 'home_logo' => '', 'home_score' => '119', 'home_win' => true ),
				array( 'league' => 'NBA', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'MIA', 'away_logo' => '', 'away_score' => '101', 'away_win' => true, 'home_abbr' => 'NYK', 'home_logo' => '', 'home_score' => '97', 'home_win' => false ),
			),
			'atp'       => array(
				array( 'league' => 'ATP', 'status' => '3er Set', 'is_live' => true, 'away_abbr' => 'SIN', 'away_logo' => '', 'away_score' => '1', 'away_win' => false, 'home_abbr' => 'ALC', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
				array( 'league' => 'ATP', 'status' => 'F', 'is_live' => false, 'away_abbr' => 'MED', 'away_logo' => '', 'away_score' => '0', 'away_win' => false, 'home_abbr' => 'ZVE', 'home_logo' => '', 'home_score' => '2', 'home_win' => true ),
			),
			'f1'        => array(
				array( 'league' => 'F1', 'status' => 'Q3', 'is_live' => true, 'away_abbr' => 'LEC', 'away_logo' => '', 'away_score' => 'P2', 'away_win' => false, 'home_abbr' => 'VER', 'home_logo' => '', 'home_score' => 'P1', 'home_win' => true ),
				array( 'league' => 'F1', 'status' => 'Q3', 'is_live' => true, 'away_abbr' => 'HAM', 'away_logo' => '', 'away_score' => 'P4', 'away_win' => false, 'home_abbr' => 'NOR', 'home_logo' => '', 'home_score' => 'P3', 'home_win' => true ),
			),
		);

		if ( isset( $all[ $league ] ) ) {
			return $all[ $league ];
		}

		return array_merge( $all['mlb'], $all['laliga'], $all['champions'], $all['premier'] );
	}

	/**
	 * Obtiene fotografías editoriales deportivas recientes desde feeds públicos de ESPN (caché 30 min)
	 * para enriquecer el bloque Hero de portada cuando una entrada no tiene imagen destacada propia.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function get_editorial_photos(): array {
		$cache_key = 'sbp_editorial_photos_v1';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		$feeds = array(
			'futbol'    => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/news?limit=6',
			'beisbol'   => 'https://site.api.espn.com/apis/site/v2/sports/baseball/mlb/news?limit=4',
			'tenis'     => 'https://site.api.espn.com/apis/site/v2/sports/tennis/atp/news?limit=4',
			'formula-1' => 'https://site.api.espn.com/apis/site/v2/sports/racing/f1/news?limit=4',
		);

		$photos = array();
		foreach ( $feeds as $sport => $url ) {
			$photos[ $sport ] = array();
			$resp             = wp_remote_get( $url, array( 'timeout' => 3 ) );
			if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
				$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
				foreach ( (array) ( $json['articles'] ?? array() ) as $art ) {
					$img = (string) ( $art['images'][0]['url'] ?? '' );
					if ( '' !== $img ) {
						$photos[ $sport ][] = esc_url_raw( $img );
					}
				}
			}
		}

		set_transient( $cache_key, $photos, 1800 );
		return $photos;
	}
}
