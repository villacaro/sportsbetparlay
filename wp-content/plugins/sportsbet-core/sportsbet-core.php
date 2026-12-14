<?php
/**
 * Plugin Name:       Sportsbet Core
 * Plugin URI:        https://sportbetparley.com
 * Description:       Núcleo modular para Sportsbet Parlay: partidos en vivo, billetera única transaccional, taquilla y liquidación de loterías (Fase 1) y arquitectura base para Casino Online (Fase 2).
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Sportsbet Parlay Engineering
 * Text Domain:       sportsbet-core
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SBP_CORE_VERSION', '1.0.0' );
define( 'SBP_CORE_FILE', __FILE__ );
define( 'SBP_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'SBP_CORE_URL', plugin_dir_url( __FILE__ ) );

// Feature flag Fase 1B: Taquilla pública de apuestas El Arrejuntao (bloqueada para el público hasta configuración final).
if ( ! defined( 'SBP_ENABLE_PUBLIC_LOTTERY_BETTING' ) ) {
	define( 'SBP_ENABLE_PUBLIC_LOTTERY_BETTING', false );
}

// Feature flag Fase 2: Casino Online habilitado.
if ( ! defined( 'SBP_ENABLE_CASINO_MODULE' ) ) {
	define( 'SBP_ENABLE_CASINO_MODULE', true );
}

/**
 * Indica si las apuestas de lotería El Arrejuntao están abiertas al público general.
 */
function sbp_is_public_lottery_open(): bool {
	if ( defined( 'SBP_ENABLE_PUBLIC_LOTTERY_BETTING' ) && SBP_ENABLE_PUBLIC_LOTTERY_BETTING ) {
		return true;
	}
	return '1' === (string) get_option( 'sbp_public_lottery_enabled', '0' );
}

/**
 * Permite operar la taquilla solo si está abierta al público o si el usuario es Administrador (modo configuración).
 */
