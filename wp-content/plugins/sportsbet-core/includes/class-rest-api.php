<?php
/**
 * REST API Interna de Sportsbet Parlay (`/wp-json/sbp/v1/...`).
 *
 * Endpoints:
 * - GET  /wp-json/sbp/v1/matches               (Marcadores en vivo y calendario)
 * - GET  /wp-json/sbp/v1/draws                 (Sorteos abiertos y resultados)
 * - GET  /wp-json/sbp/v1/wallet                (Saldo e historial del usuario autenticado)
 * - POST /wp-json/sbp/v1/lottery/tickets       (Emitir carrito de tickets con débito atómico)
 * - POST /wp-json/sbp/v1/wallet/deposit        (Solicitar recarga)
 * - POST /wp-json/sbp/v1/wallet/withdrawal     (Solicitar retiro con bloqueo de fondos)
 * - POST /wp-json/sbp/v1/casino/waitlist       (Registro de interés para Casino Fase 2)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_REST_API {

	public const NAMESPACE = 'sbp/v1';

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/matches',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_matches' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/matchday-video',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_matchday_video' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/draws',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_draws' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/wallet',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_wallet' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/lottery/tickets',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_tickets' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/lottery/invoice',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_lottery_invoice' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/lottery/invoice/send',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'send_lottery_invoice' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/wallet/deposit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'request_deposit' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/wallet/withdrawal',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'request_withdrawal' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/casino/waitlist',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'join_casino_waitlist' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/casino/play',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'play_casino_round' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/commentators/broadcast',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'generate_commentator_broadcast' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/scoreboard',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_top_scoreboard' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/news/sync',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'trigger_news_sync' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/arrejuntao/results',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_arrejuntao_results' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/social/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_social_status' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/social/toggle',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'toggle_social_autopublish' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/account/profile',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'update_account_profile' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/casino/platform-config',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_casino_platform_config' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/account/responsible-gaming',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_responsible_gaming' ),
				'permission_callback' => array( __CLASS__, 'check_logged_in' ),
			)
		);
	}

	public static function check_logged_in(): bool {
		return is_user_logged_in();
	}

	public static function get_matches( WP_REST_Request $request ): WP_REST_Response {
		$sport  = sanitize_key( (string) $request->get_param( 'sport' ) );
		$status = sanitize_key( (string) $request->get_param( 'status' ) );

		$response = new WP_REST_Response(
			array(
				'matches'    => SBP_Live_Feed::get_matches( $sport, $status ),
				'live_count' => SBP_Live_Feed::count_live(),
				'updated_at' => current_time( 'c' ),
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function get_draws( WP_REST_Request $request ): WP_REST_Response {
		$status = sanitize_key( (string) $request->get_param( 'status' ) );

		$response = new WP_REST_Response(
			array(
				'draws' => SBP_Lottery_CPT::get_draws( $status ),
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function get_wallet(): WP_REST_Response {
		$user_id = get_current_user_id();
		$response = new WP_REST_Response(
			array(
				'wallet'       => SBP_Wallet::get_wallet( $user_id ),
				'transactions' => SBP_Wallet::get_transactions( $user_id, 20 ),
				'tickets'      => SBP_Lottery_Tickets::get_user_tickets( $user_id, 20 ),
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function create_tickets( WP_REST_Request $request ): WP_REST_Response {
		if ( ! function_exists( 'sbp_can_user_access_lottery_taquilla' ) || ! sbp_can_user_access_lottery_taquilla() ) {
			return new WP_REST_Response(
				array(
					'message' => 'La taquilla de apuestas de El Arrejuntao se encuentra temporalmente en configuración oficial. Muy pronto estará habilitada para el público.',
				),
				503
			);
		}

		$params = $request->get_json_params();
		$items  = isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array();
		$payer  = isset( $params['payer'] ) && is_array( $params['payer'] ) ? $params['payer'] : array();

		$result = SBP_Lottery_Tickets::place_cart( get_current_user_id(), $items, $payer );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
		}

		return new WP_REST_Response( $result, 201 );
	}

	public static function get_lottery_invoice( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Lottery_Invoices' ) ) {
			return new WP_REST_Response( array( 'message' => 'Módulo de facturación no disponible.' ), 500 );
		}

		$sample      = sanitize_key( (string) ( $request->get_param( 'sample' ) ?: '' ) );
		$doc_id      = absint( $request->get_param( 'id' ) ?: 0 );
		$ticket_code = sanitize_text_field( (string) ( $request->get_param( 'ticket_code' ) ?: '' ) );

		if ( in_array( $sample, array( 'modelo_web', 'modelo_3', 'modelo_4' ), true ) ) {
			$doc                  = SBP_Lottery_Invoices::get_sample_document( $sample );
			$doc['html']          = SBP_Lottery_Invoices::render_document_html( $doc );
			$doc['plain_text']    = SBP_Lottery_Invoices::render_document_text( $doc );
			$doc['whatsapp_text'] = SBP_Lottery_Invoices::build_whatsapp_text( $doc );
			$doc['whatsapp_url']  = SBP_Lottery_Invoices::get_whatsapp_url( $doc );
			return new WP_REST_Response( array( 'invoice' => $doc ), 200 );
		}

		if ( ! is_user_logged_in() ) {
			return new WP_REST_Response( array( 'message' => 'Debes iniciar sesión para consultar tu factura digital.' ), 401 );
		}

		$doc = null;
		if ( $doc_id > 0 ) {
			$doc = SBP_Lottery_Invoices::get_invoice( $doc_id );
		} elseif ( '' !== $ticket_code ) {
			$doc = SBP_Lottery_Invoices::get_invoice_by_ticket_code( $ticket_code );
		}

		if ( ! $doc ) {
			return new WP_REST_Response( array( 'message' => 'Factura digital no encontrada para este ticket.' ), 404 );
		}

		if ( ! current_user_can( 'manage_options' ) && (int) $doc['user_id'] !== get_current_user_id() ) {
			return new WP_REST_Response( array( 'message' => 'No tienes permiso para ver este documento.' ), 403 );
		}

		return new WP_REST_Response( array( 'invoice' => $doc ), 200 );
	}

	/**
	 * Envía una Factura Electrónica oficial al correo del apostador autenticado.
	 */
	public static function send_lottery_invoice( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Lottery_Invoices' ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Módulo de facturación no disponible.' ), 500 );
		}
		$params      = $request->get_json_params();
		$doc_id      = absint( $params['invoice_id'] ?? 0 );
		$ticket_code = sanitize_text_field( (string) ( $params['ticket_code'] ?? '' ) );
		$sample      = sanitize_key( (string) ( $params['sample'] ?? '' ) );
		$custom_mail = sanitize_email( (string) ( $params['email'] ?? '' ) );
		$user        = wp_get_current_user();

		$doc = null;
		if ( $doc_id > 0 ) {
			$doc = SBP_Lottery_Invoices::get_invoice( $doc_id );
		} elseif ( '' !== $ticket_code ) {
			$doc = SBP_Lottery_Invoices::get_invoice_by_ticket_code( $ticket_code );
		} elseif ( in_array( $sample, array( 'modelo_web', 'modelo_3', 'modelo_4' ), true ) ) {
			$doc = SBP_Lottery_Invoices::get_sample_document( $sample );
		}

		if ( ! $doc ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'No se encontró la factura electrónica solicitada.' ), 404 );
		}

		if ( ! empty( $doc['id'] ) && ! current_user_can( 'manage_options' ) && (int) $doc['user_id'] !== (int) $user->ID ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'No tienes permiso para enviar esta factura.' ), 403 );
		}

		$target_email = is_email( $custom_mail ) ? $custom_mail : ( (string) ( $doc['player_email'] ?? '' ) ?: (string) $user->user_email );
		$res          = SBP_Lottery_Invoices::send_invoice_email( $doc, $target_email );

		return new WP_REST_Response(
			array(
				'ok'           => $res['ok'],
				'sent_to'      => $res['sent_to'],
				'message'      => $res['message'],
				'whatsapp_url' => SBP_Lottery_Invoices::get_whatsapp_url( $doc ),
			),
			$res['ok'] ? 200 : 500
		);
	}

	public static function request_deposit( WP_REST_Request $request ): WP_REST_Response {
		$params       = $request->get_json_params();
		$amount       = isset( $params['amount'] ) ? (float) $params['amount'] : 0.0;
		$method       = isset( $params['method'] ) ? sanitize_text_field( (string) $params['method'] ) : 'Pago Móvil';
		$ref          = isset( $params['reference'] ) ? sanitize_text_field( (string) $params['reference'] ) : '';
		$payer_name   = isset( $params['payer_name'] ) ? sanitize_text_field( (string) $params['payer_name'] ) : '';
		$payer_cedula = isset( $params['payer_cedula'] ) ? sanitize_text_field( (string) $params['payer_cedula'] ) : '';

		$result = SBP_Payments::create_deposit_request(
			get_current_user_id(),
			$amount,
			$method,
			$ref,
			array(
				'payer_name'   => $payer_name,
				'payer_cedula' => $payer_cedula,
			)
		);
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
		}

		return new WP_REST_Response(
			array(
				'message' => 'Solicitud de recarga registrada. En breve un operador acreditará tu saldo.',
				'data'    => $result,
			),
			201
		);
	}

	public static function request_withdrawal( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		$amount = isset( $params['amount'] ) ? (float) $params['amount'] : 0.0;
		$method = isset( $params['method'] ) ? sanitize_text_field( (string) $params['method'] ) : 'Pago Móvil';
		$dest   = isset( $params['destination'] ) ? sanitize_text_field( (string) $params['destination'] ) : '';

		$result = SBP_Payments::create_withdrawal_request( get_current_user_id(), $amount, $method, $dest );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
		}

		return new WP_REST_Response(
			array(
				'message' => 'Solicitud de retiro creada y monto reservado correctamente.',
				'data'    => $result,
			),
			201
		);
	}

	public static function join_casino_waitlist( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		$email  = isset( $params['email'] ) ? sanitize_email( (string) $params['email'] ) : '';

		if ( ! is_email( $email ) ) {
			return new WP_REST_Response( array( 'message' => 'Por favor ingresa un correo electrónico válido.' ), 400 );
		}

		$list = get_option( 'sbp_casino_waitlist', array() );
		if ( ! is_array( $list ) ) {
			$list = array();
		}
		if ( ! in_array( $email, $list, true ) ) {
			$list[] = $email;
			update_option( 'sbp_casino_waitlist', $list, false );
		}

		return new WP_REST_Response(
			array(
				'message' => '¡Listo! Te avisaremos en exclusiva cuando inauguremos el Casino Online (Fase 2).',
			),
			200
		);
	}

	/**
	 * Ejecuta una jugada del Casino Online (Modo Demo Gratis o Modo Real con Billetera Única).
	 */
	public static function play_casino_round( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Casino_Engine' ) ) {
			return new WP_REST_Response( array( 'message' => 'Motor de casino no disponible.' ), 500 );
		}
		$params  = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		$user_id = is_user_logged_in() ? get_current_user_id() : 0;
		$result  = SBP_Casino_Engine::play_round( $user_id, $params );
		if ( is_wp_error( $result ) ) {
			$code = 'sbp_casino_auth' === $result->get_error_code() ? 401 : 400;
			return new WP_REST_Response( array( 'ok' => false, 'message' => $result->get_error_message() ), $code );
		}
		$response = new WP_REST_Response( $result, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function generate_commentator_broadcast( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		$sport  = isset( $params['sport'] ) ? sanitize_key( (string) $params['sport'] ) : 'futbol';
		$phase  = isset( $params['phase'] ) ? sanitize_key( (string) $params['phase'] ) : 'live';
		$prompt = isset( $params['prompt'] ) ? sanitize_text_field( (string) $params['prompt'] ) : '';

		$broadcast = SBP_Commentators::generate_broadcast( $sport, $phase, $prompt );
		$response  = new WP_REST_Response( $broadcast, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function get_top_scoreboard( WP_REST_Request $request ): WP_REST_Response {
		$league   = sanitize_key( (string) ( $request->get_param( 'league' ) ?: 'top' ) );
		$data     = SBP_Live_Feed::get_top_scoreboard( $league );
		$response = new WP_REST_Response( $data, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function trigger_news_sync(): WP_REST_Response {
		$stats = SBP_News_Sync::run_sync( 4 );
		return new WP_REST_Response( $stats, 200 );
	}

	public static function get_arrejuntao_results( WP_REST_Request $request ): WP_REST_Response {
		$range = sanitize_key( (string) ( $request->get_param( 'range' ) ?: '' ) );
		$date  = sanitize_text_field( (string) ( $request->get_param( 'date' ) ?: '' ) );
		if ( 'week' === $range ) {
			$days = (int) ( $request->get_param( 'days' ) ?: 7 );
			$data = SBP_Lottery_CPT::get_official_arrejuntao_range( $days, $date );
		} else {
			$data = SBP_Lottery_CPT::get_official_arrejuntao_results( $date );
		}
		$response = new WP_REST_Response( $data, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function get_social_status(): WP_REST_Response {
		$data     = class_exists( 'SBP_Social_Autoposter' ) ? SBP_Social_Autoposter::get_status_payload() : array( 'ok' => false );
		$response = new WP_REST_Response( $data, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	public static function toggle_social_autopublish( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Social_Autoposter' ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Módulo social no disponible.' ), 500 );
		}
		$params  = $request->get_json_params();
		$desired = ( is_array( $params ) && array_key_exists( 'active', $params ) ) ? (bool) $params['active'] : null;
		$data    = SBP_Social_Autoposter::toggle_auto_publish( $desired );
		$response = new WP_REST_Response( $data, 200 );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		return $response;
	}

	/**
	 * Guarda el perfil del asistente post-registro (`Configura tu cuenta`) o registra la omisión.
	 */
	public static function update_account_profile( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();
		$params  = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$action = sanitize_key( (string) ( $params['mode'] ?? 'save' ) );
		if ( 'skip' === $action ) {
			$dont_ask = ! empty( $params['dont_show_again'] );
			if ( $dont_ask ) {
				update_user_meta( $user_id, '_sbp_onboarding_dismissed', '1' );
				delete_user_meta( $user_id, '_sbp_onboarding_pending' );
			}
			return new WP_REST_Response( array( 'ok' => true, 'skipped' => true, 'dismissed' => $dont_ask ), 200 );
		}

		if ( 'password' === $action ) {
			$current = (string) ( $params['current_password'] ?? '' );
			$new_pw  = (string) ( $params['new_password'] ?? '' );
			$conf_pw = (string) ( $params['confirm_password'] ?? '' );
			$user    = get_userdata( $user_id );
			if ( ! $user || ! wp_check_password( $current, (string) $user->user_pass, $user_id ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'message' => 'La contraseña actual no es correcta.' ), 400 );
			}
			if ( strlen( $new_pw ) < 6 ) {
				return new WP_REST_Response( array( 'ok' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.' ), 400 );
			}
			if ( $new_pw !== $conf_pw ) {
				return new WP_REST_Response( array( 'ok' => false, 'message' => 'Las nuevas contraseñas no coinciden.' ), 400 );
			}
			wp_set_password( $new_pw, $user_id );
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
			return new WP_REST_Response( array( 'ok' => true, 'message' => 'Contraseña actualizada correctamente.' ), 200 );
		}

		$first_name = trim( sanitize_text_field( (string) ( $params['first_name'] ?? '' ) ) );
		$last_name  = trim( sanitize_text_field( (string) ( $params['last_name'] ?? '' ) ) );
		$birth_date = trim( sanitize_text_field( (string) ( $params['birth_date'] ?? '' ) ) );
		$gender     = trim( sanitize_text_field( (string) ( $params['gender'] ?? '' ) ) );
		$phone      = trim( sanitize_text_field( (string) ( $params['phone'] ?? '' ) ) );
		$bank       = trim( sanitize_text_field( (string) ( $params['bank'] ?? 'Pago Móvil' ) ) );
		$cedula     = strtoupper( trim( sanitize_text_field( (string) ( $params['cedula'] ?? '' ) ) ) );
		$referral   = strtoupper( trim( sanitize_text_field( (string) ( $params['referral'] ?? '' ) ) ) );
		$delivery   = sanitize_key( (string) ( $params['invoice_delivery'] ?? 'both' ) );
		if ( ! in_array( $delivery, array( 'email', 'whatsapp', 'both' ), true ) ) {
			$delivery = 'both';
		}

		$full_name = trim( $first_name . ' ' . $last_name );
		if ( mb_strlen( $full_name ) < 3 ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Ingresa tu nombre y apellido completo.' ), 400 );
		}
		if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 10 ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Ingresa un teléfono válido para Pago Móvil (ej. 0414-1234567).' ), 400 );
		}

		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $full_name,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
			)
		);

		update_user_meta( $user_id, '_sbp_phone', $phone );
		update_user_meta( $user_id, '_sbp_invoice_delivery', $delivery );
		if ( '' !== $birth_date ) {
			update_user_meta( $user_id, '_sbp_birth_date', $birth_date );
		}
		if ( '' !== $gender ) {
			update_user_meta( $user_id, '_sbp_gender', $gender );
		}
		if ( '' !== $referral ) {
			update_user_meta( $user_id, '_sbp_referral_code', $referral );
		}
		update_user_meta( $user_id, '_sbp_onboarding_done', current_time( 'mysql' ) );
		delete_user_meta( $user_id, '_sbp_onboarding_pending' );

		if ( class_exists( 'SBP_Lottery_Invoices' ) ) {
			$user = get_userdata( $user_id );
			SBP_Lottery_Invoices::save_player_payment_profile(
				$user_id,
				array(
					'payer_name'       => $full_name,
					'payer_cedula'     => $cedula,
					'payer_email'      => $user ? (string) $user->user_email : '',
					'payer_phone'      => $phone,
					'invoice_delivery' => $delivery,
					'payment_method'   => $bank ?: 'Pago Móvil',
				)
			);
		}

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'message' => '¡Perfil configurado! Ya puedes recargar tu billetera y recibir tu Factura Electrónica oficial.',
			),
			200
		);
	}

	public static function save_casino_platform_config( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Casino_Engine' ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Motor de Casino no disponible.' ), 500 );
		}
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		$saved = SBP_Casino_Engine::save_platform_config( $params );
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'config'  => $saved,
				'message' => 'Reglas de Plataforma Casino VIP guardadas y firmadas en auditoría.',
			),
			200
		);
	}

	public static function save_responsible_gaming( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Casino_Engine' ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Módulo de Juego Responsable no disponible.' ), 500 );
		}
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = array();
		}
		$saved = SBP_Casino_Engine::save_user_responsible_gaming( get_current_user_id(), $params );
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'rg'      => $saved,
				'message' => 'Tus límites de Juego Responsable (+18) fueron guardados y aplicados inmediatamente.',
			),
			200
		);
	}

	/**
	 * Resuelve el video embebible de YouTube (manual wp-admin o automático cacheado) para un encuentro y fase.
	 */
	public static function get_matchday_video( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'SBP_Matchday_Videos' ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Módulo de videos no disponible.' ), 500 );
		}
		$match_id = sanitize_key( (string) $request->get_param( 'match_id' ) );
		$phase    = sanitize_key( (string) $request->get_param( 'phase' ) );
		$query    = sanitize_text_field( (string) $request->get_param( 'q' ) );

		$resolved = SBP_Matchday_Videos::resolve_video( $match_id, $phase ?: 'post', $query );
		return new WP_REST_Response(
			array(
				'ok'        => true,
				'match_id'  => $match_id,
				'phase'     => $phase ?: 'post',
				'video_id'  => $resolved['video_id'],
				'embed_url' => $resolved['embed_url'],
				'watch_url' => $resolved['watch_url'],
				'source'    => $resolved['source'],
			),
			200
		);
	}
}
