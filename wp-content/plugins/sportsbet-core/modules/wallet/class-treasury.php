<?php
/**
 * Módulo Administrativo de Clientes Registrados, Movimientos Bancarios (Ingresos / Egresos)
 * y Comisiones Bancarias por Pago Móvil (`SBP_Treasury_Admin`).
 *
 * Funcionalidades:
 * - Tabla dedicada `wp_sbp_bank_movements` con trazabilidad completa de ingresos, egresos y comisiones.
 * - Configuración de cuentas oficiales de Pago Móvil Comercio (BDV 0102 y Bancamiga 0172) + tasas de comisión (%).
 * - Conciliación automática al aprobar recargas/retiros de clientes + registro manual de ingresos/egresos bancarios.
 * - Expediente individual por cliente (datos fiscales, WhatsApp, saldo, tickets, facturas y movimientos).
 * - Exportación contable a CSV (Clientes Registrados y Libro Bancario con Comisiones).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Treasury_Admin {

	public const CONFIG_OPTION = 'sbp_bank_treasury_config_v1';
	public const DB_VER_OPTION = 'sbp_bank_movements_db_v1';

	public static function init(): void {
		self::maybe_create_table();
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_standalone_portal' ), 1 );
		add_action( 'admin_post_nopriv_sbp_portal_login', array( __CLASS__, 'handle_portal_login' ) );
		add_action( 'admin_post_sbp_portal_login', array( __CLASS__, 'handle_portal_login' ) );
		add_action( 'admin_post_sbp_treasury_save_config', array( __CLASS__, 'handle_save_config' ) );
		add_action( 'admin_post_sbp_treasury_add_movement', array( __CLASS__, 'handle_add_movement' ) );
		add_action( 'admin_post_sbp_treasury_resolve_tx', array( __CLASS__, 'handle_resolve_tx' ) );
		add_action( 'admin_post_sbp_treasury_export_csv', array( __CLASS__, 'handle_export_csv' ) );
	}

	/**
	 * Sirve el portal administrativo independiente en `/administrativo/` sin pasar por wp-admin.
	 */
	public static function maybe_render_standalone_portal(): void {
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
		if ( 'administrativo' !== $path ) {
			return;
		}
		status_header( 200 );
		include SBP_CORE_PATH . 'templates/admin-portal.php';
		exit;
	}

	/**
	 * Procesa el inicio de sesión exclusivo del portal `/administrativo/`.
	 */
	public static function handle_portal_login(): void {
		$portal_url = home_url( '/administrativo/' );
		if ( ! isset( $_POST['sbp_portal_login_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbp_portal_login_nonce'] ) ), 'sbp_portal_login_action' ) ) {
			wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'Sesión expirada. Recarga e intenta nuevamente.' ), $portal_url ) );
			exit;
		}

		$login    = trim( sanitize_text_field( wp_unslash( $_POST['log'] ?? '' ) ) );
		$password = (string) wp_unslash( $_POST['pwd'] ?? '' );
		$remember = ! empty( $_POST['rememberme'] );

		if ( '' === $login || '' === $password ) {
			wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'Ingresa tu usuario y contraseña.' ), $portal_url ) );
			exit;
		}

		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $password,
				'remember'      => $remember,
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'Credenciales incorrectas. Verifica tu usuario y contraseña.' ), $portal_url ) );
			exit;
		}

		if ( ! user_can( $user, 'manage_options' ) && ! user_can( $user, 'sbp_manage_payments' ) && ! user_can( $user, 'sbp_manage_lottery' ) ) {
			wp_logout();
			wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'Tu cuenta no tiene permisos administrativos.' ), $portal_url ) );
			exit;
		}

		wp_safe_redirect( $portal_url );
		exit;
	}

	/**
	 * Determina si el formulario fue enviado desde el portal independiente `/administrativo/`.
	 */
	private static function portal_redirect_base( string $portal_sec, string $wp_tab ): string {
		if ( ! empty( $_POST['sbp_portal_return'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return add_query_arg( 'sec', $portal_sec, home_url( '/administrativo/' ) );
		}
		return add_query_arg(
			array(
				'page' => 'sbp-clients',
				'tab'  => $wp_tab,
			),
			admin_url( 'admin.php' )
		);
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_bank_movements';
	}

	/**
	 * Crea la tabla contable de movimientos bancarios e historial de comisiones Pago Móvil.
	 */
	public static function maybe_create_table(): void {
		if ( '1' === (string) get_option( self::DB_VER_OPTION, '' ) ) {
			return;
		}
		global $wpdb;
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			tx_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			direction VARCHAR(16) NOT NULL DEFAULT 'ingreso',
			procedure_type VARCHAR(40) NOT NULL DEFAULT 'recarga_cliente',
			bank_code VARCHAR(32) NOT NULL DEFAULT 'BDV_0102',
			bank_name VARCHAR(100) NOT NULL DEFAULT 'Banco de Venezuela (0102)',
			channel VARCHAR(60) NOT NULL DEFAULT 'Pago Móvil',
			reference_no VARCHAR(80) NOT NULL DEFAULT '',
			counterparty_name VARCHAR(160) NOT NULL DEFAULT '',
			counterparty_doc VARCHAR(60) NOT NULL DEFAULT '',
			counterparty_account VARCHAR(120) NOT NULL DEFAULT '',
			gross_amount_usd DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			exchange_rate DECIMAL(14,4) NOT NULL DEFAULT 50.0000,
			gross_amount_bs DECIMAL(16,2) NOT NULL DEFAULT 0.00,
			commission_pct DECIMAL(6,3) NOT NULL DEFAULT 0.000,
			commission_usd DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
			commission_bs DECIMAL(16,2) NOT NULL DEFAULT 0.00,
			net_amount_usd DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			net_amount_bs DECIMAL(16,2) NOT NULL DEFAULT 0.00,
			status VARCHAR(24) NOT NULL DEFAULT 'conciliado',
			notes TEXT NULL,
			operator_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY idx_user_id (user_id),
			KEY idx_tx_id (tx_id),
			KEY idx_direction (direction),
			KEY idx_bank_code (bank_code),
			KEY idx_created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
		update_option( self::DB_VER_OPTION, '1', false );
	}

	/**
	 * Devuelve las cuentas bancarias oficiales y porcentajes de comisión por Pago Móvil.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_bank_config(): array {
		$defaults = array(
			'bdv_label'          => 'BANCO DE VENEZUELA (0102) PAGO A COMERCIOS',
			'bdv_phone'          => '0412-0000102',
			'bdv_rif'            => 'J-40618734-8',
			'bdv_comm_in_pct'    => 1.50,
			'bdv_comm_out_pct'   => 0.30,
			'bm_label'           => 'BANCAMIGA (0172) PAGO MÓVIL COMERCIOS',
			'bm_phone'           => '0414-0000172',
			'bm_rif'             => 'J-40618734-8',
			'bm_comm_in_pct'     => 1.50,
			'bm_comm_out_pct'    => 0.30,
			'pm_comm_in_pct'     => 0.30,
			'pm_comm_out_pct'    => 0.30,
			'pm_fixed_fee_bs'    => 0.00,
		);
		$saved = get_option( self::CONFIG_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Mapea el nombre del método/banco a código estándar y tasa de comisión configurada.
	 *
	 * @return array{bank_code: string, bank_name: string, commission_pct: float, fixed_fee_bs: float}
	 */
	public static function resolve_bank_and_commission( string $method_or_code, string $direction = 'ingreso', string $channel = 'Pago Móvil' ): array {
		$cfg   = self::get_bank_config();
		$norm  = strtolower( trim( $method_or_code ) );
		$is_in = ( 'ingreso' === $direction );

		if ( str_contains( $norm, 'bancamiga' ) || str_contains( $norm, '0172' ) || 'bancamiga_0172' === $norm ) {
			$code = 'BANCAMIGA_0172';
			$name = 'Bancamiga (0172)';
			$pct  = $is_in ? (float) $cfg['bm_comm_in_pct'] : (float) $cfg['bm_comm_out_pct'];
		} elseif ( str_contains( $norm, 'venezuela' ) || str_contains( $norm, 'bdv' ) || str_contains( $norm, '0102' ) || 'bdv_0102' === $norm ) {
			$code = 'BDV_0102';
			$name = 'Banco de Venezuela (0102)';
			$pct  = $is_in ? (float) $cfg['bdv_comm_in_pct'] : (float) $cfg['bdv_comm_out_pct'];
		} else {
			$code = 'PAGO_MOVIL';
			$name = 'Pago Móvil Interbancario';
			$pct  = $is_in ? (float) $cfg['pm_comm_in_pct'] : (float) $cfg['pm_comm_out_pct'];
		}

		// Si es transferencia mismo banco, comisión por defecto 0% (salvo que se edite manualmente).
		if ( 'Transferencia Mismo Banco' === $channel ) {
			$pct = 0.0;
		}

		return array(
			'bank_code'      => $code,
			'bank_name'      => $name,
			'commission_pct' => max( 0.0, round( $pct, 3 ) ),
			'fixed_fee_bs'   => max( 0.0, round( (float) $cfg['pm_fixed_fee_bs'], 2 ) ),
		);
	}

	/**
	 * Tasa de cambio referencial activa (desde Facturación Electrónica).
	 */
	public static function get_exchange_rate(): float {
		if ( class_exists( 'SBP_Lottery_Invoices' ) ) {
			$ic = SBP_Lottery_Invoices::get_issuer_config();
			return max( 1.0, (float) ( $ic['exchange_rate'] ?? 50.0 ) );
		}
		return 50.0;
	}

	/**
	 * Registra un asiento en el libro bancario (`wp_sbp_bank_movements`) calculando comisiones Pago Móvil.
	 *
	 * @param array<string, mixed> $args Datos del movimiento bancario.
	 * @return int ID insertado (0 si falló).
	 */
	public static function record_movement( array $args ): int {
		global $wpdb;
		self::maybe_create_table();

		$direction = ( 'egreso' === (string) ( $args['direction'] ?? 'ingreso' ) ) ? 'egreso' : 'ingreso';
		$channel   = sanitize_text_field( (string) ( $args['channel'] ?? 'Pago Móvil' ) );
		$bank_info = self::resolve_bank_and_commission( (string) ( $args['bank_code'] ?? $args['bank_name'] ?? 'BDV_0102' ), $direction, $channel );

		$rate          = max( 1.0, (float) ( $args['exchange_rate'] ?? self::get_exchange_rate() ) );
		$gross_usd     = max( 0.0, round( (float) ( $args['gross_amount_usd'] ?? 0 ), 2 ) );
		$gross_bs      = round( $gross_usd * $rate, 2 );
		$comm_pct      = array_key_exists( 'commission_pct', $args ) && '' !== (string) $args['commission_pct']
			? max( 0.0, round( (float) $args['commission_pct'], 3 ) )
			: $bank_info['commission_pct'];
		$fixed_fee_bs  = 'Transferencia Mismo Banco' === $channel ? 0.0 : $bank_info['fixed_fee_bs'];
		$comm_bs       = round( ( $gross_bs * ( $comm_pct / 100.0 ) ) + $fixed_fee_bs, 2 );
		$comm_usd      = round( $comm_bs / $rate, 4 );

		// En un ingreso bancario, el banco descuenta la comisión del monto abonado (Neto = Bruto - Comisión).
		// En un egreso bancario, el banco debita el monto + comisión (Salida real = Bruto + Comisión).
		if ( 'ingreso' === $direction ) {
			$net_bs  = max( 0.0, round( $gross_bs - $comm_bs, 2 ) );
			$net_usd = max( 0.0, round( $gross_usd - $comm_usd, 2 ) );
		} else {
			$net_bs  = round( $gross_bs + $comm_bs, 2 );
			$net_usd = round( $gross_usd + $comm_usd, 2 );
		}

		$row = array(
			'tx_id'                => absint( $args['tx_id'] ?? 0 ),
			'user_id'              => absint( $args['user_id'] ?? 0 ),
			'direction'            => $direction,
			'procedure_type'       => sanitize_key( (string) ( $args['procedure_type'] ?? ( 'ingreso' === $direction ? 'recarga_cliente' : 'retiro_premio' ) ) ),
			'bank_code'            => $bank_info['bank_code'],
			'bank_name'            => $bank_info['bank_name'],
			'channel'              => $channel ?: 'Pago Móvil',
			'reference_no'         => sanitize_text_field( (string) ( $args['reference_no'] ?? '' ) ),
			'counterparty_name'    => sanitize_text_field( (string) ( $args['counterparty_name'] ?? '' ) ),
			'counterparty_doc'     => strtoupper( sanitize_text_field( (string) ( $args['counterparty_doc'] ?? '' ) ) ),
			'counterparty_account' => sanitize_text_field( (string) ( $args['counterparty_account'] ?? '' ) ),
			'gross_amount_usd'     => $gross_usd,
			'exchange_rate'        => $rate,
			'gross_amount_bs'      => $gross_bs,
			'commission_pct'       => $comm_pct,
			'commission_usd'       => $comm_usd,
			'commission_bs'        => $comm_bs,
			'net_amount_usd'       => $net_usd,
			'net_amount_bs'        => $net_bs,
			'status'               => sanitize_key( (string) ( $args['status'] ?? 'conciliado' ) ),
			'notes'                => sanitize_text_field( (string) ( $args['notes'] ?? '' ) ),
			'operator_id'          => absint( $args['operator_id'] ?? get_current_user_id() ),
			'created_at'           => current_time( 'mysql' ),
		);

		$ok = $wpdb->insert(
			self::table(),
			$row,
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%s', '%s', '%d', '%s' )
		);

		return false !== $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Sincroniza automáticamente una transacción aprobada de `wp_sbp_transactions` al libro bancario.
	 *
	 * @param array<string, mixed> $tx Fila de wp_sbp_transactions.
	 */
	public static function record_from_approved_wallet_tx( array $tx, string $bank_ref_override = '', ?float $custom_comm_pct = null ): int {
		$type = (string) ( $tx['type'] ?? '' );
		if ( ! in_array( $type, array( 'deposit', 'withdrawal' ), true ) ) {
			return 0;
		}

		$user_id   = (int) ( $tx['user_id'] ?? 0 );
		$notes     = (string) ( $tx['notes'] ?? '' );
		$direction = ( 'deposit' === $type ) ? 'ingreso' : 'egreso';
		$method    = 'Pago Móvil';
		if ( preg_match( '/M[eé]todo:\s*([^|]+)/u', $notes, $m ) ) {
			$method = trim( $m[1] );
		}

		$profile = ( $user_id > 0 && class_exists( 'SBP_Lottery_Invoices' ) ) ? SBP_Lottery_Invoices::get_player_payment_profile( $user_id ) : array();
		$account = (string) ( $profile['phone'] ?? '' );
		if ( preg_match( '/Destino:\s*([^|]+)/u', $notes, $dm ) ) {
			$account = trim( $dm[1] );
		}

		$ref = '' !== trim( $bank_ref_override ) ? trim( $bank_ref_override ) : (string) ( $tx['reference_id'] ?? '' );

		$args = array(
			'tx_id'                => (int) ( $tx['id'] ?? 0 ),
			'user_id'              => $user_id,
			'direction'            => $direction,
			'procedure_type'       => ( 'deposit' === $type ) ? 'recarga_cliente' : 'retiro_premio',
			'bank_code'            => $method,
			'channel'              => 'Pago Móvil',
			'reference_no'         => $ref,
			'counterparty_name'    => (string) ( $profile['full_name'] ?? '' ),
			'counterparty_doc'     => (string) ( $profile['cedula_rif'] ?? '' ),
			'counterparty_account' => $account,
			'gross_amount_usd'     => abs( (float) ( $tx['amount'] ?? 0 ) ),
			'status'               => 'conciliado',
			'notes'                => sprintf( 'Conciliado desde solicitud #%d · %s', (int) ( $tx['id'] ?? 0 ), $notes ),
			'operator_id'          => get_current_user_id(),
		);
		if ( null !== $custom_comm_pct ) {
			$args['commission_pct'] = $custom_comm_pct;
		}

		return self::record_movement( $args );
	}

	/**
	 * Registra el submenú "Clientes y Tesorería" dentro de Sportsbet Parlay en wp-admin.
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'sbp-dashboard',
			__( 'Clientes y Tesorería Bancaria', 'sportsbet-core' ),
			__( 'Clientes y Tesorería', 'sportsbet-core' ),
			'sbp_manage_payments',
			'sbp-clients',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Guarda configuración de cuentas bancarias (BDV / Bancamiga) y comisiones Pago Móvil.
	 */
	public static function handle_save_config(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_treasury_config_action', 'sbp_treasury_cfg_nonce' );

		$cfg = array(
			'bdv_label'        => sanitize_text_field( wp_unslash( $_POST['bdv_label'] ?? 'BANCO DE VENEZUELA (0102) PAGO A COMERCIOS' ) ),
			'bdv_phone'        => sanitize_text_field( wp_unslash( $_POST['bdv_phone'] ?? '' ) ),
			'bdv_rif'          => strtoupper( sanitize_text_field( wp_unslash( $_POST['bdv_rif'] ?? 'J-40618734-8' ) ) ),
			'bdv_comm_in_pct'  => max( 0.0, min( 25.0, (float) ( $_POST['bdv_comm_in_pct'] ?? 1.50 ) ) ),
			'bdv_comm_out_pct' => max( 0.0, min( 25.0, (float) ( $_POST['bdv_comm_out_pct'] ?? 0.30 ) ) ),
			'bm_label'         => sanitize_text_field( wp_unslash( $_POST['bm_label'] ?? 'BANCAMIGA (0172) PAGO MÓVIL COMERCIOS' ) ),
			'bm_phone'         => sanitize_text_field( wp_unslash( $_POST['bm_phone'] ?? '' ) ),
			'bm_rif'           => strtoupper( sanitize_text_field( wp_unslash( $_POST['bm_rif'] ?? 'J-40618734-8' ) ) ),
			'bm_comm_in_pct'   => max( 0.0, min( 25.0, (float) ( $_POST['bm_comm_in_pct'] ?? 1.50 ) ) ),
			'bm_comm_out_pct'  => max( 0.0, min( 25.0, (float) ( $_POST['bm_comm_out_pct'] ?? 0.30 ) ) ),
			'pm_comm_in_pct'   => max( 0.0, min( 25.0, (float) ( $_POST['pm_comm_in_pct'] ?? 0.30 ) ) ),
			'pm_comm_out_pct'  => max( 0.0, min( 25.0, (float) ( $_POST['pm_comm_out_pct'] ?? 0.30 ) ) ),
			'pm_fixed_fee_bs'  => max( 0.0, (float) ( $_POST['pm_fixed_fee_bs'] ?? 0.00 ) ),
		);
		update_option( self::CONFIG_OPTION, $cfg, false );

		wp_safe_redirect(
			add_query_arg(
				'sbp_ok',
				rawurlencode( 'Cuentas bancarias y comisiones de Pago Móvil actualizadas. Ya están visibles en /mi-cuenta/.' ),
				self::portal_redirect_base( 'config', 'config' )
			)
		);
		exit;
	}

	/**
	 * Resuelve (aprueba/rechaza) una solicitud pendiente directamente desde Tesorería, registrando ref bancaria y comisión.
	 */
	public static function handle_resolve_tx(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_treasury_resolve_action', 'sbp_treasury_tx_nonce' );

		$tx_id     = absint( $_POST['tx_id'] ?? 0 );
		$decision  = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		$bank_ref  = sanitize_text_field( wp_unslash( $_POST['bank_ref'] ?? '' ) );
		$comm_raw  = isset( $_POST['commission_pct'] ) && '' !== trim( (string) $_POST['commission_pct'] )
			? (float) wp_unslash( $_POST['commission_pct'] )
			: null;

		$res = SBP_Payments::resolve_pending_transaction( $tx_id, $decision, $bank_ref, $comm_raw );
		$url = self::portal_redirect_base( 'movimientos', 'movimientos' );
		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_err', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$msg = ( 'approve' === $decision )
				? 'Movimiento bancario aprobado, conciliado y comisión Pago Móvil registrada.'
				: 'Solicitud rechazada y fondos liberados correctamente.';
			$url = add_query_arg( 'sbp_ok', rawurlencode( $msg ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Registra manualmente un Ingreso Bancario, Egreso Bancario o Comisión (afectando billetera si aplica).
	 */
	public static function handle_add_movement(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_treasury_add_action', 'sbp_treasury_add_nonce' );

		$procedure   = sanitize_key( wp_unslash( $_POST['procedure_type'] ?? 'recarga_cliente' ) );
		$user_id     = absint( $_POST['user_id'] ?? 0 );
		$bank_code   = sanitize_text_field( wp_unslash( $_POST['bank_code'] ?? 'BDV_0102' ) );
		$channel     = sanitize_text_field( wp_unslash( $_POST['channel'] ?? 'Pago Móvil' ) );
		$amount_usd  = round( (float) ( $_POST['amount_usd'] ?? 0 ), 2 );
		$comm_raw    = isset( $_POST['commission_pct'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['commission_pct'] ) ) ) : '';
		$ref_no      = sanitize_text_field( wp_unslash( $_POST['reference_no'] ?? '' ) );
		$cp_name     = sanitize_text_field( wp_unslash( $_POST['counterparty_name'] ?? '' ) );
		$cp_doc      = strtoupper( sanitize_text_field( wp_unslash( $_POST['counterparty_doc'] ?? '' ) ) );
		$cp_account  = sanitize_text_field( wp_unslash( $_POST['counterparty_account'] ?? '' ) );
		$notes       = sanitize_text_field( wp_unslash( $_POST['notes'] ?? '' ) );
		$redirect_to = self::portal_redirect_base( 'movimientos', 'movimientos' );
		$err_to      = self::portal_redirect_base( 'registrar', 'registrar' );

		if ( $amount_usd <= 0 ) {
			wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'El monto debe ser mayor a $0.00.' ), $err_to ) );
			exit;
		}
		if ( '' === $ref_no ) {
			$ref_no = 'BCO-' . wp_date( 'YmdHis' );
		}

		$is_income = in_array( $procedure, array( 'recarga_cliente', 'ingreso_operativo' ), true );
		$direction = $is_income ? 'ingreso' : 'egreso';
		$tx_id     = 0;

		if ( in_array( $procedure, array( 'recarga_cliente', 'retiro_premio' ), true ) ) {
			if ( $user_id <= 0 ) {
				wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( 'Selecciona un cliente registrado para este procedimiento.' ), $err_to ) );
				exit;
			}
			$profile = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( $user_id ) : array();
			if ( '' === $cp_name ) {
				$cp_name = (string) ( $profile['full_name'] ?? '' );
			}
			if ( '' === $cp_doc ) {
				$cp_doc = (string) ( $profile['cedula_rif'] ?? '' );
			}
			if ( '' === $cp_account ) {
				$cp_account = (string) ( $profile['phone'] ?? '' );
			}

			$bank_meta = self::resolve_bank_and_commission( $bank_code, $direction, $channel );
			$tx_note   = sprintf( 'Método: %s (%s) | Ref: %s%s', $bank_meta['bank_name'], $channel, $ref_no, $notes ? ' | ' . $notes : '' );

			if ( 'recarga_cliente' === $procedure ) {
				$w_res = SBP_Wallet::credit( $user_id, $amount_usd, 'deposit', $ref_no, $tx_note );
			} else {
				$w_res = SBP_Wallet::debit( $user_id, $amount_usd, 'withdrawal', $ref_no, $tx_note );
			}

			if ( is_wp_error( $w_res ) ) {
				wp_safe_redirect( add_query_arg( 'sbp_err', rawurlencode( $w_res->get_error_message() ), $err_to ) );
				exit;
			}
			$tx_id = (int) ( $w_res['transaction_id'] ?? 0 );
		}

		$move_args = array(
			'tx_id'                => $tx_id,
			'user_id'              => $user_id,
			'direction'            => $direction,
			'procedure_type'       => $procedure,
			'bank_code'            => $bank_code,
			'channel'              => $channel,
			'reference_no'         => $ref_no,
			'counterparty_name'    => $cp_name,
			'counterparty_doc'     => $cp_doc,
			'counterparty_account' => $cp_account,
			'gross_amount_usd'     => $amount_usd,
			'status'               => 'conciliado',
			'notes'                => $notes ?: 'Registrado por operador en Tesorería',
			'operator_id'          => get_current_user_id(),
		);
		if ( '' !== $comm_raw ) {
			$move_args['commission_pct'] = (float) $comm_raw;
		}
		if ( 'comision_bancaria' === $procedure ) {
			// Cargo bancario puro: 100% del monto se refleja en la columna de comisión para consolidarlo en totales.
			$move_args['commission_pct'] = 100.0;
		}

		self::record_movement( $move_args );

		$ok_msg = 'ingreso' === $direction
			? sprintf( 'Ingreso bancario de $%0.2f (Ref: %s) registrado y conciliado.', $amount_usd, $ref_no )
			: sprintf( 'Egreso bancario de $%0.2f (Ref: %s) registrado y conciliado.', $amount_usd, $ref_no );

		wp_safe_redirect( add_query_arg( 'sbp_ok', rawurlencode( $ok_msg ), $redirect_to ) );
		exit;
	}

	/**
	 * Exporta Clientes Registrados o Libro Bancario (con Comisiones Pago Móvil) en formato CSV para Excel.
	 */
	public static function handle_export_csv(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_treasury_export_action', 'sbp_export_nonce' );

		global $wpdb;
		$kind = sanitize_key( wp_unslash( $_GET['kind'] ?? 'movements' ) );
		$date = wp_date( 'Ymd-His' );

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="sportsbet-' . $kind . '-' . $date . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		if ( ! $out ) {
			exit;
		}
		// BOM UTF-8 para que Excel abra acentos correctamente.
		fwrite( $out, "\xEF\xBB\xBF" );

		if ( 'clients' === $kind ) {
			fputcsv( $out, array( 'ID', 'Codigo', 'Nombre', 'Correo', 'Cedula/RIF', 'Telefono/WhatsApp', 'Entrega Factura', 'Saldo Disponible USD', 'Saldo Bloqueado USD', 'Fecha Registro' ) );
			$users = get_users( array( 'orderby' => 'ID', 'order' => 'DESC', 'number' => 1000 ) );
			foreach ( $users as $u ) {
				$w    = SBP_Wallet::get_wallet( (int) $u->ID );
				$prof = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( (int) $u->ID ) : array();
				fputcsv(
					$out,
					array(
						$u->ID,
						$prof['user_code'] ?? ( 'USR-' . str_pad( (string) $u->ID, 5, '0', STR_PAD_LEFT ) ),
						$prof['full_name'] ?? $u->display_name,
						$u->user_email,
						$prof['cedula_rif'] ?? '',
						$prof['phone'] ?? '',
						$prof['invoice_delivery'] ?? 'both',
						number_format( (float) ( $w['balance_available'] ?? 0 ), 2, '.', '' ),
						number_format( (float) ( $w['balance_locked'] ?? 0 ), 2, '.', '' ),
						$u->user_registered,
					)
				);
			}
		} else {
			fputcsv( $out, array( 'ID', 'Fecha', 'Direccion', 'Procedimiento', 'Banco', 'Canal', 'Referencia', 'Titular', 'CI/RIF', 'Cuenta/Telf', 'Bruto USD', 'Tasa Bs', 'Bruto Bs', 'Comision %', 'Comision USD', 'Comision Bs', 'Neto Banco USD', 'Neto Banco Bs', 'Estado', 'Notas' ) );
			$tbl  = self::table();
			$rows = $wpdb->get_results( "SELECT * FROM {$tbl} ORDER BY id DESC LIMIT 2000", ARRAY_A );
			foreach ( (array) $rows as $r ) {
				fputcsv(
					$out,
					array(
						$r['id'],
						$r['created_at'],
						strtoupper( (string) $r['direction'] ),
						$r['procedure_type'],
						$r['bank_name'],
						$r['channel'],
						$r['reference_no'],
						$r['counterparty_name'],
						$r['counterparty_doc'],
						$r['counterparty_account'],
						$r['gross_amount_usd'],
						$r['exchange_rate'],
						$r['gross_amount_bs'],
						$r['commission_pct'],
						$r['commission_usd'],
						$r['commission_bs'],
						$r['net_amount_usd'],
						$r['net_amount_bs'],
						strtoupper( (string) $r['status'] ),
						$r['notes'],
					)
				);
			}
		}

		fclose( $out );
		exit;
	}

	/**
	 * Etiqueta legible de cada procedimiento bancario.
	 */
	private static function procedure_label( string $proc ): string {
		$map = array(
			'recarga_cliente'     => 'Ingreso · Recarga Cliente',
			'retiro_premio'       => 'Egreso · Pago Retiro / Premio',
			'ingreso_operativo'   => 'Ingreso · Operativo / Caja',
			'egreso_operativo'    => 'Egreso · Gasto / Proveedor',
			'comision_bancaria'   => 'Egreso · Comisión Bancaria',
			'ajuste_conciliacion' => 'Ajuste de Conciliación',
		);
		return $map[ $proc ] ?? ucfirst( str_replace( '_', ' ', $proc ) );
	}

	/**
	 * Renderiza el Panel Administrativo completo de Clientes Registrados, Ingresos/Egresos y Comisiones Pago Móvil.
	 */
	public static function render_admin_page(): void {
		global $wpdb;
		self::maybe_create_table();

		$tab          = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'clientes'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view_client  = isset( $_GET['client_id'] ) ? absint( $_GET['client_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search_q     = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$f_dir        = isset( $_GET['dir'] ) ? sanitize_key( wp_unslash( $_GET['dir'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$f_bank       = isset( $_GET['bank'] ) ? sanitize_text_field( wp_unslash( $_GET['bank'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$f_from       = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$f_to         = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$cfg          = self::get_bank_config();
		$rate         = self::get_exchange_rate();
		$bank_tbl     = self::table();
		$wallets_tbl  = SBP_Wallet::wallets_table();
		$tx_tbl       = SBP_Wallet::transactions_table();
		$tickets_tbl  = SBP_Lottery_Tickets::table();

		// KPIs globales.
		$all_users    = get_users( array( 'orderby' => 'ID', 'order' => 'DESC', 'number' => 500 ) );
		$total_users  = count( $all_users );
		$verified_cnt = 0;
		$today_str    = wp_date( 'Y-m-d' );
		$today_users  = 0;
		foreach ( $all_users as $u ) {
			if ( '' !== trim( (string) get_user_meta( $u->ID, '_sbp_cedula_rif', true ) ) && '' !== trim( (string) get_user_meta( $u->ID, '_sbp_phone', true ) ) ) {
				++$verified_cnt;
			}
			if ( str_starts_with( (string) $u->user_registered, $today_str ) ) {
				++$today_users;
			}
		}

		$wallet_totals = $wpdb->get_row( "SELECT COALESCE(SUM(balance_available),0) AS avail, COALESCE(SUM(balance_locked),0) AS locked FROM {$wallets_tbl}", ARRAY_A );
		$pending_txs   = $wpdb->get_results( "SELECT * FROM {$tx_tbl} WHERE status = 'pending' AND type IN ('deposit','withdrawal') ORDER BY id DESC", ARRAY_A );

		$bank_summary  = $wpdb->get_results(
			"SELECT bank_code, bank_name, direction,
				COUNT(*) AS cnt,
				COALESCE(SUM(gross_amount_usd),0) AS gross_usd,
				COALESCE(SUM(gross_amount_bs),0) AS gross_bs,
				COALESCE(SUM(commission_usd),0) AS comm_usd,
				COALESCE(SUM(commission_bs),0) AS comm_bs,
				COALESCE(SUM(net_amount_usd),0) AS net_usd,
				COALESCE(SUM(net_amount_bs),0) AS net_bs
			FROM {$bank_tbl}
			WHERE status = 'conciliado'
			GROUP BY bank_code, bank_name, direction",
			ARRAY_A
		);

		$kpi_in_usd   = 0.0;
		$kpi_in_bs    = 0.0;
		$kpi_out_usd  = 0.0;
		$kpi_out_bs   = 0.0;
		$kpi_comm_usd = 0.0;
		$kpi_comm_bs  = 0.0;
		$per_bank     = array(
			'BDV_0102'       => array( 'name' => 'Banco de Venezuela (0102)', 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'comm_bs' => 0.0, 'net_usd' => 0.0, 'cnt' => 0 ),
			'BANCAMIGA_0172' => array( 'name' => 'Bancamiga (0172)', 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'comm_bs' => 0.0, 'net_usd' => 0.0, 'cnt' => 0 ),
			'PAGO_MOVIL'     => array( 'name' => 'Pago Móvil Interbancario', 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'comm_bs' => 0.0, 'net_usd' => 0.0, 'cnt' => 0 ),
		);

		foreach ( (array) $bank_summary as $bs ) {
			$bc  = (string) $bs['bank_code'];
			$dir = (string) $bs['direction'];
			if ( ! isset( $per_bank[ $bc ] ) ) {
				$per_bank[ $bc ] = array( 'name' => (string) $bs['bank_name'], 'in_usd' => 0.0, 'out_usd' => 0.0, 'comm_usd' => 0.0, 'comm_bs' => 0.0, 'net_usd' => 0.0, 'cnt' => 0 );
			}
			$per_bank[ $bc ]['cnt']      += (int) $bs['cnt'];
			$per_bank[ $bc ]['comm_usd'] += (float) $bs['comm_usd'];
			$per_bank[ $bc ]['comm_bs']  += (float) $bs['comm_bs'];
			$kpi_comm_usd                += (float) $bs['comm_usd'];
			$kpi_comm_bs                 += (float) $bs['comm_bs'];

			if ( 'ingreso' === $dir ) {
				$kpi_in_usd                 += (float) $bs['gross_usd'];
				$kpi_in_bs                  += (float) $bs['gross_bs'];
				$per_bank[ $bc ]['in_usd']  += (float) $bs['gross_usd'];
				$per_bank[ $bc ]['net_usd'] += (float) $bs['net_usd'];
			} else {
				$kpi_out_usd                += (float) $bs['gross_usd'];
				$kpi_out_bs                 += (float) $bs['gross_bs'];
				$per_bank[ $bc ]['out_usd'] += (float) $bs['gross_usd'];
				$per_bank[ $bc ]['net_usd'] -= (float) $bs['net_usd'];
			}
		}

		$net_bank_usd = round( ( $kpi_in_usd - $kpi_out_usd ) - $kpi_comm_usd, 2 );
		$base_url     = admin_url( 'admin.php?page=sbp-clients' );
		?>
		<div class="wrap sbp-treasury-wrap">
			<style>
				.sbp-tr-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px; }
				.sbp-tr-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:18px; }
				.sbp-tr-kpi { background:#fff; border:1px solid #dcdcde; border-radius:12px; padding:14px 16px; box-shadow:0 2px 6px rgba(0,0,0,0.03); }
				.sbp-tr-kpi span { display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:0.04em; }
				.sbp-tr-kpi strong { display:block; font-size:22px; margin:4px 0 2px; color:#0f172a; }
				.sbp-tr-kpi small { color:#64748b; font-size:12px; }
				.sbp-tr-kpi--in { border-left:4px solid #16a34a; }
				.sbp-tr-kpi--out { border-left:4px solid #dc2626; }
				.sbp-tr-kpi--comm { border-left:4px solid #d97706; }
				.sbp-tr-kpi--net { border-left:4px solid #c81d77; }
				.sbp-tr-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px; border-bottom:2px solid #e2e8f0; padding-bottom:10px; }
				.sbp-tr-tab { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:8px; background:#f1f5f9; color:#334155; font-weight:700; text-decoration:none; font-size:13px; }
				.sbp-tr-tab.is-active { background:#c81d77; color:#fff; }
				.sbp-tr-card { background:#fff; border:1px solid #dcdcde; border-radius:12px; padding:18px; margin-bottom:18px; }
				.sbp-tr-badge { display:inline-block; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700; }
				.sbp-tr-badge--in { background:#dcfce7; color:#15803d; }
				.sbp-tr-badge--out { background:#fee2e2; color:#b91c1c; }
				.sbp-tr-badge--pend { background:#fef3c7; color:#b45309; }
				.sbp-tr-badge--ok { background:#e0f2fe; color:#0369a1; }
				.sbp-tr-form-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px; }
				.sbp-tr-form-grid label { display:flex; flex-direction:column; gap:5px; font-weight:600; font-size:13px; }
				.sbp-tr-form-grid input, .sbp-tr-form-grid select { padding:7px 10px; border-radius:6px; border:1px solid #cbd5e1; }
				.sbp-tr-calc { background:#f8fafc; border:1px dashed #94a3b8; border-radius:10px; padding:14px; margin:14px 0; display:flex; flex-wrap:wrap; gap:20px; }
				.sbp-tr-calc div span { display:block; font-size:11px; text-transform:uppercase; color:#64748b; font-weight:700; }
				.sbp-tr-calc div strong { font-size:16px; color:#0f172a; }
			</style>

			<div class="sbp-tr-head">
				<div>
					<h1 style="margin:0;">🏦 Sportsbet Parlay — Administrativo de Clientes y Tesorería Bancaria</h1>
					<p style="margin:4px 0 0;color:#64748b;">Control de clientes registrados (+18), ingresos y egresos bancarios (BDV 0102 / Bancamiga 0172) y comisiones por Pago Móvil (Tasa ref.: Bs. <?php echo esc_html( number_format( $rate, 2, ',', '.' ) ); ?>/USD).</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sbp_treasury_export_csv&kind=clients' ), 'sbp_treasury_export_action', 'sbp_export_nonce' ) ); ?>">📥 Exportar Clientes CSV</a>
					<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sbp_treasury_export_csv&kind=movements' ), 'sbp_treasury_export_action', 'sbp_export_nonce' ) ); ?>">📥 Exportar Libro Bancario CSV</a>
				</div>
			</div>

			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<!-- KPIS GLOBALES -->
			<div class="sbp-tr-kpis">
				<div class="sbp-tr-kpi">
					<span>👥 Clientes Registrados (+18)</span>
					<strong><?php echo esc_html( (string) $total_users ); ?></strong>
					<small>Verificados: <?php echo esc_html( (string) $verified_cnt ); ?> · Hoy: +<?php echo esc_html( (string) $today_users ); ?></small>
				</div>
				<div class="sbp-tr-kpi sbp-tr-kpi--in">
					<span>🟢 Ingresos Bancarios (Bruto)</span>
					<strong style="color:#15803d;">$<?php echo esc_html( number_format( $kpi_in_usd, 2 ) ); ?></strong>
					<small>Bs. <?php echo esc_html( number_format( $kpi_in_bs, 2, ',', '.' ) ); ?></small>
				</div>
				<div class="sbp-tr-kpi sbp-tr-kpi--out">
					<span>🔴 Egresos Bancarios (Bruto)</span>
					<strong style="color:#b91c1c;">$<?php echo esc_html( number_format( $kpi_out_usd, 2 ) ); ?></strong>
					<small>Bs. <?php echo esc_html( number_format( $kpi_out_bs, 2, ',', '.' ) ); ?></small>
				</div>
				<div class="sbp-tr-kpi sbp-tr-kpi--comm">
					<span>🧾 Comisiones Pago Móvil</span>
					<strong style="color:#b45309;">$<?php echo esc_html( number_format( $kpi_comm_usd, 2 ) ); ?></strong>
					<small>Bs. <?php echo esc_html( number_format( $kpi_comm_bs, 2, ',', '.' ) ); ?> acumulados</small>
				</div>
				<div class="sbp-tr-kpi sbp-tr-kpi--net">
					<span>💼 Flujo Neto Banco / Billeteras</span>
					<strong style="color:#c81d77;">$<?php echo esc_html( number_format( $net_bank_usd, 2 ) ); ?></strong>
					<small>Saldo clientes: $<?php echo esc_html( number_format( (float) ( $wallet_totals['avail'] ?? 0 ), 2 ) ); ?> · Pend.: <?php echo esc_html( (string) count( $pending_txs ) ); ?></small>
				</div>
			</div>

			<!-- NAVEGACIÓN DE PESTAÑAS -->
			<nav class="sbp-tr-tabs">
				<a class="sbp-tr-tab <?php echo 'clientes' === $tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'clientes', $base_url ) ); ?>">👥 Clientes Registrados (<?php echo esc_html( (string) $total_users ); ?>)</a>
				<a class="sbp-tr-tab <?php echo 'movimientos' === $tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'movimientos', $base_url ) ); ?>">🏦 Movimientos Bancarios y Comisiones <?php echo count( $pending_txs ) > 0 ? '(' . esc_html( (string) count( $pending_txs ) ) . ' pend.)' : ''; ?></a>
				<a class="sbp-tr-tab <?php echo 'registrar' === $tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'registrar', $base_url ) ); ?>">➕ Registrar Ingreso / Egreso</a>
				<a class="sbp-tr-tab <?php echo 'config' === $tab ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'config', $base_url ) ); ?>">⚙️ Bancos y Comisiones Pago Móvil</a>
			</nav>

			<?php if ( $view_client > 0 ) : ?>
				<?php self::render_client_detail_card( $view_client, $base_url, $rate ); ?>
			<?php endif; ?>

			<?php if ( 'clientes' === $tab ) : ?>
				<div class="sbp-tr-card">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
						<h2 style="margin:0;">Directorio de Clientes Registrados (+18)</h2>
						<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;gap:8px;">
							<input type="hidden" name="page" value="sbp-clients" />
							<input type="hidden" name="tab" value="clientes" />
							<input type="search" name="q" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Buscar por nombre, C.I., correo o teléfono..." style="width:280px;" />
							<button type="submit" class="button">Buscar</button>
							<?php if ( '' !== $search_q ) : ?>
								<a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'clientes', $base_url ) ); ?>">Limpiar</a>
							<?php endif; ?>
						</form>
					</div>

					<table class="widefat striped">
						<thead>
							<tr>
								<th>ID / Cliente</th>
								<th>C.I. / RIF</th>
								<th>Teléfono / WhatsApp</th>
								<th>Factura Digital</th>
								<th>Saldo Disp.</th>
								<th>Bloqueado</th>
								<th>Tickets</th>
								<th>Registro</th>
								<th>Acción</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$shown = 0;
							foreach ( $all_users as $u ) :
								$uid  = (int) $u->ID;
								$prof = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( $uid ) : array();
								$w    = SBP_Wallet::get_wallet( $uid );
								$name = (string) ( $prof['full_name'] ?? $u->display_name );
								$ced  = (string) ( $prof['cedula_rif'] ?? '' );
								$ph   = (string) ( $prof['phone'] ?? '' );
								$uc   = (string) ( $prof['user_code'] ?? ( 'USR-' . str_pad( (string) $uid, 5, '0', STR_PAD_LEFT ) ) );
								$delv = (string) ( $prof['invoice_delivery'] ?? 'both' );

								if ( '' !== $search_q ) {
									$hay = strtolower( $uc . ' ' . $name . ' ' . $u->user_email . ' ' . $ced . ' ' . $ph );
									if ( ! str_contains( $hay, strtolower( $search_q ) ) ) {
										continue;
									}
								}
								++$shown;
								$t_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tickets_tbl} WHERE user_id = %d", $uid ) );
								$wa_num  = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::normalize_ve_whatsapp_phone( $ph ) : '';
								?>
								<tr>
									<td>
										<strong><?php echo esc_html( $name ); ?></strong><br />
										<small><code><?php echo esc_html( $uc ); ?></code> · <?php echo esc_html( $u->user_email ); ?></small>
									</td>
									<td><?php echo $ced ? '<strong>' . esc_html( $ced ) . '</strong>' : '<span style="color:#94a3b8;">Pendiente</span>'; ?></td>
									<td>
										<?php if ( '' !== $ph ) : ?>
											<?php echo esc_html( $ph ); ?>
											<?php if ( '' !== $wa_num ) : ?>
												<br /><a href="<?php echo esc_url( 'https://wa.me/' . $wa_num ); ?>" target="_blank" rel="noopener" style="font-size:11px;color:#15803d;font-weight:700;">💬 WhatsApp</a>
											<?php endif; ?>
										<?php else : ?>
											<span style="color:#94a3b8;">—</span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::delivery_label( $delv ) : $delv ); ?></td>
									<td><strong style="color:#15803d;">$<?php echo esc_html( number_format( (float) ( $w['balance_available'] ?? 0 ), 2 ) ); ?></strong></td>
									<td>$<?php echo esc_html( number_format( (float) ( $w['balance_locked'] ?? 0 ), 2 ) ); ?></td>
									<td><?php echo esc_html( (string) $t_count ); ?></td>
									<td><small><?php echo esc_html( $u->user_registered ); ?></small></td>
									<td>
										<a class="button button-small button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'clientes', 'client_id' => $uid ), $base_url ) ); ?>">🔍 Ver Ficha</a>
									</td>
								</tr>
							<?php endforeach; ?>
							<?php if ( 0 === $shown ) : ?>
								<tr><td colspan="9">No se encontraron clientes con ese criterio.</td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

			<?php elseif ( 'movimientos' === $tab ) : ?>
				<!-- RESUMEN POR BANCO Y COMISIONES -->
				<div class="sbp-tr-card">
					<h2 style="margin:0 0 12px;">Resumen Consolidado por Banco y Comisiones Pago Móvil</h2>
					<table class="widefat striped">
						<thead>
							<tr>
								<th>Banco / Canal</th>
								<th>Movimientos</th>
								<th>🟢 Total Ingresos (Bruto)</th>
								<th>🔴 Total Egresos (Bruto)</th>
								<th>🧾 Comisiones Pago Móvil</th>
								<th>💼 Flujo Neto Real en Banco</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $per_bank as $b_row ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $b_row['name'] ); ?></strong></td>
									<td><?php echo esc_html( (string) $b_row['cnt'] ); ?></td>
									<td style="color:#15803d;font-weight:700;">+$<?php echo esc_html( number_format( $b_row['in_usd'], 2 ) ); ?></td>
									<td style="color:#b91c1c;font-weight:700;">-$<?php echo esc_html( number_format( $b_row['out_usd'], 2 ) ); ?></td>
									<td style="color:#b45309;font-weight:700;">$<?php echo esc_html( number_format( $b_row['comm_usd'], 2 ) ); ?> <small>(Bs. <?php echo esc_html( number_format( $b_row['comm_bs'], 2, ',', '.' ) ); ?>)</small></td>
									<td><strong>$<?php echo esc_html( number_format( $b_row['net_usd'], 2 ) ); ?></strong></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<!-- SOLICITUDES PENDIENTES POR CONCILIAR -->
				<?php if ( ! empty( $pending_txs ) ) : ?>
					<div class="sbp-tr-card" style="border-left:4px solid #d97706;">
						<h2 style="margin:0 0 12px;">⏳ Solicitudes Bancarias Pendientes por Aprobar y Conciliar (<?php echo esc_html( (string) count( $pending_txs ) ); ?>)</h2>
						<table class="widefat striped">
							<thead>
								<tr>
									<th>#TX</th>
									<th>Cliente</th>
									<th>Procedimiento</th>
									<th>Monto USD / Bs.</th>
									<th>Referencia y Datos</th>
									<th>Conciliar (Ref. Pago + Comisión %)</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $pending_txs as $ptx ) : ?>
									<?php
									$pu     = get_userdata( (int) $ptx['user_id'] );
									$is_dep = ( 'deposit' === $ptx['type'] );
									$p_dir  = $is_dep ? 'ingreso' : 'egreso';
									$pmeth  = 'Pago Móvil';
									if ( preg_match( '/M[eé]todo:\s*([^|]+)/u', (string) $ptx['notes'], $pm ) ) {
										$pmeth = trim( $pm[1] );
									}
									$b_def  = self::resolve_bank_and_commission( $pmeth, $p_dir );
									$amt    = abs( (float) $ptx['amount'] );
									?>
									<tr>
										<td>#<?php echo esc_html( (string) $ptx['id'] ); ?></td>
										<td>
											<strong><?php echo esc_html( $pu ? $pu->display_name : 'Usuario #' . $ptx['user_id'] ); ?></strong><br />
											<small><?php echo esc_html( $ptx['created_at'] ); ?></small>
										</td>
										<td>
											<span class="sbp-tr-badge <?php echo $is_dep ? 'sbp-tr-badge--in' : 'sbp-tr-badge--out'; ?>">
												<?php echo $is_dep ? 'INGRESO · RECARGA' : 'EGRESO · RETIRO'; ?>
											</span>
										</td>
										<td>
											<strong>$<?php echo esc_html( number_format( $amt, 2 ) ); ?></strong><br />
											<small>Bs. <?php echo esc_html( number_format( $amt * $rate, 2, ',', '.' ) ); ?></small>
										</td>
										<td><code><?php echo esc_html( (string) $ptx['reference_id'] ); ?></code><br /><small><?php echo esc_html( (string) $ptx['notes'] ); ?></small></td>
										<td>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
												<input type="hidden" name="action" value="sbp_treasury_resolve_tx" />
												<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $ptx['id'] ); ?>" />
												<?php wp_nonce_field( 'sbp_treasury_resolve_action', 'sbp_treasury_tx_nonce' ); ?>
												<input type="text" name="bank_ref" value="<?php echo esc_attr( (string) $ptx['reference_id'] ); ?>" placeholder="Ref. bancaria" style="width:120px;" title="Referencia bancaria de conciliación" />
												<input type="number" name="commission_pct" value="<?php echo esc_attr( (string) $b_def['commission_pct'] ); ?>" step="0.01" min="0" max="25" style="width:74px;" title="% Comisión Pago Móvil" />%
												<button type="submit" name="decision" value="approve" class="button button-primary button-small">✓ Aprobar</button>
												<button type="submit" name="decision" value="reject" class="button button-small">✕ Rechazar</button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<!-- LIBRO DE MOVIMIENTOS BANCARIOS -->
				<div class="sbp-tr-card">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
						<h2 style="margin:0;">Libro de Movimientos Bancarios (Ingresos, Egresos y Comisiones)</h2>
						<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
							<input type="hidden" name="page" value="sbp-clients" />
							<input type="hidden" name="tab" value="movimientos" />
							<select name="dir">
								<option value="">Todos (Ingresos y Egresos)</option>
								<option value="ingreso" <?php selected( $f_dir, 'ingreso' ); ?>>🟢 Solo Ingresos</option>
								<option value="egreso" <?php selected( $f_dir, 'egreso' ); ?>>🔴 Solo Egresos</option>
							</select>
							<select name="bank">
								<option value="">Todos los bancos</option>
								<option value="BDV_0102" <?php selected( $f_bank, 'BDV_0102' ); ?>>Banco de Venezuela (0102)</option>
								<option value="BANCAMIGA_0172" <?php selected( $f_bank, 'BANCAMIGA_0172' ); ?>>Bancamiga (0172)</option>
								<option value="PAGO_MOVIL" <?php selected( $f_bank, 'PAGO_MOVIL' ); ?>>Pago Móvil Interbancario</option>
							</select>
							<input type="date" name="from" value="<?php echo esc_attr( $f_from ); ?>" title="Desde" />
							<input type="date" name="to" value="<?php echo esc_attr( $f_to ); ?>" title="Hasta" />
							<input type="search" name="q" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Referencia o titular..." style="width:165px;" />
							<button type="submit" class="button">Filtrar</button>
						</form>
					</div>

					<?php
					$where = array( '1=1' );
					$args  = array();
					if ( in_array( $f_dir, array( 'ingreso', 'egreso' ), true ) ) {
						$where[] = 'direction = %s';
						$args[]  = $f_dir;
					}
					if ( '' !== $f_bank ) {
						$where[] = 'bank_code = %s';
						$args[]  = $f_bank;
					}
					if ( '' !== $f_from ) {
						$where[] = 'created_at >= %s';
						$args[]  = $f_from . ' 00:00:00';
					}
					if ( '' !== $f_to ) {
						$where[] = 'created_at <= %s';
						$args[]  = $f_to . ' 23:59:59';
					}
					if ( '' !== $search_q ) {
						$like    = '%' . $wpdb->esc_like( $search_q ) . '%';
						$where[] = '(reference_no LIKE %s OR counterparty_name LIKE %s OR counterparty_doc LIKE %s OR notes LIKE %s)';
						$args[]  = $like;
						$args[]  = $like;
						$args[]  = $like;
						$args[]  = $like;
					}
					$sql_where = implode( ' AND ', $where );
					$sql_q     = "SELECT * FROM {$bank_tbl} WHERE {$sql_where} ORDER BY id DESC LIMIT 150";
					$moves     = ! empty( $args ) ? $wpdb->get_results( $wpdb->prepare( $sql_q, $args ), ARRAY_A ) : $wpdb->get_results( $sql_q, ARRAY_A );
					?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th>#ID / Fecha</th>
								<th>Procedimiento</th>
								<th>Banco / Canal</th>
								<th>Titular / Ref.</th>
								<th>Bruto (USD / Bs.)</th>
								<th>Comisión Pago Móvil</th>
								<th>Neto Banco</th>
								<th>Estado</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $moves ) ) : ?>
								<tr><td colspan="8">Aún no hay movimientos bancarios registrados con estos filtros. Aprueba una recarga/retiro o registra un ingreso/egreso en la pestaña <strong>➕ Registrar Ingreso / Egreso</strong>.</td></tr>
							<?php else : ?>
								<?php foreach ( $moves as $mv ) : ?>
									<?php $is_in = ( 'ingreso' === $mv['direction'] ); ?>
									<tr>
										<td><strong>#<?php echo esc_html( (string) $mv['id'] ); ?></strong><br /><small><?php echo esc_html( $mv['created_at'] ); ?></small></td>
										<td>
											<span class="sbp-tr-badge <?php echo $is_in ? 'sbp-tr-badge--in' : 'sbp-tr-badge--out'; ?>">
												<?php echo esc_html( self::procedure_label( (string) $mv['procedure_type'] ) ); ?>
											</span>
											<?php if ( ! empty( $mv['notes'] ) ) : ?>
												<br /><small style="color:#64748b;"><?php echo esc_html( (string) $mv['notes'] ); ?></small>
											<?php endif; ?>
										</td>
										<td><strong><?php echo esc_html( $mv['bank_name'] ); ?></strong><br /><small><?php echo esc_html( $mv['channel'] ); ?></small></td>
										<td>
											<?php echo esc_html( $mv['counterparty_name'] ?: 'Operación Interna' ); ?>
											<?php if ( ! empty( $mv['counterparty_doc'] ) ) : ?>
												<small>(<?php echo esc_html( $mv['counterparty_doc'] ); ?>)</small>
											<?php endif; ?>
											<br /><code><?php echo esc_html( $mv['reference_no'] ?: 'S/R' ); ?></code>
										</td>
										<td>
											<strong style="color:<?php echo $is_in ? '#15803d' : '#b91c1c'; ?>;">
												<?php echo $is_in ? '+' : '-'; ?>$<?php echo esc_html( number_format( (float) $mv['gross_amount_usd'], 2 ) ); ?>
											</strong><br />
											<small>Bs. <?php echo esc_html( number_format( (float) $mv['gross_amount_bs'], 2, ',', '.' ) ); ?></small>
										</td>
										<td>
											<strong style="color:#b45309;">$<?php echo esc_html( number_format( (float) $mv['commission_usd'], 2 ) ); ?></strong>
											<small>(<?php echo esc_html( number_format( (float) $mv['commission_pct'], 2 ) ); ?>%)</small><br />
											<small>Bs. <?php echo esc_html( number_format( (float) $mv['commission_bs'], 2, ',', '.' ) ); ?></small>
										</td>
										<td>
											<strong>$<?php echo esc_html( number_format( (float) $mv['net_amount_usd'], 2 ) ); ?></strong><br />
											<small>Bs. <?php echo esc_html( number_format( (float) $mv['net_amount_bs'], 2, ',', '.' ) ); ?></small>
										</td>
										<td><span class="sbp-tr-badge sbp-tr-badge--ok"><?php echo esc_html( strtoupper( (string) $mv['status'] ) ); ?></span></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

			<?php elseif ( 'registrar' === $tab ) : ?>
				<div class="sbp-tr-card">
					<h2 style="margin:0 0 6px;">➕ Registrar Procedimiento Bancario (Ingreso / Egreso + Comisión Pago Móvil)</h2>
					<p style="margin:0 0 16px;color:#64748b;">Registra depósitos recibidos, pagos de premios/retiros, movimientos operativos y cargos por comisión bancaria de Pago Móvil con cálculo automático en USD y Bs.</p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="sbp-treasury-move-form">
						<input type="hidden" name="action" value="sbp_treasury_add_movement" />
						<?php wp_nonce_field( 'sbp_treasury_add_action', 'sbp_treasury_add_nonce' ); ?>

						<div class="sbp-tr-form-grid">
							<label>
								Procedimiento Bancario *
								<select name="procedure_type" id="sbp-tr-proc" required>
									<option value="recarga_cliente">🟢 INGRESO · Acreditar Recarga Bancaria a Cliente</option>
									<option value="retiro_premio">🔴 EGRESO · Pagar Retiro / Premio a Cliente</option>
									<option value="ingreso_operativo">🟢 INGRESO · Aporte / Transferencia Operativa (Solo Banco)</option>
									<option value="egreso_operativo">🔴 EGRESO · Gasto Operativo / Proveedor (Solo Banco)</option>
									<option value="comision_bancaria">🧾 EGRESO · Cargo Directo por Comisión Bancaria</option>
								</select>
							</label>

							<label>
								Cliente Registrado (para Recargas / Retiros)
								<select name="user_id" id="sbp-tr-user">
									<option value="0">— Operación interna / sin cliente —</option>
									<?php foreach ( $all_users as $u ) : ?>
										<?php
										$uw   = SBP_Wallet::get_wallet( (int) $u->ID );
										$uced = (string) get_user_meta( $u->ID, '_sbp_cedula_rif', true );
										?>
										<option value="<?php echo esc_attr( (string) $u->ID ); ?>" <?php selected( $view_client, (int) $u->ID ); ?>>
											<?php echo esc_html( sprintf( '%s (%s) — Saldo: $%0.2f', $u->display_name, $uced ?: $u->user_email, (float) ( $uw['balance_available'] ?? 0 ) ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</label>

							<label>
								Banco *
								<select name="bank_code" id="sbp-tr-bank" required>
									<option value="BDV_0102" data-in="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['bdv_comm_out_pct'] ); ?>">Banco de Venezuela (0102)</option>
									<option value="BANCAMIGA_0172" data-in="<?php echo esc_attr( (string) $cfg['bm_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['bm_comm_out_pct'] ); ?>">Bancamiga (0172)</option>
									<option value="PAGO_MOVIL" data-in="<?php echo esc_attr( (string) $cfg['pm_comm_in_pct'] ); ?>" data-out="<?php echo esc_attr( (string) $cfg['pm_comm_out_pct'] ); ?>">Pago Móvil Interbancario</option>
								</select>
							</label>

							<label>
								Canal Bancario *
								<select name="channel" id="sbp-tr-channel">
									<option value="Pago Móvil">Pago Móvil (Con comisión)</option>
									<option value="Transferencia Interbancaria">Transferencia Interbancaria</option>
									<option value="Transferencia Mismo Banco">Transferencia Mismo Banco (0%)</option>
								</select>
							</label>

							<label>
								Monto Bruto ($ USD) *
								<input type="number" name="amount_usd" id="sbp-tr-amt" min="0.10" max="500000" step="0.01" value="20.00" required />
							</label>

							<label>
								Comisión Bancaria Pago Móvil (%)
								<input type="number" name="commission_pct" id="sbp-tr-comm" min="0" max="100" step="0.01" value="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" />
							</label>

							<label>
								Número de Referencia Bancaria *
								<input type="text" name="reference_no" placeholder="Ej. 004892104" required />
							</label>

							<label>
								Titular / Beneficiario (opcional si elige cliente)
								<input type="text" name="counterparty_name" placeholder="Nombre del titular o proveedor" />
							</label>

							<label>
								C.I. / RIF del Titular
								<input type="text" name="counterparty_doc" placeholder="Ej. V-18456789 / J-..." />
							</label>

							<label>
								Teléfono Pago Móvil / Cuenta
								<input type="text" name="counterparty_account" placeholder="Ej. 0414-1234567" />
							</label>

							<label style="grid-column:1 / -1;">
								Concepto / Observaciones de Auditoría
								<input type="text" name="notes" placeholder="Ej. Conciliación Pago Móvil BDV verificado en estado de cuenta" />
							</label>
						</div>

						<div class="sbp-tr-calc" data-rate="<?php echo esc_attr( (string) $rate ); ?>">
							<div><span>Bruto Referencial</span><strong id="sbp-calc-gross">$20.00 · Bs. <?php echo esc_html( number_format( 20 * $rate, 2, ',', '.' ) ); ?></strong></div>
							<div><span>Comisión Bancaria Pago Móvil</span><strong id="sbp-calc-comm" style="color:#b45309;">$0.30 · Bs. <?php echo esc_html( number_format( 0.30 * $rate, 2, ',', '.' ) ); ?></strong></div>
							<div><span>Monto Neto Real en Banco</span><strong id="sbp-calc-net" style="color:#15803d;">$19.70 · Bs. <?php echo esc_html( number_format( 19.70 * $rate, 2, ',', '.' ) ); ?></strong></div>
						</div>

						<button type="submit" class="button button-primary button-hero">✓ Registrar y Conciliar Movimiento Bancario</button>
					</form>

					<script>
					(function(){
						var proc = document.getElementById('sbp-tr-proc');
						var bank = document.getElementById('sbp-tr-bank');
						var chan = document.getElementById('sbp-tr-channel');
						var amt  = document.getElementById('sbp-tr-amt');
						var comm = document.getElementById('sbp-tr-comm');
						var rate = parseFloat(document.querySelector('.sbp-tr-calc')?.getAttribute('data-rate') || '50') || 50;
						function syncDefaultPct() {
							if (!bank || !comm || !proc || !chan) return;
							if (proc.value === 'comision_bancaria') { comm.value = '100.00'; recalc(); return; }
							if (chan.value === 'Transferencia Mismo Banco') { comm.value = '0.00'; recalc(); return; }
							var opt = bank.options[bank.selectedIndex];
							var isIn = (proc.value === 'recarga_cliente' || proc.value === 'ingreso_operativo');
							comm.value = opt ? (isIn ? opt.getAttribute('data-in') : opt.getAttribute('data-out')) : '0.30';
							recalc();
						}
						function recalc() {
							var a = Math.max(0, parseFloat(amt?.value || '0') || 0);
							var p = Math.max(0, parseFloat(comm?.value || '0') || 0);
							var isIn = (proc && (proc.value === 'recarga_cliente' || proc.value === 'ingreso_operativo'));
							var cUsd = a * (p / 100);
							var nUsd = isIn ? Math.max(0, a - cUsd) : (a + cUsd);
							var fmtBs = function(v){ return (v * rate).toLocaleString('es-VE', {minimumFractionDigits:2, maximumFractionDigits:2}); };
							document.getElementById('sbp-calc-gross').textContent = '$' + a.toFixed(2) + ' · Bs. ' + fmtBs(a);
							document.getElementById('sbp-calc-comm').textContent  = '$' + cUsd.toFixed(2) + ' (' + p.toFixed(2) + '%) · Bs. ' + fmtBs(cUsd);
							document.getElementById('sbp-calc-net').textContent   = '$' + nUsd.toFixed(2) + ' · Bs. ' + fmtBs(nUsd);
						}
						[proc, bank, chan].forEach(function(el){ if(el) el.addEventListener('change', syncDefaultPct); });
						[amt, comm].forEach(function(el){ if(el) el.addEventListener('input', recalc); });
						recalc();
					})();
					</script>
				</div>

			<?php elseif ( 'config' === $tab ) : ?>
				<div class="sbp-tr-card">
					<h2 style="margin:0 0 6px;">⚙️ Cuentas Bancarias Oficiales y Comisiones por Pago Móvil</h2>
					<p style="margin:0 0 16px;color:#64748b;">Los teléfonos y RIF que guardes aquí se muestran automáticamente a los clientes en <strong>/mi-cuenta/ → Depósito</strong>, y los porcentajes se aplican al conciliar ingresos y egresos bancarios.</p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="sbp_treasury_save_config" />
						<?php wp_nonce_field( 'sbp_treasury_config_action', 'sbp_treasury_cfg_nonce' ); ?>

						<h3>1. Banco de Venezuela (0102)</h3>
						<div class="sbp-tr-form-grid">
							<label>Nombre / Descripción en Depósito <input type="text" name="bdv_label" value="<?php echo esc_attr( (string) $cfg['bdv_label'] ); ?>" /></label>
							<label>Nro. Teléfono Pago Móvil BDV <input type="text" name="bdv_phone" value="<?php echo esc_attr( (string) $cfg['bdv_phone'] ); ?>" placeholder="Ej. 0412-1234567" /></label>
							<label>RIF / Cédula BDV <input type="text" name="bdv_rif" value="<?php echo esc_attr( (string) $cfg['bdv_rif'] ); ?>" /></label>
							<label>Comisión Pago Móvil Ingreso P2C (%) <input type="number" name="bdv_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['bdv_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
							<label>Comisión Pago Móvil Egreso (%) <input type="number" name="bdv_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['bdv_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						</div>

						<h3 style="margin-top:20px;">2. Bancamiga (0172)</h3>
						<div class="sbp-tr-form-grid">
							<label>Nombre / Descripción en Depósito <input type="text" name="bm_label" value="<?php echo esc_attr( (string) $cfg['bm_label'] ); ?>" /></label>
							<label>Nro. Teléfono Pago Móvil Bancamiga <input type="text" name="bm_phone" value="<?php echo esc_attr( (string) $cfg['bm_phone'] ); ?>" placeholder="Ej. 0414-1234567" /></label>
							<label>RIF / Cédula Bancamiga <input type="text" name="bm_rif" value="<?php echo esc_attr( (string) $cfg['bm_rif'] ); ?>" /></label>
							<label>Comisión Pago Móvil Ingreso P2C (%) <input type="number" name="bm_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['bm_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
							<label>Comisión Pago Móvil Egreso (%) <input type="number" name="bm_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['bm_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
						</div>

						<h3 style="margin-top:20px;">3. Pago Móvil Interbancario y Cargo Fijo</h3>
						<div class="sbp-tr-form-grid">
							<label>Comisión Pago Móvil Interbancario Ingreso (%) <input type="number" name="pm_comm_in_pct" value="<?php echo esc_attr( (string) $cfg['pm_comm_in_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
							<label>Comisión Pago Móvil Interbancario Egreso (%) <input type="number" name="pm_comm_out_pct" value="<?php echo esc_attr( (string) $cfg['pm_comm_out_pct'] ); ?>" step="0.01" min="0" max="25" /></label>
							<label>Comisión Fija Adicional por Operación (Bs.) <input type="number" name="pm_fixed_fee_bs" value="<?php echo esc_attr( (string) $cfg['pm_fixed_fee_bs'] ); ?>" step="0.01" min="0" /></label>
						</div>

						<p style="margin-top:18px;">
							<button type="submit" class="button button-primary button-large">💾 Guardar Cuentas y Comisiones</button>
						</p>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Ficha individual detallada del cliente seleccionado con sus movimientos de billetera, banco y tickets.
	 */
	private static function render_client_detail_card( int $user_id, string $base_url, float $rate ): void {
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return;
		}
		global $wpdb;
		$prof    = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( $user_id ) : array();
		$wallet  = SBP_Wallet::get_wallet( $user_id );
		$txs     = SBP_Wallet::get_transactions( $user_id, 25 );
		$tickets = SBP_Lottery_Tickets::get_user_tickets( $user_id, 20 );
		$b_tbl   = self::table();
		$bmoves  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$b_tbl} WHERE user_id = %d ORDER BY id DESC LIMIT 20", $user_id ), ARRAY_A );
		?>
		<div class="sbp-tr-card" style="border:2px solid #c81d77;">
			<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
				<div>
					<h2 style="margin:0;">👤 Expediente del Cliente: <?php echo esc_html( (string) ( $prof['full_name'] ?? $u->display_name ) ); ?> (<code><?php echo esc_html( (string) ( $prof['user_code'] ?? 'USR-' . $user_id ) ); ?></code>)</h2>
					<small style="color:#64748b;">Correo: <?php echo esc_html( $u->user_email ); ?> · C.I./RIF: <strong><?php echo esc_html( (string) ( $prof['cedula_rif'] ?? 'Pendiente' ) ); ?></strong> · Teléfono/WhatsApp: <strong><?php echo esc_html( (string) ( $prof['phone'] ?? 'Pendiente' ) ); ?></strong></small>
				</div>
				<div style="display:flex;gap:8px;">
					<a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'tab' => 'registrar', 'client_id' => $user_id ), $base_url ) ); ?>">➕ Registrar Ingreso / Egreso a este Cliente</a>
					<a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'clientes', $base_url ) ); ?>">Cerrar ficha</a>
				</div>
			</div>

			<div class="sbp-tr-kpis" style="margin-bottom:14px;">
				<div class="sbp-tr-kpi sbp-tr-kpi--in">
					<span>Saldo Disponible</span>
					<strong>$<?php echo esc_html( number_format( (float) ( $wallet['balance_available'] ?? 0 ), 2 ) ); ?></strong>
					<small>Bs. <?php echo esc_html( number_format( (float) ( $wallet['balance_available'] ?? 0 ) * $rate, 2, ',', '.' ) ); ?></small>
				</div>
				<div class="sbp-tr-kpi">
					<span>Saldo Bloqueado (Retiros)</span>
					<strong>$<?php echo esc_html( number_format( (float) ( $wallet['balance_locked'] ?? 0 ), 2 ) ); ?></strong>
				</div>
				<div class="sbp-tr-kpi">
					<span>Tickets de Lotería</span>
					<strong><?php echo esc_html( (string) count( $tickets ) ); ?></strong>
				</div>
				<div class="sbp-tr-kpi">
					<span>Movimientos Bancarios</span>
					<strong><?php echo esc_html( (string) count( $bmoves ) ); ?></strong>
				</div>
			</div>

			<h3 style="margin:12px 0 8px;">Movimientos de Billetera del Cliente</h3>
			<table class="widefat striped" style="margin-bottom:14px;">
				<thead><tr><th>Fecha</th><th>Tipo</th><th>Referencia</th><th>Monto</th><th>Saldo Posterior</th><th>Estado</th><th>Notas</th></tr></thead>
				<tbody>
					<?php if ( empty( $txs ) ) : ?>
						<tr><td colspan="7">Sin movimientos en billetera todavía.</td></tr>
					<?php else : ?>
						<?php foreach ( $txs as $tx ) : ?>
							<tr>
								<td><small><?php echo esc_html( $tx['created_at'] ); ?></small></td>
								<td><strong><?php echo esc_html( strtoupper( str_replace( '_', ' ', (string) $tx['type'] ) ) ); ?></strong></td>
								<td><code><?php echo esc_html( $tx['reference_id'] ); ?></code></td>
								<td>$<?php echo esc_html( number_format( (float) $tx['amount'], 2 ) ); ?></td>
								<td>$<?php echo esc_html( number_format( (float) $tx['balance_after'], 2 ) ); ?></td>
								<td><code><?php echo esc_html( strtoupper( $tx['status'] ) ); ?></code></td>
								<td><small><?php echo esc_html( (string) $tx['notes'] ); ?></small></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
