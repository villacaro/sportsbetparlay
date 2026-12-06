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

// Feature flag Fase 2: Casino Online desactivado por defecto.
if ( ! defined( 'SBP_ENABLE_CASINO_MODULE' ) ) {
	define( 'SBP_ENABLE_CASINO_MODULE', false );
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

// Módulos Fase 1A: Deportes, Marcadores, Noticias en Tiempo Real y Cabina de Comentaristas.
require_once SBP_CORE_PATH . 'modules/sports/cpt-matches.php';
require_once SBP_CORE_PATH . 'modules/sports/live-feed.php';
require_once SBP_CORE_PATH . 'modules/sports/commentators.php';
require_once SBP_CORE_PATH . 'modules/sports/news-sync.php';

// Módulos Fase 1B: Billetera Única y Loterías.
require_once SBP_CORE_PATH . 'modules/wallet/class-wallet.php';
require_once SBP_CORE_PATH . 'modules/wallet/payments.php';
require_once SBP_CORE_PATH . 'modules/lottery/cpt-draws.php';
require_once SBP_CORE_PATH . 'modules/lottery/class-invoices.php';
require_once SBP_CORE_PATH . 'modules/lottery/class-tickets.php';
require_once SBP_CORE_PATH . 'modules/lottery/admin-panel.php';

// Módulo Fase 2: Casino Online (contrato + CPT siempre disponibles para preparación, lobby condicional).
require_once SBP_CORE_PATH . 'modules/casino/interface-provider.php';
require_once SBP_CORE_PATH . 'modules/casino/cpt-games.php';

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
	}

	/**
	 * Inicializa los módulos activos del plugin.
	 */
	public function boot_modules(): void {
		SBP_Sports_CPT::init();
		SBP_News_Sync::init();
		SBP_Social_Autoposter::init();
		SBP_Lottery_CPT::init();
		SBP_Lottery_Invoices::init();
		SBP_Payments::init();
		SBP_Lottery_Admin::init();
		SBP_Casino_CPT::init();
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
	 * Excluye de caché las rutas financieras y dinámicas críticas.
	 */
	public function send_nocache_headers_for_dynamic_routes(): void {
		if ( is_page( array( 'mi-cuenta', 'loterias' ) ) ) {
			nocache_headers();
		}
	}
}

SBP_Core::instance();
