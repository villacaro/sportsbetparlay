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
	 * Obtiene resultados reales y actualizados a la fecha por liga (Champions League, Premier League, LaLiga EA Sports).
	 * Consulta el feed público de ESPN con caché de 2 minutos (transient) y fallback seguro.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_league_results(): array {
		$cache_key = 'sbp_live_league_results_v1';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		$leagues = array(
			'champions' => array(
				'name'     => 'Champions League',
				'subtitle' => 'UEFA Champions League · Temporada Actual',
				'theme'    => 'champions',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/uefa.champions/scoreboard',
				'fallback' => array(
					array( 'home' => 'Real Madrid', 'away' => 'Bayern Múnich', 'score' => '2 - 1', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'FC Barcelona', 'away' => 'PSG', 'score' => '3 - 2', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Arsenal', 'away' => 'Inter Milan', 'score' => '1 - 1', 'status' => "72' EN VIVO", 'live' => true, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Man City', 'away' => 'Atlético Madrid', 'score' => '2 - 0', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
				),
			),
			'premier'   => array(
				'name'     => 'Premier League',
				'subtitle' => 'Inglaterra · Jornada Actualizada',
				'theme'    => 'premier',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/eng.1/scoreboard',
				'fallback' => array(
					array( 'home' => 'Man City', 'away' => 'Arsenal', 'score' => '1 - 1', 'status' => "58' EN VIVO", 'live' => true, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Liverpool', 'away' => 'Chelsea', 'score' => '2 - 0', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Tottenham', 'away' => 'Aston Villa', 'score' => '3 - 1', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Newcastle', 'away' => 'Man United', 'score' => '2 - 2', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
				),
			),
			'laliga'    => array(
				'name'     => 'LaLiga EA Sports',
				'subtitle' => 'España · Actualizado a la Fecha',
				'theme'    => 'laliga',
				'endpoint' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/scoreboard',
				'fallback' => array(
					array( 'home' => 'Real Madrid', 'away' => 'FC Barcelona', 'score' => '2 - 1', 'status' => "74' EN VIVO", 'live' => true, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Atlético Madrid', 'away' => 'Sevilla', 'score' => '2 - 0', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Athletic Club', 'away' => 'Real Sociedad', 'score' => '1 - 0', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
					array( 'home' => 'Villarreal', 'away' => 'Real Betis', 'score' => '3 - 2', 'status' => 'FINAL', 'live' => false, 'date' => wp_date( 'd M' ) ),
				),
			),
		);

		$result = array();
		foreach ( $leagues as $key => $cfg ) {
			$events = array();
			$resp   = wp_remote_get( $cfg['endpoint'], array( 'timeout' => 4 ) );
			if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
				$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
				if ( ! empty( $json['events'] ) && is_array( $json['events'] ) ) {
					foreach ( array_slice( $json['events'], 0, 6 ) as $ev ) {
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
						$state   = $ev['status']['type']['state'] ?? 'post';
						$detail  = $ev['status']['type']['shortDetail'] ?? 'FINAL';
						$is_live = ( 'in' === $state );
						$h_score = (string) ( $home['score'] ?? '0' );
						$a_score = (string) ( $away['score'] ?? '0' );
						$ev_date = ! empty( $ev['date'] ) ? wp_date( 'd M H:i', strtotime( (string) $ev['date'] ) ) : wp_date( 'd M' );

						$events[] = array(
							'home'      => (string) ( $home['team']['shortDisplayName'] ?? $home['team']['displayName'] ?? 'Local' ),
							'away'      => (string) ( $away['team']['shortDisplayName'] ?? $away['team']['displayName'] ?? 'Visitante' ),
							'home_logo' => (string) ( $home['team']['logo'] ?? '' ),
							'away_logo' => (string) ( $away['team']['logo'] ?? '' ),
							'score'     => 'pre' === $state ? 'VS' : "{$h_score} - {$a_score}",
							'status'    => $is_live ? "EN VIVO · {$detail}" : (string) $detail,
							'live'      => $is_live,
							'date'      => $ev_date,
						);
					}
				}
			}

			$result[ $key ] = array(
				'name'       => $cfg['name'],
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
