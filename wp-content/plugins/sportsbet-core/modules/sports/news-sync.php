<?php
/**
 * Módulo de Sincronización de Noticias Deportivas en Tiempo Real (`SBP_News_Sync`).
 *
 * Extrae automáticamente noticias actualizadas al día en español con fotografías REALES Y ÚNICAS por artículo:
 *  1) ESPN Deportes RSS en español (espn.com.ve/espn/rss/...) con <enclosure> HD único por nota
 *  2) ESPN Public Sports News API (fotos HD únicas por disciplina y respaldo para backfill sin repeticiones)
 *  3) Google News RSS en español (disciplinas complementarias: Hípica, Ciclismo, eSports, LVBP)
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
	 * Ejecuta sincronización en tiempo real + asigna imágenes únicas a artículos sin foto.
	 *
	 * @return array{imported: int, skipped: int, backfilled: int, errors: int, last_sync: string}
	 */
	public static function run_sync( int $max_per_source = 5 ): array {
		$imported   = 0;
		$skipped    = 0;
		$errors     = 0;
		$photo_bank = array();

		// 1. ESPN Deportes RSS en Español (titulares en español + fotografía real única en <enclosure>).
		$espn_rss = array(
			array( 'sport' => 'futbol',           'url' => 'https://www.espn.com.ve/espn/rss/futbol/news',           'featured' => true ),
			array( 'sport' => 'beisbol',          'url' => 'https://www.espn.com.ve/espn/rss/beisbol/news',          'featured' => true ),
			array( 'sport' => 'tenis',            'url' => 'https://www.espn.com.ve/espn/rss/tenis/news',            'featured' => false ),
			array( 'sport' => 'formula-1',        'url' => 'https://www.espn.com.ve/espn/rss/deportes-motor/news',   'featured' => false ),
			array( 'sport' => 'baloncesto',       'url' => 'https://www.espn.com.ve/espn/rss/basquetbol/news',       'featured' => false ),
			array( 'sport' => 'futbol-americano', 'url' => 'https://www.espn.com.ve/espn/rss/futbol-americano/news', 'featured' => false ),
			array( 'sport' => 'boxeo',            'url' => 'https://www.espn.com.ve/espn/rss/boxeo/news',            'featured' => false ),
			array( 'sport' => 'mma-ufc',          'url' => 'https://www.espn.com.ve/espn/rss/mma/news',              'featured' => false ),
			array( 'sport' => 'golf',             'url' => 'https://www.espn.com.ve/espn/rss/golf/news',             'featured' => false ),
			array( 'sport' => 'ciclismo',         'url' => 'https://www.espn.com.ve/espn/rss/ciclismo/news',         'featured' => false ),
		);

		foreach ( $espn_rss as $src ) {
			$res = self::import_from_espn_rss( $src['url'], $src['sport'], $max_per_source, (bool) $src['featured'], $photo_bank );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 2. Recolectar banco adicional de fotos HD únicas desde ESPN JSON API (sin params inválidos).
		$espn_json_pools = array(
			'futbol'           => 'https://site.api.espn.com/apis/site/v2/sports/soccer/esp.1/news?limit=10',
			'beisbol'          => 'https://site.api.espn.com/apis/site/v2/sports/baseball/mlb/news?limit=10',
			'tenis'            => 'https://site.api.espn.com/apis/site/v2/sports/tennis/atp/news?limit=10',
			'formula-1'        => 'https://site.api.espn.com/apis/site/v2/sports/racing/f1/news?limit=10',
			'baloncesto'       => 'https://site.api.espn.com/apis/site/v2/sports/basketball/nba/news?limit=10',
			'futbol-americano' => 'https://site.api.espn.com/apis/site/v2/sports/football/nfl/news?limit=8',
			'mma-ufc'          => 'https://site.api.espn.com/apis/site/v2/sports/mma/ufc/news?limit=8',
			'golf'             => 'https://site.api.espn.com/apis/site/v2/sports/golf/pga/news?limit=6',
		);
		foreach ( $espn_json_pools as $sp => $url ) {
			self::collect_espn_json_photos( $url, $sp, $photo_bank );
		}

		// 3. Google News RSS en español para disciplinas complementarias (Hípica, eSports, MotoGP, LVBP).
		$google_sources = array(
			array( 'sport' => 'hipica',  'query' => 'hipica carreras caballos clasico caribe venezuela' ),
			array( 'sport' => 'esports', 'query' => 'esports league of legends counter strike torneo' ),
			array( 'sport' => 'motogp',  'query' => 'MotoGP NASCAR carrera clasificacion' ),
			array( 'sport' => 'beisbol', 'query' => 'LVBP beisbol venezolano leones magallanes' ),
		);

		foreach ( $google_sources as $gsrc ) {
			$rss_url = 'https://news.google.com/rss/search?q=' . rawurlencode( $gsrc['query'] ) . '&hl=es-419&gl=VE&ceid=VE:es-419';
			$res     = self::import_from_google_news_rss( $rss_url, $gsrc['sport'], 2, $photo_bank );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 4. Backfill: asegurar que cada artículo existente sin foto reciba una imagen única no repetida.
		$backfilled = self::backfill_unique_images( $photo_bank );

		$now = current_time( 'mysql' );
		update_option( 'sbp_last_news_sync', $now, false );

		return array(
			'imported'   => $imported,
			'skipped'    => $skipped,
			'backfilled' => $backfilled,
			'errors'     => $errors,
			'last_sync'  => $now,
		);
	}

	/**
	 * Importa artículos en español y sus fotos HD reales desde ESPN Deportes RSS.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_espn_rss( string $rss_url, string $sport_slug, int $limit, bool $featured, array &$photo_bank ): array {
		$imported = 0;
		$skipped  = 0;

		$resp = wp_remote_get(
			$rss_url,
			array(
				'timeout'    => 8,
				'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36',
			)
		);

		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		$body = (string) wp_remote_retrieve_body( $resp );
		libxml_use_internal_errors( true );
		$xml = simplexml_load_string( $body );
		libxml_clear_errors();

		if ( ! $xml || empty( $xml->channel->item ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		$count = 0;
		foreach ( $xml->channel->item as $item ) {
			if ( $count >= $limit ) {
				break;
			}

			$title = trim( sanitize_text_field( (string) $item->title ) );
			if ( '' === $title ) {
				continue;
			}

			$link    = esc_url_raw( (string) $item->link );
			$desc    = trim( wp_strip_all_tags( html_entity_decode( (string) $item->description, ENT_QUOTES, 'UTF-8' ) ) );
			$pub_str = (string) $item->pubDate;
			$pub_dt  = $pub_str ? gmdate( 'Y-m-d H:i:s', strtotime( $pub_str ) ) : current_time( 'mysql', true );
			$guid    = 'espnrss_' . md5( (string) ( $item->guid ?: $title ) );

			$image = '';
			if ( isset( $item->enclosure ) ) {
				$attrs = $item->enclosure->attributes();
				if ( isset( $attrs['url'] ) ) {
					$image = esc_url_raw( (string) $attrs['url'] );
				}
			}
			if ( '' === $image ) {
				$media = $item->children( 'media', true );
				if ( $media && isset( $media->content ) ) {
					$attrs = $media->content->attributes();
					if ( isset( $attrs['url'] ) ) {
						$image = esc_url_raw( (string) $attrs['url'] );
					}
				}
			}

			if ( '' !== $image ) {
				$photo_bank[ $sport_slug ][] = $image;
			}

			$saved = self::upsert_news_post( $guid, $title, $desc, $sport_slug, $image, $link, 'ESPN Deportes', $pub_dt, $featured );
			if ( 'imported' === $saved ) {
				++$imported;
			} elseif ( 'skipped' === $saved ) {
				++$skipped;
			}
			++$count;
		}

		return array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => 0 );
	}

	/**
	 * Recolecta URLs de fotografías deportivas reales desde ESPN JSON API para el banco sin duplicados.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 */
	private static function collect_espn_json_photos( string $url, string $sport_slug, array &$photo_bank ): void {
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'    => 6,
				'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36',
			)
		);
		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return;
		}
		$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		foreach ( (array) ( $json['articles'] ?? array() ) as $art ) {
			foreach ( (array) ( $art['images'] ?? array() ) as $im ) {
				if ( ! empty( $im['url'] ) ) {
					$photo_bank[ $sport_slug ][] = esc_url_raw( (string) $im['url'] );
					break;
				}
			}
		}
	}

	/**
	 * Importa titulares desde Google News RSS en español.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_google_news_rss( string $rss_url, string $sport_slug, int $limit, array &$photo_bank ): array {
		$imported = 0;
		$skipped  = 0;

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

			$source   = (string) $item->source ?: 'Google Noticias';
			$title    = preg_replace( '/\s+-\s+[^-]+$/u', '', $raw_title ) ?: $raw_title;
			$title    = sanitize_text_field( $title );
			$link     = esc_url_raw( (string) $item->link );
			$raw_desc = wp_strip_all_tags( html_entity_decode( (string) $item->description, ENT_QUOTES, 'UTF-8' ) );
			$desc     = wp_trim_words( $raw_desc ?: $title, 34 );
			$pub_str  = (string) $item->pubDate;
			$pub_dt   = $pub_str ? gmdate( 'Y-m-d H:i:s', strtotime( $pub_str ) ) : current_time( 'mysql', true );
			$guid     = 'gnews_' . md5( $title );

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
			}
			++$count;
		}

		return array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => 0 );
	}

	/**
	 * Asigna una foto real única (no usada aún por otro artículo) a entradas sin `_sbp_external_image`.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 */
	private static function backfill_unique_images( array $photo_bank ): int {
		global $wpdb;

		$used_urls = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_sbp_external_image' AND meta_value != ''" );
		$used_set  = array_flip( array_map( 'strval', (array) $used_urls ) );

		$all_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 80,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$updated = 0;
		foreach ( $all_posts as $p ) {
			$existing = (string) get_post_meta( $p->ID, '_sbp_external_image', true );
			if ( '' !== $existing ) {
				continue;
			}
			$terms = wp_get_object_terms( $p->ID, 'deporte' );
			$slug  = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->slug : 'futbol';

			$candidates = $photo_bank[ $slug ] ?? array();
			foreach ( $candidates as $img_url ) {
				if ( ! isset( $used_set[ $img_url ] ) ) {
					update_post_meta( $p->ID, '_sbp_external_image', esc_url_raw( $img_url ) );
					$used_set[ $img_url ] = true;
					++$updated;
					break;
				}
			}
		}

		return $updated;
	}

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
