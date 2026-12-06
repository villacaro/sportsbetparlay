<?php
/**
 * Módulo de Auto-Publicación Nativa en Redes Sociales:
 * - X (Twitter API v2): soporta OAuth 2.0 PKCE con Refresh Token automático (permite usar los créditos
 *   de tu consola de desarrollador para publicar en cualquier cuenta autorizada como @SportsbetOficia)
 *   y también OAuth 1.0a User Context.
 * - Instagram Business (Meta Graph API v21.0 en 2 pasos con fotos HD).
 * - Nunca repite una misma noticia (`_sbp_posted_x`, `_sbp_posted_ig`).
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
		add_action( 'admin_post_sbp_agent_publish_single', array( __CLASS__, 'handle_agent_publish_single' ) );
		add_action( 'admin_post_sbp_ar_publish_draw', array( __CLASS__, 'handle_ar_publish_draw' ) );
		add_action( 'admin_post_sbp_parley_publish_now', array( __CLASS__, 'handle_parley_publish_now' ) );
		add_action( 'admin_post_sbp_toggle_autopublish', array( __CLASS__, 'handle_toggle_autopublish' ) );
		add_action( 'admin_post_sbp_x_oauth_start', array( __CLASS__, 'handle_x_oauth_start' ) );
		add_action( 'admin_post_sbp_x_oauth_callback', array( __CLASS__, 'handle_x_oauth_callback' ) );

		// Inyectar la foto HD local/externa en OpenGraph y Twitter Card de Rank Math (summary_large_image).
		add_filter( 'rank_math/opengraph/facebook/image', array( __CLASS__, 'filter_social_image' ), 20 );
		add_filter( 'rank_math/opengraph/twitter/image', array( __CLASS__, 'filter_social_image' ), 20 );
		add_filter( 'rank_math/opengraph/twitter/card', array( __CLASS__, 'filter_twitter_card_type' ), 20 );
		add_filter( 'rank_math/opengraph/facebook/og_title', array( __CLASS__, 'filter_parley_social_title' ), 20 );
		add_filter( 'rank_math/opengraph/twitter/title', array( __CLASS__, 'filter_parley_social_title' ), 20 );
		add_filter( 'rank_math/opengraph/facebook/og_image_width', array( __CLASS__, 'filter_social_image_width' ), 20 );
		add_filter( 'rank_math/opengraph/facebook/og_image_height', array( __CLASS__, 'filter_social_image_height' ), 20 );
		add_filter( 'rank_math/opengraph/facebook/og_image_type', array( __CLASS__, 'filter_social_image_type' ), 20 );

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

	private static function get_requested_parley_card_meta(): ?array {
		if ( ! is_page( 'pronosticos-parley' ) || empty( $_GET['pick'] ) ) {
			return null;
		}
		$key = sanitize_key( wp_unslash( (string) $_GET['pick'] ) );
		$map = get_option( 'sbp_parley_card_meta', array() );
		if ( is_array( $map ) && isset( $map[ $key ] ) && is_array( $map[ $key ] ) ) {
			return $map[ $key ];
		}
		return null;
	}

	public static function filter_social_image( $image ) {
		$parley_meta = self::get_requested_parley_card_meta();
		if ( is_array( $parley_meta ) && ! empty( $parley_meta['image'] ) ) {
			return esc_url_raw( (string) $parley_meta['image'] );
		}
		if ( is_singular( 'post' ) ) {
			$post_id = (int) get_the_ID();
			$local   = trim( (string) get_post_meta( $post_id, '_sbp_social_card_image', true ) );
			if ( '' !== $local && preg_match( '#^https?://#i', $local ) ) {
				return esc_url_raw( $local );
			}
			$ext = self::get_post_image_url( $post_id );
			if ( '' !== $ext ) {
				return esc_url_raw( $ext );
			}
		}
		return $image;
	}

	public static function filter_parley_social_title( $title ) {
		$parley_meta = self::get_requested_parley_card_meta();
		if ( is_array( $parley_meta ) && ! empty( $parley_meta['title'] ) ) {
			return (string) $parley_meta['title'];
		}
		return $title;
	}

	public static function filter_twitter_card_type( $card ) {
		if ( is_singular( 'post' ) || is_page( 'pronosticos-parley' ) ) {
			return 'summary_large_image';
		}
		return $card;
	}

	public static function filter_social_image_width( $width ) {
		if ( null !== self::get_requested_parley_card_meta() ) {
			return '1200';
		}
		if ( is_singular( 'post' ) && '' !== (string) get_post_meta( (int) get_the_ID(), '_sbp_social_card_image', true ) ) {
			return '1200';
		}
		return $width;
	}

	public static function filter_social_image_height( $height ) {
		if ( null !== self::get_requested_parley_card_meta() ) {
			return '630';
		}
		if ( is_singular( 'post' ) && '' !== (string) get_post_meta( (int) get_the_ID(), '_sbp_social_card_image', true ) ) {
			return '630';
		}
		return $height;
	}

	public static function filter_social_image_type( $type ) {
		if ( null !== self::get_requested_parley_card_meta() ) {
			return 'image/jpeg';
		}
		if ( is_singular( 'post' ) && '' !== (string) get_post_meta( (int) get_the_ID(), '_sbp_social_card_image', true ) ) {
			return 'image/jpeg';
		}
		return $type;
	}

	public static function get_post_image_url( int $post_id ): string {
		$local = trim( (string) get_post_meta( $post_id, '_sbp_social_card_image', true ) );
		if ( '' !== $local && preg_match( '#^https?://#i', $local ) ) {
			return $local;
		}
		$ext = trim( (string) get_post_meta( $post_id, '_sbp_external_image', true ) );
		if ( '' !== $ext && preg_match( '#^https?://#i', $ext ) ) {
			return $ext;
		}
		$thumb = get_the_post_thumbnail_url( $post_id, 'large' );
		if ( is_string( $thumb ) && '' !== $thumb && preg_match( '#^https?://#i', $thumb ) ) {
			return $thumb;
		}
		return '';
	}

	/**
	 * Descarga y convierte la imagen de la noticia a JPEG 1200x630 alojado directamente en
	 * sportsbetparlay.com/wp-content/uploads/sbp-social/ para que Twitterbot (X) y Meta
	 * SIEMPRE carguen la foto grande sin bloqueos de hotlink ni rechazo de WebP.
	 */
	public static function ensure_local_social_image( int $post_id ): string {
		$existing = trim( (string) get_post_meta( $post_id, '_sbp_social_card_image', true ) );
		$uploads  = wp_upload_dir();
		$dir      = trailingslashit( $uploads['basedir'] ) . 'sbp-social';
		$base_url = trailingslashit( $uploads['baseurl'] ) . 'sbp-social';
		$file     = $dir . '/card-' . $post_id . '.jpg';
		$file_url = $base_url . '/card-' . $post_id . '.jpg';

		if ( '' !== $existing && file_exists( $file ) && filesize( $file ) > 5000 ) {
			return $file_url;
		}

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$src_url = trim( (string) get_post_meta( $post_id, '_sbp_external_image', true ) );
		if ( '' === $src_url ) {
			$thumb = get_the_post_thumbnail_url( $post_id, 'large' );
			if ( is_string( $thumb ) ) {
				$src_url = trim( $thumb );
			}
		}

		$raw_bytes = '';
		if ( '' !== $src_url && preg_match( '#^https?://#i', $src_url ) ) {
			$resp = wp_remote_get(
				$src_url,
				array(
					'timeout'     => 15,
					'redirection' => 5,
					'headers'     => array(
						'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
						'Accept'     => 'image/jpeg,image/png,image/webp,image/*,*/*;q=0.8',
					),
				)
			);
			if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
				$raw_bytes = (string) wp_remote_retrieve_body( $resp );
			}
		}

		$saved = false;
		if ( '' !== $raw_bytes && strlen( $raw_bytes ) > 2000 && function_exists( 'imagecreatefromstring' ) ) {
			$im = @imagecreatefromstring( $raw_bytes );
			if ( false !== $im ) {
				$sw     = imagesx( $im );
				$sh     = imagesy( $im );
				$tw     = 1200;
				$th     = 630;
				$target = imagecreatetruecolor( $tw, $th );
				$white  = imagecolorallocate( $target, 15, 23, 42 );
				imagefill( $target, 0, 0, $white );

				// Center-crop cover a 1200x630 exacto (relación 1.91:1 ideal para X summary_large_image).
				$src_ratio = $sw / max( 1, $sh );
				$dst_ratio = $tw / $th;
				if ( $src_ratio > $dst_ratio ) {
					$crop_h = $sh;
					$crop_w = (int) round( $sh * $dst_ratio );
					$crop_x = (int) round( ( $sw - $crop_w ) / 2 );
					$crop_y = 0;
				} else {
					$crop_w = $sw;
					$crop_h = (int) round( $sw / $dst_ratio );
					$crop_x = 0;
					$crop_y = (int) round( ( $sh - $crop_h ) / 3 ); // Encuadre ligeramente superior para rostros.
				}

				imagecopyresampled( $target, $im, 0, 0, $crop_x, $crop_y, $tw, $th, max( 1, $crop_w ), max( 1, $crop_h ) );
				$saved = (bool) @imagejpeg( $target, $file, 88 );
				imagedestroy( $target );
				imagedestroy( $im );
			}
		}

		// Respaldo garantizado: foto editorial local según deporte si el CDN externo bloqueó la descarga.
		if ( ! $saved || ! file_exists( $file ) || filesize( $file ) < 5000 ) {
			$terms    = wp_get_object_terms( $post_id, 'deporte' );
			$slug     = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? (string) $terms[0]->slug : 'futbol';
			$img_map  = array(
				'beisbol'    => 'hero-beisbol.jpg',
				'baloncesto' => 'hero-baloncesto.jpg',
				'formula-1'  => 'hero-f1.jpg',
				'tenis'      => 'hero-tenis.jpg',
				'boxeo'      => 'hero-combate.jpg',
				'mma-ufc'    => 'hero-combate.jpg',
				'hipica'     => 'hero-hipica.jpg',
			);
			$fallback = get_template_directory() . '/assets/images/' . ( $img_map[ $slug ] ?? 'hero-futbol.jpg' );
			if ( file_exists( $fallback ) ) {
				@copy( $fallback, $file );
				$saved = file_exists( $file ) && filesize( $file ) > 5000;
			}
		}

		if ( $saved ) {
			update_post_meta( $post_id, '_sbp_social_card_image', esc_url_raw( $file_url ) );
			// Purgar caché de LiteSpeed para este post ANTES de tuitear, para que Twitterbot vea la foto al instante.
			do_action( 'litespeed_purge_post', $post_id );
			return $file_url;
		}

		return $src_url;
	}

	public static function get_oauth2_redirect_uri(): string {
		return admin_url( 'admin-post.php?action=sbp_x_oauth_callback' );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$defaults = array(
			'x_enabled'            => false,
			// OAuth 2.0 PKCE (recomendado para publicar en @SportsbetOficia usando el saldo de console.x.com)
			'x_client_id'          => '',
			'x_client_secret'      => '',
			'x_oauth2_access'      => '',
			'x_oauth2_refresh'     => '',
			'x_oauth2_expires_at'  => 0,
			'x_connected_username' => '',
			// OAuth 1.0a (alternativo para cuenta propia de la App)
			'x_api_key'            => '',
			'x_api_secret'         => '',
			'x_access_token'       => '',
			'x_access_secret'      => '',
			'x_daily_limit'        => 15,
			'x_min_interval_min'   => 60,
			'x_last_post_ts'       => 0,

			'ig_enabled'           => false,
			'ig_account_id'        => '',
			'ig_access_token'      => '',
			'ig_daily_limit'       => 8,
			'ig_min_interval_min'  => 120,
			'ig_last_post_ts'      => 0,

			// Agente Especialista en Redes Sociales (analiza, puntúa 0-100 y autoriza solo noticias destacadas)
			'agent_enabled'        => true,
			'agent_min_score'      => 40,

			// Segunda cuenta X OAuth 2.0: @ElArrejuntao (usa el mismo Client ID/Secret y saldo de console.x.com)
			'ar_enabled'            => false,
			'ar_oauth2_access'      => '',
			'ar_oauth2_refresh'     => '',
			'ar_oauth2_expires_at'  => 0,
			'ar_connected_username' => '',

			// Pronósticos para Parley y Promociones (6 al día con diseño e imagen rotativa única)
			'parley_enabled'          => true,
			'parley_daily_limit'      => 6,
			'parley_min_interval_min' => 180,
			'parley_last_post_ts'     => 0,

			'allowed_sports'       => array(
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
	 * Inicia flujo oficial OAuth 2.0 PKCE de X para autorizar @SportsbetOficia usando tu App con saldo.
	 */
	public static function handle_x_oauth_start(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_x_oauth_start_nonce' );

		$cfg       = self::get_settings();
		$client_id = trim( (string) $cfg['x_client_id'] );
		if ( '' === $client_id ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_err' => rawurlencode( 'Primero guarda el Client ID y Client Secret de tu App de X.' ) ), admin_url( 'admin.php' ) ) );
			exit;
		}

		$slot      = sanitize_key( (string) ( $_POST['account_slot'] ?? 'main' ) );
		if ( 'arrejuntao' !== $slot ) {
			$slot = 'main';
		}

		$state     = bin2hex( random_bytes( 16 ) );
		$verifier  = rtrim( strtr( base64_encode( random_bytes( 48 ) ), '+/', '-_' ), '=' );
		$challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );

		set_transient(
			'sbp_x_oauth_state_' . get_current_user_id(),
			array(
				'state'    => $state,
				'verifier' => $verifier,
				'slot'     => $slot,
			),
			600
		);

		$scopes = 'arrejuntao' === $slot
			? 'tweet.read tweet.write media.write users.read offline.access'
			: 'tweet.read tweet.write users.read offline.access';

		$auth_url = add_query_arg(
			array(
				'response_type'         => 'code',
				'client_id'             => $client_id,
				'redirect_uri'          => self::get_oauth2_redirect_uri(),
				'scope'                 => $scopes,
				'state'                 => $state,
				'code_challenge'        => $challenge,
				'code_challenge_method' => 'S256',
			),
			'https://x.com/i/oauth2/authorize'
		);

		wp_redirect( $auth_url );
		exit;
	}

	/**
	 * Recibe el código OAuth 2.0 de X, obtiene Access + Refresh Token y consulta el @username conectado.
	 */
	public static function handle_x_oauth_callback(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}

		$code  = sanitize_text_field( wp_unslash( (string) ( $_GET['code'] ?? '' ) ) );
		$state = sanitize_text_field( wp_unslash( (string) ( $_GET['state'] ?? '' ) ) );
		$saved = get_transient( 'sbp_x_oauth_state_' . get_current_user_id() );
		delete_transient( 'sbp_x_oauth_state_' . get_current_user_id() );

		if ( '' === $code || ! is_array( $saved ) || ! hash_equals( (string) ( $saved['state'] ?? '' ), $state ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_err' => rawurlencode( 'Autorización cancelada o estado OAuth inválido. Inténtalo de nuevo.' ) ), admin_url( 'admin.php' ) ) );
			exit;
		}

		$cfg           = self::get_settings();
		$client_id     = trim( (string) $cfg['x_client_id'] );
		$client_secret = trim( (string) $cfg['x_client_secret'] );

		$headers = array( 'Content-Type' => 'application/x-www-form-urlencoded' );
		if ( '' !== $client_secret ) {
			$headers['Authorization'] = 'Basic ' . base64_encode( $client_id . ':' . $client_secret );
		}

		$resp = wp_remote_post(
			'https://api.x.com/2/oauth2/token',
			array(
				'timeout' => 15,
				'headers' => $headers,
				'body'    => array(
					'code'          => $code,
					'grant_type'    => 'authorization_code',
					'client_id'     => $client_id,
					'redirect_uri'  => self::get_oauth2_redirect_uri(),
					'code_verifier' => (string) $saved['verifier'],
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_err' => rawurlencode( $resp->get_error_message() ) ), admin_url( 'admin.php' ) ) );
			exit;
		}

		$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( empty( $json['access_token'] ) ) {
			$err = (string) ( $json['error_description'] ?? $json['error'] ?? wp_remote_retrieve_body( $resp ) );
			wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_err' => rawurlencode( 'Error X Token: ' . substr( $err, 0, 180 ) ) ), admin_url( 'admin.php' ) ) );
			exit;
		}

		$access_token  = (string) $json['access_token'];
		$refresh_token = (string) ( $json['refresh_token'] ?? '' );
		$expires_in    = (int) ( $json['expires_in'] ?? 7200 );

		// Consultar usuario conectado (@SportsbetOficia).
		$username = '';
		$me_resp  = wp_remote_get(
			'https://api.x.com/2/users/me',
			array(
				'timeout' => 10,
				'headers' => array( 'Authorization' => 'Bearer ' . $access_token ),
			)
		);
		if ( ! is_wp_error( $me_resp ) && 200 === (int) wp_remote_retrieve_response_code( $me_resp ) ) {
			$me_json  = json_decode( (string) wp_remote_retrieve_body( $me_resp ), true );
			$username = (string) ( $me_json['data']['username'] ?? '' );
		}

		$slot = (string) ( $saved['slot'] ?? 'main' );
		if ( 'arrejuntao' === $slot ) {
			$cfg['ar_oauth2_access']      = $access_token;
			$cfg['ar_oauth2_refresh']     = $refresh_token ?: $cfg['ar_oauth2_refresh'];
			$cfg['ar_oauth2_expires_at']  = time() + max( 300, $expires_in - 120 );
			$cfg['ar_connected_username'] = $username;
			$cfg['ar_enabled']            = true;
		} else {
			$cfg['x_oauth2_access']      = $access_token;
			$cfg['x_oauth2_refresh']     = $refresh_token ?: $cfg['x_oauth2_refresh'];
			$cfg['x_oauth2_expires_at']  = time() + max( 300, $expires_in - 120 );
			$cfg['x_connected_username'] = $username;
			$cfg['x_enabled']            = true;
		}
		update_option( self::OPTION_KEY, $cfg, false );

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_connected' => $username ?: 'ok' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Renueva automáticamente el Access Token OAuth 2.0 de X usando el Refresh Token guardado.
	 * Soporta tanto la cuenta principal ('x' = @SportsbetOficia) como la secundaria ('ar' = @ElArrejuntao).
	 *
	 * @param array<string, mixed> $cfg
	 * @param string               $prefix 'x' o 'ar'.
	 * @return string Token vigente o '' si falla.
	 */
	private static function get_valid_oauth2_token( array &$cfg, string $prefix = 'x' ): string {
		$k_acc   = $prefix . '_oauth2_access';
		$k_ref   = $prefix . '_oauth2_refresh';
		$k_exp   = $prefix . '_oauth2_expires_at';
		$access  = trim( (string) ( $cfg[ $k_acc ] ?? '' ) );
		$refresh = trim( (string) ( $cfg[ $k_ref ] ?? '' ) );
		$exp     = (int) ( $cfg[ $k_exp ] ?? 0 );

		if ( '' !== $access && time() < $exp ) {
			return $access;
		}

		if ( '' === $refresh || '' === trim( (string) ( $cfg['x_client_id'] ?? '' ) ) ) {
			return $access;
		}

		$client_id     = trim( (string) $cfg['x_client_id'] );
		$client_secret = trim( (string) ( $cfg['x_client_secret'] ?? '' ) );
		$headers       = array( 'Content-Type' => 'application/x-www-form-urlencoded' );
		if ( '' !== $client_secret ) {
			$headers['Authorization'] = 'Basic ' . base64_encode( $client_id . ':' . $client_secret );
		}

		$resp = wp_remote_post(
			'https://api.x.com/2/oauth2/token',
			array(
				'timeout' => 15,
				'headers' => $headers,
				'body'    => array(
					'refresh_token' => $refresh,
					'grant_type'    => 'refresh_token',
					'client_id'     => $client_id,
				),
			)
		);

		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			return $access;
		}

		$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( ! empty( $json['access_token'] ) ) {
			$cfg[ $k_acc ] = (string) $json['access_token'];
			$cfg[ $k_ref ] = (string) ( $json['refresh_token'] ?? $refresh );
			$cfg[ $k_exp ] = time() + max( 300, (int) ( $json['expires_in'] ?? 7200 ) - 120 );
			update_option( self::OPTION_KEY, $cfg, false );
			return $cfg[ $k_acc ];
		}

		return $access;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function run_scheduled_cycle( bool $force_x = false, bool $force_ig = false ): array {
		$cfg = self::get_settings();
		$out = array( 'x' => 'skipped', 'ig' => 'skipped' );

		if ( $force_x || ! empty( $cfg['x_enabled'] ) ) {
			$can_x = $force_x || (
				self::count_today_posts( 'x' ) < max( 1, (int) $cfg['x_daily_limit'] ) &&
				( time() - (int) $cfg['x_last_post_ts'] ) >= ( max( 5, (int) $cfg['x_min_interval_min'] ) * 60 )
			);
			if ( $can_x ) {
				$post = self::pick_next_post( '_sbp_posted_x', (array) $cfg['allowed_sports'], false );
				$out['x'] = $post ? self::publish_to_x( $post, $cfg ) : 'no_pending_posts';
			}
		}

		if ( $force_ig || ! empty( $cfg['ig_enabled'] ) ) {
			$can_ig = $force_ig || (
				self::count_today_posts( 'instagram' ) < max( 1, (int) $cfg['ig_daily_limit'] ) &&
				( time() - (int) $cfg['ig_last_post_ts'] ) >= ( max( 10, (int) $cfg['ig_min_interval_min'] ) * 60 )
			);
			if ( $can_ig ) {
				$post = self::pick_next_post( '_sbp_posted_ig', (array) $cfg['allowed_sports'], true );
				$out['ig'] = $post ? self::publish_to_instagram( $post, $cfg ) : 'no_pending_posts';
			}
		}

		if ( ! empty( $cfg['ar_enabled'] ) && '' !== trim( (string) ( $cfg['ar_oauth2_access'] ?? '' ) ) ) {
			$out['arrejuntao'] = self::run_arrejuntao_cycle( $cfg );
		}

		// Pronósticos para Parley y Promociones (6 al día, imagen siempre distinta)
		if ( ! empty( $cfg['parley_enabled'] ) && ! empty( $cfg['x_enabled'] ) ) {
			$can_parley = (
				self::count_today_posts( 'x_parley' ) < max( 1, (int) $cfg['parley_daily_limit'] ) &&
				( time() - (int) $cfg['parley_last_post_ts'] ) >= ( max( 15, (int) $cfg['parley_min_interval_min'] ) * 60 )
			);
			if ( $can_parley ) {
				$out['parley'] = self::publish_next_parley_promo( $cfg );
			}
		}

		return $out;
	}

	/**
	 * Publica 1 Pronóstico/Promoción para Parley en X (@SportsbetOficia) generando siempre
	 * una tarjeta visual 1200x630 NUEVA (foto de fondo distinta + paleta rotativa + URL única ?pick=...).
	 *
	 * @param array<string, mixed> $cfg
	 * @return array<string, mixed>
	 */
	public static function publish_next_parley_promo( array $cfg ): array {
		$token = self::get_valid_oauth2_token( $cfg, 'x' );
		if ( '' === $token ) {
			$err = 'Conecta @SportsbetOficia por OAuth 2.0 para publicar pronósticos.';
			self::append_log( 'x_parley', 0, 'Pronóstico Parley', 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$today_key = wp_date( 'Ymd' );
		$slot_num  = ( self::count_today_posts( 'x_parley' ) % 6 ) + 1;
		$cards     = self::get_daily_parley_cards( $today_key );
		$card      = $cards[ ( $slot_num - 1 ) % count( $cards ) ];

		$pick_key = strtolower( $today_key . 's' . $slot_num . substr( bin2hex( random_bytes( 2 ) ), 0, 3 ) );
		$img_url  = self::generate_unique_parley_card_image( $card, $slot_num, $pick_key );

		$pick_url = add_query_arg( array( 'pick' => $pick_key ), home_url( '/pronosticos-parley/' ) );

		// Guardar metadatos de OpenGraph/Twitter para esta URL única (?pick=...) para que X nunca repita imagen cacheada.
		$meta_map = get_option( 'sbp_parley_card_meta', array() );
		if ( ! is_array( $meta_map ) ) {
			$meta_map = array();
		}
		$meta_map[ $pick_key ] = array(
			'image' => $img_url,
			'title' => $card['kicker'] . ': ' . $card['match'] . ' — Sportsbet Parlay',
			'desc'  => $card['pick'] . ' (Cuota ' . $card['odds'] . ' · Confianza ' . $card['confidence'] . '%)',
		);
		update_option( 'sbp_parley_card_meta', array_slice( $meta_map, -40, null, true ), false );

		// Purgar caché de la página /pronosticos-parley/ antes de tuitear.
		$parley_page = get_page_by_path( 'pronosticos-parley' );
		if ( $parley_page instanceof WP_Post ) {
			do_action( 'litespeed_purge_post', (int) $parley_page->ID );
		}

		$text = implode(
			"\n",
			array(
				$card['kicker'] . ' — ' . $card['league'],
				$card['match'],
				'Pick: ' . $card['pick'] . ' (Cuota ' . $card['odds'] . ' · Confianza ' . $card['confidence'] . '%)',
				'',
				'Arma y calcula tu Parley en vivo aquí:',
				$card['hashtags'] . ' #Parley #Pronósticos #SportsbetParlay',
				$pick_url,
			)
		);

		$resp = wp_remote_post(
			'https://api.x.com/2/tweets',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'text' => $text ) ),
			)
		);

		if ( is_wp_error( $resp ) ) {
			$msg = $resp->get_error_message();
			self::append_log( 'x_parley', 0, $card['match'], 'error', '', $msg );
			return array( 'ok' => false, 'error' => $msg );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = (string) wp_remote_retrieve_body( $resp );
		$json = json_decode( $body, true );

		if ( ( 200 === $code || 201 === $code ) && ! empty( $json['data']['id'] ) ) {
			$tweet_id  = (string) $json['data']['id'];
			$tweet_url = 'https://x.com/i/web/status/' . $tweet_id;

			$cfg['parley_last_post_ts'] = time();
			update_option( self::OPTION_KEY, $cfg, false );

			self::append_log( 'x_parley', 0, $card['kicker'] . ': ' . $card['match'], 'published', $tweet_url, 'Tarjeta única #' . $slot_num . '/6 · Cuota ' . $card['odds'] );
			return array(
				'ok'        => true,
				'tweet_id'  => $tweet_id,
				'tweet_url' => $tweet_url,
				'image_url' => $img_url,
				'pick_url'  => $pick_url,
			);
		}

		$detail = (string) ( $json['detail'] ?? $json['title'] ?? $body );
		self::append_log( 'x_parley', 0, $card['match'], 'error', '', "HTTP {$code}: " . substr( $detail, 0, 220 ) );
		return array( 'ok' => false, 'status' => $code, 'error' => $detail );
	}

	/**
	 * Devuelve 6 tarjetas distintas de Pronósticos y Promociones que rotan cada día
	 * y combinan partidos en vivo del portal con picks multi-deporte.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function get_daily_parley_cards( string $date_seed ): array {
		$day_offset = (int) $date_seed % 6;

		$pool = array(
			array(
				'kicker'     => 'PICK ESTELAR DEL DÍA',
				'league'     => 'Fútbol Europeo · LaLiga / Champions',
				'match'      => 'Real Madrid vs FC Barcelona',
				'pick'       => 'Ambos Equipos Anotan (Sí) + Más de 2.5 Goles',
				'odds'       => '1.82',
				'confidence' => '88',
				'sport_slug' => 'futbol',
				'hashtags'   => '#Fútbol #LaLiga #ChampionsLeague',
			),
			array(
				'kicker'     => 'PARLEY COMBINADO DE AMÉRICA',
				'league'     => 'Liga MX · Fútbol Mexicano',
				'match'      => 'Club América vs Tigres UANL',
				'pick'       => 'América Gana o Empate (1X) + Over 1.5 Goles',
				'odds'       => '1.68',
				'confidence' => '84',
				'sport_slug' => 'futbol-mexicano',
				'hashtags'   => '#LigaMX #FútbolMexicano',
			),
			array(
				'kicker'     => 'PRONÓSTICO DE BÉISBOL PRO',
				'league'     => 'MLB / LVBP Béisbol',
				'match'      => 'LA Dodgers vs Atlanta Braves',
				'pick'       => 'Alta de 8.5 Carreras (Over 8.5)',
				'odds'       => '1.91',
				'confidence' => '82',
				'sport_slug' => 'beisbol',
				'hashtags'   => '#Béisbol #MLB #LVBP',
			),
			array(
				'kicker'     => 'ANÁLISIS NBA EN VIVO',
				'league'     => 'NBA Baloncesto',
				'match'      => 'Boston Celtics vs LA Lakers',
				'pick'       => 'Boston Celtics Hándicap -3.5 Puntos',
				'odds'       => '1.87',
				'confidence' => '81',
				'sport_slug' => 'baloncesto',
				'hashtags'   => '#NBA #Baloncesto',
			),
			array(
				'kicker'     => 'FÚTBOL SUDAMERICANO VIP',
				'league'     => 'Liga Profesional Argentina & Libertadores',
				'match'      => 'River Plate vs Racing Club',
				'pick'       => 'Más de 1.5 Goles + River Sin Empate',
				'odds'       => '1.74',
				'confidence' => '85',
				'sport_slug' => 'futbol-argentino',
				'hashtags'   => '#FútbolArgentino #Libertadores',
			),
			array(
				'kicker'     => 'COMBO PARLEY + MOTOR & COMBATE',
				'league'     => 'Fórmula 1 · Tenis ATP · UFC',
				'match'      => 'Especial Fin de Semana — Cuota Combinada',
				'pick'       => 'Verstappen Top 3 + Alcaraz Gana + Over 1.5 Goles',
				'odds'       => '2.65',
				'confidence' => '80',
				'sport_slug' => 'formula-1',
				'hashtags'   => '#F1 #Tenis #UFC',
			),
		);

		// Enriquecer con partidos reales en vivo del portal si existen.
		if ( class_exists( 'SBP_Live_Feed' ) ) {
			$live = SBP_Live_Feed::get_matches();
			if ( is_array( $live ) && count( $live ) >= 2 ) {
				foreach ( array_slice( $live, 0, 2 ) as $idx => $m ) {
					$home = trim( (string) ( $m['home'] ?? '' ) );
					$away = trim( (string) ( $m['away'] ?? '' ) );
					if ( '' !== $home && '' !== $away && isset( $pool[ $idx ] ) ) {
						$pool[ $idx ]['match']  = $home . ' vs ' . $away;
						$pool[ $idx ]['league'] = (string) ( $m['league'] ?? $pool[ $idx ]['league'] );
					}
				}
			}
		}

		// Rotar el orden según el día del mes para variar cada jornada.
		$rotated = array();
		$total   = count( $pool );
		for ( $i = 0; $i < $total; $i++ ) {
			$rotated[] = $pool[ ( $i + $day_offset ) % $total ];
		}
		return $rotated;
	}

	/**
	 * Genera una tarjeta visual broadcast 1200x630 JPEG siempre diferente (foto de fondo nunca repetida
	 * consecutivamente + 6 paletas de colores distintas + logo Sportsbet Parlay + cuota y barra de confianza).
	 *
	 * @param array<string, string> $card
	 */
	public static function generate_unique_parley_card_image( array $card, int $slot_num, string $pick_key ): string {
		$uploads  = wp_upload_dir();
		$dir      = trailingslashit( $uploads['basedir'] ) . 'sbp-social';
		$base_url = trailingslashit( $uploads['baseurl'] ) . 'sbp-social';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$file     = $dir . '/parley-' . $pick_key . '.jpg';
		$file_url = $base_url . '/parley-' . $pick_key . '.jpg';

		// Construir banco amplio de fondos (fotos editoriales locales + últimas fotos HD de noticias del deporte).
		$theme_dir = get_template_directory() . '/assets/images/';
		$bg_pool   = array(
			$theme_dir . 'hero-futbol.jpg',
			$theme_dir . 'hero-vinotinto.jpg',
			$theme_dir . 'hero-beisbol.jpg',
			$theme_dir . 'hero-baloncesto.jpg',
			$theme_dir . 'hero-f1.jpg',
			$theme_dir . 'hero-tenis.jpg',
			$theme_dir . 'hero-combate.jpg',
			$theme_dir . 'hero-hipica.jpg',
		);

		// Añadir hasta 10 fotos reales recientes del portal (para que la variedad sea prácticamente infinita).
		$recent_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array(
					array(
						'key'     => '_sbp_external_image',
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);
		foreach ( $recent_posts as $rp ) {
			$u = trim( (string) get_post_meta( (int) $rp->ID, '_sbp_external_image', true ) );
			if ( '' !== $u && preg_match( '#^https?://#i', $u ) ) {
				$bg_pool[] = $u;
			}
		}

		// Elegir un fondo que NO esté en los últimos 10 usados.
		$used = get_option( 'sbp_parley_used_bgs', array() );
		if ( ! is_array( $used ) ) {
			$used = array();
		}
		$fresh_candidates = array_values( array_diff( $bg_pool, $used ) );
		if ( empty( $fresh_candidates ) ) {
			$used             = array();
			$fresh_candidates = $bg_pool;
		}
		$chosen_bg = $fresh_candidates[ array_rand( $fresh_candidates ) ];
		$used[]    = $chosen_bg;
		update_option( 'sbp_parley_used_bgs', array_slice( $used, -10 ), false );

		$w  = 1200;
		$h  = 630;
		$im = imagecreatetruecolor( $w, $h );

		// 6 paletas visuales broadcast distintas para los 6 envíos diarios.
		$palettes = array(
			array( 'accent' => array( 16, 185, 129 ), 'bg1' => array( 10, 22, 36 ), 'bg2' => array( 12, 48, 42 ) ),   // Esmeralda
			array( 'accent' => array( 245, 158, 11 ), 'bg1' => array( 24, 16, 12 ), 'bg2' => array( 52, 32, 14 ) ),   // Dorado Champions
			array( 'accent' => array( 225, 29, 72 ),  'bg1' => array( 28, 12, 24 ), 'bg2' => array( 62, 16, 36 ) ),   // Carmesí En Vivo
			array( 'accent' => array( 6, 182, 212 ),  'bg1' => array( 10, 20, 42 ), 'bg2' => array( 14, 46, 68 ) ),   // Cian Pro
			array( 'accent' => array( 200, 29, 119 ), 'bg1' => array( 26, 12, 42 ), 'bg2' => array( 58, 18, 56 ) ),   // Magenta Sportsbet
			array( 'accent' => array( 249, 115, 22 ), 'bg1' => array( 24, 16, 20 ), 'bg2' => array( 58, 28, 14 ) ),   // Naranja Nocturno
		);
		$pal = $palettes[ ( max( 1, $slot_num ) - 1 ) % count( $palettes ) ];

		// Pintar degradado base.
		for ( $y = 0; $y < $h; $y++ ) {
			$r = (int) round( $pal['bg1'][0] + ( ( $pal['bg2'][0] - $pal['bg1'][0] ) * $y / $h ) );
			$g = (int) round( $pal['bg1'][1] + ( ( $pal['bg2'][1] - $pal['bg1'][1] ) * $y / $h ) );
			$b = (int) round( $pal['bg1'][2] + ( ( $pal['bg2'][2] - $pal['bg1'][2] ) * $y / $h ) );
			imageline( $im, 0, $y, $w, $y, imagecolorallocate( $im, $r, $g, $b ) );
		}

		// Cargar y componer la foto deportiva única a la derecha/fondo con scrim oscuro elegante.
		$bg_bytes = '';
		if ( 0 === strpos( $chosen_bg, 'http' ) ) {
			$resp = wp_remote_get(
				$chosen_bg,
				array(
					'timeout' => 10,
					'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36' ),
				)
			);
			if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
				$bg_bytes = (string) wp_remote_retrieve_body( $resp );
			}
		} elseif ( file_exists( $chosen_bg ) ) {
			$bg_bytes = (string) @file_get_contents( $chosen_bg );
		}

		if ( '' !== $bg_bytes && strlen( $bg_bytes ) > 2000 ) {
			$bg_im = @imagecreatefromstring( $bg_bytes );
			if ( false !== $bg_im ) {
				$sw        = imagesx( $bg_im );
				$sh        = imagesy( $bg_im );
				$src_ratio = $sw / max( 1, $sh );
				$dst_ratio = $w / $h;
				if ( $src_ratio > $dst_ratio ) {
					$ch = $sh;
					$cw = (int) round( $sh * $dst_ratio );
					$cx = (int) round( ( $sw - $cw ) / 2 );
					$cy = 0;
				} else {
					$cw = $sw;
					$ch = (int) round( $sw / $dst_ratio );
					$cx = 0;
					$cy = (int) round( ( $sh - $ch ) / 3 );
				}
				imagecopyresampled( $im, $bg_im, 0, 0, $cx, $cy, $w, $h, max( 1, $cw ), max( 1, $ch ) );
				imagedestroy( $bg_im );

				// Scrim degradado izquierdo-derecho para lectura perfecta del pronóstico sobre la foto real.
				imagealphablending( $im, true );
				for ( $x = 0; $x < $w; $x++ ) {
					$alpha = $x < 720 ? 18 : (int) round( 18 + ( ( $x - 720 ) / 480 ) * 62 );
					$scrim = imagecolorallocatealpha( $im, $pal['bg1'][0], $pal['bg1'][1], $pal['bg1'][2], min( 95, $alpha ) );
					imageline( $im, $x, 0, $x, $h, $scrim );
				}
			}
		}

		$accent     = imagecolorallocate( $im, $pal['accent'][0], $pal['accent'][1], $pal['accent'][2] );
		$white      = imagecolorallocate( $im, 255, 255, 255 );
		$muted      = imagecolorallocate( $im, 203, 213, 225 );
		$dark_panel = imagecolorallocatealpha( $im, 15, 23, 42, 22 );

		// Barra superior de acento y marco limpio.
		imagefilledrectangle( $im, 0, 0, $w, 10, $accent );
		imagefilledrectangle( $im, 0, $h - 10, $w, $h, $accent );

		// Logo oficial de Sportsbet Parlay arriba a la derecha.
		$logo_file = $theme_dir . 'logo-sportsbet-official.jpg';
		if ( file_exists( $logo_file ) ) {
			$lim = @imagecreatefromjpeg( $logo_file );
			if ( false !== $lim ) {
				imagecopyresampled( $im, $lim, $w - 235, 34, 0, 0, 195, 58, imagesx( $lim ), imagesy( $lim ) );
				imagedestroy( $lim );
			}
		}

		$font_bold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
		$font_reg  = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
		$has_ttf   = function_exists( 'imagettftext' ) && file_exists( $font_bold );
		$draw_txt  = static function ( $size, $x, $y, $color, $text, $bold = true ) use ( $im, $has_ttf, $font_bold, $font_reg ) {
			if ( $has_ttf ) {
				imagettftext( $im, $size, 0, $x, $y, $color, $bold ? $font_bold : $font_reg, $text );
			} else {
				imagestring( $im, 5, $x, max( 0, $y - 16 ), $text, $color );
			}
		};

		// Pastilla Kicker superior izquierda.
		imagefilledrectangle( $im, 56, 44, 520, 92, $accent );
		$draw_txt( 18, 74, 75, $white, $card['kicker'] );

		// Liga + Fecha.
		$draw_txt( 18, 56, 134, $muted, strtoupper( $card['league'] ) . '  ·  ' . strtoupper( wp_date( 'd M Y' ) ), false );

		// Partido principal (grande y nítido).
		$draw_txt( 38, 56, 206, $white, mb_substr( $card['match'], 0, 38 ) );

		// Caja del Pick Recomendado.
		imagefilledrectangle( $im, 56, 245, 860, 395, $dark_panel );
		imagerectangle( $im, 56, 245, 860, 395, $accent );
		$draw_txt( 15, 82, 286, $accent, 'PICK RECOMENDADO PARA PARLEY' );
		$draw_txt( 24, 82, 345, $white, mb_substr( $card['pick'], 0, 48 ) );

		// Insignias de Cuota y Confianza.
		imagefilledrectangle( $im, 56, 425, 340, 520, $accent );
		$draw_txt( 14, 80, 456, $white, 'CUOTA ESTIMADA' );
		$draw_txt( 34, 80, 502, $white, $card['odds'] );

		imagefilledrectangle( $im, 365, 425, 690, 520, $dark_panel );
		imagerectangle( $im, 365, 425, 690, 520, $accent );
		$draw_txt( 14, 390, 456, $muted, 'NIVEL DE CONFIANZA' );
		$draw_txt( 34, 390, 502, $accent, $card['confidence'] . '%' );

		// Pie con CTA.
		$draw_txt( 17, 56, 578, $white, 'Simula tu Parley gratis en:  sportsbetparlay.com/pronosticos-parley', false );

		@imagejpeg( $im, $file, 90 );
		imagedestroy( $im );

		return $file_url;
	}

	/**
	 * Publica automáticamente en @ElArrejuntao los sorteos oficiales de hoy que aún no se hayan tuiteado.
	 *
	 * @param array<string, mixed> $cfg
	 * @return array<int, array<string, mixed>>
	 */
	public static function run_arrejuntao_cycle( array $cfg ): array {
		if ( ! class_exists( 'SBP_Lottery_CPT' ) ) {
			return array();
		}

		$data      = SBP_Lottery_CPT::get_official_arrejuntao_results();
		$published = get_option( 'sbp_ar_published_draws', array() );
		if ( ! is_array( $published ) ) {
			$published = array();
		}

		$results = array();
		foreach ( (array) ( $data['slots'] ?? array() ) as $slot ) {
			if ( empty( $slot['published'] ) || '' === trim( (string) ( $slot['draw_number'] ?? '' ) ) ) {
				continue;
			}
			$key = (string) $slot['draw_date'] . '_' . (string) $slot['draw_number'];
			if ( isset( $published[ $key ] ) ) {
				continue;
			}
			$results[] = self::publish_arrejuntao_draw( $slot, $cfg );
		}

		return $results;
	}

	/**
	 * Genera tarjeta gráfica oficial 1200x630 de El Arrejuntao con logo y animalito, la sube a X API v2
	 * y publica los resultados del sorteo en @ElArrejuntao usando el saldo de console.x.com.
	 *
	 * @param array<string, mixed> $slot
	 * @param array<string, mixed> $cfg
	 * @return array<string, mixed>
	 */
	public static function publish_arrejuntao_draw( array $slot, array $cfg ): array {
		$token = self::get_valid_oauth2_token( $cfg, 'ar' );
		if ( '' === $token ) {
			$err = 'Primero autoriza @ElArrejuntao con X (OAuth 2.0) en el botón de abajo.';
			self::append_log( 'x_arrejuntao', 0, 'Sorteo El Arrejuntao #' . ( $slot['draw_number'] ?? '' ), 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$num   = (string) ( $slot['draw_number'] ?? '' );
		$time  = (string) ( $slot['draw_time'] ?? '' );
		$date  = (string) ( $slot['draw_date'] ?? '' );
		$ta    = (string) ( $slot['triple_a'] ?? '---' );
		$tb    = (string) ( $slot['triple_b'] ?? '---' );
		$ts_n  = (string) ( $slot['triple_signo']['number'] ?? '---' );
		$ts_c  = (string) ( $slot['triple_signo']['code'] ?? '' );
		$arr   = (string) ( $slot['el_arrimao'] ?? '---' );
		$peg   = (string) ( $slot['el_pegadito'] ?? '---' );
		$an_n  = (string) ( $slot['animalito']['number'] ?? '' );
		$an_nm = (string) ( $slot['animalito']['name'] ?? '' );

		$lines = array(
			"Resultados Oficiales El Arrejuntao 🍀",
			"Sorteo N° {$num} — {$time} ({$date})",
			'',
			"Triple A: {$ta}",
			"Triple B: {$tb}",
			'Triple + Signo: ' . trim( $ts_n . ' ' . $ts_c ),
			"El Arrimao: {$arr}",
			"El Pegadito: {$peg}",
			'Animalito: ' . trim( $an_n . ( '' !== $an_nm ? " ({$an_nm})" : '' ) ),
			'',
			'#ElArrejuntao #Resultados #LoteriaDeCojedes',
			'https://www.elarrejuntao.com/#resultados',
		);
		$text = implode( "\n", $lines );

		$payload = array( 'text' => $text );
		$img_file = self::generate_arrejuntao_draw_image( $slot );
		if ( '' !== $img_file && file_exists( $img_file ) ) {
			$media_id = self::upload_x_v2_media( $img_file, $token );
			if ( '' !== $media_id ) {
				$payload['media'] = array( 'media_ids' => array( $media_id ) );
			}
		}

		$resp = wp_remote_post(
			'https://api.x.com/2/tweets',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $resp ) ) {
			$msg = $resp->get_error_message();
			self::append_log( 'x_arrejuntao', 0, "El Arrejuntao #{$num} ({$time})", 'error', '', $msg );
			return array( 'ok' => false, 'error' => $msg );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = (string) wp_remote_retrieve_body( $resp );
		$json = json_decode( $body, true );

		if ( ( 200 === $code || 201 === $code ) && ! empty( $json['data']['id'] ) ) {
			$tweet_id  = (string) $json['data']['id'];
			$tweet_url = 'https://x.com/i/web/status/' . $tweet_id;
			$acct      = ! empty( $cfg['ar_connected_username'] ) ? '@' . $cfg['ar_connected_username'] : '@ElArrejuntao';

			$published = get_option( 'sbp_ar_published_draws', array() );
			if ( ! is_array( $published ) ) {
				$published = array();
			}
			$published[ $date . '_' . $num ] = array(
				'tweet_id'     => $tweet_id,
				'tweet_url'    => $tweet_url,
				'published_at' => current_time( 'mysql' ),
			);
			update_option( 'sbp_ar_published_draws', array_slice( $published, -60, null, true ), false );

			$with_img = isset( $payload['media'] ) ? ' con imagen' : '';
			self::append_log( 'x_arrejuntao', 0, "El Arrejuntao #{$num} — {$time}", 'published', $tweet_url, "Publicado{$with_img} en {$acct}" );
			return array( 'ok' => true, 'tweet_id' => $tweet_id, 'tweet_url' => $tweet_url );
		}

		$detail = (string) ( $json['detail'] ?? $json['title'] ?? $body );
		self::append_log( 'x_arrejuntao', 0, "El Arrejuntao #{$num} — {$time}", 'error', '', "HTTP {$code}: " . substr( $detail, 0, 220 ) );
		return array( 'ok' => false, 'status' => $code, 'error' => $detail );
	}

	/**
	 * Sube una imagen JPEG a X API v2 (/2/media/upload) usando OAuth 2.0 Bearer (scope media.write).
	 */
	private static function upload_x_v2_media( string $file_path, string $bearer_token ): string {
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return '';
		}
		$binary = @file_get_contents( $file_path );
		if ( false === $binary || strlen( $binary ) < 1000 ) {
			return '';
		}

		$boundary = '----SbpMediaBoundary' . bin2hex( random_bytes( 8 ) );
		$eol      = "\r\n";
		$body     = "--{$boundary}{$eol}"
			. "Content-Disposition: form-data; name=\"media_category\"{$eol}{$eol}"
			. "tweet_image{$eol}"
			. "--{$boundary}{$eol}"
			. "Content-Disposition: form-data; name=\"media_type\"{$eol}{$eol}"
			. "image/jpeg{$eol}"
			. "--{$boundary}{$eol}"
			. "Content-Disposition: form-data; name=\"media\"; filename=\"" . basename( $file_path ) . "\"{$eol}"
			. "Content-Type: image/jpeg{$eol}{$eol}"
			. $binary . $eol
			. "--{$boundary}--{$eol}";

		$resp = wp_remote_post(
			'https://api.x.com/2/media/upload',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $bearer_token,
					'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $resp ) ) {
			return '';
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( $code >= 200 && $code < 300 ) {
			if ( ! empty( $json['data']['id'] ) ) {
				return (string) $json['data']['id'];
			}
			if ( ! empty( $json['media_id_string'] ) ) {
				return (string) $json['media_id_string'];
			}
		}

		return '';
	}

	/**
	 * Genera una tarjeta visual oficial 1200x630 JPEG de los resultados de El Arrejuntao
	 * con el logo oficial de El Arrejuntao y el animalito ganador.
	 *
	 * @param array<string, mixed> $slot
	 */
	public static function generate_arrejuntao_draw_image( array $slot ): string {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return '';
		}

		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'sbp-social';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$num  = preg_replace( '/[^0-9A-Za-z_-]/', '', (string) ( $slot['draw_number'] ?? 'draw' ) );
		$file = $dir . '/arrejuntao-' . $num . '.jpg';

		$w  = 1200;
		$h  = 630;
		$im = imagecreatetruecolor( $w, $h );

		// Fondo degradado vino-dorado elegante estilo Lotería de Cojedes.
		for ( $y = 0; $y < $h; $y++ ) {
			$r = (int) round( 32 + ( 26 * $y / $h ) );
			$g = (int) round( 12 + ( 14 * $y / $h ) );
			$b = (int) round( 38 + ( 18 * $y / $h ) );
			$c = imagecolorallocate( $im, $r, $g, $b );
			imageline( $im, 0, $y, $w, $y, $c );
		}

		$gold      = imagecolorallocate( $im, 245, 197, 66 );
		$gold_soft = imagecolorallocate( $im, 253, 230, 138 );
		$card_bg   = imagecolorallocate( $im, 48, 22, 54 );
		$card_dark = imagecolorallocate( $im, 26, 12, 34 );
		$white     = imagecolorallocate( $im, 255, 255, 255 );
		$green     = imagecolorallocate( $im, 43, 224, 133 );

		// Marco dorado exterior.
		imagerectangle( $im, 16, 16, $w - 17, $h - 17, $gold );
		imagerectangle( $im, 20, 20, $w - 21, $h - 21, $gold );

		// Estampar logo oficial de El Arrejuntao a la izquierda manteniendo su proporción real y centrado.
		imagealphablending( $im, true );
		$font_bold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
		$font_reg  = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
		$has_ttf   = function_exists( 'imagettftext' ) && file_exists( $font_bold );

		$draw_txt = static function ( $size, $x, $y, $color, $text, $bold = true ) use ( $im, $has_ttf, $font_bold, $font_reg ) {
			if ( $has_ttf ) {
				imagettftext( $im, $size, 0, $x, $y, $color, $bold ? $font_bold : $font_reg, $text );
			} else {
				imagestring( $im, 5, $x, max( 0, $y - 16 ), $text, $color );
			}
		};

		$draw_centered = static function ( $size, $cx, $y, $color, $text, $bold = true ) use ( $im, $has_ttf, $font_bold, $font_reg, $draw_txt ) {
			if ( $has_ttf ) {
				$bbox = imagettfbbox( $size, 0, $bold ? $font_bold : $font_reg, $text );
				$tw   = (int) abs( $bbox[2] - $bbox[0] );
				$x    = (int) round( $cx - ( $tw / 2 ) );
				imagettftext( $im, $size, 0, $x, $y, $color, $bold ? $font_bold : $font_reg, $text );
			} else {
				$draw_txt( $size, max( 24, (int) round( $cx - ( strlen( $text ) * 4.5 ) ) ), $y, $color, $text, $bold );
			}
		};

		// Encabezado oficial perfectamente centrado en toda la tarjeta.
		$draw_centered( 28, (int) ( $w / 2 ), 70, $gold, 'RESULTADOS OFICIALES — EL ARREJUNTAO', true );
		$sub = 'Sorteo N° ' . ( $slot['draw_number'] ?? '' ) . '  ·  ' . ( $slot['draw_time'] ?? '' ) . '  ·  ' . ( $slot['draw_date'] ?? '' );
		$draw_centered( 17, (int) ( $w / 2 ), 106, $gold_soft, $sub, false );

		// Columna izquierda (x=36..312, centro=174): Logo con proporción original + textos centrados.
		$left_cx   = 174;
		$logo_path = get_template_directory() . '/assets/images/logo-el-arrejuntao.png';
		if ( file_exists( $logo_path ) ) {
			$logo_raw = @file_get_contents( $logo_path );
			$logo_im  = $logo_raw ? @imagecreatefromstring( $logo_raw ) : false;
			if ( false !== $logo_im ) {
				$lw    = imagesx( $logo_im );
				$lh    = imagesy( $logo_im );
				$scale = min( 245 / max( 1, $lw ), 245 / max( 1, $lh ) );
				$dlw   = (int) round( $lw * $scale );
				$dlh   = (int) round( $lh * $scale );
				$lx    = (int) round( $left_cx - ( $dlw / 2 ) );
				$ly    = 150 + (int) round( ( 250 - $dlh ) / 2 );
				imagecopyresampled( $im, $logo_im, $lx, $ly, 0, 0, $dlw, $dlh, $lw, $lh );
				imagedestroy( $logo_im );
			}
		}
		$draw_centered( 15, $left_cx, 448, $gold_soft, 'LOTERÍA DE COJEDES', true );
		$draw_centered( 14, $left_cx, 480, $white, 'www.elarrejuntao.com', false );

		// Cajas de resultados (5 modalidades oficiales: Triple A, Triple B, Triple+Signo, El Arrimao y El Pegadito).
		$boxes = array(
			array( 336, 138, 590, 254, 'TRIPLE A', (string) ( $slot['triple_a'] ?? '---' ), $white ),
			array( 610, 138, 864, 254, 'TRIPLE B', (string) ( $slot['triple_b'] ?? '---' ), $white ),
			array( 336, 272, 590, 388, 'TRIPLE + SIGNO', trim( ( $slot['triple_signo']['number'] ?? '---' ) . ' ' . ( $slot['triple_signo']['code'] ?? '' ) ), $gold ),
			array( 610, 272, 864, 388, 'EL ARRIMAO', (string) ( $slot['el_arrimao'] ?? '---' ), $green ),
			array( 336, 406, 864, 518, 'EL PEGADITO', (string) ( $slot['el_pegadito'] ?? '---' ), $gold ),
		);

		foreach ( $boxes as $b ) {
			imagefilledrectangle( $im, $b[0], $b[1], $b[2], $b[3], $card_bg );
			imagerectangle( $im, $b[0], $b[1], $b[2], $b[3], $gold );
			$draw_txt( 14, $b[0] + 20, $b[1] + 32, $gold_soft, $b[4] );
			$draw_txt( 32, $b[0] + 20, $b[1] + 92, $b[6], $b[5] );
		}

		// Caja Animalito a la derecha (x=888..1152, centro=1020): fondo pintado ANTES del PNG oficial.
		$anim_cx = 1020;
		imagefilledrectangle( $im, 888, 138, 1152, 518, $card_dark );
		imagerectangle( $im, 888, 138, 1152, 518, $gold );
		$draw_centered( 15, $anim_cx, 172, $gold_soft, 'ANIMALITO', true );
		$draw_centered( 34, $anim_cx, 218, $green, (string) ( $slot['animalito']['number'] ?? '--' ), true );

		// Descargar y estampar el animalito oficial ENCIMA del fondo de la caja, perfectamente centrado.
		$a_url = (string) ( $slot['animalito']['image'] ?? '' );
		if ( '' !== $a_url && preg_match( '#^https?://#i', $a_url ) ) {
			$ares = wp_remote_get(
				$a_url,
				array(
					'timeout' => 10,
					'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36' ),
				)
			);
			if ( ! is_wp_error( $ares ) && 200 === (int) wp_remote_retrieve_response_code( $ares ) ) {
				$aim = @imagecreatefromstring( (string) wp_remote_retrieve_body( $ares ) );
				if ( false !== $aim ) {
					$asw     = imagesx( $aim );
					$ash     = imagesy( $aim );
					$max_box = 215;
					$scale   = min( $max_box / max( 1, $asw ), $max_box / max( 1, $ash ) );
					$dw      = (int) round( $asw * $scale );
					$dh      = (int) round( $ash * $scale );
					$dx      = (int) round( $anim_cx - ( $dw / 2 ) );
					$dy      = 232 + (int) round( ( 222 - $dh ) / 2 );
					imagecopyresampled( $im, $aim, $dx, $dy, 0, 0, $dw, $dh, $asw, $ash );
					imagedestroy( $aim );
				}
			}
		}

		$aname_txt = (string) ( $slot['animalito']['name'] ?? '' );
		$draw_centered( 21, $anim_cx, 496, $white, $aname_txt, true );

		// Pie oficial centrado.
		$draw_centered( 15, (int) ( $w / 2 ), 574, $gold_soft, '@ElArrejuntao  ·  Resultados oficiales verificados al instante', false );

		$ok = (bool) @imagejpeg( $im, $file, 90 );
		imagedestroy( $im );

		return $ok ? $file : '';
	}

	public static function pick_next_post( string $meta_flag, array $allowed_sports, bool $require_jpg ): ?WP_Post {
		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 35,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => $meta_flag,
					'compare' => 'NOT EXISTS',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => '_sbp_external_image',
						'value'   => '',
						'compare' => '!=',
					),
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'EXISTS',
					),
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
		if ( empty( $posts ) ) {
			return null;
		}

		$last_sport = (string) get_option( 'sbp_social_last_sport_' . sanitize_key( $meta_flag ), '' );
		$cfg        = self::get_settings();
		$min_score  = ! empty( $cfg['agent_enabled'] ) ? max( 15, min( 85, (int) ( $cfg['agent_min_score'] ?? 40 ) ) ) : 0;
		$best_post  = null;
		$best_score = -1;

		foreach ( $posts as $p ) {
			$img = self::get_post_image_url( (int) $p->ID );
			if ( '' === $img ) {
				continue;
			}
			if ( $require_jpg && ! preg_match( '/\.(jpe?g|png)(\?.*)?$/i', $img ) ) {
				continue;
			}

			$review = self::evaluate_post_for_social( $p, $last_sport, $min_score );
			if ( ! $review['approved'] ) {
				continue;
			}
			if ( $review['score'] > $best_score ) {
				$best_score = $review['score'];
				$best_post  = $p;
			}
		}

		if ( $best_post instanceof WP_Post ) {
			$terms = wp_get_object_terms( (int) $best_post->ID, 'deporte' );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				update_option( 'sbp_social_last_sport_' . sanitize_key( $meta_flag ), (string) $terms[0]->slug, false );
			}
		}

		return $best_post;
	}

	/**
	 * Agente Especialista en Redes Sociales: evalúa una noticia en escala 0-100,
	 * explica los criterios detectados y emite dictamen AUTORIZADO o DESCARTADO.
	 *
	 * @return array<string, mixed>
	 */
	public static function evaluate_post_for_social( WP_Post $post, string $last_sport = '', int $min_score = 40 ): array {
		$title_raw   = html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES, 'UTF-8' );
		$excerpt_raw = html_entity_decode( wp_strip_all_tags( (string) ( $post->post_excerpt ?: wp_trim_words( $post->post_content, 25 ) ) ), ENT_QUOTES, 'UTF-8' );
		$haystack    = mb_strtolower( $title_raw . ' ' . $excerpt_raw, 'UTF-8' );
		$title_low   = mb_strtolower( $title_raw, 'UTF-8' );

		$score   = 15; // Base editorial válida con imagen HD.
		$reasons = array();
		$blocked = false;

		$terms      = wp_get_object_terms( (int) $post->ID, 'deporte' );
		$sport_slug = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? (string) $terms[0]->slug : 'deportes';
		$sport_name = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? (string) $terms[0]->name : 'Deportes';

		// 0. Filtro estricto de idioma: SOLO noticias en español para X e Instagram.
		if ( ! self::is_spanish_headline( $post, $title_raw, $excerpt_raw ) ) {
			return array(
				'post_id'    => (int) $post->ID,
				'title'      => $title_raw,
				'permalink'  => (string) get_permalink( $post->ID ),
				'image'      => self::get_post_image_url( (int) $post->ID ),
				'sport_slug' => $sport_slug,
				'sport_name' => $sport_name,
				'score'      => 0,
				'approved'   => false,
				'verdict'    => 'DESCARTADO',
				'tier'       => 'DESCARTADA',
				'reasons'    => array( 'Bloqueada: no está en español' ),
				'preview'    => self::format_tweet_text( $post ),
			);
		}

		// 1. Redacción propia del administrador.
		if ( '' === (string) get_post_meta( (int) $post->ID, '_sbp_external_guid', true ) ) {
			$score    += 35;
			$reasons[] = 'Nota editorial propia';
		}

		// 2. Frescura.
		$age_hours = max( 0, ( time() - (int) get_post_time( 'U', true, $post ) ) / 3600 );
		if ( $age_hours <= 6 ) {
			$score    += 20;
			$reasons[] = 'Última hora (<6h)';
		} elseif ( $age_hours <= 18 ) {
			$score    += 12;
			$reasons[] = 'Noticia del día';
		} elseif ( $age_hours <= 36 ) {
			$score    += 5;
		}

		// 3. Grandes clubes, estrellas, selecciones y competiciones de élite.
		$tier1_entities = array(
			'champions' => 'Champions', 'real madrid' => 'Real Madrid', 'barcelona' => 'Barcelona',
			'barça' => 'Barça', 'atlético de madrid' => 'Atlético', 'laliga' => 'LaLiga',
			'premier league' => 'Premier League', 'manchester city' => 'Man City', 'manchester united' => 'Man United',
			'liverpool' => 'Liverpool', 'arsenal' => 'Arsenal', 'chelsea' => 'Chelsea', 'psg' => 'PSG',
			'bayern' => 'Bayern', 'juventus' => 'Juventus', 'inter de milán' => 'Inter', 'milan' => 'Milan',
			'vinotinto' => 'Vinotinto', 'eliminatorias' => 'Eliminatorias', 'mundial' => 'Mundial',
			'copa américa' => 'Copa América', 'libertadores' => 'Libertadores', 'messi' => 'Messi',
			'mbappé' => 'Mbappé', 'vinicius' => 'Vinicius', 'yamal' => 'Yamal', 'bellingham' => 'Bellingham',
			'haaland' => 'Haaland', 'cristiano' => 'Cristiano',
			'liga mx' => 'Liga MX', 'américa' => 'América', 'chivas' => 'Chivas', 'cruz azul' => 'Cruz Azul',
			'tigres' => 'Tigres', 'monterrey' => 'Monterrey', 'boca' => 'Boca', 'river' => 'River',
			'flamengo' => 'Flamengo', 'palmeiras' => 'Palmeiras',
			'mlb' => 'MLB', 'grandes ligas' => 'Grandes Ligas', 'lvbp' => 'LVBP', 'yankees' => 'Yankees',
			'dodgers' => 'Dodgers', 'acuña' => 'Acuña', 'altuve' => 'Altuve', 'ohtani' => 'Ohtani',
			'nba' => 'NBA', 'lakers' => 'Lakers', 'warriors' => 'Warriors', 'celtics' => 'Celtics',
			'lebron' => 'LeBron', 'curry' => 'Curry', 'playoffs' => 'Playoffs',
			'fórmula 1' => 'Fórmula 1', 'f1' => 'F1', 'verstappen' => 'Verstappen', 'hamilton' => 'Hamilton',
			'ferrari' => 'Ferrari', 'leclerc' => 'Leclerc', 'alonso' => 'Alonso', 'sainz' => 'Sainz',
			'alcaraz' => 'Alcaraz', 'sinner' => 'Sinner', 'djokovic' => 'Djokovic', 'grand slam' => 'Grand Slam',
			'ufc' => 'UFC', 'canelo' => 'Canelo', 'boxeo' => 'Boxeo', 'nfl' => 'NFL', 'super bowl' => 'Super Bowl',
		);
		$matched_entities = array();
		foreach ( $tier1_entities as $kw => $label ) {
			if ( false !== mb_strpos( $haystack, $kw, 0, 'UTF-8' ) ) {
				$matched_entities[] = $label;
				$score             += 18;
				if ( count( $matched_entities ) >= 3 ) {
					break;
				}
			}
		}
		if ( ! empty( $matched_entities ) ) {
			$reasons[] = 'Élite: ' . implode( ', ', $matched_entities );
		}

		// 4. Palabras de alto impacto noticioso en titular.
		$impact_words = array(
			'final' => 'Final', 'semifinal' => 'Semifinal', 'clásico' => 'Clásico', 'goleada' => 'Goleada',
			'fichaje' => 'Fichaje', 'oficial' => 'Oficial', 'campeón' => 'Campeón', 'campeona' => 'Campeona',
			'título' => 'Título', 'récord' => 'Récord', 'histórico' => 'Histórico', 'derbi' => 'Derbi',
			'lesión' => 'Lesión', 'última hora' => 'Última hora', 'clasifica' => 'Clasificación',
			'remonta' => 'Remontada', 'victoria' => 'Victoria', 'triunfo' => 'Triunfo', 'golazo' => 'Golazo',
			'nocaut' => 'Nocaut', 'pole' => 'Pole', 'podio' => 'Podio',
		);
		$matched_impact = array();
		foreach ( $impact_words as $kw => $label ) {
			if ( false !== mb_strpos( $title_low, $kw, 0, 'UTF-8' ) ) {
				$matched_impact[] = $label;
				$score           += 12;
				if ( count( $matched_impact ) >= 2 ) {
					break;
				}
			}
		}
		if ( ! empty( $matched_impact ) ) {
			$reasons[] = 'Impacto: ' . implode( ', ', $matched_impact );
		}

		// 5. Filtro anti-relleno, categorías menores y guías TV.
		$low_priority = array(
			'hypermotion' => '2da división', 'segunda división' => '2da división', 'tercera división' => 'Categoría menor',
			'filial' => 'Filial', 'juvenil' => 'Juvenil', 'sub-17' => 'Categoría menor', 'sub-19' => 'Categoría menor',
			'insólito' => 'Relleno viral', 'curioso' => 'Relleno viral', 'rata' => 'No deportivo',
			'dónde ver' => 'Guía TV', 'a qué hora juega' => 'Guía TV', 'horario y dónde ver' => 'Guía TV',
			'horario del partido' => 'Guía TV', 'minuto a minuto' => 'Directo texto', 'en directo:' => 'Directo texto',
		);
		foreach ( $low_priority as $bad => $why ) {
			if ( false !== mb_strpos( $haystack, $bad, 0, 'UTF-8' ) ) {
				$score    -= 45;
				$blocked   = true;
				$reasons[] = 'Descartada (' . $why . ')';
				break;
			}
		}

		// 6. Variedad deportiva.
		if ( ! $blocked && '' !== $last_sport && $sport_slug !== $last_sport ) {
			$score    += 8;
			$reasons[] = 'Variedad deportiva';
		}

		$score    = max( 0, min( 100, $score ) );
		$approved = ( ! $blocked ) && ( $score >= $min_score );

		if ( $approved && $score >= 70 ) {
			$tier = 'ESTELAR';
		} elseif ( $approved && $score >= 45 ) {
			$tier = 'DESTACADA';
		} elseif ( $approved ) {
			$tier = 'APROBADA';
		} else {
			$tier = 'DESCARTADA';
		}

		return array(
			'post_id'    => (int) $post->ID,
			'title'      => $title_raw,
			'permalink'  => (string) get_permalink( $post->ID ),
			'image'      => self::get_post_image_url( (int) $post->ID ),
			'sport_slug' => $sport_slug,
			'sport_name' => $sport_name,
			'score'      => $score,
			'approved'   => $approved,
			'verdict'    => $approved ? 'AUTORIZADO' : 'DESCARTADO',
			'tier'       => $tier,
			'reasons'    => $reasons,
			'preview'    => self::format_tweet_text( $post ),
		);
	}

	/**
	 * Devuelve las candidatas analizadas en vivo por el Agente Especialista para mostrarlas en WP-Admin.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_agent_review_queue( string $meta_flag = '_sbp_posted_x', int $limit = 8 ): array {
		$cfg       = self::get_settings();
		$min_score = ! empty( $cfg['agent_enabled'] ) ? max( 15, min( 85, (int) ( $cfg['agent_min_score'] ?? 40 ) ) ) : 0;
		$args      = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => $meta_flag,
					'compare' => 'NOT EXISTS',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => '_sbp_external_image',
						'value'   => '',
						'compare' => '!=',
					),
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'EXISTS',
					),
				),
			),
		);

		if ( ! empty( $cfg['allowed_sports'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'deporte',
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_key', (array) $cfg['allowed_sports'] ),
				),
			);
		}

		$posts      = get_posts( $args );
		$last_sport = (string) get_option( 'sbp_social_last_sport_' . sanitize_key( $meta_flag ), '' );
		$queue      = array();

		foreach ( $posts as $p ) {
			if ( '' === self::get_post_image_url( (int) $p->ID ) ) {
				continue;
			}
			$queue[] = self::evaluate_post_for_social( $p, $last_sport, $min_score );
		}

		usort(
			$queue,
			static function ( array $a, array $b ): int {
				if ( $a['approved'] !== $b['approved'] ) {
					return $a['approved'] ? -1 : 1;
				}
				return $b['score'] <=> $a['score'];
			}
		);

		return array_slice( $queue, 0, $limit );
	}

	public static function score_post_importance( WP_Post $post, string $last_sport = '' ): int {
		$eval = self::evaluate_post_for_social( $post, $last_sport, 0 );
		return (int) $eval['score'];
	}

	/**
	 * Verifica estrictamente que el titular esté en español (descarta portugués e inglés).
	 */
	public static function is_spanish_headline( WP_Post $post, string $title_raw, string $excerpt_raw ): bool {
		$src_url  = mb_strtolower( (string) get_post_meta( (int) $post->ID, '_sbp_source_url', true ), 'UTF-8' );
		$src_name = mb_strtolower( (string) get_post_meta( (int) $post->ID, '_sbp_source_name', true ), 'UTF-8' );
		$src_all  = $src_url . ' ' . $src_name;

		$non_es_sources = array( 'globo.com', 'globoesporte', 'ge.globo', 'lance.com.br', 'uol.com.br', 'espn.com.br', 'skysports.com', 'bbc.co.uk' );
		foreach ( $non_es_sources as $bad_src ) {
			if ( false !== strpos( $src_all, $bad_src ) ) {
				return false;
			}
		}

		// Caracteres exclusivos del portugués (nunca usados en titulares en español).
		if ( preg_match( '/[ãõçêâôàÃÕÇÊÂÔÀ]/u', $title_raw ) ) {
			return false;
		}

		// Palabras típicas de portugués en titulares deportivos.
		if ( preg_match( '/\b(não|são|diz|após|pelo|pela|dos|das|num|numa|ninguém|técnico|goleiro|zagueiro|torcida|equipe|jogo|jogos|vitória|saídas|ao vivo|onde assistir|horário|artilheiro|rodadas|brasileirão|campeonato inglês|muda postura|termina ano|também|você|treinador|atacante|jogador|clube|camisa|estádio|eleito|melhor em campo|virada|reapresentação|define data|fica em|dono do|fala do|oficializa compra|com o|para o|sobre o|contra o|do real|da copa|na premier)\b/iu', $title_raw ) ) {
			return false;
		}

		// Detectar titulares únicamente en inglés.
		$en_hits = preg_match_all( '/\b(the|with|after|from|against|wins|beats|scores|ahead|watch|highlights|report|signs|joins|returns)\b/i', $title_raw );
		$es_hits = preg_match_all( '/\b(el|la|los|las|de|del|en|por|para|con|que|un|una|al|se|su|sus|como|más|pero|ante|tras|sobre)\b/iu', $title_raw );
		if ( $en_hits >= 2 && 0 === $es_hits ) {
			return false;
		}

		return true;
	}

	/**
	 * Publica en X API v2 usando OAuth 2.0 (si hay cuenta autorizada como @SportsbetOficia) o OAuth 1.0a.
	 *
	 * @param array<string, mixed> $cfg
	 * @return array<string, mixed>
	 */
	public static function publish_to_x( WP_Post $post, array $cfg ): array {
		$endpoint = 'https://api.x.com/2/tweets';

		// Garantizar imagen local 1200x630 JPEG en sportsbetparlay.com/wp-content/uploads/sbp-social/
		// y purgar caché del artículo ANTES de tuitear para que X muestre siempre la foto en la tarjeta.
		self::ensure_local_social_image( (int) $post->ID );

		$tweet_text = self::format_tweet_text( $post );
		$auth_hdr   = '';

		// Prioridad 1: OAuth 2.0 PKCE (cuenta autorizada ej. @SportsbetOficia usando créditos de console.x.com).
		$oauth2_token = self::get_valid_oauth2_token( $cfg );
		if ( '' !== $oauth2_token ) {
			$auth_hdr = 'Bearer ' . $oauth2_token;
		} else {
			// Prioridad 2: OAuth 1.0a User Context.
			$api_key       = trim( (string) ( $cfg['x_api_key'] ?? '' ) );
			$api_secret    = trim( (string) ( $cfg['x_api_secret'] ?? '' ) );
			$access_token  = trim( (string) ( $cfg['x_access_token'] ?? '' ) );
			$access_secret = trim( (string) ( $cfg['x_access_secret'] ?? '' ) );

			if ( '' !== $api_key && '' !== $api_secret && '' !== $access_token && '' !== $access_secret ) {
				$auth_hdr = self::build_oauth1_header( 'POST', $endpoint, $api_key, $api_secret, $access_token, $access_secret );
			}
		}

		if ( '' === $auth_hdr ) {
			$err = 'Conecta tu cuenta de X con OAuth 2.0 o guarda las claves OAuth 1.0a en Configuración.';
			self::append_log( 'x', (int) $post->ID, $post->post_title, 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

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

			$acct   = ! empty( $cfg['x_connected_username'] ) ? ' (@' . $cfg['x_connected_username'] . ')' : '';
			$review = self::evaluate_post_for_social( $post, '', (int) ( $cfg['agent_min_score'] ?? 40 ) );
			self::append_log( 'x', (int) $post->ID, $post->post_title, 'published', $tweet_url, 'Agente ' . $review['score'] . '/100 [' . $review['tier'] . '] · Publicado en X' . $acct );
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
	 * Publica en Instagram Business usando Meta Graph API v21.0 (2 pasos).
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

		$image_url = self::ensure_local_social_image( (int) $post->ID );
		if ( '' === $image_url ) {
			$err = 'La noticia seleccionada no tiene fotografía compatible con Instagram.';
			self::append_log( 'instagram', (int) $post->ID, $post->post_title, 'error', '', $err );
			return array( 'ok' => false, 'error' => $err );
		}

		$caption     = self::format_instagram_caption( $post );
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

		$pub_resp = wp_remote_post(
			"https://graph.facebook.com/v21.0/{$ig_id}/media_publish",
			array(
				'timeout' => 20,
				'body'    => array(
					'creation_id'  => (string) $c_json['id'],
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

	private static function format_tweet_text( WP_Post $post ): string {
		$title = html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' );
		$url   = (string) get_permalink( $post->ID );
		$tags  = self::get_sport_hashtags( (int) $post->ID );
		$cta   = 'Lee la noticia completa en nuestra web:';

		$max_title = 175 - strlen( $tags );
		if ( mb_strlen( $title ) > $max_title ) {
			$title = mb_substr( $title, 0, max( 60, $max_title - 1 ) ) . '…';
		}

		// Al dejar la URL directa al final (sin subir foto aparte), X genera automáticamente
		// la tarjeta grande (summary_large_image) que abre la noticia directo en sportsbetparlay.com.
		return trim( $title . "\n\n" . $cta . "\n" . $tags . "\n" . $url );
	}

	private static function format_instagram_caption( WP_Post $post ): string {
		$title   = html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' );
		$excerpt = html_entity_decode( wp_strip_all_tags( $post->post_excerpt ?: wp_trim_words( $post->post_content, 24 ) ), ENT_QUOTES, 'UTF-8' );
		$url     = (string) get_permalink( $post->ID );
		$tags    = self::get_sport_hashtags( (int) $post->ID );

		return trim(
			$title . "\n\n" .
			$excerpt . "\n\n" .
			"Lee la noticia completa directamente en nuestra web:\n" .
			$url . "\n\n" .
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
		update_option( self::OPTION_KEY, self::get_settings(), false );
		update_option( self::LOG_KEY, $logs, false );
	}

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
			'x_enabled'            => ! empty( $_POST['x_enabled'] ),
			'x_client_id'          => '' !== trim( (string) ( $_POST['x_client_id'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_client_id'] ) ) : $cur['x_client_id'],
			'x_client_secret'      => '' !== trim( (string) ( $_POST['x_client_secret'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_client_secret'] ) ) : $cur['x_client_secret'],
			'x_oauth2_access'      => $cur['x_oauth2_access'],
			'x_oauth2_refresh'     => $cur['x_oauth2_refresh'],
			'x_oauth2_expires_at'  => (int) $cur['x_oauth2_expires_at'],
			'x_connected_username' => (string) $cur['x_connected_username'],
			'x_api_key'            => '' !== trim( (string) ( $_POST['x_api_key'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_api_key'] ) ) : $cur['x_api_key'],
			'x_api_secret'         => '' !== trim( (string) ( $_POST['x_api_secret'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_api_secret'] ) ) : $cur['x_api_secret'],
			'x_access_token'       => '' !== trim( (string) ( $_POST['x_access_token'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_access_token'] ) ) : $cur['x_access_token'],
			'x_access_secret'      => '' !== trim( (string) ( $_POST['x_access_secret'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['x_access_secret'] ) ) : $cur['x_access_secret'],
			'x_daily_limit'        => max( 1, min( 50, absint( $_POST['x_daily_limit'] ?? 15 ) ) ),
			'x_min_interval_min'   => max( 5, min( 720, absint( $_POST['x_min_interval_min'] ?? 60 ) ) ),
			'x_last_post_ts'       => (int) $cur['x_last_post_ts'],

			'ig_enabled'           => ! empty( $_POST['ig_enabled'] ),
			'ig_account_id'        => '' !== trim( (string) ( $_POST['ig_account_id'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['ig_account_id'] ) ) : $cur['ig_account_id'],
			'ig_access_token'      => '' !== trim( (string) ( $_POST['ig_access_token'] ?? '' ) ) ? sanitize_text_field( wp_unslash( $_POST['ig_access_token'] ) ) : $cur['ig_access_token'],
			'ig_daily_limit'       => max( 1, min( 25, absint( $_POST['ig_daily_limit'] ?? 8 ) ) ),
			'ig_min_interval_min'  => max( 15, min( 720, absint( $_POST['ig_min_interval_min'] ?? 120 ) ) ),
			'ig_last_post_ts'      => (int) $cur['ig_last_post_ts'],

			'agent_enabled'        => ! empty( $_POST['agent_enabled'] ),
			'agent_min_score'      => max( 15, min( 85, absint( $_POST['agent_min_score'] ?? 40 ) ) ),

			'ar_enabled'            => ! empty( $_POST['ar_enabled'] ),
			'ar_oauth2_access'      => $cur['ar_oauth2_access'],
			'ar_oauth2_refresh'     => $cur['ar_oauth2_refresh'],
			'ar_oauth2_expires_at'  => (int) $cur['ar_oauth2_expires_at'],
			'ar_connected_username' => (string) $cur['ar_connected_username'],

			'parley_enabled'          => ! empty( $_POST['parley_enabled'] ),
			'parley_daily_limit'      => max( 1, min( 12, absint( $_POST['parley_daily_limit'] ?? 6 ) ) ),
			'parley_min_interval_min' => max( 15, min( 720, absint( $_POST['parley_min_interval_min'] ?? 180 ) ) ),
			'parley_last_post_ts'     => (int) $cur['parley_last_post_ts'],

			'allowed_sports'       => $cur['allowed_sports'],
		);

		update_option( self::OPTION_KEY, $new, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function is_auto_publish_active(): bool {
		$cfg = self::get_settings();
		return ! empty( $cfg['x_enabled'] ) || ! empty( $cfg['ig_enabled'] );
	}

	/**
	 * Alterna el estado global de Auto-Publicación (X e Instagram) con 1 clic.
	 *
	 * @return array<string, mixed>
	 */
	public static function toggle_auto_publish( ?bool $desired = null ): array {
		$cfg       = self::get_settings();
		$new_state = null === $desired ? ! self::is_auto_publish_active() : $desired;

		$cfg['x_enabled'] = $new_state;
		if ( ! $new_state ) {
			$cfg['ig_enabled'] = false;
		} elseif ( '' !== trim( (string) $cfg['ig_account_id'] ) && '' !== trim( (string) $cfg['ig_access_token'] ) ) {
			$cfg['ig_enabled'] = true;
		}

		update_option( self::OPTION_KEY, $cfg, false );

		return self::get_status_payload( $cfg );
	}

	/**
	 * @param array<string, mixed>|null $cfg
	 * @return array<string, mixed>
	 */
	public static function get_status_payload( ?array $cfg = null ): array {
		if ( null === $cfg ) {
			$cfg = self::get_settings();
		}
		$active = ! empty( $cfg['x_enabled'] ) || ! empty( $cfg['ig_enabled'] );
		return array(
			'ok'          => true,
			'active'      => $active,
			'x_enabled'   => ! empty( $cfg['x_enabled'] ),
			'ig_enabled'  => ! empty( $cfg['ig_enabled'] ),
			'x_account'   => '' !== $cfg['x_connected_username'] ? '@' . (string) $cfg['x_connected_username'] : '@SportsbetOficia',
			'x_connected' => '' !== $cfg['x_oauth2_access'] || '' !== $cfg['x_access_token'],
			'ig_ready'    => '' !== $cfg['ig_account_id'] && '' !== $cfg['ig_access_token'],
			'today_x'     => self::count_today_posts( 'x' ),
			'limit_x'     => (int) $cfg['x_daily_limit'],
			'today_ig'    => self::count_today_posts( 'instagram' ),
			'limit_ig'    => (int) $cfg['ig_daily_limit'],
		);
	}

	public static function handle_toggle_autopublish(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_toggle_autopublish_nonce' );
		self::toggle_auto_publish();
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

	public static function handle_agent_publish_single(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_agent_publish_single_nonce' );

		$post_id = absint( $_POST['post_id'] ?? 0 );
		$net     = sanitize_key( (string) ( $_POST['network'] ?? 'x' ) );
		$post    = $post_id > 0 ? get_post( $post_id ) : null;
		$cfg     = self::get_settings();

		if ( $post instanceof WP_Post ) {
			if ( 'instagram' === $net ) {
				self::publish_to_instagram( $post, $cfg );
			} else {
				self::publish_to_x( $post, $cfg );
			}
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_tested' => $net ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_ar_publish_draw(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_ar_publish_draw_nonce' );

		$draw_number = sanitize_text_field( wp_unslash( (string) ( $_POST['draw_number'] ?? '' ) ) );
		$cfg         = self::get_settings();
		if ( class_exists( 'SBP_Lottery_CPT' ) && '' !== $draw_number ) {
			$data = SBP_Lottery_CPT::get_official_arrejuntao_results();
			foreach ( (array) ( $data['slots'] ?? array() ) as $slot ) {
				if ( ! empty( $slot['published'] ) && (string) ( $slot['draw_number'] ?? '' ) === $draw_number ) {
					self::publish_arrejuntao_draw( $slot, $cfg );
					break;
				}
			}
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_tested' => 'arrejuntao' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_parley_publish_now(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sin permisos.' );
		}
		check_admin_referer( 'sbp_parley_publish_now_nonce' );

		$cfg = self::get_settings();
		self::publish_next_parley_promo( $cfg );

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-social-autoposter', 'sbp_tested' => 'parley' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render_admin_page(): void {
		$cfg          = self::get_settings();
		$logs         = get_option( self::LOG_KEY, array() );
		$redirect_uri = self::get_oauth2_redirect_uri();
		$is_active    = self::is_auto_publish_active();
		$rest_toggle  = esc_url_raw( rest_url( 'sbp/v1/social/toggle' ) );
		$rest_nonce   = wp_create_nonce( 'wp_rest' );
		$today_x      = self::count_today_posts( 'x' );
		$today_ig     = self::count_today_posts( 'instagram' );
		?>
		<div class="wrap">
			<style>
				.sbp-autopub-hero{max-width:948px;background:linear-gradient(135deg,#1E1B4B 0%,#17153B 100%);color:#fff;border-radius:14px;padding:18px 22px;margin:12px 0 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;box-shadow:0 12px 28px rgba(23,21,59,.22)}
				.sbp-autopub-hero__title{margin:0;font-size:19px;font-weight:800;color:#fff;letter-spacing:-.01em}
				.sbp-autopub-hero__meta{margin:4px 0 0;font-size:12.5px;color:#C7D2FE}
				.sbp-autopub-btn{display:inline-flex;align-items:center;gap:10px;border:none;border-radius:12px;padding:11px 22px;font-size:14.5px;font-weight:800;letter-spacing:.01em;color:#fff;cursor:pointer;transition:transform .14s ease,box-shadow .18s ease,background .18s ease}
				.sbp-autopub-btn:hover{transform:translateY(-1px)}
				.sbp-autopub-btn:disabled{opacity:.7;cursor:wait}
				.sbp-autopub-btn--on{background:#10A37F;box-shadow:0 6px 22px rgba(16,185,129,.48)}
				.sbp-autopub-btn--on:hover{background:#0E916F}
				.sbp-autopub-btn--off{background:#475569;box-shadow:0 4px 14px rgba(15,23,42,.35)}
				.sbp-autopub-btn--off:hover{background:#334155}
				.sbp-autopub-btn__icon{display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px}
				.sbp-autopub-btn__stop{width:13px;height:13px;border-radius:3px;background:#E2E8F0;display:inline-block}
				.sbp-autopub-btn__play{width:0;height:0;border-top:6px solid transparent;border-bottom:6px solid transparent;border-left:10px solid #F8FAFC;display:inline-block;margin-left:2px}
			</style>

			<div class="sbp-autopub-hero">
				<div>
					<h1 class="sbp-autopub-hero__title">Sportsbet Parlay — Auto-Publicación X &amp; Instagram</h1>
					<p class="sbp-autopub-hero__meta">
						Cuenta X: <strong><?php echo '' !== $cfg['x_connected_username'] ? '@' . esc_html( (string) $cfg['x_connected_username'] ) : '@SportsbetOficia'; ?></strong>
						· Hoy en X: <strong><?php echo esc_html( (string) $today_x ); ?>/<?php echo esc_html( (string) $cfg['x_daily_limit'] ); ?></strong>
						· Hoy en IG: <strong><?php echo esc_html( (string) $today_ig ); ?>/<?php echo esc_html( (string) $cfg['ig_daily_limit'] ); ?></strong>
					</p>
				</div>
				<button
					type="button"
					id="sbp-admin-autopub-btn"
					class="sbp-autopub-btn <?php echo $is_active ? 'sbp-autopub-btn--on' : 'sbp-autopub-btn--off'; ?>"
					data-active="<?php echo $is_active ? '1' : '0'; ?>"
					aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
				>
					<span class="sbp-autopub-btn__icon" aria-hidden="true">
						<span class="<?php echo $is_active ? 'sbp-autopub-btn__stop' : 'sbp-autopub-btn__play'; ?>"></span>
					</span>
					<span class="sbp-autopub-btn__text"><?php echo $is_active ? 'Auto-Publicar: ACTIVO' : 'Auto-Publicar: PAUSADO'; ?></span>
				</button>
			</div>

			<script>
			(function(){
				var btn = document.getElementById('sbp-admin-autopub-btn');
				if (!btn) return;
				btn.addEventListener('click', function(){
					btn.disabled = true;
					fetch(<?php echo wp_json_encode( $rest_toggle ); ?>, {
						method: 'POST',
						headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': <?php echo wp_json_encode( $rest_nonce ); ?> },
						body: JSON.stringify({})
					})
					.then(function(r){ return r.json(); })
					.then(function(data){
						if (typeof data.active === 'boolean') {
							var on = data.active;
							btn.setAttribute('data-active', on ? '1' : '0');
							btn.setAttribute('aria-pressed', on ? 'true' : 'false');
							btn.className = 'sbp-autopub-btn ' + (on ? 'sbp-autopub-btn--on' : 'sbp-autopub-btn--off');
							btn.querySelector('.sbp-autopub-btn__icon').innerHTML = on ? '<span class="sbp-autopub-btn__stop"></span>' : '<span class="sbp-autopub-btn__play"></span>';
							btn.querySelector('.sbp-autopub-btn__text').textContent = on ? 'Auto-Publicar: ACTIVO' : 'Auto-Publicar: PAUSADO';
							var xChk = document.querySelector('input[name="x_enabled"]');
							if (xChk) xChk.checked = !!data.x_enabled;
							var igChk = document.querySelector('input[name="ig_enabled"]');
							if (igChk) igChk.checked = !!data.ig_enabled;
						}
					})
					.finally(function(){ btn.disabled = false; });
				});
			})();
			</script>
			<?php if ( ! empty( $_GET['sbp_saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>Configuración guardada correctamente.</p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_connected'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>¡Cuenta de X conectada con éxito!</strong> Usuario autorizado: <code>@<?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['sbp_connected'] ) ) ); ?></code>. Ya puedes publicar automáticamente.</p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_tested'] ) ) : ?>
				<div class="notice notice-info is-dismissible"><p>Publicación manual ejecutada. Revisa el historial abajo para ver el resultado.</p></div>
			<?php endif; ?>

			<div style="max-width:900px;background:#F0F6FC;border:1px solid #B6D4FE;border-radius:8px;padding:14px 18px;margin-top:14px;">
				<strong>Cómo publicar en <code>@SportsbetOficia</code> usando tu saldo ($41.39 US$) de <code>console.x.com</code>:</strong>
				<ol style="margin:8px 0 0 18px;">
					<li>En tu App de <code>console.x.com</code> (por ejemplo <strong>SocialSyncPost #33641078</strong> o una nueva App <em>Sportsbet Parlay</em> dentro de esa misma cuenta con saldo), abre <strong>User authentication settings</strong>.</li>
					<li>Activa <strong>Read and write</strong>, tipo <strong>Web App</strong>, y coloca exactamente esta Callback URL:<br />
						<code style="user-select:all;background:#fff;padding:3px 7px;border:1px solid #ccc;display:inline-block;margin-top:4px;"><?php echo esc_html( $redirect_uri ); ?></code>
					</li>
					<li>Copia el <strong>Client ID</strong> y <strong>Client Secret</strong> de esa App, pégalos abajo y pulsa <strong>Guardar Configuración</strong>.</li>
					<li>Asegúrate de tener sesión abierta en <strong>x.com con <code>@SportsbetOficia</code></strong> y haz clic en <strong>"Autorizar @SportsbetOficia con X (OAuth 2.0)"</strong>. ¡Listo!</li>
				</ol>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:900px;background:#fff;padding:20px 24px;border:1px solid #dcdcde;border-radius:8px;margin-top:16px;">
				<input type="hidden" name="action" value="sbp_save_social_settings" />
				<?php wp_nonce_field( 'sbp_social_settings_nonce' ); ?>

				<h2>1. X (Twitter) API v2 — OAuth 2.0 (Recomendado para @SportsbetOficia con saldo de console.x.com)</h2>
				<p>
					Cuenta conectada:
					<strong><?php echo '' !== $cfg['x_connected_username'] ? '@' . esc_html( (string) $cfg['x_connected_username'] ) . ' (Activa)' : ( '' !== $cfg['x_oauth2_access'] ? 'Conectada (OAuth 2.0)' : 'Aún sin autorizar por OAuth 2.0' ); ?></strong>
					· Publicados hoy: <strong><?php echo esc_html( (string) self::count_today_posts( 'x' ) ); ?> / <?php echo esc_html( (string) $cfg['x_daily_limit'] ); ?></strong>
				</p>
				<table class="form-table">
					<tr>
						<th>Activar Auto-Publicación en X</th>
						<td><label><input type="checkbox" name="x_enabled" value="1" <?php checked( ! empty( $cfg['x_enabled'] ) ); ?> /> Publicar noticias deportivas automáticamente en X</label></td>
					</tr>
					<tr>
						<th>OAuth 2.0 Client ID / Secret</th>
						<td>
							<input type="text" name="x_client_id" value="<?php echo esc_attr( (string) $cfg['x_client_id'] ); ?>" placeholder="Client ID de tu App con saldo" class="regular-text" />
							<input type="password" name="x_client_secret" placeholder="<?php echo '' !== $cfg['x_client_secret'] ? '•••••••• (guardado)' : 'Client Secret'; ?>" class="regular-text" />
						</td>
					</tr>
					<tr>
						<th>OAuth 1.0a (Opcional / Respaldo)</th>
						<td>
							<input type="password" name="x_api_key" placeholder="<?php echo '' !== $cfg['x_api_key'] ? '•••••••• (API Key)' : 'API Key'; ?>" class="regular-text" />
							<input type="password" name="x_api_secret" placeholder="<?php echo '' !== $cfg['x_api_secret'] ? '•••••••• (API Secret)' : 'API Secret'; ?>" class="regular-text" /><br />
							<input type="password" name="x_access_token" placeholder="<?php echo '' !== $cfg['x_access_token'] ? '•••••••• (Access Token)' : 'Access Token'; ?>" class="regular-text" style="margin-top:6px;" />
							<input type="password" name="x_access_secret" placeholder="<?php echo '' !== $cfg['x_access_secret'] ? '•••••••• (Access Secret)' : 'Access Secret'; ?>" class="regular-text" style="margin-top:6px;" />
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

				<h2>2. Instagram Business — Meta Graph API v21.0</h2>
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

				<hr />

				<h2>3. Agente Especialista en Redes Sociales (Análisis y Autorización)</h2>
				<p>Antes de publicar cada noticia, el Agente evalúa relevancia deportiva, impacto del titular, calidad de foto HD, variedad deportiva y bloquea notas de relleno o segunda división.</p>
				<table class="form-table">
					<tr>
						<th>Activar Filtro del Agente</th>
						<td><label><input type="checkbox" name="agent_enabled" value="1" <?php checked( ! empty( $cfg['agent_enabled'] ) ); ?> /> Requerir análisis y autorización automática del Agente antes de publicar</label></td>
					</tr>
					<tr>
						<th>Nivel de Exigencia</th>
						<td>
							<select name="agent_min_score">
								<option value="25" <?php selected( (int) $cfg['agent_min_score'], 25 ); ?>>Activo (≥ 25 pts — todas las deportivas limpias)</option>
								<option value="40" <?php selected( (int) $cfg['agent_min_score'], 40 ); ?>>Solo Destacadas (≥ 40 pts — recomendado para 15/día)</option>
								<option value="55" <?php selected( (int) $cfg['agent_min_score'], 55 ); ?>>Alta Exigencia (≥ 55 pts — solo grandes titulares)</option>
								<option value="70" <?php selected( (int) $cfg['agent_min_score'], 70 ); ?>>Solo Estelares (≥ 70 pts — bombas y finales)</option>
							</select>
						</td>
					</tr>
				</table>

				<hr />

				<h2>4. El Arrejuntao (@ElArrejuntao) — Publicador Oficial de Sorteos en X</h2>
				<p>
					Cuenta conectada:
					<strong><?php echo '' !== $cfg['ar_connected_username'] ? '@' . esc_html( (string) $cfg['ar_connected_username'] ) . ' (Activa)' : 'Pendiente autorizar @ElArrejuntao'; ?></strong>
					· Usa el <strong>mismo saldo ($41.39 US$)</strong> de tu App <code>SocialSyncPost</code> sin configurar nada adicional en X.
				</p>
				<table class="form-table">
					<tr>
						<th>Auto-Publicar Sorteos de El Arrejuntao</th>
						<td><label><input type="checkbox" name="ar_enabled" value="1" <?php checked( ! empty( $cfg['ar_enabled'] ) ); ?> /> Publicar automáticamente cada sorteo oficial de El Arrejuntao con imagen en @ElArrejuntao</label></td>
					</tr>
				</table>

				<hr />

				<h2>5. Pronósticos y Promociones de Parley en X (6 al día con Imagen Rotativa Única)</h2>
				<p>
					Publicados hoy: <strong><?php echo esc_html( (string) self::count_today_posts( 'x_parley' ) ); ?> / <?php echo esc_html( (string) $cfg['parley_daily_limit'] ); ?></strong>
					· Cada envío genera una tarjeta gráfica <strong>1200×630 nueva</strong> con foto deportiva distinta y paleta rotativa (nunca repite imagen) que abre directo en <code>/pronosticos-parley/</code>.
				</p>
				<table class="form-table">
					<tr>
						<th>Activar Pronósticos Automáticos</th>
						<td><label><input type="checkbox" name="parley_enabled" value="1" <?php checked( ! empty( $cfg['parley_enabled'] ) ); ?> /> Publicar automáticamente 6 pronósticos/promociones al día en @SportsbetOficia</label></td>
					</tr>
					<tr>
						<th>Límite diario / Intervalo</th>
						<td>
							Máx. <input type="number" name="parley_daily_limit" value="<?php echo esc_attr( (string) $cfg['parley_daily_limit'] ); ?>" style="width:70px;" /> pronósticos/día ·
							Cada <input type="number" name="parley_min_interval_min" value="<?php echo esc_attr( (string) $cfg['parley_min_interval_min'] ); ?>" style="width:70px;" /> minutos
						</td>
					</tr>
				</table>

				<?php submit_button( 'Guardar Configuración' ); ?>
			</form>

			<?php
			$ar_results   = class_exists( 'SBP_Lottery_CPT' ) ? SBP_Lottery_CPT::get_official_arrejuntao_results() : array( 'slots' => array(), 'date' => '' );
			$ar_published = get_option( 'sbp_ar_published_draws', array() );
			if ( ! is_array( $ar_published ) ) {
				$ar_published = array();
			}
			?>
			<div style="max-width:1050px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 20px;margin:18px 0;">
				<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
					<div>
						<h2 style="margin:0;">El Arrejuntao (@ElArrejuntao) — Sorteos Oficiales de Hoy (<?php echo esc_html( (string) ( $ar_results['date'] ?? '' ) ); ?>)</h2>
						<p style="margin:4px 0 0;color:#50575e;">Conecta <strong>@ElArrejuntao</strong> con 1 clic (en incógnito logueado como <code>@ElArrejuntao</code>) para publicar automáticamente los resultados con tarjeta oficial.</p>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="sbp_x_oauth_start" />
						<input type="hidden" name="account_slot" value="arrejuntao" />
						<?php wp_nonce_field( 'sbp_x_oauth_start_nonce' ); ?>
						<button type="submit" class="button button-primary" style="background:#581C87;border-color:#581C87;font-weight:700;">Autorizar @ElArrejuntao con X (OAuth 2.0)</button>
					</form>
				</div>
				<table class="widefat striped">
					<thead>
						<tr>
							<th>Hora</th>
							<th>Sorteo</th>
							<th>Resultados Oficiales</th>
							<th>Estado X</th>
							<th>Acción</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( (array) ( $ar_results['slots'] ?? array() ) as $slot ) :
							$dnum = (string) ( $slot['draw_number'] ?? '' );
							$dkey = (string) ( $slot['draw_date'] ?? '' ) . '_' . $dnum;
							$pub  = $ar_published[ $dkey ] ?? null;
							?>
							<tr>
								<td><strong><?php echo esc_html( (string) ( $slot['draw_time'] ?? '' ) ); ?></strong></td>
								<td><?php echo '' !== $dnum ? '#' . esc_html( $dnum ) : '—'; ?></td>
								<td>
									<?php if ( ! empty( $slot['published'] ) ) : ?>
										Triple A: <strong><?php echo esc_html( (string) $slot['triple_a'] ); ?></strong> ·
										Triple B: <strong><?php echo esc_html( (string) $slot['triple_b'] ); ?></strong> ·
										Signo: <strong><?php echo esc_html( trim( (string) ( $slot['triple_signo']['number'] ?? '' ) . ' ' . (string) ( $slot['triple_signo']['code'] ?? '' ) ) ); ?></strong> ·
										Arrimao: <strong><?php echo esc_html( (string) ( $slot['el_arrimao'] ?? '---' ) ); ?></strong> ·
										Pegadito: <strong><?php echo esc_html( (string) $slot['el_pegadito'] ); ?></strong> ·
										Animalito: <strong><?php echo esc_html( trim( (string) ( $slot['animalito']['number'] ?? '' ) . ' ' . (string) ( $slot['animalito']['name'] ?? '' ) ) ); ?></strong>
									<?php else : ?>
										<span style="color:#64748B;">En espera de resultado oficial</span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( is_array( $pub ) && ! empty( $pub['tweet_url'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $pub['tweet_url'] ); ?>" target="_blank" rel="noopener noreferrer" style="color:#059669;font-weight:700;">Publicado ✓</a>
									<?php elseif ( ! empty( $slot['published'] ) ) : ?>
										<span style="color:#D97706;font-weight:600;">Listo para publicar</span>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td>
									<?php if ( ! empty( $slot['published'] ) && '' !== $dnum ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="sbp_ar_publish_draw" />
											<input type="hidden" name="draw_number" value="<?php echo esc_attr( $dnum ); ?>" />
											<?php wp_nonce_field( 'sbp_ar_publish_draw_nonce' ); ?>
											<button type="submit" class="button button-small button-primary">Publicar en @ElArrejuntao</button>
										</form>
									<?php else : ?>
										<span style="color:#94A3B8;">Pendiente</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php $agent_queue = self::get_agent_review_queue( '_sbp_posted_x', 8 ); ?>
			<div style="max-width:1050px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:18px 20px;margin:18px 0;">
				<h2 style="margin-top:0;">Agente Especialista en Redes Sociales — Análisis y Autorización en Vivo</h2>
				<p style="margin-top:4px;color:#50575e;">Próximas noticias evaluadas por el Agente para <strong>@SportsbetOficia</strong> (se publica automáticamente la de mayor puntaje autorizada cada <?php echo esc_html( (string) $cfg['x_min_interval_min'] ); ?> min, máx. <?php echo esc_html( (string) $cfg['x_daily_limit'] ); ?>/día):</p>
				<table class="widefat striped">
					<thead>
						<tr>
							<th style="width:76px;">Puntaje</th>
							<th style="width:110px;">Dictamen</th>
							<th>Noticia y Análisis del Agente</th>
							<th style="width:145px;">Acción</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $agent_queue ) ) : ?>
							<tr><td colspan="4">No hay noticias pendientes en cola.</td></tr>
						<?php else : ?>
							<?php foreach ( $agent_queue as $item ) : ?>
								<tr>
									<td><strong style="font-size:15px;color:<?php echo $item['approved'] ? '#0F9D58' : '#94A3B8'; ?>;"><?php echo esc_html( (string) $item['score'] ); ?>/100</strong></td>
									<td>
										<span style="display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:800;color:#fff;background:<?php echo $item['approved'] ? ( 'ESTELAR' === $item['tier'] ? '#059669' : '#0EA5E9' ) : '#64748B'; ?>;">
											<?php echo esc_html( $item['approved'] ? $item['tier'] : 'DESCARTADA' ); ?>
										</span>
									</td>
									<td>
										<strong><a href="<?php echo esc_url( (string) $item['permalink'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( (string) $item['title'] ); ?></a></strong>
										<div style="font-size:12px;color:#475569;margin-top:4px;">
											<strong><?php echo esc_html( (string) $item['sport_name'] ); ?></strong>
											<?php if ( ! empty( $item['reasons'] ) ) : ?>
												· <?php echo esc_html( implode( ' · ', (array) $item['reasons'] ) ); ?>
											<?php endif; ?>
										</div>
									</td>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="sbp_agent_publish_single" />
											<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $item['post_id'] ); ?>" />
											<input type="hidden" name="network" value="x" />
											<?php wp_nonce_field( 'sbp_agent_publish_single_nonce' ); ?>
											<button type="submit" class="button button-small <?php echo $item['approved'] ? 'button-primary' : 'button-secondary'; ?>">Publicar en X</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:12px;margin:18px 0;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_x_oauth_start" />
					<?php wp_nonce_field( 'sbp_x_oauth_start_nonce' ); ?>
					<button type="submit" class="button button-primary" style="background:#000;border-color:#000;">Autorizar @SportsbetOficia con X (OAuth 2.0)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_test_social_post" />
					<input type="hidden" name="network" value="x" />
					<?php wp_nonce_field( 'sbp_social_test_nonce' ); ?>
					<button type="submit" class="button button-primary">Publicar 1 Noticia en X Ahora (Prueba)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sbp_parley_publish_now" />
					<?php wp_nonce_field( 'sbp_parley_publish_now_nonce' ); ?>
					<button type="submit" class="button button-primary" style="background:#0F9D58;border-color:#0F9D58;">Publicar 1 Pronóstico en X Ahora (Imagen Única)</button>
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