function sbp_can_user_access_lottery_taquilla(): bool {
	if ( sbp_is_public_lottery_open() ) {
		return true;
	}
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

// Carga de clases principales.
require_once SBP_CORE_PATH . 'includes/class-roles.php';
require_once SBP_CORE_PATH . 'includes/class-activator.php';
require_once SBP_CORE_PATH . 'includes/class-seo.php';
require_once SBP_CORE_PATH . 'includes/class-seo-guardian.php';

// Módulos Fase 1A: Deportes, Marcadores, Noticias en Tiempo Real y Cabina de Comentaristas.
require_once SBP_CORE_PATH . 'modules/sports/cpt-matches.php';
require_once SBP_CORE_PATH . 'modules/sports/live-feed.php';
require_once SBP_CORE_PATH . 'modules/sports/commentators.php';
require_once SBP_CORE_PATH . 'modules/sports/news-sync.php';
require_once SBP_CORE_PATH . 'modules/sports/matchday-videos.php';

// Módulos Fase 1B: Billetera Única y Loterías.
require_once SBP_CORE_PATH . 'modules/wallet/class-wallet.php';
require_once SBP_CORE_PATH . 'modules/wallet/payments.php';
require_once SBP_CORE_PATH . 'modules/wallet/class-treasury.php';
require_once SBP_CORE_PATH . 'modules/lottery/cpt-draws.php';
require_once SBP_CORE_PATH . 'modules/lottery/class-invoices.php';
require_once SBP_CORE_PATH . 'modules/lottery/class-tickets.php';
require_once SBP_CORE_PATH . 'modules/lottery/admin-panel.php';

// Módulo Fase 2: Casino Online (catálogo, motor server-side y contrato de agregadores).
require_once SBP_CORE_PATH . 'modules/casino/interface-provider.php';
require_once SBP_CORE_PATH . 'modules/casino/cpt-games.php';
require_once SBP_CORE_PATH . 'modules/casino/class-casino-engine.php';

// Módulo Social: Auto-publicador nativo X (Twitter API v2) e Instagram Graph API.
require_once SBP_CORE_PATH . 'modules/social/class-social-autoposter.php';

// API REST Interna (/wp-json/sbp/v1/...).
require_once SBP_CORE_PATH . 'includes/class-rest-api.php';

// Hooks de activación y desactivación.
register_activation_hook( __FILE__, array( 'SBP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SBP_Activator', 'deactivate' ) );

/**
 * Inicialización principal del plugin.
 */
final class SBP_Core {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'boot_modules' ), 5 );
		add_action( 'rest_api_init', array( 'SBP_REST_API', 'register_routes' ) );
		add_action( 'user_register', array( $this, 'on_user_register' ) );
		add_action( 'register_form', array( $this, 'render_age_verification_field' ) );
		add_filter( 'registration_errors', array( $this, 'validate_age_verification' ), 10, 3 );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'send_headers', array( $this, 'send_nocache_headers_for_dynamic_routes' ) );
		add_action( 'admin_post_nopriv_sbp_frontend_register', array( $this, 'handle_frontend_registration' ) );
		add_action( 'admin_post_sbp_frontend_register', array( $this, 'handle_frontend_registration' ) );
		add_action( 'after_setup_theme', array( $this, 'hide_admin_bar_for_players' ) );
	}

	/**
	 * Oculta la barra negra superior de WordPress a jugadores estándar (`sbp_jugador`).
	 */
	public function hide_admin_bar_for_players(): void {
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'sbp_manage_lottery' ) ) {
			show_admin_bar( false );
		}
	}

	/**
	 * Inicializa los módulos activos del plugin.
	 */
	public function boot_modules(): void {
		SBP_SEO_Manager::init();
		SBP_SEO_Guardian::init();
		SBP_Sports_CPT::init();
		SBP_News_Sync::init();
		SBP_Matchday_Videos::init();
		SBP_Social_Autoposter::init();
		SBP_Lottery_CPT::init();
		SBP_Lottery_Invoices::init();
		SBP_Payments::init();
		SBP_Treasury_Admin::init();
		SBP_Lottery_Admin::init();
		SBP_Casino_CPT::init();
		SBP_Casino_Engine::init();
	}

	/**
	 * Crea billetera automáticamente y asigna rol sbp_jugador al registrarse.
	 */
	public function on_user_register( int $user_id ): void {
		$user = get_userdata( $user_id );
		if ( $user && empty( array_intersect( array( 'administrator', 'sbp_operador_loteria' ), (array) $user->roles ) ) ) {
			$user->set_role( 'sbp_jugador' );
		}
		SBP_Wallet::ensure_wallet( $user_id );
		update_user_meta( $user_id, '_sbp_age_verified_18', current_time( 'mysql' ) );
	}

	/**
	 * Campo obligatorio de verificación de mayoría de edad (+18) en el registro nativo.
	 */
	public function render_age_verification_field(): void {
		?>
		<p>
			<label for="sbp_age_confirm">
				<input type="checkbox" name="sbp_age_confirm" id="sbp_age_confirm" value="1" required />
				<?php esc_html_e( 'Confirmo que soy mayor de 18 años y acepto las políticas de Juego Responsable de Sportsbet Parlay.', 'sportsbet-core' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Valida la casilla +18 en el registro.
	 */
	public function validate_age_verification( WP_Error $errors, string $sanitized_user_login, string $user_email ): WP_Error {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- El formulario nativo de registro de WP valida su propio flujo.
		if ( empty( $_POST['sbp_age_confirm'] ) ) {
			$errors->add( 'sbp_age_error', __( '<strong>Error:</strong> Debes confirmar que eres mayor de 18 años para crear una cuenta.', 'sportsbet-core' ) );
		}
		return $errors;
	}

	/**
	 * Registra shortcodes reutilizables en páginas y constructores.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'sbp_live_scoreboard', array( $this, 'shortcode_live_scoreboard' ) );
		add_shortcode( 'sbp_lottery_taquilla', array( $this, 'shortcode_lottery_taquilla' ) );
		add_shortcode( 'sbp_account_dashboard', array( $this, 'shortcode_account_dashboard' ) );
	}

	public function shortcode_live_scoreboard(): string {
		ob_start();
		include SBP_CORE_PATH . 'templates/live-scoreboard.php';
		return (string) ob_get_clean();
	}

	public function shortcode_lottery_taquilla(): string {
		ob_start();
		include SBP_CORE_PATH . 'templates/lottery-taquilla.php';
		return (string) ob_get_clean();
	}

	public function shortcode_account_dashboard(): string {
		ob_start();
		include SBP_CORE_PATH . 'templates/account-dashboard.php';
		return (string) ob_get_clean();
	}

	/**
	 * Procesa el registro nativo desde `/mi-cuenta/?modo=registro` con validación +18,
	 * creación inmediata de Billetera Única y guardado de perfil fiscal para Factura Electrónica.
	 */
	public function handle_frontend_registration(): void {
		$redirect_raw = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';
		$redirect_to  = wp_validate_redirect( (string) $redirect_raw, home_url( '/mi-cuenta/' ) );
		$fail_base    = add_query_arg( 'modo', 'registro', home_url( '/mi-cuenta/' ) );

		$fail = static function ( string $msg ) use ( $fail_base ): void {
			wp_safe_redirect( add_query_arg( 'sbp_msg', rawurlencode( $msg ), $fail_base ) );
			exit;
		};

		if ( ! isset( $_POST['sbp_register_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbp_register_nonce'] ) ), 'sbp_register_action' ) ) {
			$fail( 'Tu sesión de seguridad expiró. Recarga la página e inténtalo nuevamente.' );
		}

		// Honeypot anti-bot silencioso.
		if ( ! empty( $_POST['sbp_company_website'] ) ) {
			$fail( 'No se pudo completar el registro.' );
		}

		// Rate limit básico por IP (máx. 6 registros/hora).
		$ip       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'sbp_reg_rl_' . md5( $ip );
		$attempts = (int) get_transient( $rate_key );
		if ( $attempts >= 6 ) {
			$fail( 'Has realizado demasiados intentos de registro. Intenta nuevamente en una hora.' );
		}

		$full_name = trim( sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) ) );
		$doc_type  = strtoupper( sanitize_text_field( wp_unslash( $_POST['doc_type'] ?? 'V' ) ) );
		$doc_num   = preg_replace( '/[^0-9.\-]/', '', sanitize_text_field( wp_unslash( $_POST['doc_number'] ?? '' ) ) );
		$phone     = trim( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$email     = trim( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
		$username  = trim( sanitize_user( wp_unslash( $_POST['username'] ?? '' ), true ) );
		$pass      = (string) wp_unslash( $_POST['password'] ?? '' );
		$pass2     = isset( $_POST['password_confirm'] ) ? (string) wp_unslash( $_POST['password_confirm'] ) : $pass;
		$age_ok    = ! empty( $_POST['sbp_age_confirm'] );

		if ( ! in_array( $doc_type, array( 'V', 'E', 'J', 'P' ), true ) ) {
			$doc_type = 'V';
		}
		if ( strlen( preg_replace( '/\D/', '', (string) $doc_num ) ) < 6 ) {
			$fail( 'Ingresa un número de Cédula o RIF válido (mínimo 6 dígitos).' );
		}
		if ( ! is_email( $email ) ) {
			$fail( 'Ingresa un correo electrónico válido.' );
		}
		if ( email_exists( $email ) ) {
			$fail( 'Ese correo electrónico ya está registrado. Inicia sesión con tu cuenta.' );
		}
		if ( strlen( $pass ) < 6 ) {
			$fail( 'La contraseña debe tener al menos 6 caracteres.' );
		}
		if ( $pass !== $pass2 ) {
			$fail( 'Las contraseñas no coinciden.' );
		}
		if ( ! $age_ok ) {
			$fail( 'Debes confirmar que eres mayor de 18 años para crear tu cuenta.' );
		}

		// Anti-fraude: bloquear múltiples cuentas con la misma Cédula si está activo en Plataforma Casino.
		$cedula_candidate = $doc_type . '-' . $doc_num;
		if ( class_exists( 'SBP_Casino_Engine' ) ) {
			$pcfg = SBP_Casino_Engine::get_platform_config();
			if ( ! empty( $pcfg['multi_account_block'] ) ) {
				global $wpdb;
				$dup_uid = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_sbp_cedula_rif' AND UPPER(meta_value) = %s LIMIT 1",
						strtoupper( $cedula_candidate )
					)
				);
				if ( $dup_uid > 0 ) {
					$fail( 'Ese documento de identidad ya está asociado a una cuenta activa. Inicia sesión o contacta a soporte.' );
				}
			}
		}

		// Auto-generar usuario limpio si no fue indicado.
		if ( '' === $username ) {
			$base     = sanitize_user( strstr( $email, '@', true ) ?: 'jugador', true );
			$base     = $base ?: 'jugador';
			$username = $base;
			$suffix   = 1;
			while ( username_exists( $username ) ) {
				$username = $base . $suffix;
				++$suffix;
			}
		} elseif ( username_exists( $username ) ) {
			$fail( 'Ese nombre de usuario ya existe. Elige otro o déjalo vacío.' );
		}

		if ( '' === $full_name ) {
			$full_name = ucfirst( preg_replace( '/[._-]+/', ' ', strstr( $email, '@', true ) ?: $username ) );
		}

		$parts      = preg_split( '/\s+/', $full_name, 2 );
		$first_name = (string) ( $parts[0] ?? $full_name );
		$last_name  = (string) ( $parts[1] ?? '' );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $pass,
				'display_name' => $full_name,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'role'         => 'sbp_jugador',
			)
		);

		if ( is_wp_error( $user_id ) || ! $user_id ) {
			$err_msg = is_wp_error( $user_id ) ? $user_id->get_error_message() : 'No se pudo crear tu cuenta.';
			$fail( $err_msg );
		}

		set_transient( $rate_key, $attempts + 1, HOUR_IN_SECONDS );

		$cedula_full = $doc_type . '-' . $doc_num;
		$ref_code    = strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['referral_code'] ?? '' ) ) ) );
		$delivery    = sanitize_key( wp_unslash( $_POST['invoice_delivery'] ?? 'both' ) );
		if ( ! in_array( $delivery, array( 'email', 'whatsapp', 'both' ), true ) ) {
			$delivery = 'both';
		}
		if ( '' !== $phone ) {
			update_user_meta( $user_id, '_sbp_phone', $phone );
		}
		if ( '' !== $ref_code ) {
			update_user_meta( $user_id, '_sbp_referral_code', $ref_code );
		}
		update_user_meta( $user_id, '_sbp_cedula_rif', $cedula_full );
		update_user_meta( $user_id, '_sbp_invoice_delivery', $delivery );
		update_user_meta( $user_id, '_sbp_age_verified_18', current_time( 'mysql' ) );
		update_user_meta( $user_id, '_sbp_onboarding_pending', '1' );

		if ( class_exists( 'SBP_Casino_Engine' ) ) {
			SBP_Casino_Engine::log_audit(
				'player_registered',
				sprintf( 'Nuevo jugador #%d (%s · %s)%s', (int) $user_id, $email, $cedula_full, '' !== $ref_code ? " · Ref {$ref_code}" : '' ),
				(int) $user_id
			);
		}

		if ( class_exists( 'SBP_Lottery_Invoices' ) ) {
			SBP_Lottery_Invoices::save_player_payment_profile(
				(int) $user_id,
				array(
					'payer_name'       => $full_name,
					'payer_cedula'     => $cedula_full,
					'payer_email'      => $email,
					'payer_phone'      => $phone,
					'invoice_delivery' => $delivery,
					'payment_method'   => 'Pago Móvil',
				)
			);
		}

		if ( class_exists( 'SBP_Wallet' ) ) {
			SBP_Wallet::ensure_wallet( (int) $user_id );
		}

		// Iniciar sesión automáticamente al recién registrado y abrir el asistente de configuración.
		wp_set_current_user( (int) $user_id );
		wp_set_auth_cookie( (int) $user_id, true );

		wp_safe_redirect(
			add_query_arg(
				array(
					'configurar' => '1',
					'sbp_ok'     => rawurlencode( '¡Cuenta creada! Completa tu perfil en minutos para activar recargas y Factura Electrónica.' ),
				),
				$redirect_to
			)
		);
		exit;
	}

	/**
	 * Excluye de caché las rutas financieras y dinámicas críticas.
	 */
	public function send_nocache_headers_for_dynamic_routes(): void {
		if ( is_page( array( 'mi-cuenta', 'loterias', 'casino' ) ) ) {
			nocache_headers();
		}
	}
}

SBP_Core::instance();
