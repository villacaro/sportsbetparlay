<?php
/**
 * Motor de Facturación Electrónica y Tickets de Venta — El Arrejuntao
 * (Servicios Integrados Triple 7, C.A. + Plataforma Digital de Apuestas Virtuales).
 *
 * Soporta los 3 modelos oficiales:
 * - modelo_web: Factura Electrónica Canal Virtual (Centro de Apuestas Virtual + Operadora, serie WEB-,
 *               Hash CONALOT, Datos del Apostador extraídos del pago, QR Verificación y Prov. SNAT).
 * - modelo_3:   Factura Digital / Ticket de Venta en Taquilla Propia de la Operadora.
 * - modelo_4:   Factura Digital Comercial B2B (Liquidación Operación a Centros de Apuestas).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_Invoices {

	public const ISSUER_OPTION = 'sbp_fiscal_issuer_config_v1';
	public const SEQ_OPTION    = 'sbp_fiscal_invoice_seq_v1';
	public const WEB_SEQ_OPT   = 'sbp_fiscal_web_seq_v1';
	public const DB_VER_OPTION = 'sbp_digital_invoices_db_v2';

	public static function init(): void {
		self::maybe_create_table();
		add_action( 'admin_post_sbp_save_issuer_config', array( __CLASS__, 'handle_save_issuer_config' ) );
		add_action( 'admin_post_sbp_emit_b2b_invoice', array( __CLASS__, 'handle_emit_b2b_invoice' ) );
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_digital_invoices';
	}

	/**
	 * Crea o actualiza la tabla de facturas electrónicas / tickets de venta.
	 */
	public static function maybe_create_table(): void {
		if ( '2' === (string) get_option( self::DB_VER_OPTION, '' ) ) {
			return;
		}
		global $wpdb;
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			invoice_number VARCHAR(32) NOT NULL,
			control_number VARCHAR(32) NOT NULL,
			model VARCHAR(20) NOT NULL DEFAULT 'modelo_web',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			emission_date VARCHAR(40) NOT NULL,
			modality VARCHAR(100) NOT NULL,
			acquirer_name VARCHAR(180) NOT NULL,
			acquirer_rif VARCHAR(60) NOT NULL DEFAULT '',
			acquirer_runlot VARCHAR(80) NOT NULL DEFAULT '',
			acquirer_address VARCHAR(255) NOT NULL DEFAULT '',
			player_email VARCHAR(160) NOT NULL DEFAULT '',
			payment_method VARCHAR(120) NOT NULL DEFAULT '',
			client_ip VARCHAR(64) NOT NULL DEFAULT '',
			conalot_hash VARCHAR(64) NOT NULL DEFAULT '',
			items_json LONGTEXT NOT NULL,
			currency VARCHAR(12) NOT NULL DEFAULT 'Bs.',
			exchange_rate DECIMAL(14,4) NOT NULL DEFAULT 50.0000,
			subtotal DECIMAL(16,2) NOT NULL DEFAULT 0.00,
			total DECIMAL(16,2) NOT NULL DEFAULT 0.00,
			tax_note VARCHAR(255) NOT NULL DEFAULT '',
			ticket_codes VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_invoice_number (invoice_number),
			KEY idx_user_id (user_id),
			KEY idx_model (model),
			KEY idx_created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
		update_option( self::DB_VER_OPTION, '2', false );
	}

	/**
	 * Datos fiscales configurables (Operadora + Plataforma Digital de Apuestas Virtuales).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_issuer_config(): array {
		$defaults = array(
			// Operadora del Juego (Modelo 3, Modelo 4 y pie de Operadora en Modelo Web)
			'company_name'         => 'SERVICIOS INTEGRADOS TRIPLE 7, C.A.',
			'rif'                  => 'J-40618734-8',
			'fiscal_address'       => 'Urb. Las Mercedes, Av. Veracruz, Edif. Keope, Piso 4, Ofic. 45-B, Caracas',
			'runlot_operator'      => 'CNL-2026-000025',
			'runlot_it'            => 'CNL-PI-2026-00018',
			'invoice_series'       => '0000',
			'control_series'       => '00',
			'exchange_rate'        => 50.00,
			'tax_note'             => 'Subtotal Exento / No Sujeto (Actividad Lotería) o Gravado según naturaleza del servicio:',
			// Centro de Apuestas Virtual (Factura Electrónica Canal Virtual — serie WEB-)
			'virtual_company'      => 'PLATAFORMA DIGITAL DE APUESTAS VIRTUALES, C.A.',
			'virtual_rif'          => 'J-50123456-7',
			'virtual_portal'       => 'www.sportsbetparlay.com',
			'virtual_runlot_cav'   => 'CNL-CAV-2026-00019',
			'web_series'           => 'WEB',
			'web_control_series'   => '00',
			'snat_providencia'     => 'Prov. Adm. SNAT/2026/00093',
			'digital_printer_info' => '[Nombre Imprenta, RIF, N.° Providencia y Rango]',
			'default_sale_model'   => 'modelo_web',
		);
		$saved = get_option( self::ISSUER_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Guarda o actualiza los datos fiscales/de pago extraídos del apostador al pagar o recargar.
	 *
	 * @param int                  $user_id ID del apostador.
	 * @param array<string, mixed> $data    payer_name, payer_cedula, payer_email, payment_method, payment_ref.
	 */
	public static function save_player_payment_profile( int $user_id, array $data ): void {
		if ( $user_id <= 0 ) {
			return;
		}
		$name     = sanitize_text_field( (string) ( $data['payer_name'] ?? '' ) );
		$cedula   = strtoupper( sanitize_text_field( (string) ( $data['payer_cedula'] ?? '' ) ) );
		$email    = sanitize_email( (string) ( $data['payer_email'] ?? '' ) );
		$phone    = trim( sanitize_text_field( (string) ( $data['payer_phone'] ?? '' ) ) );
		$delivery = sanitize_key( (string) ( $data['invoice_delivery'] ?? '' ) );
		$method   = sanitize_text_field( (string) ( $data['payment_method'] ?? '' ) );
		$ref      = sanitize_text_field( (string) ( $data['payment_ref'] ?? '' ) );

		if ( '' !== $name ) {
			update_user_meta( $user_id, '_sbp_full_name', $name );
		}
		if ( '' !== $cedula ) {
			update_user_meta( $user_id, '_sbp_cedula_rif', $cedula );
		}
		if ( '' !== $email && is_email( $email ) ) {
			update_user_meta( $user_id, '_sbp_billing_email', $email );
		}
		if ( '' !== $phone ) {
			update_user_meta( $user_id, '_sbp_phone', $phone );
		}
		if ( in_array( $delivery, array( 'email', 'whatsapp', 'both' ), true ) ) {
			update_user_meta( $user_id, '_sbp_invoice_delivery', $delivery );
		}
		if ( '' !== $method ) {
			update_user_meta( $user_id, '_sbp_last_payment_method', $method );
		}
		if ( '' !== $ref ) {
			update_user_meta( $user_id, '_sbp_last_payment_ref', $ref );
		}
		$ip = self::detect_client_ip();
		if ( '' !== $ip ) {
			update_user_meta( $user_id, '_sbp_verified_ip', $ip );
		}
	}

	/**
	 * Devuelve los datos fiscales y de pago ya extraídos del apostador (con fallback a su cuenta/último depósito).
	 *
	 * @return array<string, string>
	 */
	public static function get_player_payment_profile( int $user_id ): array {
		global $wpdb;
		$user = $user_id > 0 ? get_userdata( $user_id ) : null;

		$full_name = $user_id > 0 ? trim( (string) get_user_meta( $user_id, '_sbp_full_name', true ) ) : '';
		if ( '' === $full_name && $user ) {
			$fn = trim( (string) get_user_meta( $user_id, 'first_name', true ) . ' ' . (string) get_user_meta( $user_id, 'last_name', true ) );
			$full_name = '' !== $fn ? $fn : ( $user->display_name ?: $user->user_login );
		}

		$cedula = $user_id > 0 ? trim( (string) get_user_meta( $user_id, '_sbp_cedula_rif', true ) ) : '';
		$email  = $user_id > 0 ? trim( (string) get_user_meta( $user_id, '_sbp_billing_email', true ) ) : '';
		if ( '' === $email && $user ) {
			$email = (string) $user->user_email;
		}

		$method = $user_id > 0 ? trim( (string) get_user_meta( $user_id, '_sbp_last_payment_method', true ) ) : '';
		// Si no tiene método guardado en meta, extraerlo del último depósito en libro contable.
		if ( '' === $method && $user_id > 0 && class_exists( 'SBP_Wallet' ) ) {
			$tx_tbl = SBP_Wallet::transactions_table();
			$note   = (string) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT notes FROM {$tx_tbl} WHERE user_id = %d AND type = 'deposit' ORDER BY id DESC LIMIT 1",
					$user_id
				)
			);
			if ( preg_match( '/M[eé]todo:\s*([^|]+)/u', $note, $m ) ) {
				$method = trim( $m[1] );
			}
		}
		if ( '' === $method ) {
			$method = 'Pago Móvil';
		}

		$method_display = str_contains( strtolower( $method ), 'billetera' )
			? $method
			: ( $method . ' / Billetera Interna' );

		$phone    = $user_id > 0 ? trim( (string) get_user_meta( $user_id, '_sbp_phone', true ) ) : '';
		$delivery = $user_id > 0 ? sanitize_key( (string) get_user_meta( $user_id, '_sbp_invoice_delivery', true ) ) : 'both';
		if ( ! in_array( $delivery, array( 'email', 'whatsapp', 'both' ), true ) ) {
			$delivery = 'both';
		}

		return array(
			'full_name'        => $full_name,
			'cedula_rif'       => $cedula,
			'email'            => $email,
			'phone'            => $phone,
			'invoice_delivery' => $delivery,
			'payment_method'   => $method,
			'method_display'   => $method_display,
			'user_code'        => 'USR-' . str_pad( (string) max( 1, $user_id ), 5, '0', STR_PAD_LEFT ),
			'ip_status'        => 'Verificada',
			'client_ip'        => self::detect_client_ip(),
		);
	}

	private static function detect_client_ip(): string {
		$candidates = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		foreach ( $candidates as $k ) {
			if ( ! empty( $_SERVER[ $k ] ) ) {
				$raw = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $k ] ) ) );
				$ip  = trim( (string) ( $raw[0] ?? '' ) );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '127.0.0.1';
	}

	/**
	 * Genera el Hash / Serial de Certificación CONALOT (ej. 4E91-B72A-990C-118D-TR7).
	 */
	private static function generate_conalot_hash( string $seed ): string {
		$h = strtoupper( hash( 'sha256', $seed . '|' . wp_salt( 'auth' ) ) );
		return substr( $h, 0, 4 ) . '-' . substr( $h, 4, 4 ) . '-' . substr( $h, 8, 4 ) . '-' . substr( $h, 12, 4 ) . '-TR7';
	}

	/**
	 * Correlativo para Modelo 3 / Modelo 4 (0000-00012451) o Modelo Web (WEB-00098412).
	 *
	 * @return array{invoice_number: string, control_number: string, seq: int}
	 */
	private static function next_document_numbers( string $model = 'modelo_web' ): array {
		$cfg = self::get_issuer_config();

		if ( 'modelo_web' === $model ) {
			$seq = (int) get_option( self::WEB_SEQ_OPT, 98411 );
			if ( $seq < 98411 ) {
				$seq = 98411;
			}
			++$seq;
			update_option( self::WEB_SEQ_OPT, $seq, false );

			$padded  = str_pad( (string) $seq, 8, '0', STR_PAD_LEFT );
			$web_ser = preg_replace( '/[^0-9A-Z]/', '', strtoupper( (string) $cfg['web_series'] ) ) ?: 'WEB';
			$ctl_ser = preg_replace( '/[^0-9A-Z]/', '', strtoupper( (string) $cfg['web_control_series'] ) ) ?: '00';

			return array(
				'invoice_number' => $web_ser . '-' . $padded,
				'control_number' => $ctl_ser . '-' . $padded,
				'seq'            => $seq,
			);
		}

		$seq = (int) get_option( self::SEQ_OPTION, 12450 );
		if ( $seq < 12450 ) {
			$seq = 12450;
		}
		++$seq;
		update_option( self::SEQ_OPTION, $seq, false );

		$padded  = str_pad( (string) $seq, 8, '0', STR_PAD_LEFT );
		$inv_ser = preg_replace( '/[^0-9A-Z]/', '', strtoupper( (string) $cfg['invoice_series'] ) ) ?: '0000';
		$ctl_ser = preg_replace( '/[^0-9A-Z]/', '', strtoupper( (string) $cfg['control_series'] ) ) ?: '00';

		return array(
			'invoice_number' => $inv_ser . '-' . $padded,
			'control_number' => $ctl_ser . '-' . $padded,
			'seq'            => $seq,
		);
	}

	/**
	 * Formatea un monto al estilo venezolano (45.000,00).
	 */
	public static function format_bs( float $amount ): string {
		return number_format( $amount, 2, ',', '.' );
	}

	/**
	 * Emite y registra la Factura Electrónica / Ticket de Venta al confirmar jugadas (extrayendo datos del pago).
	 *
	 * @param int                             $user_id         ID del apostador.
	 * @param array<int, array<string,mixed>> $created_tickets Lista de tickets emitidos.
	 * @param float                           $total_usd       Total apostado en USD.
	 * @param array<string, mixed>            $payer_override  Datos extraídos/confirmados al momento de pagar.
	 * @return array<string, mixed>
	 */
	public static function create_sale_ticket_invoice( int $user_id, array $created_tickets, float $total_usd, array $payer_override = array() ): array {
		global $wpdb;
		self::maybe_create_table();

		if ( ! empty( $payer_override ) ) {
			self::save_player_payment_profile( $user_id, $payer_override );
		}

		$cfg     = self::get_issuer_config();
		$model   = 'modelo_3' === (string) ( $cfg['default_sale_model'] ?? 'modelo_web' ) ? 'modelo_3' : 'modelo_web';
		$nums    = self::next_document_numbers( $model );
		$profile = self::get_player_payment_profile( $user_id );
		$tz      = new DateTimeZone( 'America/Caracas' );
		$now     = new DateTimeImmutable( 'now', $tz );

		$rate     = max( 1.0, (float) $cfg['exchange_rate'] );
		$total_bs = round( $total_usd * $rate, 2 );

		$line_items   = array();
		$ticket_codes = array();
		foreach ( $created_tickets as $t ) {
			$stake_usd      = round( (float) ( $t['stake'] ?? 0 ), 2 );
			$stake_bs       = round( $stake_usd * $rate, 2 );
			$code           = (string) ( $t['ticket_code'] ?? '' );
			$modality_label = (string) ( $t['modality_label'] ?? ( $t['draw_title'] ?? 'El Arrejuntao' ) );
			$hora_label     = (string) ( $t['hora_label'] ?? '11:00 PM' );
			$selection      = (string) ( $t['selection'] ?? '' );
			if ( '' !== $code ) {
				$ticket_codes[] = $code;
			}

			$line_items[] = array(
				'qty'            => 1,
				'ticket_code'    => $code,
				'modality_label' => $modality_label,
				'hora_label'     => $hora_label,
				'selection'      => $selection,
				'concept'        => sprintf( '%s — %s (%s)', $modality_label, $selection, $hora_label ),
				'stake_usd'      => $stake_usd,
				'potential_usd'  => round( (float) ( $t['potential_payout'] ?? 0 ), 2 ),
				'amount_bs'      => $stake_bs,
			);
		}

		$hash_seed    = $nums['invoice_number'] . '|' . $nums['control_number'] . '|' . $user_id . '|' . implode( ',', $ticket_codes ) . '|' . $total_bs . '|' . $now->format( 'c' );
		$conalot_hash = self::generate_conalot_hash( $hash_seed );
		$cedula_disp  = '' !== $profile['cedula_rif'] ? $profile['cedula_rif'] : ( $profile['user_code'] . ' (Por completar)' );

		$record = array(
			'invoice_number'   => $nums['invoice_number'],
			'control_number'   => $nums['control_number'],
			'model'            => $model,
			'user_id'          => $user_id,
			'emission_date'    => $now->format( 'd/m/Y h:i:s A' ),
			'modality'         => 'modelo_web' === $model ? 'Canal Virtual · Apuesta Electrónica' : 'Taquilla Propia (Modelo 3)',
			'acquirer_name'    => strtoupper( $profile['full_name'] ?: ( 'APOSTADOR #' . $user_id ) ),
			'acquirer_rif'     => $cedula_disp,
			'acquirer_runlot'  => 'Apostador Directo · +18',
			'acquirer_address' => $profile['email'] ? ( 'Canal Digital Sportsbet Parlay · ' . $profile['email'] ) : 'Canal Digital Sportsbet Parlay (Venezuela)',
			'player_email'     => $profile['email'],
			'payment_method'   => $profile['method_display'],
			'client_ip'        => $profile['client_ip'],
			'conalot_hash'     => $conalot_hash,
			'items_json'       => wp_json_encode( $line_items ),
			'currency'         => 'Bs.',
			'exchange_rate'    => $rate,
			'subtotal'         => $total_bs,
			'total'            => $total_bs,
			'tax_note'         => 'modelo_web' === $model ? 'Monto Exento / No Sujeto a IVA (E):' : (string) $cfg['tax_note'],
			'ticket_codes'     => implode( ', ', $ticket_codes ),
			'created_at'       => current_time( 'mysql' ),
		);

		$wpdb->insert(
			self::table(),
			$record,
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s' )
		);

		$record['id']            = (int) $wpdb->insert_id;
		$record['items']         = $line_items;
		$record['issuer']        = $cfg;
		$record['total_usd']     = $total_usd;
		$record['user_code']     = $profile['user_code'];
		$record['player_phone']  = $profile['phone'];
		$record['delivery_pref'] = $profile['invoice_delivery'];
		$record['html']          = self::render_document_html( $record );
		$record['plain_text']    = self::render_document_text( $record );
		$record['whatsapp_text'] = self::build_whatsapp_text( $record );
		$record['whatsapp_url']  = self::get_whatsapp_url( $record, $profile['phone'] );

		// Envío automático por correo electrónico si el jugador eligió Correo o Ambos.
		$record['email_sent'] = false;
		$record['email_to']   = $profile['email'];
		if ( in_array( $profile['invoice_delivery'], array( 'email', 'both' ), true ) && is_email( $profile['email'] ) ) {
			$mail_res             = self::send_invoice_email( $record, $profile['email'] );
			$record['email_sent'] = ! empty( $mail_res['ok'] );
		}

		return $record;
	}

	/**
	 * Emite y guarda una Factura Digital B2B (Modelo 4 — Liquidación Operación).
	 *
	 * @param array<string, mixed> $input Datos del comercializador y concepto.
	 * @return array<string, mixed>
	 */
	public static function create_b2b_invoice( array $input ): array {
		global $wpdb;
		self::maybe_create_table();

		$cfg  = self::get_issuer_config();
		$nums = self::next_document_numbers( 'modelo_4' );
		$tz   = new DateTimeZone( 'America/Caracas' );
		$now  = new DateTimeImmutable( 'now', $tz );

		$emission_date = sanitize_text_field( (string) ( $input['emission_date'] ?? '' ) );
		if ( '' === $emission_date ) {
			$emission_date = $now->format( 'd/m/Y' );
		}

		$modality    = sanitize_text_field( (string) ( $input['modality'] ?? 'Liquidación Semanal' ) );
		$acq_name    = sanitize_text_field( (string) ( $input['acquirer_name'] ?? '' ) );
		$acq_rif     = sanitize_text_field( (string) ( $input['acquirer_rif'] ?? '' ) );
		$acq_runlot  = sanitize_text_field( (string) ( $input['acquirer_runlot'] ?? '' ) );
		$acq_address = sanitize_text_field( (string) ( $input['acquirer_address'] ?? '' ) );
		$concept     = sanitize_text_field( (string) ( $input['concept'] ?? '' ) );
		$amount_raw  = str_replace( array( ' ', 'Bs.', 'Bs' ), '', (string) ( $input['amount_bs'] ?? '0' ) );
		if ( str_contains( $amount_raw, ',' ) ) {
			$amount_raw = str_replace( '.', '', $amount_raw );
			$amount_raw = str_replace( ',', '.', $amount_raw );
		}
		$amount_bs = max( 0.01, round( (float) $amount_raw, 2 ) );

		$line_items = array(
			array(
				'qty'       => 1,
				'concept'   => $concept ?: 'Participación Operadora / Servicio Plataforma IT (Producto: El Arrejuntao)',
				'amount_bs' => $amount_bs,
			),
		);

		$record = array(
			'invoice_number'   => $nums['invoice_number'],
			'control_number'   => $nums['control_number'],
			'model'            => 'modelo_4',
			'user_id'          => get_current_user_id(),
			'emission_date'    => $emission_date,
			'modality'         => $modality ?: 'Liquidación Semanal',
			'acquirer_name'    => $acq_name ?: 'CENTRO DE APUESTAS AUTORIZADO, C.A.',
			'acquirer_rif'     => $acq_rif,
			'acquirer_runlot'  => $acq_runlot,
			'acquirer_address' => $acq_address,
			'player_email'     => '',
			'payment_method'   => 'Transferencia / Liquidación B2B',
			'client_ip'        => self::detect_client_ip(),
			'conalot_hash'     => self::generate_conalot_hash( $nums['invoice_number'] . '|' . $acq_rif . '|' . $amount_bs ),
			'items_json'       => wp_json_encode( $line_items ),
			'currency'         => 'Bs.',
			'exchange_rate'    => (float) $cfg['exchange_rate'],
			'subtotal'         => $amount_bs,
			'total'            => $amount_bs,
			'tax_note'         => (string) $cfg['tax_note'],
			'ticket_codes'     => '',
			'created_at'       => current_time( 'mysql' ),
		);

		$wpdb->insert(
			self::table(),
			$record,
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s' )
		);

		$record['id']         = (int) $wpdb->insert_id;
		$record['items']      = $line_items;
		$record['issuer']     = $cfg;
		$record['html']       = self::render_document_html( $record );
		$record['plain_text'] = self::render_document_text( $record );

		return $record;
	}

	/**
	 * Devuelve un documento de ejemplo exacto (modelo_web, modelo_3 o modelo_4),
	 * usando los datos reales del usuario conectado si ya realizó un pago/recarga.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_sample_document( string $model = 'modelo_web' ): array {
		$cfg = self::get_issuer_config();
		$tz  = new DateTimeZone( 'America/Caracas' );
		$now = new DateTimeImmutable( 'now', $tz );

		if ( 'modelo_web' === $model ) {
			$uid     = get_current_user_id();
			$profile = $uid > 0 ? self::get_player_payment_profile( $uid ) : array();
			$name    = ! empty( $profile['full_name'] ) ? strtoupper( $profile['full_name'] ) : 'MARÍA ALEJANDRA RODRÍGUEZ';
			$ced     = ! empty( $profile['cedula_rif'] ) ? $profile['cedula_rif'] : 'V-18.456.789';
			$email   = ! empty( $profile['email'] ) ? $profile['email'] : 'm.rodriguez@correo.com';
			$phone   = ! empty( $profile['phone'] ) ? $profile['phone'] : '0414-1234567';
			$deliv   = ! empty( $profile['invoice_delivery'] ) ? $profile['invoice_delivery'] : 'both';
			$method  = ! empty( $profile['method_display'] ) ? $profile['method_display'] : 'Pago Móvil / Billetera Interna';
			$ucode   = ! empty( $profile['user_code'] ) ? $profile['user_code'] : 'USR-77412';

			$sample_doc = array(
				'id'               => 0,
				'invoice_number'   => 'WEB-00098412',
				'control_number'   => '00-00098412',
				'model'            => 'modelo_web',
				'user_id'          => $uid,
				'user_code'        => $ucode,
				'emission_date'    => $now->format( 'd/m/Y h:i:s A' ),
				'modality'         => 'Canal Virtual · Apuesta Electrónica',
				'acquirer_name'    => $name,
				'acquirer_rif'     => $ced,
				'player_email'     => $email,
				'player_phone'     => $phone,
				'delivery_pref'    => $deliv,
				'payment_method'   => $method,
				'client_ip'        => 'Verificada',
				'conalot_hash'     => '4E91-B72A-990C-118D-TR7',
				'items'            => array(
					array( 'qty' => 1, 'modality_label' => 'Terminal A El Arrejuntao', 'selection' => '23', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Terminal B El Arrejuntao', 'selection' => '23', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Triple C El Arrejuntao', 'selection' => '823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Terminal C El Arrejuntao', 'selection' => '23', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Triple A El Arrejuntao', 'selection' => '823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Triple B El Arrejuntao', 'selection' => '823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'Triple Con Signo El Arrejuntao', 'selection' => '823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'El Arrimao El Arrejuntao', 'selection' => '5823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
					array( 'qty' => 1, 'modality_label' => 'El Pegadito El Arrejuntao', 'selection' => '25823', 'hora_label' => '11:00 PM', 'amount_bs' => 50.00 ),
				),
				'currency'         => 'Bs.',
				'exchange_rate'    => (float) $cfg['exchange_rate'],
				'subtotal'         => 450.00,
				'total'            => 450.00,
				'tax_note'         => 'Monto Exento / No Sujeto a IVA (E):',
				'issuer'           => $cfg,
			);
			$sample_doc['whatsapp_text'] = self::build_whatsapp_text( $sample_doc );
			$sample_doc['whatsapp_url']  = self::get_whatsapp_url( $sample_doc, $phone );
			return $sample_doc;
		}

		if ( 'modelo_3' === $model ) {
			$rate = max( 1.0, (float) $cfg['exchange_rate'] );
			return array(
				'id'               => 0,
				'invoice_number'   => '0000-00012451',
				'control_number'   => '00-00012451',
				'model'            => 'modelo_3',
				'emission_date'    => $now->format( 'd/m/Y H:i' ) . ' VET',
				'modality'         => 'Taquilla Propia (Modelo 3)',
				'acquirer_name'    => 'APOSTADOR REGISTRADO (TAQUILLA PROPIA)',
				'acquirer_rif'     => 'V-18.450.320',
				'acquirer_runlot'  => 'Apostador Directo · +18',
				'acquirer_address' => 'Canal Digital Sportsbet Parlay · Caracas, Venezuela',
				'items'            => array(
					array(
						'qty'           => 1,
						'ticket_code'   => 'SBP-' . $now->format( 'Ymd' ) . '-A7K29P',
						'concept'       => 'El Arrejuntao — 11:00 PM · Animalitos (77): 09 - Águila',
						'stake_usd'     => 5.00,
						'potential_usd' => 300.00,
						'amount_bs'     => round( 5.00 * $rate, 2 ),
					),
					array(
						'qty'           => 1,
						'ticket_code'   => 'SBP-' . $now->format( 'Ymd' ) . '-B9M41X',
						'concept'       => 'El Arrejuntao — 11:00 PM · Triple A: 742',
						'stake_usd'     => 2.00,
						'potential_usd' => 1200.00,
						'amount_bs'     => round( 2.00 * $rate, 2 ),
					),
				),
				'currency'         => 'Bs.',
				'exchange_rate'    => $rate,
				'subtotal'         => round( 7.00 * $rate, 2 ),
				'total'            => round( 7.00 * $rate, 2 ),
				'total_usd'        => 7.00,
				'tax_note'         => (string) $cfg['tax_note'],
				'issuer'           => $cfg,
			);
		}

		return array(
			'id'               => 0,
			'invoice_number'   => '0000-00012450',
			'control_number'   => '00-00012450',
			'model'            => 'modelo_4',
			'emission_date'    => $now->format( 'd/m/Y' ),
			'modality'         => 'Liquidación Semanal',
			'acquirer_name'    => 'INVERSIONES Y APUESTAS EL TREBOL DE ORO, C.A.',
			'acquirer_rif'     => 'J-30987654-2',
			'acquirer_runlot'  => 'CNL-CA-2026-00142',
			'acquirer_address' => 'Av. Principal de Sabana Grande, Local 14, Caracas.',
			'items'            => array(
				array(
					'qty'       => 1,
					'concept'   => 'Participación Operadora / Servicio Plataforma IT (Producto: El Arrejuntao - Semana ' . $now->format( 'W' ) . ')',
					'amount_bs' => 45000.00,
				),
			),
			'currency'         => 'Bs.',
			'exchange_rate'    => (float) $cfg['exchange_rate'],
			'subtotal'         => 45000.00,
			'total'            => 45000.00,
			'tax_note'         => (string) $cfg['tax_note'],
			'issuer'           => $cfg,
		);
	}

	/**
	 * Busca una factura por ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_invoice( int $id ): ?array {
		global $wpdb;
		self::maybe_create_table();
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);
		return is_array( $row ) ? self::hydrate_row( $row ) : null;
	}

	/**
	 * Busca la factura digital asociada a un código de ticket (`SBP-...`).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_invoice_by_ticket_code( string $ticket_code ): ?array {
		global $wpdb;
		self::maybe_create_table();
		$like = '%' . $wpdb->esc_like( $ticket_code ) . '%';
		$row  = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE ticket_codes LIKE %s ORDER BY id DESC LIMIT 1', $like ),
			ARRAY_A
		);
		return is_array( $row ) ? self::hydrate_row( $row ) : null;
	}

	/**
	 * Lista facturas recientes.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_invoices( int $user_id = 0, int $limit = 30 ): array {
		global $wpdb;
		self::maybe_create_table();
		$table = self::table();
		$limit = max( 1, min( 100, $limit ) );

		if ( $user_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit ),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ),
				ARRAY_A
			);
		}

		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[] = self::hydrate_row( $r );
		}
		return $out;
	}

	/**
	 * Hidrata una fila de base de datos con items, emisor y HTML.
	 *
	 * @param array<string, mixed> $row Fila DB.
	 * @return array<string, mixed>
	 */
	private static function hydrate_row( array $row ): array {
		$items = json_decode( (string) ( $row['items_json'] ?? '[]' ), true );
		if ( ! is_array( $items ) ) {
			$items = array();
		}
		$uid               = (int) ( $row['user_id'] ?? 0 );
		$row['id']         = (int) ( $row['id'] ?? 0 );
		$row['user_id']    = $uid;
		$row['user_code']  = 'USR-' . str_pad( (string) max( 1, $uid ), 5, '0', STR_PAD_LEFT );
		$row['subtotal']   = (float) ( $row['subtotal'] ?? 0 );
		$row['total']      = (float) ( $row['total'] ?? 0 );
		$row['items']      = $items;
		$row['issuer']     = self::get_issuer_config();

		$usd_sum = 0.0;
		foreach ( $items as $it ) {
			if ( isset( $it['stake_usd'] ) ) {
				$usd_sum += (float) $it['stake_usd'];
			}
		}
		if ( $usd_sum > 0 ) {
			$row['total_usd'] = round( $usd_sum, 2 );
		}

		$row['player_phone']  = $uid > 0 ? trim( (string) get_user_meta( $uid, '_sbp_phone', true ) ) : '';
		$deliv                = $uid > 0 ? sanitize_key( (string) get_user_meta( $uid, '_sbp_invoice_delivery', true ) ) : 'both';
		$row['delivery_pref'] = in_array( $deliv, array( 'email', 'whatsapp', 'both' ), true ) ? $deliv : 'both';
		$row['html']          = self::render_document_html( $row );
		$row['plain_text']    = self::render_document_text( $row );
		$row['whatsapp_text'] = self::build_whatsapp_text( $row );
		$row['whatsapp_url']  = self::get_whatsapp_url( $row, $row['player_phone'] );
		return $row;
	}

	/**
	 * Etiqueta legible del canal de envío de Factura Electrónica.
	 */
	public static function delivery_label( string $pref ): string {
		if ( 'email' === $pref ) {
			return 'Correo electrónico';
		}
		if ( 'whatsapp' === $pref ) {
			return 'WhatsApp';
		}
		return 'Correo electrónico y WhatsApp';
	}

	/**
	 * Normaliza un número venezolano al formato internacional para wa.me (58XXXXXXXXXX).
	 */
	public static function normalize_ve_whatsapp_phone( string $phone ): string {
		$digits = preg_replace( '/\D/', '', $phone );
		if ( ! is_string( $digits ) || strlen( $digits ) < 10 ) {
			return '';
		}
		if ( str_starts_with( $digits, '0058' ) ) {
			$digits = substr( $digits, 2 );
		}
		if ( str_starts_with( $digits, '0' ) && 11 === strlen( $digits ) ) {
			return '58' . substr( $digits, 1 );
		}
		if ( 10 === strlen( $digits ) && str_starts_with( $digits, '4' ) ) {
			return '58' . $digits;
		}
		if ( str_starts_with( $digits, '58' ) && strlen( $digits ) >= 12 ) {
			return $digits;
		}
		return $digits;
	}

	/**
	 * Genera el mensaje oficial de Factura Electrónica listo para WhatsApp.
	 *
	 * @param array<string, mixed> $doc Documento hidratado o de muestra.
	 */
	public static function build_whatsapp_text( array $doc ): string {
		$issuer = is_array( $doc['issuer'] ?? null ) ? $doc['issuer'] : self::get_issuer_config();
		$lines  = array(
			'🧾 *FACTURA ELECTRÓNICA — EL ARREJUNTAO*',
			'*' . (string) ( $issuer['virtual_company'] ?? 'SPORTSBET PARLAY' ) . '*',
			'Factura N°: `' . (string) ( $doc['invoice_number'] ?? '' ) . '` | Control: `' . (string) ( $doc['control_number'] ?? '' ) . '`',
			'Fecha: ' . (string) ( $doc['emission_date'] ?? '' ),
			'Apostador: *' . (string) ( $doc['acquirer_name'] ?? '' ) . '* (' . (string) ( $doc['acquirer_rif'] ?? '' ) . ')',
			'--------------------------------',
			'*DETALLE DE JUGADAS:*',
		);

		$items = is_array( $doc['items'] ?? null ) ? $doc['items'] : array();
		if ( 'modelo_web' === (string) ( $doc['model'] ?? 'modelo_web' ) ) {
			foreach ( self::group_ticket_detail_rows( $items ) as $grp ) {
				$nums = ! empty( $grp['selections'] ) ? implode( ', ', $grp['selections'] ) : 'Jugada';
				$hr   = '' !== $grp['hora_label'] ? ' (' . $grp['hora_label'] . ')' : '';
				$lines[] = sprintf(
					'• *%s* — Bs %s (%s%s × %d)',
					(string) $grp['modality_label'],
					self::format_ticket_bs( (float) $grp['total_bs'] ),
					$nums,
					$hr,
					(int) $grp['count']
				);
			}
		} else {
			foreach ( $items as $it ) {
				$lines[] = '• ' . (string) ( $it['concept'] ?? '' ) . ' — Bs. ' . self::format_bs( (float) ( $it['amount_bs'] ?? 0 ) );
			}
		}

		$lines[] = '--------------------------------';
		$lines[] = '*TOTAL PAGADO: Bs. ' . self::format_bs( (float) ( $doc['total'] ?? 0 ) ) . '*';
		if ( ! empty( $doc['conalot_hash'] ) ) {
			$lines[] = 'Certificación CONALOT: `' . (string) $doc['conalot_hash'] . '`';
		}
		$lines[] = 'Operadora: ' . (string) ( $issuer['company_name'] ?? 'SERVICIOS INTEGRADOS TRIPLE 7, C.A.' ) . ' (' . (string) ( $issuer['rif'] ?? '' ) . ')';
		$lines[] = 'Portal: https://sportsbetparlay.com/mi-cuenta/';

		return implode( "\n", $lines );
	}

	/**
	 * Devuelve el enlace directo de WhatsApp (`https://wa.me/...`) con la factura prellenada.
	 *
	 * @param array<string, mixed> $doc   Documento.
	 * @param string               $phone Teléfono opcional del apostador.
	 */
	public static function get_whatsapp_url( array $doc, string $phone = '' ): string {
		$wa_num = self::normalize_ve_whatsapp_phone( $phone ?: (string) ( $doc['player_phone'] ?? '' ) );
		$text   = self::build_whatsapp_text( $doc );
		$base   = '' !== $wa_num ? ( 'https://wa.me/' . $wa_num ) : 'https://wa.me/';
		return $base . '?text=' . rawurlencode( $text );
	}

	/**
	 * Envía la Factura Electrónica oficial en HTML al correo electrónico del apostador.
	 *
	 * @param array<string, mixed> $doc      Documento hidratado o de muestra.
	 * @param string               $to_email Correo destinatario.
	 * @return array{ok: bool, sent_to: string, message: string}
	 */
	public static function send_invoice_email( array $doc, string $to_email = '' ): array {
		$target = sanitize_email( $to_email ?: (string) ( $doc['player_email'] ?? '' ) );
		if ( ! is_email( $target ) ) {
			return array(
				'ok'      => false,
				'sent_to' => '',
				'message' => 'No se encontró un correo electrónico válido para enviar la factura.',
			);
		}

		$inv_no  = (string) ( $doc['invoice_number'] ?? 'WEB' );
		$subject = sprintf( 'Factura Electrónica %s — El Arrejuntao | Sportsbet Parlay', $inv_no );
		$doc_html = ! empty( $doc['html'] ) ? (string) $doc['html'] : self::render_document_html( $doc );
		$body = '<!doctype html><html lang="es"><body style="margin:0;padding:24px;background:#f4f6fa;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
			. '<div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #d5dbe6;border-radius:14px;padding:22px;">'
			. '<div style="margin-bottom:14px;border-bottom:2px solid #c81d77;padding-bottom:10px;">'
			. '<strong style="color:#c81d77;font-size:15px;">SPORTSBET PARLAY · EL ARREJUNTAO</strong><br/>'
			. '<span style="font-size:12px;color:#475569;">Comprobante oficial enviado automáticamente a tu correo registrado.</span>'
			. '</div>'
			. '<div style="font-family:Consolas,Courier New,monospace;font-size:12.5px;line-height:1.55;color:#111827;">' . $doc_html . '</div>'
			. '<p style="margin:18px 0 0;font-size:12px;color:#64748b;">Puedes consultar todas tus facturas en cualquier momento desde <a href="' . esc_url( home_url( '/mi-cuenta/' ) ) . '" style="color:#c81d77;">Mi Cuenta</a>.</p>'
			. '</div></body></html>';

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);

		$sent = wp_mail( $target, $subject, $body, $headers );

		return array(
			'ok'      => (bool) $sent,
			'sent_to' => $target,
			'message' => $sent
				? sprintf( 'Factura Electrónica %s enviada correctamente a %s.', $inv_no, $target )
				: sprintf( 'No se pudo despachar el correo a %s desde el servidor. Puedes enviarla ahora mismo por WhatsApp o imprimirla.', $target ),
		);
	}

	/**
	 * Formatea monto estilo taquilla (50.00 / 450.00).
	 */
	public static function format_ticket_bs( float $amount ): string {
		return number_format( $amount, 2, '.', ',' );
	}

	/**
	 * Agrupa jugadas por (modalidad + horario + monto unitario) para el formato oficial:
	 *   Triple A El Arrejuntao                      Bs 150.00
	 *   823, 742, 015 (11:00 PM) (× Bs 50.00   3 jugadas)
	 *
	 * @param array<int, array<string, mixed>> $items Lista de jugadas crudas.
	 * @return array<int, array<string, mixed>>
	 */
	public static function group_ticket_detail_rows( array $items ): array {
		$groups = array();
		foreach ( $items as $it ) {
			$mod   = trim( (string) ( $it['modality_label'] ?? '' ) );
			$sel   = trim( (string) ( $it['selection'] ?? '' ) );
			$hora  = trim( (string) ( $it['hora_label'] ?? '' ) );
			$unit  = round( (float) ( $it['amount_bs'] ?? 0 ), 2 );

			if ( '' === $mod ) {
				$mod = (string) ( $it['concept'] ?? 'El Arrejuntao' );
			}
			$key = $mod . '|' . $hora . '|' . number_format( $unit, 2, '.', '' );
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'modality_label' => $mod,
					'hora_label'     => $hora,
					'unit_bs'        => $unit,
					'selections'     => array(),
					'count'          => 0,
					'total_bs'       => 0.0,
				);
			}
			if ( '' !== $sel ) {
				$groups[ $key ]['selections'][] = $sel;
			}
			++$groups[ $key ]['count'];
			$groups[ $key ]['total_bs'] = round( $groups[ $key ]['total_bs'] + $unit, 2 );
		}
		return array_values( $groups );
	}

	/**
	 * Genera un SVG determinístico tipo código QR de verificación fiscal basado en el hash del documento.
	 */
	private static function render_qr_svg( string $payload ): string {
		$bits = hash( 'sha256', $payload );
		$size = 13;
		$cell = 4;
		$dim  = $size * $cell;
		$rects = '';

		// Patrones de búsqueda en 3 esquinas (estilo QR real)
		$finder = array( array( 0, 0 ), array( $size - 3, 0 ), array( 0, $size - 3 ) );
		$is_finder = static function ( int $x, int $y ) use ( $finder ): bool {
			foreach ( $finder as $f ) {
				if ( $x >= $f[0] && $x < $f[0] + 3 && $y >= $f[1] && $y < $f[1] + 3 ) {
					return true;
				}
			}
			return false;
		};

		for ( $y = 0; $y < $size; $y++ ) {
			for ( $x = 0; $x < $size; $x++ ) {
				$draw = false;
				if ( $is_finder( $x, $y ) ) {
					$draw = true;
				} else {
					$idx  = ( $y * $size + $x ) % strlen( $bits );
					$draw = ( hexdec( $bits[ $idx ] ) % 2 ) === 1;
				}
				if ( $draw ) {
					$rx     = $x * $cell;
					$ry     = $y * $cell;
					$rects .= '<rect x="' . $rx . '" y="' . $ry . '" width="' . $cell . '" height="' . $cell . '" fill="#0F172A"/>';
				}
			}
		}

		return '<svg width="' . $dim . '" height="' . $dim . '" viewBox="0 0 ' . $dim . ' ' . $dim . '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Código QR Verificación" style="background:#fff;padding:3px;border:1px solid #94A3B8;border-radius:4px;flex-shrink:0;">' . $rects . '</svg>';
	}

	/**
	 * Renderiza el documento HTML exacto según el modelo (modelo_web, modelo_3 o modelo_4).
	 *
	 * @param array<string, mixed> $doc Documento hidratado o de muestra.
	 */
	public static function render_document_html( array $doc ): string {
		$issuer = is_array( $doc['issuer'] ?? null ) ? $doc['issuer'] : self::get_issuer_config();
		$model  = (string) ( $doc['model'] ?? 'modelo_web' );
		$items  = is_array( $doc['items'] ?? null ) ? $doc['items'] : array();
		$sub    = self::format_bs( (float) ( $doc['subtotal'] ?? 0 ) );
		$tot    = self::format_bs( (float) ( $doc['total'] ?? 0 ) );

		if ( 'modelo_web' === $model ) {
			$ucode   = (string) ( $doc['user_code'] ?? ( 'USR-' . str_pad( (string) max( 1, (int) ( $doc['user_id'] ?? 77412 ) ), 5, '0', STR_PAD_LEFT ) ) );
			$hash    = (string) ( $doc['conalot_hash'] ?? self::generate_conalot_hash( (string) ( $doc['invoice_number'] ?? 'WEB' ) ) );
			$qr_svg  = self::render_qr_svg( (string) ( $doc['invoice_number'] ?? '' ) . '|' . $hash . '|' . $tot );
			$email   = (string) ( $doc['player_email'] ?? '' );
			$pmethod = (string) ( $doc['payment_method'] ?? 'Pago Móvil / Billetera Interna' );

			ob_start();
			?>
			<div class="sbp-fiscal-doc sbp-fiscal-doc--web" data-sbp-fiscal-doc>
				<div class="sbp-fiscal-doc__header">
					<div class="sbp-fiscal-doc__company"><?php echo esc_html( (string) $issuer['virtual_company'] ); ?></div>
					<div class="sbp-fiscal-doc__meta">
						RIF: <?php echo esc_html( (string) $issuer['virtual_rif'] ); ?> | Portal Web: <?php echo esc_html( (string) $issuer['virtual_portal'] ); ?>
					</div>
					<div class="sbp-fiscal-doc__meta">
						Licencia Centro de Apuestas Virtual RUNLOT: <?php echo esc_html( (string) $issuer['virtual_runlot_cav'] ); ?>
					</div>
				</div>

				<hr class="sbp-fiscal-doc__rule" />

				<div class="sbp-fiscal-doc__block">
					<div><strong>Operadora del Juego:</strong> <?php echo esc_html( (string) $issuer['company_name'] ); ?> (RIF: <?php echo esc_html( (string) $issuer['rif'] ); ?>)</div>
					<div><strong>Licencia Operadora RUNLOT:</strong> <?php echo esc_html( (string) $issuer['runlot_operator'] ); ?> &nbsp;|&nbsp; <strong>API Integración:</strong> <?php echo esc_html( (string) $issuer['runlot_it'] ); ?></div>
				</div>

				<hr class="sbp-fiscal-doc__rule" />

				<div class="sbp-fiscal-doc__pair">
					<div><strong>FACTURA ELECTRÓNICA:</strong> <?php echo esc_html( (string) ( $doc['invoice_number'] ?? '' ) ); ?></div>
					<div><strong>N.° CONTROL DIGITAL:</strong> <?php echo esc_html( (string) ( $doc['control_number'] ?? '' ) ); ?></div>
				</div>
				<div class="sbp-fiscal-doc__pair">
					<div><strong>FECHA/HORA:</strong> <?php echo esc_html( (string) ( $doc['emission_date'] ?? '' ) ); ?></div>
					<div><strong>ID USUARIO / IP:</strong> <?php echo esc_html( $ucode ); ?> / Verificada</div>
				</div>
				<div class="sbp-fiscal-doc__hash">
					<strong>HASH / SERIAL DE CERTIFICACIÓN CONALOT:</strong> <?php echo esc_html( $hash ); ?>
				</div>

				<hr class="sbp-fiscal-doc__rule" />

				<div class="sbp-fiscal-doc__block">
					<div class="sbp-fiscal-doc__section-title">DATOS DEL APOSTADOR REGISTRADO (OBLIGATORIO EN CANAL VIRTUAL):</div>
					<div>
						Nombre y Apellido: <strong><?php echo esc_html( (string) ( $doc['acquirer_name'] ?? '' ) ); ?></strong>
						&nbsp;|&nbsp; C.I. / RIF: <strong><?php echo esc_html( (string) ( $doc['acquirer_rif'] ?? '' ) ); ?></strong>
					</div>
					<div>
						Correo de Envío: <?php echo esc_html( $email ?: 'No registrado' ); ?>
						<?php if ( ! empty( $doc['player_phone'] ) ) : ?>
							&nbsp;|&nbsp; WhatsApp: <?php echo esc_html( (string) $doc['player_phone'] ); ?>
						<?php endif; ?>
						&nbsp;|&nbsp; Método Pago: <?php echo esc_html( $pmethod ); ?>
					</div>
					<div>
						Envío Digital: <strong><?php echo esc_html( self::delivery_label( (string) ( $doc['delivery_pref'] ?? 'both' ) ) ); ?></strong>
					</div>
				</div>

				<hr class="sbp-fiscal-doc__rule" />

				<div class="sbp-fiscal-doc__ticket-detail">
					<div class="sbp-fiscal-doc__td-head">
						<strong>TICKET DETALLE</strong>
						<strong>MONTO</strong>
					</div>
					<?php foreach ( self::group_ticket_detail_rows( $items ) as $grp ) : ?>
						<div class="sbp-fiscal-doc__td-item">
							<div class="sbp-fiscal-doc__td-top">
								<strong><?php echo esc_html( (string) $grp['modality_label'] ); ?></strong>
								<strong class="sbp-fiscal-doc__amt">Bs <?php echo esc_html( self::format_ticket_bs( (float) $grp['total_bs'] ) ); ?></strong>
							</div>
							<div class="sbp-fiscal-doc__td-sub">
								<?php
								$nums_txt = ! empty( $grp['selections'] ) ? implode( ', ', $grp['selections'] ) : 'Jugada';
								$hr_txt   = '' !== $grp['hora_label'] ? ' (' . $grp['hora_label'] . ')' : '';
								echo esc_html(
									sprintf(
										'%s%s (× Bs %s   %d jugadas)',
										$nums_txt,
										$hr_txt,
										self::format_ticket_bs( (float) $grp['unit_bs'] ),
										(int) $grp['count']
									)
								);
								?>
							</div>
						</div>
					<?php endforeach; ?>
					<div class="sbp-fiscal-doc__td-total">
						<strong>TOTAL A PAGAR:</strong>
						<strong class="sbp-fiscal-doc__amt">Bs <?php echo esc_html( self::format_ticket_bs( (float) ( $doc['total'] ?? 0 ) ) ); ?></strong>
					</div>
				</div>

				<div class="sbp-fiscal-doc__totals" style="margin-top:8px;">
					<div class="sbp-fiscal-doc__pair">
						<span>Monto Exento / No Sujeto a IVA (E):</span>
						<span class="sbp-fiscal-doc__amt">Bs. <?php echo esc_html( $sub ); ?></span>
					</div>
					<?php if ( ! empty( $doc['total_usd'] ) ) : ?>
						<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__usdref">
							<span>Referencia en divisas (Tasa ref. Bs. <?php echo esc_html( self::format_bs( (float) ( $doc['exchange_rate'] ?? $issuer['exchange_rate'] ) ) ); ?>/USD):</span>
							<span class="sbp-fiscal-doc__amt">$<?php echo esc_html( number_format( (float) $doc['total_usd'], 2 ) ); ?> USD</span>
						</div>
					<?php endif; ?>
				</div>

				<hr class="sbp-fiscal-doc__rule" />

				<div class="sbp-fiscal-doc__web-footer">
					<div class="sbp-fiscal-doc__footnote">
						* Comprobante digital generado según <?php echo esc_html( (string) $issuer['snat_providencia'] ); ?>. Imprenta Digital: <?php echo esc_html( (string) $issuer['digital_printer_info'] ); ?>.
						&nbsp;<strong>[CÓDIGO QR VERIFICACIÓN]</strong>
					</div>
					<?php echo $qr_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		// Modelo 3 (Taquilla Propia) & Modelo 4 (Factura Digital B2B Liquidación)
		$is_sale  = ( 'modelo_3' === $model );
		$doc_lbl  = $is_sale ? 'FACTURA DIGITAL (TICKET DE VENTA):' : 'FACTURA DIGITAL (LIQUIDACIÓN OPERACIÓN):';
		$acq_head = $is_sale ? 'DATOS DEL ADQUIRENTE (APOSTADOR — TAQUILLA PROPIA):' : 'DATOS DEL ADQUIRENTE (CENTRO DE APUESTAS / COMERCIALIZADOR):';
		$col_head = $is_sale ? 'DETALLE DE JUGADAS INDIVIDUALES (EL ARREJUNTAO)' : 'CONCEPTO DE FACTURACIÓN / LIQUIDACIÓN';
		$tax_note = (string) ( $doc['tax_note'] ?? $issuer['tax_note'] );

		ob_start();
		?>
		<div class="sbp-fiscal-doc" data-sbp-fiscal-doc>
			<div class="sbp-fiscal-doc__header">
				<div class="sbp-fiscal-doc__company"><?php echo esc_html( (string) $issuer['company_name'] ); ?></div>
				<div class="sbp-fiscal-doc__meta">
					RIF: <?php echo esc_html( (string) $issuer['rif'] ); ?> | <?php echo esc_html( (string) $issuer['fiscal_address'] ); ?>
				</div>
				<div class="sbp-fiscal-doc__meta">
					Licencia Operador RUNLOT: <?php echo esc_html( (string) $issuer['runlot_operator'] ); ?> | Licencia Programa IT: <?php echo esc_html( (string) $issuer['runlot_it'] ); ?>
				</div>
			</div>

			<hr class="sbp-fiscal-doc__rule" />

			<div class="sbp-fiscal-doc__pair">
				<div><strong><?php echo esc_html( $doc_lbl ); ?></strong> <?php echo esc_html( (string) ( $doc['invoice_number'] ?? '' ) ); ?></div>
				<div><strong>N.° CONTROL:</strong> <?php echo esc_html( (string) ( $doc['control_number'] ?? '' ) ); ?></div>
			</div>
			<div class="sbp-fiscal-doc__pair">
				<div><strong>FECHA EMISIÓN:</strong> <?php echo esc_html( (string) ( $doc['emission_date'] ?? '' ) ); ?></div>
				<div><strong>MODALIDAD:</strong> <?php echo esc_html( (string) ( $doc['modality'] ?? '' ) ); ?></div>
			</div>

			<hr class="sbp-fiscal-doc__rule" />

			<div class="sbp-fiscal-doc__block">
				<div class="sbp-fiscal-doc__section-title"><?php echo esc_html( $acq_head ); ?></div>
				<div><?php echo $is_sale ? 'Nombre / Apostador:' : 'Razón Social:'; ?> <strong><?php echo esc_html( (string) ( $doc['acquirer_name'] ?? '' ) ); ?></strong></div>
				<div>
					<?php echo $is_sale ? 'C.I. / ID:' : 'RIF:'; ?> <?php echo esc_html( (string) ( $doc['acquirer_rif'] ?? '' ) ); ?>
					<?php if ( ! empty( $doc['acquirer_runlot'] ) ) : ?>
						&nbsp;|&nbsp; <?php echo $is_sale ? 'Categoría:' : 'Licencia RUNLOT:'; ?> <?php echo esc_html( (string) $doc['acquirer_runlot'] ); ?>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $doc['acquirer_address'] ) ) : ?>
					<div><?php echo $is_sale ? 'Canal / Contacto:' : 'Dirección Fiscal:'; ?> <?php echo esc_html( (string) $doc['acquirer_address'] ); ?></div>
				<?php endif; ?>
			</div>

			<hr class="sbp-fiscal-doc__rule" />

			<div class="sbp-fiscal-doc__items">
				<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__items-head">
					<strong><?php echo esc_html( $col_head ); ?></strong>
					<strong>MONTO (Bs.)</strong>
				</div>
				<?php foreach ( $items as $it ) : ?>
					<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__item-row">
						<span>
							<?php echo esc_html( (string) ( $it['concept'] ?? '' ) ); ?>
							<?php if ( ! empty( $it['potential_usd'] ) ) : ?>
								<small class="sbp-fiscal-doc__subnote">Apuesta: $<?php echo esc_html( number_format( (float) ( $it['stake_usd'] ?? 0 ), 2 ) ); ?> USD · Premio máx.: $<?php echo esc_html( number_format( (float) $it['potential_usd'], 2 ) ); ?> USD</small>
							<?php endif; ?>
						</span>
						<span class="sbp-fiscal-doc__amt"><?php echo esc_html( self::format_bs( (float) ( $it['amount_bs'] ?? 0 ) ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>

			<hr class="sbp-fiscal-doc__rule" />

			<div class="sbp-fiscal-doc__totals">
				<div class="sbp-fiscal-doc__pair">
					<span><?php echo esc_html( $tax_note ); ?></span>
					<span class="sbp-fiscal-doc__amt">Bs. <?php echo esc_html( $sub ); ?></span>
				</div>
				<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__grand">
					<strong>TOTAL DOCUMENTO:</strong>
					<strong class="sbp-fiscal-doc__amt">Bs. <?php echo esc_html( $tot ); ?></strong>
				</div>
				<?php if ( ! empty( $doc['total_usd'] ) ) : ?>
					<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__usdref">
						<span>Referencia en divisas (Tasa ref. Bs. <?php echo esc_html( self::format_bs( (float) ( $doc['exchange_rate'] ?? $issuer['exchange_rate'] ) ) ); ?>/USD):</span>
						<span class="sbp-fiscal-doc__amt">$<?php echo esc_html( number_format( (float) $doc['total_usd'], 2 ) ); ?> USD</span>
					</div>
				<?php endif; ?>
			</div>

			<hr class="sbp-fiscal-doc__rule" />

			<div class="sbp-fiscal-doc__footnote">
				* Nota: Si la Operadora vende en su <strong>Taquilla Propia (Modelo 3)</strong>, este encabezado se mantiene, pero el bloque "Adquirente" registra al Apostador y el detalle muestra las jugadas individuales.
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Versión texto plano (lista para WhatsApp, correo o impresora térmica 80mm).
	 *
	 * @param array<string, mixed> $doc Documento hidratado o de muestra.
	 */
	public static function render_document_text( array $doc ): string {
		$issuer = is_array( $doc['issuer'] ?? null ) ? $doc['issuer'] : self::get_issuer_config();
		$model  = (string) ( $doc['model'] ?? 'modelo_web' );
		$sep    = str_repeat( '-', 76 );

		if ( 'modelo_web' === $model ) {
			$ucode = (string) ( $doc['user_code'] ?? ( 'USR-' . str_pad( (string) max( 1, (int) ( $doc['user_id'] ?? 77412 ) ), 5, '0', STR_PAD_LEFT ) ) );
			$hash  = (string) ( $doc['conalot_hash'] ?? '' );
			$lines = array(
				(string) $issuer['virtual_company'],
				'RIF: ' . $issuer['virtual_rif'] . ' | Portal Web: ' . $issuer['virtual_portal'],
				'Licencia Centro de Apuestas Virtual RUNLOT: ' . $issuer['virtual_runlot_cav'],
				$sep,
				'Operadora del Juego: ' . $issuer['company_name'] . ' (RIF: ' . $issuer['rif'] . ')',
				'Licencia Operadora RUNLOT: ' . $issuer['runlot_operator'] . ' | API Integración: ' . $issuer['runlot_it'],
				$sep,
				'FACTURA ELECTRÓNICA: ' . ( $doc['invoice_number'] ?? '' ) . '   |   N.° CONTROL DIGITAL: ' . ( $doc['control_number'] ?? '' ),
				'FECHA/HORA: ' . ( $doc['emission_date'] ?? '' ) . '   |   ID USUARIO / IP: ' . $ucode . ' / Verificada',
				'HASH / SERIAL DE CERTIFICACIÓN CONALOT: ' . $hash,
				$sep,
				'DATOS DEL APOSTADOR REGISTRADO (OBLIGATORIO EN CANAL VIRTUAL):',
				'Nombre y Apellido: ' . ( $doc['acquirer_name'] ?? '' ) . ' | C.I. / RIF: ' . ( $doc['acquirer_rif'] ?? '' ),
				'Correo de Envío: ' . ( $doc['player_email'] ?? '' ) . ' | Método Pago: ' . ( $doc['payment_method'] ?? '' ),
				$sep,
				'TICKET DETALLE                                         MONTO',
			);
			foreach ( self::group_ticket_detail_rows( (array) ( $doc['items'] ?? array() ) ) as $grp ) {
				$nums_txt = ! empty( $grp['selections'] ) ? implode( ', ', $grp['selections'] ) : 'Jugada';
				$hr_txt   = '' !== $grp['hora_label'] ? ' (' . $grp['hora_label'] . ')' : '';
				$lines[]  = $grp['modality_label'] . '   Bs ' . self::format_ticket_bs( (float) $grp['total_bs'] );
				$lines[]  = sprintf( '%s%s (× Bs %s   %d jugadas)', $nums_txt, $hr_txt, self::format_ticket_bs( (float) $grp['unit_bs'] ), (int) $grp['count'] );
			}
			$lines[] = $sep;
			$lines[] = 'TOTAL A PAGAR: Bs ' . self::format_ticket_bs( (float) ( $doc['total'] ?? 0 ) );
			$lines[] = 'Monto Exento / No Sujeto a IVA (E): Bs. ' . self::format_bs( (float) ( $doc['subtotal'] ?? 0 ) );
			$lines[] = $sep;
			$lines[] = '* Comprobante digital generado según ' . $issuer['snat_providencia'] . '. Imprenta Digital: ' . $issuer['digital_printer_info'] . '. [CÓDIGO QR VERIFICACIÓN]';
			return implode( "\n", $lines );
		}

		$is_sale = ( 'modelo_3' === $model );
		$lines   = array(
			(string) $issuer['company_name'],
			'RIF: ' . $issuer['rif'] . ' | ' . $issuer['fiscal_address'],
			'Licencia Operador RUNLOT: ' . $issuer['runlot_operator'] . ' | Licencia Programa IT: ' . $issuer['runlot_it'],
			$sep,
			( $is_sale ? 'FACTURA DIGITAL (TICKET DE VENTA): ' : 'FACTURA DIGITAL (LIQUIDACIÓN OPERACIÓN): ' ) . ( $doc['invoice_number'] ?? '' ) . '   |   N.° CONTROL: ' . ( $doc['control_number'] ?? '' ),
			'FECHA EMISIÓN: ' . ( $doc['emission_date'] ?? '' ) . '   |   MODALIDAD: ' . ( $doc['modality'] ?? '' ),
			$sep,
			$is_sale ? 'DATOS DEL ADQUIRENTE (APOSTADOR — TAQUILLA PROPIA):' : 'DATOS DEL ADQUIRENTE (CENTRO DE APUESTAS / COMERCIALIZADOR):',
			( $is_sale ? 'Nombre: ' : 'Razón Social: ' ) . ( $doc['acquirer_name'] ?? '' ),
			( $is_sale ? 'C.I. / ID: ' : 'RIF: ' ) . ( $doc['acquirer_rif'] ?? '' ) . ( ! empty( $doc['acquirer_runlot'] ) ? ' | ' . ( $is_sale ? 'Categoría: ' : 'Licencia RUNLOT: ' ) . $doc['acquirer_runlot'] : '' ),
			( $is_sale ? 'Canal: ' : 'Dirección Fiscal: ' ) . ( $doc['acquirer_address'] ?? '' ),
			$sep,
			$is_sale ? 'DETALLE DE JUGADAS INDIVIDUALES (EL ARREJUNTAO) — MONTO (Bs.)' : 'CONCEPTO DE FACTURACIÓN / LIQUIDACIÓN — MONTO (Bs.)',
		);

		foreach ( (array) ( $doc['items'] ?? array() ) as $it ) {
			$lines[] = '• ' . ( $it['concept'] ?? '' ) . ' — Bs. ' . self::format_bs( (float) ( $it['amount_bs'] ?? 0 ) );
		}

		$lines[] = $sep;
		$lines[] = (string) ( $doc['tax_note'] ?? $issuer['tax_note'] ) . ' Bs. ' . self::format_bs( (float) ( $doc['subtotal'] ?? 0 ) );
		$lines[] = 'TOTAL DOCUMENTO: Bs. ' . self::format_bs( (float) ( $doc['total'] ?? 0 ) );
		$lines[] = $sep;
		$lines[] = '* Nota: Si la Operadora vende en su Taquilla Propia (Modelo 3), este encabezado se mantiene, pero el bloque "Adquirente" registra al Apostador y el detalle muestra las jugadas individuales.';

		return implode( "\n", $lines );
	}

	/**
	 * Guarda configuración fiscal del Emisor + Centro de Apuestas Virtual desde WP-Admin.
	 */
	public static function handle_save_issuer_config(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_save_issuer_action', 'sbp_issuer_nonce' );

		$cfg = array(
			'company_name'         => sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) ),
			'rif'                  => sanitize_text_field( wp_unslash( $_POST['rif'] ?? '' ) ),
			'fiscal_address'       => sanitize_text_field( wp_unslash( $_POST['fiscal_address'] ?? '' ) ),
			'runlot_operator'      => sanitize_text_field( wp_unslash( $_POST['runlot_operator'] ?? '' ) ),
			'runlot_it'            => sanitize_text_field( wp_unslash( $_POST['runlot_it'] ?? '' ) ),
			'invoice_series'       => sanitize_text_field( wp_unslash( $_POST['invoice_series'] ?? '0000' ) ),
			'control_series'       => sanitize_text_field( wp_unslash( $_POST['control_series'] ?? '00' ) ),
			'exchange_rate'        => max( 1.0, (float) ( $_POST['exchange_rate'] ?? 50.0 ) ),
			'tax_note'             => sanitize_text_field( wp_unslash( $_POST['tax_note'] ?? '' ) ),
			'virtual_company'      => sanitize_text_field( wp_unslash( $_POST['virtual_company'] ?? '' ) ),
			'virtual_rif'          => sanitize_text_field( wp_unslash( $_POST['virtual_rif'] ?? '' ) ),
			'virtual_portal'       => sanitize_text_field( wp_unslash( $_POST['virtual_portal'] ?? '' ) ),
			'virtual_runlot_cav'   => sanitize_text_field( wp_unslash( $_POST['virtual_runlot_cav'] ?? '' ) ),
			'web_series'           => sanitize_text_field( wp_unslash( $_POST['web_series'] ?? 'WEB' ) ),
			'web_control_series'   => sanitize_text_field( wp_unslash( $_POST['web_control_series'] ?? '00' ) ),
			'snat_providencia'     => sanitize_text_field( wp_unslash( $_POST['snat_providencia'] ?? 'Prov. Adm. SNAT/2026/00093' ) ),
			'digital_printer_info' => sanitize_text_field( wp_unslash( $_POST['digital_printer_info'] ?? '' ) ),
			'default_sale_model'   => 'modelo_3' === sanitize_key( wp_unslash( $_POST['default_sale_model'] ?? 'modelo_web' ) ) ? 'modelo_3' : 'modelo_web',
		);
		update_option( self::ISSUER_OPTION, $cfg, false );

		if ( isset( $_POST['next_seq'] ) && absint( $_POST['next_seq'] ) > 0 ) {
			update_option( self::SEQ_OPTION, max( 0, absint( $_POST['next_seq'] ) - 1 ), false );
		}
		if ( isset( $_POST['next_web_seq'] ) && absint( $_POST['next_web_seq'] ) > 0 ) {
			update_option( self::WEB_SEQ_OPT, max( 0, absint( $_POST['next_web_seq'] ) - 1 ), false );
		}

		wp_safe_redirect( add_query_arg( 'sbp_ok', rawurlencode( 'Configuración fiscal (Operadora y Canal Virtual) guardada correctamente.' ), admin_url( 'admin.php?page=sbp-invoices' ) ) );
		exit;
	}

	/**
	 * Emite una Factura Digital B2B (Modelo 4) desde WP-Admin.
	 */
	public static function handle_emit_b2b_invoice(): void {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'sbp_manage_lottery' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_emit_b2b_action', 'sbp_b2b_nonce' );

		$doc = self::create_b2b_invoice(
			array(
				'emission_date'    => sanitize_text_field( wp_unslash( $_POST['emission_date'] ?? '' ) ),
				'modality'         => sanitize_text_field( wp_unslash( $_POST['modality'] ?? 'Liquidación Semanal' ) ),
				'acquirer_name'    => sanitize_text_field( wp_unslash( $_POST['acquirer_name'] ?? '' ) ),
				'acquirer_rif'     => sanitize_text_field( wp_unslash( $_POST['acquirer_rif'] ?? '' ) ),
				'acquirer_runlot'  => sanitize_text_field( wp_unslash( $_POST['acquirer_runlot'] ?? '' ) ),
				'acquirer_address' => sanitize_text_field( wp_unslash( $_POST['acquirer_address'] ?? '' ) ),
				'concept'          => sanitize_text_field( wp_unslash( $_POST['concept'] ?? '' ) ),
				'amount_bs'        => sanitize_text_field( wp_unslash( $_POST['amount_bs'] ?? '45000.00' ) ),
			)
		);

		$url = add_query_arg(
			array(
				'page'     => 'sbp-invoices',
				'view_doc' => (int) $doc['id'],
				'sbp_ok'   => rawurlencode( 'Factura Digital ' . $doc['invoice_number'] . ' (Control ' . $doc['control_number'] . ') emitida correctamente.' ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}
}
