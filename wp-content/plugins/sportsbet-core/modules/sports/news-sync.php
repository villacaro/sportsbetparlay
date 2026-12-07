<?php
/**
 * Módulo de Sincronización de Noticias Deportivas en Tiempo Real (`SBP_News_Sync`).
 *
 * Extrae automáticamente noticias variadas y actualizadas al día en español con fotografías REALES Y ÚNICAS:
 *  1) ESPN Deportes / ESPN México (API oficial en español `now.core.api.espn.com` con fotos HD + cobertura Liga MX/Fútbol)
 *  2) Univision / TUDN (cobertura prioritaria de México: Liga MX, Selección Mexicana y deportes internacionales)
 *  3) MARCA (feeds MRSS en español con fotos HD + titulares al día de MARCA México y portada)
 *  4) FOX Deportes (cobertura multideporte variada: Fútbol, Liga MX, NFL, MLB, UFC, Boxeo y F1)
 *  5) Cobertura complementaria y venezolana (Meridiano, Diario AS, Motorsport.com, La Nación, Mundo Deportivo, LVBP, Hípica)
 *  6) Banco de fotos deduplicado: garantiza que cada tarjeta tenga fotografía HD propia sin repetir imágenes vecinas.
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
	 * Ejecuta sincronización variada en tiempo real desde Univision/TUDN, MARCA, FOX Deportes,
	 * ESPN Deportes y medios complementarios, garantizando fotos únicas por noticia.
	 *
	 * @return array{imported: int, skipped: int, backfilled: int, errors: int, last_sync: string}
	 */
	public static function run_sync( int $max_per_source = 3 ): array {
		$imported   = 0;
		$skipped    = 0;
		$errors     = 0;
		$photo_bank = array();
		$used_imgs  = self::load_used_images();

		$cap = max( 1, min( 4, $max_per_source ) );

		// ------------------------------------------------------------------
		// 1. ESPN DEPORTES — API oficial en español con fotos HD (variado por deporte)
		// ------------------------------------------------------------------
		$espn_sources = array(
			array( 'sport' => 'beisbol',          'api_sport' => 'baseball',   'source' => 'ESPN Deportes', 'limit' => min( 3, $cap ), 'featured' => true ),
			array( 'sport' => 'baloncesto',       'api_sport' => 'basketball', 'source' => 'ESPN Deportes', 'limit' => min( 3, $cap ), 'featured' => true ),
			array( 'sport' => 'futbol-americano', 'api_sport' => 'football',   'source' => 'ESPN Deportes', 'limit' => min( 3, $cap ), 'featured' => true ),
			array( 'sport' => 'formula-1',        'api_sport' => 'racing',     'source' => 'ESPN Deportes', 'limit' => min( 2, $cap ), 'featured' => true ),
			array( 'sport' => 'mma-ufc',          'api_sport' => 'mma',        'source' => 'ESPN Deportes', 'limit' => min( 2, $cap ), 'featured' => false ),
			array( 'sport' => 'boxeo',            'api_sport' => 'boxing',     'source' => 'ESPN Deportes', 'limit' => min( 2, $cap ), 'featured' => false ),
			array( 'sport' => 'tenis',            'api_sport' => 'tennis',     'source' => 'ESPN Deportes', 'limit' => min( 2, $cap ), 'featured' => false ),
			array( 'sport' => 'futbol',           'api_sport' => 'soccer',     'source' => 'ESPN Deportes', 'limit' => min( 2, $cap ), 'featured' => false ),
		);

		foreach ( $espn_sources as $esrc ) {
			$res = self::import_from_espn_api(
				$esrc['api_sport'],
				$esrc['sport'],
				$esrc['source'],
				(int) $esrc['limit'],
				(bool) $esrc['featured'],
				$photo_bank,
				$used_imgs
			);
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// ------------------------------------------------------------------
		// 2. FEEDS MRSS DIRECTOS (MARCA, Diario AS, Meridiano, Motorsport, etc.)
		//    Límites equilibrados (2 por fuente) para evitar dominio de un solo medio
		//    y poblar el banco de fotos HD únicas de cada disciplina.
		// ------------------------------------------------------------------
		$mrss_cap     = min( 2, $cap );
		$mrss_sources = array(
			array( 'sport' => 'futbol',           'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/portada.xml',                                               'featured' => true,  'limit' => $mrss_cap, 'auto_sport' => true ),
			array( 'sport' => 'futbol',           'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/primera-division.xml',                               'featured' => true,  'limit' => $mrss_cap ),
			array( 'sport' => 'futbol',           'source' => 'Diario AS',       'url' => 'https://feeds.as.com/mrss-s/pages/as/site/as.com/section/futbol/portada/',                 'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol',           'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/futbol',                                                     'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol',           'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/champions-league.xml',                               'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol',           'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/premier-league.xml',                                 'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol-mexicano',  'source' => 'AS México',       'url' => 'https://feeds.as.com/mrss-s/pages/as/site/mexico.as.com/section/futbol/portada/',          'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol-mexicano',  'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/futbol/america.xml',                                        'featured' => false, 'limit' => $mrss_cap, 'keywords' => array( 'méxico', 'mexico', 'liga mx', 'chivas', 'américa', 'america', 'cruz azul', 'rayados', 'monterrey', 'tigres', 'toluca', 'pumas', 'selección mexicana', 'tri' ) ),
			array( 'sport' => 'futbol-argentino', 'source' => 'La Nación',       'url' => 'https://www.lanacion.com.ar/arc/outboundfeeds/rss/category/deportes/futbol/',              'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol-argentino', 'source' => 'AS Argentina',    'url' => 'https://feeds.as.com/mrss-s/pages/as/site/argentina.as.com/section/futbol/portada/',       'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol-brasileno', 'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/futbol/america',                                        'featured' => false, 'limit' => $mrss_cap, 'keywords' => array( 'brasil', 'brasileir', 'flamengo', 'palmeiras', 'corinthians', 'botafogo', 'santos', 'fluminense', 'sao paulo', 'são paulo', 'gremio', 'cruzeiro', 'mineiro', 'neymar', 'canarinha', 'seleçao', 'selecao', 'inter de porto', 'vasco', 'bahia' ) ),
			array( 'sport' => 'beisbol',          'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/beisbol',                                                    'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'tenis',            'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/tenis.xml',                                                 'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'formula-1',        'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/f1/news/',                                                'featured' => true,  'limit' => $mrss_cap ),
			array( 'sport' => 'formula-1',        'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/motor/formula1.xml',                                        'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'motogp',           'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/motogp/news/',                                            'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'motogp',           'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/motor/motogp.xml',                                          'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'nascar-indycar',   'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/nascar-cup/news/',                                        'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'nascar-indycar',   'source' => 'Motorsport.com',  'url' => 'https://lat.motorsport.com/rss/indycar/news/',                                           'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'baloncesto',       'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/baloncesto/nba.xml',                                        'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'baloncesto',       'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/baloncesto',                                                 'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'futbol-americano', 'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/nfl',                                                   'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'boxeo',            'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/boxeo.xml',                                                 'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'mma-ufc',          'source' => 'Mundo Deportivo', 'url' => 'https://www.mundodeportivo.com/rss/ufc',                                                   'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'ciclismo',         'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/ciclismo.xml',                                              'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'hipica',           'source' => 'Meridiano',       'url' => 'https://www.meridiano.net/rss/hipismo',                                                    'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'golf',             'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/golf.xml',                                                  'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'esports',          'source' => 'MARCA',           'url' => 'https://e00-marca.uecdn.es/rss/videojuegos.xml',                                           'featured' => false, 'limit' => $mrss_cap ),
			array( 'sport' => 'tecnologia',       'source' => 'El País',         'url' => 'https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/section/tecnologia/portada',      'featured' => false, 'limit' => 1 ),
			array( 'sport' => 'tecnologia',       'source' => 'Xataka',          'url' => 'https://feeds.weblogssl.com/xataka2',                                                      'featured' => false, 'limit' => 1 ),
		);

		foreach ( $mrss_sources as $src ) {
			$keywords   = isset( $src['keywords'] ) && is_array( $src['keywords'] ) ? $src['keywords'] : array();
			$auto_sport = ! empty( $src['auto_sport'] );
			$limit      = isset( $src['limit'] ) ? (int) $src['limit'] : $mrss_cap;
			$res        = self::import_from_mrss( $src['url'], $src['sport'], $src['source'], $limit, (bool) $src['featured'], $photo_bank, $used_imgs, $keywords, $auto_sport );
			$imported  += $res['imported'];
			$skipped   += $res['skipped'];
			$errors    += $res['errors'];
		}

		// ------------------------------------------------------------------
		// 3. NOTICIAS EN TIEMPO REAL DE HOY — UNIVISION / TUDN (MÉXICO),
		//    FOX DEPORTES, MARCA Y ESPN MÉXICO + COBERTURA VENEZOLANA
		//    Intercaladas y con cupo máximo por disciplina para máxima variedad.
		// ------------------------------------------------------------------
		$google_sources = array(
			// Univision / TUDN — Prioridad México (Liga MX y Selección Mexicana) + Variado Internacional
			array(
				'sport'        => 'futbol-mexicano',
				'query'        => 'site:tudn.com ("Liga MX" OR Chivas OR America OR "Cruz Azul" OR Rayados OR Tigres OR Toluca OR Pumas) when:5d',
				'gl'           => 'MX',
				'source_label' => 'Univision / TUDN',
				'limit'        => 3,
				'featured'     => true,
				'auto_sport'   => false,
			),
			array(
				'sport'        => 'futbol-mexicano',
				'query'        => '(site:tudn.com OR site:univision.com) ("Seleccion Mexicana" OR "futbol mexicano" OR Concacaf OR Tri) when:7d',
				'gl'           => 'MX',
				'source_label' => 'Univision / TUDN',
				'limit'        => 2,
				'featured'     => false,
				'auto_sport'   => false,
			),
			array(
				'sport'        => 'futbol',
				'query'        => 'site:tudn.com (Champions OR LaLiga OR Premier OR MLS OR NFL OR boxeo OR NBA OR MLB OR UFC) when:5d',
				'gl'           => 'MX',
				'source_label' => 'Univision / TUDN',
				'limit'        => 3,
				'featured'     => false,
				'auto_sport'   => true,
				'max_per_sport'=> 1,
			),

			// FOX Deportes — Variado multideporte (Fútbol, Liga MX, NFL, MLB, Boxeo/UFC, F1)
			array(
				'sport'        => 'futbol',
				'query'        => 'site:foxdeportes.com when:5d',
				'gl'           => 'MX',
				'source_label' => 'FOX Deportes',
				'limit'        => 5,
				'featured'     => true,
				'auto_sport'   => true,
				'max_per_sport'=> 2,
			),
			array(
				'sport'        => 'futbol-mexicano',
				'query'        => 'site:foxdeportes.com ("Liga MX" OR Chivas OR America OR Rayados OR Tigres OR "Cruz Azul" OR Mexico) when:7d',
				'gl'           => 'MX',
				'source_label' => 'FOX Deportes',
				'limit'        => 2,
				'featured'     => false,
				'auto_sport'   => false,
			),

			// ESPN México / ESPN Deportes — Titulares al minuto de Liga MX y Fútbol Internacional
			array(
				'sport'        => 'futbol-mexicano',
				'query'        => '(site:espn.com.mx OR site:espndeportes.espn.com) ("Liga MX" OR Chivas OR America OR "Cruz Azul" OR Rayados OR Tigres) when:5d',
				'gl'           => 'MX',
				'source_label' => 'ESPN México',
				'limit'        => 2,
				'featured'     => true,
				'auto_sport'   => false,
			),
			array(
				'sport'        => 'futbol',
				'query'        => '(site:espn.com.mx OR site:espndeportes.espn.com) (LaLiga OR Champions OR Premier OR "Real Madrid" OR Barcelona) when:5d',
				'gl'           => 'MX',
				'source_label' => 'ESPN Deportes',
				'limit'        => 2,
				'featured'     => true,
				'auto_sport'   => false,
			),

			// MARCA México y MARCA Hoy — Titulares frescos del día en Liga MX y polideportivo
			array(
				'sport'        => 'futbol-mexicano',
				'query'        => 'site:marca.com/mx ("Liga MX" OR Chivas OR America OR "Cruz Azul" OR Rayados OR Tigres OR Mexico) when:5d',
				'gl'           => 'MX',
				'source_label' => 'MARCA México',
				'limit'        => 2,
				'featured'     => false,
				'auto_sport'   => false,
			),
			array(
				'sport'        => 'futbol',
				'query'        => 'site:marca.com (LaLiga OR Champions OR Premier OR "Formula 1" OR Verstappen OR NBA OR tenis OR boxeo OR UFC) when:3d',
				'gl'           => 'MX',
				'source_label' => 'MARCA',
				'limit'        => 4,
				'featured'     => true,
				'auto_sport'   => true,
				'max_per_sport'=> 2,
			),

			// Cobertura Fútbol Brasileño en Español (ESPN / MARCA)
			array(
				'sport'        => 'futbol-brasileno',
				'query'        => '(site:espn.com.mx OR site:espndeportes.espn.com OR site:marca.com) (Brasileirao OR Flamengo OR Palmeiras OR Botafogo OR Corinthians OR Neymar OR "seleccion de Brasil") when:7d',
				'gl'           => 'MX',
				'source_label' => 'ESPN Deportes',
				'limit'        => 3,
				'featured'     => false,
				'auto_sport'   => false,
			),

			// Cobertura Venezolana (Hípica y LVBP)
			array(
				'sport'        => 'hipica',
				'query'        => 'hipica carreras caballos clasico caribe la rinconada when:7d',
				'gl'           => 'VE',
				'source_label' => '',
				'limit'        => 2,
				'featured'     => false,
				'auto_sport'   => false,
			),
			array(
				'sport'        => 'beisbol',
				'query'        => 'LVBP beisbol venezolano leones magallanes MLB when:7d',
				'gl'           => 'VE',
				'source_label' => '',
				'limit'        => 2,
				'featured'     => false,
				'auto_sport'   => false,
			),
		);

		foreach ( $google_sources as $gsrc ) {
			$gl      = $gsrc['gl'] ?? 'MX';
			$rss_url = 'https://news.google.com/rss/search?q=' . rawurlencode( $gsrc['query'] ) . '&hl=es-419&gl=' . $gl . '&ceid=' . $gl . ':es-419';
			$res     = self::import_from_google_news_rss(
				$rss_url,
				$gsrc['sport'],
				(int) $gsrc['limit'],
				(string) ( $gsrc['source_label'] ?? '' ),
				(bool) ( $gsrc['featured'] ?? false ),
				(bool) ( $gsrc['auto_sport'] ?? false ),
				(int) ( $gsrc['max_per_sport'] ?? 0 ),
				$photo_bank,
				$used_imgs
			);
			$imported += $res['imported'];
			$skipped  += $res['skipped'];
			$errors   += $res['errors'];
		}

		// 4. Backfill deduplicado para cualquier entrada sin imagen propia.
		$backfilled = self::backfill_unique_images( $photo_bank, $used_imgs );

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
	 * Importa artículos en español y sus fotos HD reales desde la API oficial de ESPN (`now.core.api.espn.com`).
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @param array<string, bool>               $used_imgs
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_espn_api(
		string $api_sport,
		string $sport_slug,
		string $source_name,
		int $limit,
		bool $featured,
		array &$photo_bank,
		array &$used_imgs
	): array {
		$imported = 0;
		$skipped  = 0;

		$url  = 'https://now.core.api.espn.com/v1/sports/news?lang=es&sport=' . rawurlencode( $api_sport ) . '&limit=12';
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'    => 8,
				'user-agent' => 'WordPress/6.7; https://sportsbetparlay.com',
			)
		);

		if ( is_wp_error( $resp ) || 200 !== wp_remote_retrieve_response_code( $resp ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 1 );
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( ! is_array( $data ) || empty( $data['headlines'] ) || ! is_array( $data['headlines'] ) ) {
			return array( 'imported' => 0, 'skipped' => 0, 'errors' => 0 );
		}

		// Recolecta primero todas las fotos HD válidas de ESPN para enriquecer el banco de la disciplina.
		foreach ( $data['headlines'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$img = self::extract_espn_image( $item );
			if ( '' !== $img ) {
				$photo_bank[ $sport_slug ][] = $img;
				if ( 'futbol' === $sport_slug ) {
					$photo_bank['futbol-mexicano'][] = $img;
				}
			}
		}

		$count = 0;
		foreach ( $data['headlines'] as $item ) {
			if ( $count >= $limit ) {
				break;
			}
			if ( ! is_array( $item ) ) {
				continue;
			}

			$title = trim( sanitize_text_field( (string) ( $item['headline'] ?? '' ) ) );
			if ( ! self::is_valid_headline( $title ) ) {
				continue;
			}

			$raw_desc = (string) ( $item['description'] ?? '' );
			$desc     = wp_trim_words( trim( wp_strip_all_tags( $raw_desc ) ) ?: $title, 34 );
			$link     = '';
			if ( ! empty( $item['links']['web']['href'] ) ) {
				$link = esc_url_raw( (string) $item['links']['web']['href'] );
			} elseif ( ! empty( $item['links']['mobile']['href'] ) ) {
				$link = esc_url_raw( (string) $item['links']['mobile']['href'] );
			}

			$pub_raw = (string) ( $item['published'] ?? '' );
			$pub_ts  = $pub_raw ? strtotime( $pub_raw ) : false;
			$pub_dt  = $pub_ts ? gmdate( 'Y-m-d H:i:s', $pub_ts ) : current_time( 'mysql', true );
			$guid    = 'espn_' . md5( (string) ( $item['id'] ?? $link ?: $title ) );
			$image   = self::extract_espn_image( $item );

			// Si es fútbol con foco mexicano, clasifícalo en futbol-mexicano.
			$target_sport = $sport_slug;
			if ( 'futbol' === $sport_slug && self::is_mexico_football_headline( $title ) ) {
				$target_sport = 'futbol-mexicano';
			}

			if ( '' !== $image ) {
				$used_imgs[ $image ] = true;
			}

			$saved = self::upsert_news_post( $guid, $title, $desc, $target_sport, $image, $link, $source_name, $pub_dt, $featured );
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
	 * Extrae la primera fotografía HD válida desde un objeto `headline` de la API de ESPN.
	 *
	 * @param array<string, mixed> $item
	 */
	private static function extract_espn_image( array $item ): string {
		if ( empty( $item['images'] ) || ! is_array( $item['images'] ) ) {
			return '';
		}
		foreach ( $item['images'] as $img_obj ) {
			if ( ! is_array( $img_obj ) || empty( $img_obj['url'] ) ) {
				continue;
			}
			$url = (string) $img_obj['url'];
			if ( self::is_valid_image_url( $url ) ) {
				return esc_url_raw( $url );
			}
		}
		return '';
	}

	/**
	 * Importa artículos en español y sus fotos HD únicas desde feeds MRSS (MARCA, Diario AS, Meridiano, etc.).
	 * Ordena primero los artículos por fecha más reciente (`pubDate DESC`) y guarda todas sus fotos en `$photo_bank`.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @param array<string, bool>               $used_imgs
	 * @param array<int, string>                $keywords
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_mrss(
		string $rss_url,
		string $sport_slug,
		string $source_name,
		int $limit,
		bool $featured,
		array &$photo_bank,
		array &$used_imgs,
		array $keywords = array(),
		bool $auto_sport = false
	): array {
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

		// Normaliza y ordena los ítems por fecha descendente para evitar artículos anclados antiguos.
		$parsed_items = array();
		foreach ( $xml->channel->item as $item ) {
			$title = trim( sanitize_text_field( (string) $item->title ) );
			if ( '' === $title ) {
				continue;
			}
			$raw_d = (string) $item->description;
			$image = self::extract_rss_image( $item, $raw_d );
			if ( '' !== $image ) {
				$photo_bank[ $sport_slug ][] = $image;
				if ( 'futbol' === $sport_slug ) {
					$photo_bank['futbol-mexicano'][] = $image;
				}
			}

			$pub_str = (string) $item->pubDate;
			$pub_ts  = $pub_str ? strtotime( $pub_str ) : time();
			if ( false === $pub_ts ) {
				$pub_ts = time();
			}

			$parsed_items[] = array(
				'title'  => $title,
				'link'   => esc_url_raw( (string) $item->link ),
				'raw_d'  => $raw_d,
				'guid'   => (string) $item->guid,
				'pub_ts' => $pub_ts,
				'image'  => $image,
			);
		}

		usort(
			$parsed_items,
			static function ( array $a, array $b ): int {
				return $b['pub_ts'] <=> $a['pub_ts'];
			}
		);

		$count = 0;
		foreach ( $parsed_items as $entry ) {
			if ( $count >= $limit ) {
				break;
			}

			$title = $entry['title'];
			if ( ! self::is_valid_headline( $title ) ) {
				continue;
			}

			if ( ! empty( $keywords ) ) {
				$haystack = mb_strtolower( $title . ' ' . wp_strip_all_tags( $entry['raw_d'] ), 'UTF-8' );
				$matched  = false;
				foreach ( $keywords as $kw ) {
					if ( false !== mb_strpos( $haystack, mb_strtolower( $kw, 'UTF-8' ), 0, 'UTF-8' ) ) {
						$matched = true;
						break;
					}
				}
				if ( ! $matched ) {
					continue;
				}
			}

			$desc   = trim( wp_strip_all_tags( html_entity_decode( $entry['raw_d'], ENT_QUOTES, 'UTF-8' ) ) );
			$desc   = wp_trim_words( $desc ?: $title, 34 );
			$pub_dt = gmdate( 'Y-m-d H:i:s', (int) $entry['pub_ts'] );
			$guid   = 'mrss_' . md5( (string) ( $entry['guid'] ?: $entry['link'] ?: $title ) );
			$image  = $entry['image'];

			$target_sport = $auto_sport ? self::classify_sport_from_title( $title, $sport_slug ) : $sport_slug;

			if ( '' !== $image ) {
				$used_imgs[ $image ] = true;
			}

			$saved = self::upsert_news_post( $guid, $title, $desc, $target_sport, $image, $entry['link'], $source_name, $pub_dt, $featured );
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
	 * Importa titulares frescos del día desde Google News RSS en español
	 * (Univision / TUDN, FOX Deportes, ESPN México, MARCA y cobertura venezolana).
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @param array<string, bool>               $used_imgs
	 * @return array{imported: int, skipped: int, errors: int}
	 */
	private static function import_from_google_news_rss(
		string $rss_url,
		string $sport_slug,
		int $limit,
		string $forced_source_label,
		bool $featured,
		bool $auto_sport,
		int $max_per_sport,
		array &$photo_bank,
		array &$used_imgs
	): array {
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

		// Ordena por fecha de publicación descendente para traer lo más nuevo primero.
		$items_list = array();
		foreach ( $xml->channel->item as $item ) {
			$pub_str = (string) $item->pubDate;
			$pub_ts  = $pub_str ? strtotime( $pub_str ) : time();
			if ( false === $pub_ts ) {
				$pub_ts = time();
			}
			$items_list[] = array(
				'item'   => $item,
				'pub_ts' => $pub_ts,
			);
		}
		usort(
			$items_list,
			static function ( array $a, array $b ): int {
				return $b['pub_ts'] <=> $a['pub_ts'];
			}
		);

		$count            = 0;
		$per_sport_counts = array();

		foreach ( $items_list as $row ) {
			if ( $count >= $limit ) {
				break;
			}
			/** @var SimpleXMLElement $item */
			$item      = $row['item'];
			$raw_title = trim( (string) $item->title );
			if ( '' === $raw_title ) {
				continue;
			}

			$rss_source = trim( (string) $item->source );
			$source     = '' !== $forced_source_label ? $forced_source_label : ( '' !== $rss_source ? $rss_source : 'Google Noticias' );
			$title      = preg_replace( '/\s+-\s+[^-]+$/u', '', $raw_title ) ?: $raw_title;
			$title      = trim( sanitize_text_field( $title ) );

			if ( ! self::is_valid_headline( $title ) ) {
				continue;
			}

			$target_sport = $auto_sport ? self::classify_sport_from_title( $title, $sport_slug ) : $sport_slug;

			if ( $max_per_sport > 0 ) {
				$curr = $per_sport_counts[ $target_sport ] ?? 0;
				if ( $curr >= $max_per_sport ) {
					continue;
				}
			}

			$link     = esc_url_raw( (string) $item->link );
			$raw_desc = wp_strip_all_tags( html_entity_decode( (string) $item->description, ENT_QUOTES, 'UTF-8' ) );
			$raw_desc = trim( (string) preg_replace( '/[\x{00A0}\s]+/u', ' ', $raw_desc ) );
			// Google News suele repetir "Titular Medio"; quita el nombre del medio al final para dejar un resumen limpio.
			if ( '' !== $rss_source ) {
				$raw_desc = trim( (string) preg_replace( '/\s*(?:-\s*)?' . preg_quote( $rss_source, '/' ) . '\s*$/iu', '', $raw_desc ) );
			}
			$desc     = preg_replace( '/\s+-\s+[^-]+$/u', '', $raw_desc ) ?: $raw_desc;
			$desc     = wp_trim_words( $desc ?: $title, 34 );
			$pub_dt   = gmdate( 'Y-m-d H:i:s', (int) $row['pub_ts'] );
			$guid     = 'gnews_' . md5( self::normalize_title_key( $title ) );

			$image = self::pick_unique_photo_for_sport( $target_sport, $photo_bank, $used_imgs );

			$saved = self::upsert_news_post( $guid, $title, $desc, $target_sport, $image, $link, $source, $pub_dt, $featured );
			if ( 'imported' === $saved ) {
				++$imported;
				$per_sport_counts[ $target_sport ] = ( $per_sport_counts[ $target_sport ] ?? 0 ) + 1;
				++$count;
			} elseif ( 'skipped' === $saved ) {
				++$skipped;
				$per_sport_counts[ $target_sport ] = ( $per_sport_counts[ $target_sport ] ?? 0 ) + 1;
				++$count;
			}
		}

		return array( 'imported' => $imported, 'skipped' => $skipped, 'errors' => 0 );
	}

	/**
	 * Filtra titulares incompletos, stubs de marcadores, portadas genéricas o publicidad de terceros.
	 */
	private static function is_valid_headline( string $title ): bool {
		$trimmed = trim( $title );
		$len     = mb_strlen( $trimmed, 'UTF-8' );
		if ( $len < 22 ) {
			return false;
		}
		// Descarta stubs simples tipo "Equipo A vs Equipo B" sin contexto editorial.
		if ( preg_match( '/^[^:?!–—-]{3,42}\s+vs\.?\s+[^:?!–—-]{3,42}$/iu', $trimmed ) && str_word_count( $trimmed ) <= 8 ) {
			return false;
		}
		// Descarta agenda genérica, calendarios vacíos o promociones de casas de apuestas ajenas.
		if ( preg_match( '/\b(Noticias\s*$|Programaci[oó]n\s+de\b|Calendario\s+de\s+f[uú]tbol|204\d|203\d|en\s+vivo\s+minuto\s+a\s+minuto\s*$|supercuota|casino\s+marbella|cuota\s+mejorada|bono\s+de\s+bienvenida|betfair|codere|bet365|1xbet|kirolbet|winamax|sportium|apuestas\s+y\s+pron[oó]sticos|seat\s+le[oó]n|cupra|coche\s+el[eé]ctrico)\b/iu', $trimmed ) ) {
			return false;
		}
		// Evita portadas SEO tipo "TUDN: Liga MX, Fútbol, Boxeo, MLB, NFL..."
		if ( preg_match( '/^(TUDN|ESPN|FOX Deportes|MARCA)\s*:/iu', $trimmed ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Detecta si un titular de fútbol corresponde a Liga MX o Selección Mexicana.
	 */
	private static function is_mexico_football_headline( string $title ): bool {
		return (bool) preg_match(
			'/\b(liga\s*mx|chivas|guadalajara|am[eé]rica|cruz\s+azul|rayados|monterrey|tigres|toluca|pumas|pachuca|necaxa|quer[eé]taro|mazatl[aá]n|xolos|tijuana|santos\s+laguna|atlas|club\s+le[oó]n|la\s+fiera|fc\s+ju[aá]rez|puebla|selecci[oó]n\s+mexicana|tri\b|apertura\s+20\d\d|clausura\s+20\d\d|f[uú]tbol\s+mexicano|liguilla|akron|azteca|banorte)\b/iu',
			$title
		);
	}

	/**
	 * Clasifica automáticamente un titular multideporte en su taxonomía `deporte` exacta.
	 */
	private static function classify_sport_from_title( string $title, string $fallback = 'futbol' ): string {
		if ( preg_match( '/\b(f[oó]rmula\s*1|\bf1\b|verstappen|hamilton|leclerc|norris|checo\s+p[eé]rez|ferrari|mclaren|red\s+bull\s+racing|gran\s+premio|gp\s+de)\b/iu', $title ) ) {
			return 'formula-1';
		}
		if ( preg_match( '/\b(motogp|m[aá]rc\s+m[aá]rquez|bagnaia|ducati)\b/iu', $title ) ) {
			return 'motogp';
		}
		if ( preg_match( '/\b(nfl|super\s+bowl|quarterback|touchdown|chiefs|bills|patriots|cowboys|49ers|eagles|ravens|steelers|packers|bears|vikings|lions|texans|bengals|dolphins|panthers|mahomes|caleb\s+williams|justin\s+jefferson)\b/iu', $title ) ) {
			return 'futbol-americano';
		}
		if ( preg_match( '/\b(nba|lakers|celtics|warriors|nuggets|bucks|knicks|rockets|thunder|mavericks|spurs|suns|heat|lebron|curry|doncic|wembanyama|baloncesto)\b/iu', $title ) ) {
			return 'baloncesto';
		}
		if ( preg_match( '/\b(mlb|lvbp|b[eé]isbol|beisbol|yankees|dodgers|astros|mets|braves|padres|ohtani|soto|serie\s+mundial|sal[oó]n\s+de\s+la\s+fama|magallanes|leones\s+del\s+caracas)\b/iu', $title ) ) {
			return 'beisbol';
		}
		if ( preg_match( '/\b(ufc|mma|oct[aá]gono|topuria|adesanya|makhachev|pereira|mcgregor)\b/iu', $title ) ) {
			return 'mma-ufc';
		}
		if ( preg_match( '/\b(boxeo|canelo|bivol|benavidez|fury|joshua|wilder|usyk|crawford|inoue|tszyu|nocaut|\bko\b)\b/iu', $title ) ) {
			return 'boxeo';
		}
		if ( preg_match( '/\b(whatsapp|iphone|android|openai|chatgpt|inteligencia\s+artificial|netflix|spotify|tiktok|instagram|windows|apple|samsung|playstation|xbox|nintendo|tel[eé]fono|m[oó]vil|auriculares|coches?|suvs?)\b/iu', $title ) ) {
			return 'tecnologia';
		}
		if ( preg_match( '/\b(tenis|atp|wta|alcaraz|sinner|djokovic|medvedev|zverev|swiatek|sabalenka|wimbledon|roland\s+garros|open\s+de)\b/iu', $title ) ) {
			return 'tenis';
		}
		if ( self::is_mexico_football_headline( $title ) ) {
			return 'futbol-mexicano';
		}
		return $fallback;
	}

	/**
	 * Normaliza un titular para deduplicación cruzada entre feeds MRSS, API y Google News.
	 */
	private static function normalize_title_key( string $title ): string {
		$lower = mb_strtolower( trim( $title ), 'UTF-8' );
		$clean = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $lower ) ?: $lower;
		return trim( $clean );
	}

	/**
	 * Carga el conjunto de imágenes ya asignadas en el sitio para no repetir fotos vecinas.
	 *
	 * @return array<string, bool>
	 */
	private static function load_used_images(): array {
		global $wpdb;
		$used_urls = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_sbp_external_image' AND meta_value != ''" );
		$set       = array();
		foreach ( (array) $used_urls as $u ) {
			$set[ (string) $u ] = true;
		}
		return $set;
	}

	/**
	 * Selecciona una fotografía HD única (no usada aún) del banco de fotos de la disciplina.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @param array<string, bool>               $used_imgs
	 */
	private static function pick_unique_photo_for_sport( string $sport_slug, array $photo_bank, array &$used_imgs ): string {
		$fallbacks = array(
			'futbol-mexicano'  => array( 'futbol-mexicano', 'futbol' ),
			'futbol-argentino' => array( 'futbol-argentino', 'futbol' ),
			'futbol-brasileno' => array( 'futbol-brasileno', 'futbol' ),
			'mma-ufc'          => array( 'mma-ufc', 'boxeo' ),
			'boxeo'            => array( 'boxeo', 'mma-ufc' ),
		);
		$buckets = $fallbacks[ $sport_slug ] ?? array( $sport_slug, 'futbol' );

		foreach ( $buckets as $bucket ) {
			$candidates = $photo_bank[ $bucket ] ?? array();
			foreach ( $candidates as $img_url ) {
				if ( '' !== $img_url && ! isset( $used_imgs[ $img_url ] ) ) {
					$used_imgs[ $img_url ] = true;
					return esc_url_raw( $img_url );
				}
			}
		}

		return '';
	}

	/**
	 * Asigna una foto real única (no repetida) a entradas que todavía no tenían `_sbp_external_image`.
	 *
	 * @param array<string, array<int, string>> $photo_bank
	 * @param array<string, bool>               $used_imgs
	 */
	private static function backfill_unique_images( array $photo_bank, array &$used_imgs ): int {
		$all_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 120,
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

			$img_url = self::pick_unique_photo_for_sport( $slug, $photo_bank, $used_imgs );
			if ( '' !== $img_url ) {
				update_post_meta( $p->ID, '_sbp_external_image', $img_url );
				++$updated;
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
		$title_hash = md5( self::normalize_title_key( $title ) );

		$existing = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'   => '_sbp_external_guid',
						'value' => $guid,
					),
					array(
						'key'   => '_sbp_title_hash',
						'value' => $title_hash,
					),
				),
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
		update_post_meta( (int) $post_id, '_sbp_title_hash', $title_hash );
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
