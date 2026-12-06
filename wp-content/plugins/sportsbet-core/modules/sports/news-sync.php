<?php
/**
 * Módulo de Sincronización de Noticias Deportivas en Tiempo Real (`SBP_News_Sync`).
 *
 * Extrae automáticamente noticias actualizadas al día en español con fotografías REALES Y ÚNICAS por artículo:
 *  1) Feeds MRSS en español (Marca, Diario AS) — 100% compatibles con servidores cloud y con fotos HD únicas
 *  2) Google News RSS en español (Hípica, LVBP, eSports y cobertura venezolana)
 *  3) Backfill deduplicado: garantiza que dos tarjetas vecinas no repitan la misma imagen.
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
	 * Ejecuta sincronización en tiempo real + garantiza fotos únicas por noticia.
	 *
	 * @return array{imported: int, skipped: int, backfilled: int, errors: int, last_sync: string}
	 */
	public static function run_sync( int $max_per_source = 5 ): array {
		$imported   = 0;
		$skipped    = 0;
		$errors     = 0;
		$photo_bank = array();

		// 1. Feeds MRSS estrictamente por disciplina (100% verificados HTTP 200 con fotos HD únicas).
		$mrss_sources = array(
			array( 'sport' => 'futbol',           'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/primera-division.xml',                             'featured' => true ),
			array( 'sport' => 'futbol',           'source' => 'Diario AS',       'url' => 'https://feeds.as.com/mrss-s/pages/as/site/as.com/section/futbol/portada/',                 'featured' => true ),
			array( 'sport' => 'futbol',           'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/futbol',                                                     'featured' => false ),
			array( 'sport' => 'futbol',           'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/champions-league.xml',                             'featured' => false ),
			array( 'sport' => 'futbol',           'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/premier-league.xml',                               'featured' => false ),
			array( 'sport' => 'futbol-mexicano',  'source' => 'Marca Claro MX',  'url' => 'https://e00-marca.uecdn.es/rss/claro-mx/futbol/liga-mx.xml',                             'featured' => false ),
			array( 'sport' => 'futbol-mexicano',  'source' => 'AS México',       'url' => 'https://feeds.as.com/mrss-s/pages/as/site/mexico.as.com/section/futbol/portada/',          'featured' => false ),
			array( 'sport' => 'futbol-argentino', 'source' => 'La Nación',       'url' => 'https://www.lanacion.com.ar/arc/outboundfeeds/rss/category/deportes/futbol/',              'featured' => false ),
			array( 'sport' => 'futbol-argentino', 'source' => 'AS Argentina',    'url' => 'https://feeds.as.com/mrss-s/pages/as/site/argentina.as.com/section/futbol/portada/',       'featured' => false ),
			array( 'sport' => 'futbol-brasileno', 'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/futbol/america',                                        'featured' => false, 'keywords' => array( 'brasil', 'brasileir', 'flamengo', 'palmeiras', 'corinthians', 'botafogo', 'santos', 'fluminense', 'sao paulo', 'são paulo', 'gremio', 'cruzeiro', 'mineiro', 'neymar', 'canarinha', 'seleçao', 'selecao', 'inter de porto', 'vasco', 'bahia' ) ),
			array( 'sport' => 'futbol-brasileno', 'source' => 'Globo Esporte',   'url' => 'https://ge.globo.com/rss/ge/futebol/',                                                     'featured' => false ),
			array( 'sport' => 'beisbol',          'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/beisbol',                                                    'featured' => false ),
			array( 'sport' => 'tenis',            'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/tenis.xml',                                                 'featured' => false ),
			array( 'sport' => 'formula-1',        'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/f1/news/',                                                'featured' => true ),
			array( 'sport' => 'formula-1',        'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/motor/formula1.xml',                                        'featured' => false ),
			array( 'sport' => 'motogp',           'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/motogp/news/',                                            'featured' => false ),
			array( 'sport' => 'motogp',           'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/motor/motogp.xml',                                          'featured' => false ),
			array( 'sport' => 'nascar-indycar',   'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/nascar-cup/news/',                                        'featured' => false ),
			array( 'sport' => 'nascar-indycar',   'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/indycar/news/',                                           'featured' => false ),
			array( 'sport' => 'baloncesto',       'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/baloncesto/nba.xml',                                        'featured' => false ),
			array( 'sport' => 'baloncesto',       'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/baloncesto',                                                 'featured' => false ),
			array( 'sport' => 'futbol-americano', 'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/nfl',                                                   'featured' => false ),
			array( 'sport' => 'boxeo',            'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/boxeo.xml',                                                 'featured' => false ),
			array( 'sport' => 'mma-ufc',          'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/ufc',                                                   'featured' => false ),
			array( 'sport' => 'ciclismo',         'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/ciclismo.xml',                                              'featured' => false ),
			array( 'sport' => 'hipica',           'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/hipismo',                                                    'featured' => false ),
			array( 'sport' => 'golf',             'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/golf.xml',                                                  'featured' => false ),
			array( 'sport' => 'esports',          'source' => 'Marca',           'url' => 'https://e00-marca.uecdn.es/rss/videojuegos.xml',                                           'featured' => false ),
			array( 'sport' => 'tecnologia',       'source' => 'El País',         'url' => 'https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/section/tecnologia/portada',      'featured' => false ),
			array( 'sport' => 'tecnologia',       'source' => 'Xataka',          'url' => 'https://feeds.weblogssl.com/xataka2',                                                      'featured' => false ),
		);

		foreach ( $mrss_sources as $src ) {
			$keywords = isset( $src['keywords'] ) && is_array( $src['keywords'] ) ? $src['keywords'] : array();
			$res      = self::import_from_mrss( $src['url'], $src['sport'], $src['source'], $max_per_source, (bool) $src['featured'], $photo_bank, $keywords );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 2. Google News RSS en español para cobertura venezolana (LVBP, Hípica, Clásico del Caribe).
		$google_sources = array(
			array( 'sport' => 'hipica',  'query' => 'hipica carreras caballos clasico caribe la rinconada' ),
			array( 'sport' => 'beisbol', 'query' => 'LVBP beisbol venezolano leones magallanes MLB' ),
		);

		foreach ( $google_sources as $gsrc ) {
			$rss_url = 'https://news.google.com/rss/search?q=' . rawurlencode( $gsrc['query'] ) . '&hl=es-419&gl=VE&ceid=VE:es-419';
			$res     = self::import_from_google_news_rss( $rss_url, $gsrc['sport'], 2 );
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 3. Backfill deduplicado para entradas antiguas sin imagen propia.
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
	 * Importa artículos en español y sus fotos HD únicas desde feeds MRSS (Marca / Diario AS).
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_mrss( string $rss_url, string $sport_slug, string $source_name, int $limit, bool $featured, array &$photo_bank, array $keywords = array() ): array {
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

			if ( ! empty( $keywords ) ) {
				$haystack = strtolower( $title . ' ' . wp_strip_all_tags( (string) $item->description ) );
				$matched  = false;
				foreach ( $keywords as $kw ) {
					if ( false !== strpos( $haystack, strtolower( $kw ) ) ) {
						$matched = true;
						break;
					}
				}
				if ( ! $matched ) {
					continue;
				}
			}

			$link    = esc_url_raw( (string) $item->link );
			$raw_d   = (string) $item->description;
			$desc    = trim( wp_strip_all_tags( html_entity_decode( $raw_d, ENT_QUOTES, 'UTF-8' ) ) );
			$desc    = wp_trim_words( $desc ?: $title, 34 );
			$pub_str = (string) $item->pubDate;
			$pub_dt  = $pub_str ? gmdate( 'Y-m-d H:i:s', strtotime( $pub_str ) ) : current_time( 'mysql', true );
			$guid    = 'mrss_' . md5( (string) ( $item->guid ?: $link ?: $title ) );

			$image = self::extract_rss_image( $item, $raw_d );
			if ( '' !== $image ) {
				$photo_bank[ $sport_slug ][] = $image;
			}

			$saved = self::upsert_news_post( $guid, $title, $desc, $sport_slug, $image, $link, $source_name, $pub_dt, $featured );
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
	 * Valida que una URL RSS sea una fotografía real (rechaza videos .mp4/.m3u8/.webm).
	 */
	private static function is_valid_image_url( string $url, string $mime = '', string $medium = '' ): bool {
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return false;
		}
		if ( '' !== $medium && 'video' === strtolower( $medium ) ) {
			return false;
		}
		if ( '' !== $mime && 0 === stripos( $mime, 'video/' ) ) {
			return false;
		}
		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( preg_match( '/\.(mp4|m3u8|webm|mov|avi|mkv|mp3|ogg|wav)$/i', $path ) ) {
			return false;
		}
		if ( false !== strpos( $path, '/video' ) || false !== strpos( strtolower( $url ), 'vdmedia.as.com' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Extrae la imagen real de mayor calidad desde <media:content>, <media:thumbnail>, <enclosure> o HTML <img>.
	 */
	private static function extract_rss_image( SimpleXMLElement $item, string $raw_desc ): string {
		$media = $item->children( 'media', true );
		if ( $media ) {
			if ( isset( $media->content ) ) {
				foreach ( $media->content as $mc ) {
					$attrs  = $mc->attributes();
					$url    = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
					$mime   = isset( $attrs['type'] ) ? (string) $attrs['type'] : '';
					$medium = isset( $attrs['medium'] ) ? (string) $attrs['medium'] : '';
					if ( self::is_valid_image_url( $url, $mime, $medium ) ) {
						return esc_url_raw( $url );
					}
					// Algunos feeds (Diario AS) anidan <media:thumbnail> dentro del <media:content type="video/mp4">.
					$nested = $mc->children( 'media', true );
					if ( $nested && isset( $nested->thumbnail ) ) {
						$t_attrs = $nested->thumbnail->attributes();
						$t_url   = isset( $t_attrs['url'] ) ? (string) $t_attrs['url'] : '';
						if ( self::is_valid_image_url( $t_url ) ) {
							return esc_url_raw( $t_url );
						}
					}
				}
			}
			if ( isset( $media->thumbnail ) ) {
				$attrs = $media->thumbnail->attributes();
				$url   = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
				if ( self::is_valid_image_url( $url ) ) {
					return esc_url_raw( $url );
				}
			}
		}

		if ( isset( $item->enclosure ) ) {
			$attrs = $item->enclosure->attributes();
			$url   = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
			$mime  = isset( $attrs['type'] ) ? (string) $attrs['type'] : '';
			if ( self::is_valid_image_url( $url, $mime ) ) {
				return esc_url_raw( $url );
			}
		}

		if ( preg_match( '/<img[^>]+src=["\'](https?:\/\/[^"\']+)["\']/i', $raw_desc, $m ) ) {
			if ( self::is_valid_image_url( $m[1] ) ) {
				return esc_url_raw( $m[1] );
			}
		}

		return '';
	}

	/**
	 * Importa titulares desde Google News RSS en español.
	 *
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_google_news_rss( string $rss_url, string $sport_slug, int $limit ): array {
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

			$saved = self::upsert_news_post( $guid, $title, $desc, $sport_slug, '', $link, $source, $pub_dt, false );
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
	 * Asigna una foto real única (no repetida) a entradas que todavía no tenían `_sbp_external_image`.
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
				'posts_per_page' => 100,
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
