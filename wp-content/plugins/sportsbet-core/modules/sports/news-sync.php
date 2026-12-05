<?php
/**
 * Módulo de Sincronización de Noticias Deportivas en Tiempo Real (`SBP_News_Sync`).
 *
 * Extrae automáticamente noticias actualizadas al día en español con fotografías reales desde:
 *  1) Feeds de ESPN Deportes API (Fútbol, Champions, Premier, MLB, NBA, NFL, Tenis, F1, UFC, Golf)
 *  2) Google News RSS en español (LVBP, Boxeo, MotoGP, Ciclismo, Hípica, Voleibol, eSports)
 *
 * Se ejecuta automáticamente cada 15 minutos vía WP-Cron (y cron del sistema en DigitalOcean),
 * evitando duplicados mediante `_sbp_external_guid` y guardando la imagen real en `_sbp_external_image`.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_News_Sync {

	public const CRON_HOOK = 'sbp_realtime_news_sync_event';

	public static function init(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_cron_interval' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_sync' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 120, 'sbp_fifteen_minutes', self::CRON_HOOK );
		}
	}

	/**
	 * Registra intervalo de 15 minutos en WP-Cron.
	 *
	 * @param array<string, mixed> $schedules
	 * @return array<string, mixed>
	 */
	public static function register_cron_interval( array $schedules ): array {
		if ( ! isset( $schedules['sbp_fifteen_minutes'] ) ) {
			$schedules['sbp_fifteen_minutes'] = array(
				'interval' => 15 * MINUTE_IN_SECONDS,
				'display'  => __( 'Cada 15 minutos (Sportsbet Parlay)', 'sportsbet-core' ),
			);
		}
		return $schedules;
	}

	/**
	 * Ejecuta la sincronización completa desde ESPN Deportes API + Google News RSS.
	 *
	 * @return array{imported: int, skipped: int, errors: int, last_sync: string}
	 */
	public static function run_sync( int $max_per_source = 4 ): array {
		$imported = 0;
		$skipped  = 0;
		$errors   = 0;

		// 1. Fuentes ESPN Deportes API (español + fotos reales HD).
		$espn_sources = array(
			array( 'sport' => 'futbol',           'url' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/news?lang=es&region=ve&limit=6',          'featured' => true ),
			array( 'sport' => 'futbol',           'url' => 'https://site.api.espn.com/apis/site/v2/sports/soccer/uefa.champions/news?lang=es&region=ve&limit=4', 'featured' => true ),
			array( 'sport' => 'beisbol',          'url' => 'https://site.api.espn.com/apis/site/v2/sports/baseball/mlb/news?lang=es&region=ve&limit=5',          'featured' => true ),
			array( 'sport' => 'tenis',            'url' => 'https://site.api.espn.com/apis/site/v2/sports/tennis/atp/news?lang=es&region=ve&limit=4',            'featured' => false ),
			array( 'sport' => 'formula-1',        'url' => 'https://site.api.espn.com/apis/site/v2/sports/racing/f1/news?lang=es&region=ve&limit=4',             'featured' => false ),
			array( 'sport' => 'baloncesto',       'url' => 'https://site.api.espn.com/apis/site/v2/sports/basketball/nba/news?lang=es&region=ve&limit=4',        'featured' => false ),
			array( 'sport' => 'futbol-americano', 'url' => 'https://site.api.espn.com/apis/site/v2/sports/football/nfl/news?lang=es&region=ve&limit=3',          'featured' => false ),
			array( 'sport' => 'mma-ufc',          'url' => 'https://site.api.espn.com/apis/site/v2/sports/mma/ufc/news?lang=es&region=ve&limit=4',               'featured' => false ),
			array( 'sport' => 'golf',             'url' => 'https://site.api.espn.com/apis/site/v2/sports/golf/pga/news?lang=es&region=ve&limit=2',              'featured' => false ),
		);

		foreach ( $espn_sources as $src ) {
			$res = self::import_from_espn( $src['url'], $src['sport'], $max_per_source, (bool) $src['featured'] );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 2. Fuentes Google News RSS (español en tiempo real para disciplinas adicionales).
		$google_sources = array(
			array( 'sport' => 'futbol',   'query' => 'futbol champions laliga premier' ),
			array( 'sport' => 'beisbol',  'query' => 'beisbol MLB LVBP venezuela' ),
			array( 'sport' => 'boxeo',    'query' => 'boxeo campeonato mundial pelea' ),
			array( 'sport' => 'ciclismo', 'query' => 'ciclismo tour francia giro vuelta' ),
			array( 'sport' => 'hipica',   'query' => 'hipica carreras caballos clasico caribe' ),
			array( 'sport' => 'esports',  'query' => 'esports league of legends counter strike' ),
			array( 'sport' => 'motogp',   'query' => 'MotoGP NASCAR IndyCar carrera' ),
		);

		foreach ( $google_sources as $gsrc ) {
			$rss_url = 'https://news.google.com/rss/search?q=' . rawurlencode( $gsrc['query'] ) . '&hl=es-419&gl=VE&ceid=VE:es-419';
			$res     = self::import_from_google_news_rss( $rss_url, $gsrc['sport'], 2 );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		$now = current_time( 'mysql' );
		update_option( 'sbp_last_news_sync', $now, false );

		return array(
			'imported'  => $imported,
			'skipped'   => $skipped,
			'errors'    => $errors,
			'last_sync' => $now,
		);
	}

	/**
	 * Importa artículos e imágenes HD reales desde ESPN Deportes API.
	 *
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_espn( string $url, string $sport_slug, int $limit, bool $featured ): array {
		$imported = 0;
		$skipped  = 0;
		$errors   = 0;

		$resp = wp_remote_get(
			$url,
			array(
				'timeout'    => 8,
				'user-agent' => 'SportsbetParlayBot/1.0 (+https://sportbetparley.com)',
			)
		);

		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( empty( $json['articles'] ) || ! is_array( $json['articles'] ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 0 );
		}

		foreach ( array_slice( $json['articles'], 0, $limit ) as $art ) {
			$title = trim( sanitize_text_field( (string) ( $art['headline'] ?? '' ) ) );
			if ( '' === $title ) {
				continue;
			}
			$guid  = 'espn_' . sanitize_key( (string) ( $art['dataSourceIdentifier'] ?? md5( $title ) ) );
			$desc  = trim( wp_strip_all_tags( (string) ( $art['description'] ?? '' ) ) );
			$link  = esc_url_raw( (string) ( $art['links']['web']['href'] ?? '' ) );
			$image = '';
			if ( ! empty( $art['images'] ) && is_array( $art['images'] ) ) {
				foreach ( $art['images'] as $im ) {
					if ( ! empty( $im['url'] ) ) {
						$image = esc_url_raw( (string) $im['url'] );
						break;
					}
				}
			}
			$pub_raw = (string) ( $art['published'] ?? '' );
			$pub_dt  = $pub_raw ? gmdate( 'Y-m-d H:i:s', strtotime( $pub_raw ) ) : current_time( 'mysql', true );

			$saved = self::upsert_news_post( $guid, $title, $desc, $sport_slug, $image, $link, 'ESPN Deportes', $pub_dt, $featured );
			if ( 'imported' === $saved ) {
				++$imported;
			} elseif ( 'skipped' === $saved ) {
				++$skipped;
			} else {
				++$errors;
			}
		}

		return array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => $errors );
	}

	/**
	 * Importa titulares en tiempo real desde Google News RSS en español.
	 *
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_google_news_rss( string $rss_url, string $sport_slug, int $limit ): array {
		$imported = 0;
		$skipped  = 0;
		$errors   = 0;

		$resp = wp_remote_get(
			$rss_url,
			array(
				'timeout'    => 8,
				'user-agent' => 'Mozilla/5.0 (compatible; SportsbetParlayBot/1.0)',
			)
		);

		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		$body = (string) wp_remote_retrieve_body( $resp );
		if ( '' === $body ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		libxml_use_internal_errors( true );
		$xml = simplexml_load_string( $body );
		libxml_clear_errors();

		if ( ! $xml || empty( $xml->channel->item ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 0 );
		}

		$count = 0;
		foreach ( $xml->channel->item as $item ) {
			if ( $count >= $limit ) {
				break;
			}
			$raw_title = trim( (string) $item->title );
			if ( '' === $raw_title ) {
				continue;
			}

			// Google News suele anexar " - Nombre del Medio" al final.
			$source = (string) $item->source ?: 'Google Noticias';
			$title  = preg_replace( '/\s+-\s+[^-]+$/u', '', $raw_title ) ?: $raw_title;
			$title  = sanitize_text_field( $title );

			$link     = esc_url_raw( (string) $item->link );
			$raw_desc = wp_strip_all_tags( html_entity_decode( (string) $item->description, ENT_QUOTES, 'UTF-8' ) );
			$desc     = wp_trim_words( $raw_desc ?: $title, 34 );
			$pub_str  = (string) $item->pubDate;
			$pub_dt   = $pub_str ? gmdate( 'Y-m-d H:i:s', strtotime( $pub_str ) ) : current_time( 'mysql', true );
			$guid     = 'gnews_' . md5( $title );

			// Intentar extraer imagen <media:content> o <img> si existe en el item.
			$image = '';
			$media = $item->children( 'media', true );
			if ( $media && isset( $media->content ) ) {
				$attrs = $media->content->attributes();
				if ( isset( $attrs['url'] ) ) {
					$image = esc_url_raw( (string) $attrs['url'] );
				}
			}

			$saved = self::upsert_news_post( $guid, $title, $desc, $sport_slug, $image, $link, $source, $pub_dt, false );
			if ( 'imported' === $saved ) {
				++$imported;
			} elseif ( 'skipped' === $saved ) {
				++$skipped;
			} else {
				++$errors;
			}
			++$count;
		}

		return array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => $errors );
	}

	/**
	 * Inserta la noticia en WordPress si no existe previamente (deduplicada por GUID y título).
	 */
	private static function upsert_news_post(
		string $guid,
		string $title,
		string $excerpt,
		string $sport_slug,
		string $image_url,
		string $source_url,
		string $source_name,
		string $pub_gmt,
		bool $featured
	): string {
		$existing = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_sbp_external_guid',
				'meta_value'     => $guid,
			)
		);

		if ( ! empty( $existing ) ) {
			return 'skipped';
		}

		$content = '<p>' . esc_html( $excerpt ?: $title ) . '</p>';
		if ( '' !== $source_url ) {
			$content .= sprintf(
				'<p class="sbp-source-credit"><em>Fuente informativa en tiempo real: %s.</em> <a href="%s" target="_blank" rel="noopener noreferrer">Ver cobertura original →</a></p>',
				esc_html( $source_name ),
				esc_url( $source_url )
			);
		}

		$local_date = get_date_from_gmt( $pub_gmt );
		$post_id    = wp_insert_post(
			array(
				'post_title'    => $title,
				'post_excerpt'  => $excerpt ?: $title,
				'post_content'  => $content,
				'post_status'   => 'publish',
				'post_type'     => 'post',
				'post_date'     => $local_date,
				'post_date_gmt' => $pub_gmt,
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return 'error';
		}

		wp_set_object_terms( (int) $post_id, array( $sport_slug ), 'deporte' );
		$cat = get_category_by_slug( $sport_slug );
		if ( $cat ) {
			wp_set_post_categories( (int) $post_id, array( (int) $cat->term_id ) );
		}

		update_post_meta( (int) $post_id, '_sbp_external_guid', $guid );
		update_post_meta( (int) $post_id, '_sbp_source_name', sanitize_text_field( $source_name ) );
		if ( '' !== $source_url ) {
			update_post_meta( (int) $post_id, '_sbp_source_url', esc_url_raw( $source_url ) );
		}
		if ( '' !== $image_url ) {
			update_post_meta( (int) $post_id, '_sbp_external_image', esc_url_raw( $image_url ) );
		}
		if ( $featured && '' !== $image_url ) {
			update_post_meta( (int) $post_id, '_sbp_etiqueta_destacada', '1' );
		}

		return 'imported';
	}
}
