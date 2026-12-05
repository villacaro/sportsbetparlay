<?php
/**
 * Módulo de Auto-Publicación Nativa en Redes Sociales: X (Twitter API v2 con OAuth 1.0a) e Instagram Graph API.
 *
 * Características:
 * - Publica automáticamente noticias recién importadas respetando cupos diarios e intervalos configurables.
 * - Firma OAuth 1.0a (HMAC-SHA1) nativa en PHP para X API v2 (`POST https://api.x.com/2/tweets`) sin librerías externas.
 * - Publicación en 2 pasos para Instagram Graph API (`/{ig_id}/media` -> `/{ig_id}/media_publish`) usando fotos HD reales.
 * - Nunca repite una misma noticia (`_sbp_posted_x`, `_sbp_posted_ig`).
 * - Panel de control completo en WP-Admin (`Loterías y Sportsbet -> Auto-Publicar X / IG`) con pruebas en 1 clic e historial.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Social_Autoposter {

	public const OPTION_KEY = 'sbp_social_settings';
	public const LOG_KEY    = 'sbp_social_publish_log';
	public const CRON_HOOK  = 'sbp_social_autopost_event';

	public static function init(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_cron_interval' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_scheduled_cycle' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ), 30 );
		add_action( 'admin_post_sbp_save_social_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_sbp_test_social_post', array( __CLASS__, 'handle_test_post' ) );

		// Inyectar la foto HD externa (_sbp_external_image) en OpenGraph y Twitter Card de Rank Math.
		add_filter( 'rank_math/opengraph/facebook/image', array( __CLASS__, 'filter_social_image' ) );
		add_filter( 'rank_math/opengraph/twitter/image', array( __CLASS__, 'filter_social_image' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, 'sbp_thirty_minutes', self::CRON_HOOK );
		}
	}

	/**
	 * @param array<string, mixed> $schedules
	 * @return array<string, mixed>
	 */
	public static function register_cron_interval( array $schedules ): array {
		if ( ! isset( $schedules['sbp_thirty_minutes'] ) ) {
			$schedules['sbp_thirty_minutes'] = array(
				'interval' => 30 * MINUTE_IN_SECONDS,
				'display'  => __( 'Cada 30 minutos (Auto-Publicador Social)', 'sportsbet-core' ),
			);
		}
		return $schedules;
	}

	/**
	 * Asegura que X y Facebook muestren la fotografía real HD de la noticia al compartir el enlace.
	 */
	public static function filter_social_image( $image ) {
		if ( is_singular( 'post' ) ) {
			$ext = (string) get_post_meta( (int) get_the_ID(), '_sbp_external_image', true );
			if ( '' !== $ext && preg_match( '#^https?://#i', $ext ) ) {
				return esc_url_raw( $ext );
			}
		}
		return $image;
	}

	/**
	 * Devuelve la configuración actual con valores por defecto seguros.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$defaults = array(
			'x_enabled'          => false,
			'x_api_key'          => '',
			'x_api_secret'       => '',
			'x_access_token'     => '',
			'x_access_secret'    => '',
			'x_daily_limit'      => 15,
			'x_min_interval_min' => 60,
			'x_last_post_ts'     => 0,

			'ig_enabled'          => false,
			'ig_account_id'       => '',
			'ig_access_token'     => '',
			'ig_daily_limit'      => 8,
			'ig_min_interval_min' => 120,
			'ig_last_post_ts'     => 0,

			'allowed_sports'      => array(
				'futbol',
				'futbol-mexicano',
				'futbol-argentino',
				'futbol-brasileno',
				'beisbol',
				'baloncesto',
				'formula-1',
				'tenis',
				'boxeo',
				'mma-ufc',
			),
		);

		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_merge( $defaults, $saved );
	}

	/**
	 * Ejecuta un ciclo programado: publica como máximo 1 noticia en X y 1 en Instagram si toca por intervalo/cupo.
	 *
	 * @return array<string, mixed>
	 */
	public static function run_scheduled_cycle( bool $force_x = false, bool $force_ig = false ): array {
		$cfg = self::get_settings();
		$out = array(
			'x'  => 'skipped',
			'ig' => 'skipped',
		);

		// 1. Ciclo X (Twitter).
		if ( $force_x || ! empty( $cfg['x_enabled'] ) ) {
			$can_x = $force_x || (
				self::count_today_posts( 'x' ) < max( 1, (int) $cfg['x_daily_limit'] ) &&
				( time() - (int) $cfg['x_last_post_ts'] ) >= ( max( 5, (int) $cfg['x_min_interval_min'] ) * 60 )
			);
			if ( $can_x ) {
				$post = self::pick_next_post( '_sbp_posted_x', (array) $cfg['allowed_sports'], false );
				if ( $post ) {
					$out['x'] = self::publish_to_x( $post, $cfg );
				} else {
					$out['x'] = 'no_pending_posts';
				}
			}
		}

		// 2. Ciclo Instagram.
		if ( $force_ig || ! empty( $cfg['ig_enabled'] ) ) {
			$can_ig = $force_ig || (
				self::count_today_posts( 'instagram' ) < max( 1, (int) $cfg['ig_daily_limit'] ) &&
				( time() - (int) $cfg['ig_last_post_ts'] ) >= ( max( 10, (int) $cfg['ig_min_interval_min'] ) * 60 )
			);
			if ( $can_ig ) {
				$post = self::pick_next_post( '_sbp_posted_ig', (array) $cfg['allowed_sports'], true );
				if ( $post ) {
					$out['ig'] = self::publish_to_instagram( $post, $cfg );
				} else {
					$out['ig'] = 'no_pending_posts';
				}
			}
		}

		return $out;
	}

	/**
	 * Selecciona la noticia más reciente con fotografía real que aún no fue publicada en esa red.
	 */
	public static function pick_next_post( string $meta_flag, array $allowed_sports, bool $require_jpg ): ?WP_Post {
		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 15,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => $meta_flag,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_sbp_external_image',
					'value'   => '',
					'compare' => '!=',
				),
			),
		);

		if ( ! empty( $allowed_sports ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'deporte',
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_key', $allowed_sports ),
				),
			);
		}

		$posts = get_posts( $args );
		foreach ( $posts as $p ) {
			$img = (string) get_post_meta( $p->ID, '_sbp_external_image', true );
			if ( '' === $img || ! preg_match( '#^https?://#i', $img ) ) {
				continue;
			}
			if ( $require_jpg && ! preg_match( '/\.(jpe?g|png)(\?.*)?$/i', $img ) ) {
				continue;
			}
			return $p;
		}

		return null;
	}

	/**
	 * Publica un artículo en X (Twitter API v2) usando OAuth 1.0a User Context.
	 *
	 * @param array<string, mixed> $cfg
	 * @return array<string, mixed>
	 */
	public static function publish_to_x( WP_Post $post, array $cfg ): array {
		$api_key       = trim( (string) ( $cfg['x_api_key'] ?? '' ) );
		$api_secret    = trim( (string) ( $cfg['x_api_secret'] ?? '' ) );
		$access_token  = trim( (string) ( $cfg['x_access_token'] ?? '' ) );
		$access_secret = trim( (string) ( $cfg['x_access_secret'] ?? '' ) );

		if ( '' === $api_key || '' === $api_secret || '' === $access_token || '' === $access_secret ) {
			$err = 'Faltan credenciales OAuth 1.0a de X (API Key, Secret, Access Token o Access Secret).';
			self::append_log( 'x', (int) $post->ID, $post->post_title, 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$tweet_text = self::format_tweet_text( $post );
		$endpoint   = 'https://api.x.com/2/tweets';
		$auth_hdr   = self::build_oauth1_header( 'POST', $endpoint, $api_key, $api_secret, $access_token, $access_secret );

		$resp = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => $auth_hdr,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'text' => $tweet_text ) ),
			)
		);

		if ( is_wp_error( $resp ) ) {
			$msg = $resp->get_error_message();
			self::append_log( 'x', (int) $post->ID, $post->post_title, 'error', '', $msg );
			return array( 'ok' => false, 'error' => $msg );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = (string) wp_remote_retrieve_body( $resp );
		$json = json_decode( $body, true );

		if ( ( 200 === $code || 201 === $code ) && ! empty( $json['data']['id'] ) ) {
			$tweet_id  = (string) $json['data']['id'];
			$tweet_url = 'https://x.com/i/web/status/' . $tweet_id;
			update_post_meta( (int) $post->ID, '_sbp_posted_x', $tweet_id );
			update_post_meta( (int) $post->ID, '_sbp_posted_x_at', current_time( 'mysql' ) );

			$cfg['x_last_post_ts'] = time();
			update_option( self::OPTION_KEY, $cfg, false );

			self::append_log( 'x', (int) $post->ID, $post->post_title, 'published', $tweet_url, 'HTTP ' . $code . ' · Publicado en X' );
			return array(
				'ok'        => true,
				'tweet_id'  => $tweet_id,
				'tweet_url' => $tweet_url,
				'text'      => $tweet_text,
			);
		}

		$detail = (string) ( $json['detail'] ?? $json['title'] ?? $body );
		self::append_log( 'x', (int) $post->ID, $post->post_title, 'error', '', "HTTP {$code}: " . substr( $detail, 0, 240 ) );
		return array(
			'ok'     => false,
			'status' => $code,
			'error'  => $detail,
		);
	}

	/**
	 * Publica un artículo con fotografía HD en Instagram Business usando Meta Graph API v21.0 (2 pasos).
	 *
	 * @param array<string, mixed> $cfg
	 * @return array<string, mixed>
	 */
	public static function publish_to_instagram( WP_Post $post, array $cfg ): array {
		$ig_id = trim( (string) ( $cfg['ig_account_id'] ?? '' ) );
		$token = trim( (string) ( $cfg['ig_access_token'] ?? '' ) );

		if ( '' === $ig_id || '' === $token ) {
			$err = 'Faltan Instagram Business Account ID o Access Token en Configuración.';
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$image_url = (string) get_post_meta( (int) $post->ID, '_sbp_external_image', true );
		if ( '' === $image_url ) {
			$err = 'La noticia seleccionada no tiene fotografía externa compatible con Instagram.';
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$caption = self::format_instagram_caption( $post );

		// Paso 1: Crear contenedor de medios.
		$create_resp = wp_remote_post(
			"https://graph.facebook.com/v21.0/{$ig_id}/media",
			array(
				'timeout' => 20,
				'body'    => array(
					'image_url'    => $image_url,
					'caption'      => $caption,
					'access_token' => $token,
				),
			)
		);

		if ( is_wp_error( $create_resp ) ) {
			$msg = $create_resp->get_error_message();
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', $msg );
			return array( 'ok' => false, 'error' => $msg );
		}

		$c_code = (int) wp_remote_retrieve_response_code( $create_resp );
		$c_json = json_decode( (string) wp_remote_retrieve_body( $create_resp ), true );

		if ( 200 !== $c_code || empty( $c_json['id'] ) ) {
			$detail = (string) ( $c_json['error']['message'] ?? wp_remote_retrieve_body( $create_resp ) );
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', "Paso 1 HTTP {$c_code}: " . substr( $detail, 0, 220 ) );
			return array( 'ok' => false, 'status' => $c_code, 'error' => $detail );
		}

		$creation_id = (string) $c_json['id'];

		// Paso 2: Publicar contenedor en el feed de Instagram.
		$pub_resp = wp_remote_post(
			"https://graph.facebook.com/v21.0/{$ig_id}/media_publish",
			array(
				'timeout' => 20,
				'body'    => array(
					'creation_id'  => $creation_id,
					'access_token' => $token,
				),
			)
		);

		if ( is_wp_error( $pub_resp ) ) {
			$msg = $pub_resp->get_error_message();
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', $msg );
			return array( 'ok' => false, 'error' => $msg );
		}

		$p_code = (int) wp_remote_retrieve_response_code( $pub_resp );
		$p_json = json_decode( (string) wp_remote_retrieve_body( $pub_resp ), true );

		if ( 200 === $p_code && ! empty( $p_json['id'] ) ) {
			$media_id = (string) $p_json['id'];
			update_post_meta( (int) $post->ID, '_sbp_posted_ig', $media_id );
			update_post_meta( (int) $post->ID, '_sbp_posted_ig_at', current_time( 'mysql' ) );

			$cfg['ig_last_post_ts'] = time();
			update_option( self::OPTION_KEY, $cfg, false );

			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'published', 'https://www.instagram.com/', "Publicado (ID {$media_id})" );
			return array( 'ok' => true, 'media_id' => $media_id );
		}

		$detail = (string) ( $p_json['error']['message'] ?? wp_remote_retrieve_body( $pub_resp ) );
		self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', "Paso 2 HTTP {$p_code}: " . substr( $detail, 0, 220 ) );
		return array( 'ok' => false, 'status' => $p_code, 'error' => $detail );
	}

	/**
	 * Construye el texto del Tweet respetando el límite de 280 caracteres (URL cuenta como 23 en t.co).
	 */
	private static function format_tweet_text( WP_Post $post ): string {
		$title = html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' );
		$url   = (string) get_permalink( $post->ID );
		$tags  = self::get_sport_hashtags( (int) $post->ID );

		$max_title = 210 - strlen( $tags );
		if ( mb_strlen( $title ) > $max_title ) {
			$title = mb_substr( $title, 0, max( 60, $max_title - 1 ) ) . '…';
		}

		return trim( $title . "\n\n" . $tags . "\n" . $url );
	}

	/**
	 * Construye un caption atractivo para Instagram.
	 */
	private static function format_instagram_caption( WP_Post $post ): string {
		$title   = html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' );
		$excerpt = html_entity_decode( wp_strip_all_tags( $post->post_excerpt ?: wp_trim_words( $post->post_content, 30 ) ), ENT_QUOTES, 'UTF-8' );
		$tags    = self::get_sport_hashtags( (int) $post->ID );

		return trim(
			$title . "\n\n" .
			$excerpt . "\n\n" .
			"Lee la cobertura completa y pronósticos en vivo en sportsbetparlay.com\n\n" .
			$tags
		);
	}

	private static function get_sport_hashtags( int $post_id ): string {
		$terms = wp_get_object_terms( $post_id, 'deporte' );
		$slug  = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->slug : 'futbol';

		$map = array(
			'futbol'           => '#Fútbol #LaLiga #ChampionsLeague #SportsbetParlay',
			'futbol-mexicano'  => '#LigaMX #FútbolMexicano #SportsbetParlay',
			'futbol-argentino' => '#LigaProfesional #FútbolArgentino #SportsbetParlay',
			'futbol-brasileno' => '#Brasileirao #FútbolBrasileño #SportsbetParlay',
			'beisbol'          => '#Béisbol #MLB #LVBP #SportsbetParlay',
			'baloncesto'       => '#NBA #Baloncesto #SportsbetParlay',
			'formula-1'        => '#F1 #Fórmula1 #SportsbetParlay',
			'tenis'            => '#Tenis #ATP #WTA #SportsbetParlay',
			'boxeo'            => '#Boxeo #SportsbetParlay',
			'mma-ufc'          => '#UFC #MMA #SportsbetParlay',
			'tecnologia'       => '#Tecnología #IA #SportsbetParlay',
		);

		return $map[ $slug ] ?? '#Deportes #SportsbetParlay';
	}

	/**
	 * Genera el header Authorization OAuth 1.0a (HMAC-SHA1) para X API v2.
	 */
	private static function build_oauth1_header(
		string $method,
		string $url,
		string $consumer_key,
		string $consumer_secret,
		string $oauth_token,
		string $oauth_token_secret
	): string {
		$oauth = array(
			'oauth_consumer_key'     => $consumer_key,
			'oauth_nonce'            => bin2hex( random_bytes( 16 ) ),
			'oauth_signature_method' => 'HMAC-SHA1',
			'oauth_timestamp'        => (string) time(),
			'oauth_token'            => $oauth_token,
			'oauth_version'          => '1.0',
		);

		ksort( $oauth );
		$param_parts = array();
		foreach ( $oauth as $k => $v ) {
			$param_parts[] = rawurlencode( $k ) . '=' . rawurlencode( $v );
		}
		$base_string = strtoupper( $method ) . '&' . rawurlencode( $url ) . '&' . rawurlencode( implode( '&', $param_parts ) );
		$signing_key = rawurlencode( $consumer_secret ) . '&' . rawurlencode( $oauth_token_secret );

		$oauth['oauth_signature'] = base64_encode( hash_hmac( 'sha1', $base_string, $signing_key, true ) );

		$header_parts = array();
		foreach ( $oauth as $k => $v ) {
			$header_parts[] = rawurlencode( $k ) . '="' . rawurlencode( $v ) . '"';
		}

		return 'OAuth ' . implode( ', ', $header_parts );
	}

	private static function count_today_posts( string $network ): int {
		$logs  = get_option( self::LOG_KEY, array() );
		$today = wp_date( 'Y-m-d' );
		$count = 0;
		if ( is_array( $logs ) ) {
			foreach ( $logs as $row ) {
				if ( ( $row['network'] ?? '' ) === $network && ( $row['status'] ?? '' ) === 'published' && 0 === strpos( (string) ( $row['time'] ?? '' ), $today ) ) {
					++$count;
				}
			}
		}
		return $count;
	}

	private static function append_log( string $network, int $post_id, string $title, string $status, string $url, string $message ): void {
		$logs = get_option( self::LOG_KEY, array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}
		array_unshift(
			$logs,
			array(
				'time'    => current_time( 'mysql' ),
				'network' => $network,
				'post_id' => $post_id,
				'title'   => $title,
				'status'  => $status,
				'url'     => $url,
				'message' => $message,
			)
		);
		$logs = array_slice( $logs, 0, 40 );
		update_option( self::LOG_KEY, $logs, false );
	}

	/**
	 * Registra el submenú administrativo "Auto-Publicar X / IG".
	 */
	public static function register_admin_page(): void {
		add_menu_page(
			'Auto-Publicar X e Instagram',
			'Auto-Publicar X / IG',
			'manage_options',
			'sbp-social-autoposter',
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-share',
			58
		);
	}

	public static function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_social_settings_nonce' );

		$cur = self::get_settings();
		$new = array(
			'x_enabled'           => ! empty( $_POST['x_enabled'] ),
			'x_api_key'           => '' !== trim( (string) ( $_POST['x_api_key'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_api_key'] ) ) : $cur['x_api_key'],
			'x_api_secret'        => '' !== trim( (string) ( $_POST['x_api_secret'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_api_secret'] ) ) : $cur['x_api_secret'],
			'x_access_token'      => '' !== trim( (string) ( $_POST['x_access_token'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_access_token'] ) ) : $cur['x_access_token'],
			'x_access_secret'     => '' !== trim( (string) ( $_POST['x_access_secret'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_access_secret'] ) ) : $cur['x_access_secret'],
			'x_daily_limit'       => max( 1, min( 50, absint( $_POST['x_daily_limit'] ?? 15 ) ) ),
			'x_min_interval_min'  => max( 5, min( 720, absint( $_POST['x_min_interval_min'] ?? 60 ) ) ),
			'x_last_post_ts'      => (int) $cur['x_last_post_ts'],

			'ig_enabled'          => ! empty( $_POST['ig_enabled'] ),
			'ig_account_id'       => '' !== trim( (string) ( $_POST['ig_account_id'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['ig_account_id'] ) ) : $cur['ig_account_id'],
			'ig_access_token'     => '' !== trim( (string) ( $_POST['ig_access_token'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['ig_access_token'] ) ) : $cur['ig_access_token'],
			'ig_daily_limit'      => max( 1, min( 25, absint( $_POST['ig_daily_limit'] ?? 8 ) ) ),
			'ig_min_interval_min' => max( 15, min( 720, absint( $_POST['ig_min_interval_min'] ?? 120 ) ) ),
			'ig_last_post_ts'     => (int) $cur['ig_last_post_ts'],

			'allowed_sports'      => $cur['allowed_sports'],
		);

		update_option( self::OPTION_KEY, $new, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_test_post(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_social_test_nonce' );

		$net = sanitize_key( (string) ( $_POST['network'] ?? 'x' ) );
		if ( 'instagram' === $net ) {
			self::run_scheduled_cycle( false, true );
		} else {
			self::run_scheduled_cycle( true, false );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_tested' => $net ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render_admin_page(): void {
		$cfg  = self::get_settings();
		$logs = get_option( self::LOG_KEY, array() );
		?>
		<div class="wrap">
			<h1>Sportsbet Parlay — Auto-Publicación en X (Twitter) e Instagram</h1>
			<?php if ( ! empty( $_GET['sbp_saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>Configuración guardada correctamente.</p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_tested'] ) ) : ?>
				<div class="notice notice-info is-dismissible"><p>Publicación manual ejecutada. Revisa el historial abajo para ver el resultado exacto.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:860px;background:#fff;padding:20px 24px;border:1px solid #dcdcde;border-radius:8px;margin-top:16px;">
				<input type="hidden" name="action" value="sbp_save_social_settings" />
				<?php wp_nonce_field( 'sbp_social_settings_nonce' ); ?>

				<h2>X (Twitter) API v2 — OAuth 1.0a</h2>
				<p>Estado de claves: <strong><?php echo ( '' !== $cfg['x_api_key'] && '' !== $cfg['x_access_token'] ) ? 'Configuradas' : 'Pendientes'; ?></strong> · Publicados hoy: <strong><?php echo esc_html( (string) self::count_today_posts( 'x' ) ); ?> / <?php echo esc_html( (string) $cfg['x_daily_limit'] ); ?></strong></p>
				<table class="form-table">
					<tr>
						<th>Activar Auto-Publicación en X</th>
						<td><label><input type="checkbox" name="x_enabled" value="1" <?php checked( ! empty( $cfg['x_enabled'] ) ); ?> /> Publicar noticias deportivas automáticamente en X</label></td>
					</tr>
					<tr>
						<th>API Key / Secret</th>
						<td>
							<input type="password" name="x_api_key" placeholder="<?php echo '' !== $cfg['x_api_key'] ? '•••••••• (guardada)' : 'API Key'; ?>" class="regular-text" />
							<input type="password" name="x_api_secret" placeholder="<?php echo '' !== $cfg['x_api_secret'] ? '•••••••• (guardada)' : 'API Secret Key'; ?>" class="regular-text" />
						</td>
					</tr>
					<tr>
						<th>Access Token / Secret</th>
						<td>
							<input type="password" name="x_access_token" placeholder="<?php echo '' !== $cfg['x_access_token'] ? '•••••••• (guardado)' : 'Access Token'; ?>" class="regular-text" />
							<input type="password" name="x_access_secret" placeholder="<?php echo '' !== $cfg['x_access_secret'] ? '•••••••• (guardado)' : 'Access Token Secret'; ?>" class="regular-text" />
						</td>
					</tr>
					<tr>
						<th>Límite diario / Intervalo</th>
						<td>
							Máx. <input type="number" name="x_daily_limit" value="<?php echo esc_attr( (string) $cfg['x_daily_limit'] ); ?>" style="width:70px;" /> tweets/día ·
							Cada <input type="number" name="x_min_interval_min" value="<?php echo esc_attr( (string) $cfg['x_min_interval_min'] ); ?>" style="width:70px;" /> minutos
						</td>
					</tr>
				</table>

				<hr />

				<h2>Instagram Business — Meta Graph API v21.0</h2>
				<p>Estado de claves: <strong><?php echo ( '' !== $cfg['ig_account_id'] && '' !== $cfg['ig_access_token'] ) ? 'Configuradas' : 'Pendiente Token / Account ID'; ?></strong> · Publicados hoy: <strong><?php echo esc_html( (string) self::count_today_posts( 'instagram' ) ); ?> / <?php echo esc_html( (string) $cfg['ig_daily_limit'] ); ?></strong></p>
				<table class="form-table">
					<tr>
						<th>Activar Auto-Publicación en Instagram</th>
						<td><label><input type="checkbox" name="ig_enabled" value="1" <?php checked( ! empty( $cfg['ig_enabled'] ) ); ?> /> Publicar noticias con foto HD automáticamente en Instagram</label></td>
					</tr>
					<tr>
						<th>Instagram Business Account ID</th>
						<td><input type="text" name="ig_account_id" value="<?php echo esc_attr( (string) $cfg['ig_account_id'] ); ?>" placeholder="Ej. 17841400000000000" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Meta Access Token (Larga duración)</th>
						<td><input type="password" name="ig_access_token" placeholder="<?php echo '' !== $cfg['ig_access_token'] ? '•••••••• (guardado)' : 'EAA...'; ?>" class="large-text" /></td>
					</tr>
					<tr>
						<th>Límite diario / Intervalo</th>
						<td>
							Máx. <input type="number" name="ig_daily_limit" value="<?php echo esc_attr( (string) $cfg['ig_daily_limit'] ); ?>" style="width:70px;" /> posts/día ·
							Cada <input type="number" name="ig_min_interval_min" value="<?php echo esc_attr( (string) $cfg['ig_min_interval_min'] ); ?>" style="width:70px;" /> minutos
						</td>
					</tr>
				</table>

				<?php submit_button( 'Guardar Configuración' ); ?>
			</form>

			<div style="display:flex;gap:12px;margin:18px 0;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_test_social_post" />
					<input type="hidden" name="network" value="x" />
					<?php wp_nonce_field( 'sbp_social_test_nonce' ); ?>
					<button type="submit" class="button button-primary">Publicar 1 Noticia en X Ahora (Prueba)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_test_social_post" />
					<input type="hidden" name="network" value="instagram" />
					<?php wp_nonce_field( 'sbp_social_test_nonce' ); ?>
					<button type="submit" class="button button-secondary">Publicar 1 Noticia en Instagram Ahora (Prueba)</button>
				</form>
			</div>

			<h2>Historial Reciente de Publicaciones Automáticas</h2>
			<table class="widefat striped" style="max-width:1050px;">
				<thead>
					<tr>
						<th>Fecha</th>
						<th>Red</th>
						<th>Noticia</th>
						<th>Estado</th>
						<th>Detalle / Enlace</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $logs ) ) : ?>
						<tr><td colspan="5">Todavía no hay publicaciones registradas.</td></tr>
					<?php else : ?>
						<?php foreach ( $logs as $row ) : ?>
							<tr>
								<td><?php echo esc_html( (string) ( $row['time'] ?? '' ) ); ?></td>
								<td><strong><?php echo esc_html( strtoupper( (string) ( $row['network'] ?? '' ) ) ); ?></strong></td>
								<td><?php echo esc_html( (string) ( $row['title'] ?? '' ) ); ?></td>
								<td><strong><?php echo esc_html( strtoupper( (string) ( $row['status'] ?? '' ) ) ); ?></strong></td>
								<td>
									<?php if ( ! empty( $row['url'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $row['url'] ); ?>" target="_blank" rel="noopener noreferrer">Ver publicación</a> —
									<?php endif; ?>
									<?php echo esc_html( (string) ( $row['message'] ?? '' ) ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
