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
}
