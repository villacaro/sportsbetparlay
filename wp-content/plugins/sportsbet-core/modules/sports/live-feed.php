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
}
