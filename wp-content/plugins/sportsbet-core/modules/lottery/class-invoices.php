<?php
/**
 * Motor de Facturación Digital y Tickets de Venta — El Arrejuntao (Servicios Integrados Triple 7, C.A.).
 *
 * Soporta ambos modelos oficiales:
 * - Modelo 3 (Taquilla Propia): Factura Digital / Ticket de Venta emitido al Apostador con detalle de jugadas individuales.
 * - Modelo 4 (B2B Liquidación): Factura Digital comercial de liquidación / servicio plataforma IT a Centros de Apuestas.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_Invoices {

	public const ISSUER_OPTION = 'sbp_fiscal_issuer_config_v1';
	public const SEQ_OPTION    = 'sbp_fiscal_invoice_seq_v1';
	public const DB_VER_OPTION = 'sbp_digital_invoices_db_v1';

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
	 * Crea la tabla de facturas digitales / tickets de venta si aún no existe.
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
			invoice_number VARCHAR(32) NOT NULL,
			control_number VARCHAR(32) NOT NULL,
			model VARCHAR(20) NOT NULL DEFAULT 'modelo_3',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			emission_date VARCHAR(32) NOT NULL,
			modality VARCHAR(100) NOT NULL,
			acquirer_name VARCHAR(180) NOT NULL,
			acquirer_rif VARCHAR(40) NOT NULL DEFAULT '',
			acquirer_runlot VARCHAR(60) NOT NULL DEFAULT '',
			acquirer_address VARCHAR(255) NOT NULL DEFAULT '',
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
		update_option( self::DB_VER_OPTION, '1', false );
	}

	/**
	 * Datos fiscales oficiales del Emisor (Servicios Integrados Triple 7, C.A.).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_issuer_config(): array {
		$defaults = array(
			'company_name'    => 'SERVICIOS INTEGRADOS TRIPLE 7, C.A.',
			'rif'             => 'J-40618734-8',
			'fiscal_address'  => 'Urb. Las Mercedes, Av. Veracruz, Edif. Keope, Piso 4, Ofic. 45-B, Caracas',
			'runlot_operator' => 'CNL-2026-000025',
			'runlot_it'       => 'CNL-PI-2026-00018',
			'invoice_series'  => '0000',
			'control_series'  => '00',
			'exchange_rate'   => 50.00,
			'tax_note'        => 'Subtotal Exento / No Sujeto (Actividad Lotería) o Gravado según naturaleza del servicio:',
		);
		$saved = get_option( self::ISSUER_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Obtiene y avanza el correlativo único de Factura Digital y N.° de Control.
	 *
	 * @return array{invoice_number: string, control_number: string, seq: int}
	 */
	private static function next_document_numbers(): array {
		$cfg = self::get_issuer_config();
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
	 * Emite y registra una Factura Digital / Ticket de Venta (Modelo 3 — Taquilla Propia) al confirmar jugadas.
	 *
	 * @param int                             $user_id         ID del apostador.
	 * @param array<int, array<string,mixed>> $created_tickets Lista de tickets creados en place_cart().
	 * @param float                           $total_usd       Total apostado en USD.
	 * @return array<string, mixed>
	 */
	public static function create_sale_ticket_invoice( int $user_id, array $created_tickets, float $total_usd ): array {
		global $wpdb;
		self::maybe_create_table();

		$cfg  = self::get_issuer_config();
		$nums = self::next_document_numbers();
		$tz   = new DateTimeZone( 'America/Caracas' );
		$now  = new DateTimeImmutable( 'now', $tz );

		$user         = get_userdata( $user_id );
		$player_name  = $user ? ( $user->display_name ?: $user->user_login ) : ( 'Apostador #' . $user_id );
		$player_doc   = (string) get_user_meta( $user_id, '_sbp_cedula_rif', true );
		if ( '' === trim( $player_doc ) ) {
			$player_doc = 'Usuario #' . $user_id . ' (Cuenta Verificada +18)';
		}
		$player_email = $user ? (string) $user->user_email : '';

		$rate     = max( 1.0, (float) $cfg['exchange_rate'] );
		$total_bs = round( $total_usd * $rate, 2 );

		$line_items   = array();
		$ticket_codes = array();
		foreach ( $created_tickets as $t ) {
			$stake_usd = round( (float) ( $t['stake'] ?? 0 ), 2 );
			$stake_bs  = round( $stake_usd * $rate, 2 );
			$code      = (string) ( $t['ticket_code'] ?? '' );
			if ( '' !== $code ) {
				$ticket_codes[] = $code;
			}
			$line_items[] = array(
				'ticket_code'      => $code,
				'concept'          => sprintf(
					'%s · Jugada: %s (Ticket %s)',
					(string) ( $t['draw_title'] ?? 'El Arrejuntao' ),
					(string) ( $t['selection'] ?? '' ),
					$code
				),
				'selection'        => (string) ( $t['selection'] ?? '' ),
				'stake_usd'        => $stake_usd,
				'potential_usd'    => round( (float) ( $t['potential_payout'] ?? 0 ), 2 ),
				'amount_bs'        => $stake_bs,
			);
		}

		$record = array(
			'invoice_number'   => $nums['invoice_number'],
			'control_number'   => $nums['control_number'],
			'model'            => 'modelo_3',
			'user_id'          => $user_id,
			'emission_date'    => $now->format( 'd/m/Y H:i' ) . ' VET',
			'modality'         => 'Taquilla Propia (Modelo 3)',
			'acquirer_name'    => strtoupper( $player_name ),
			'acquirer_rif'     => $player_doc,
			'acquirer_runlot'  => 'Apostador Directo · +18',
			'acquirer_address' => $player_email ? ( 'Canal Digital Sportsbet Parlay · ' . $player_email ) : 'Canal Digital Sportsbet Parlay (Venezuela)',
			'items_json'       => wp_json_encode( $line_items ),
			'currency'         => 'Bs.',
			'exchange_rate'    => $rate,
			'subtotal'         => $total_bs,
			'total'            => $total_bs,
			'tax_note'         => (string) $cfg['tax_note'],
			'ticket_codes'     => implode( ', ', $ticket_codes ),
			'created_at'       => current_time( 'mysql' ),
		);

		$wpdb->insert(
			self::table(),
			$record,
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s' )
		);

		$record['id']         = (int) $wpdb->insert_id;
		$record['items']      = $line_items;
		$record['issuer']     = $cfg;
		$record['total_usd']  = $total_usd;
		$record['html']       = self::render_document_html( $record );
		$record['plain_text'] = self::render_document_text( $record );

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
		$nums = self::next_document_numbers();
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
		// Permite tanto "45000.00" como "45.000,00".
		if ( str_contains( $amount_raw, ',' ) ) {
			$amount_raw = str_replace( '.', '', $amount_raw );
			$amount_raw = str_replace( ',', '.', $amount_raw );
		}
		$amount_bs = max( 0.01, round( (float) $amount_raw, 2 ) );

		$line_items = array(
			array(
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
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s' )
		);

		$record['id']         = (int) $wpdb->insert_id;
		$record['items']      = $line_items;
		$record['issuer']     = $cfg;
		$record['html']       = self::render_document_html( $record );
		$record['plain_text'] = self::render_document_text( $record );

		return $record;
	}

	/**
	 * Devuelve un documento de ejemplo exacto al modelo de referencia (Modelo 4 o Modelo 3).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_sample_document( string $model = 'modelo_4' ): array {
		$cfg = self::get_issuer_config();
		$tz  = new DateTimeZone( 'America/Caracas' );
		$now = new DateTimeImmutable( 'now', $tz );

		if ( 'modelo_3' === $model ) {
			$rate = max( 1.0, (float) $cfg['exchange_rate'] );
			$doc  = array(
				'id'               => 0,
				'invoice_number'   => '0000-00012451',
				'control_number'   => '00-00012451',
				'model'            => 'modelo_3',
				'emission_date'    => $now->format( 'd/m/Y H:i' ) . ' VET',
				'modality'         => 'Taquilla Propia (Modelo 3)',
				'acquirer_name'    => 'APOSTADOR REGISTRADO (EJEMPLO TAQUILLA PROPIA)',
				'acquirer_rif'     => 'V-18.450.320',
				'acquirer_runlot'  => 'Apostador Directo · +18',
				'acquirer_address' => 'Canal Digital Sportsbet Parlay · Caracas, Venezuela',
				'items'            => array(
					array(
						'ticket_code'   => 'SBP-' . $now->format( 'Ymd' ) . '-A7K29P',
						'concept'       => 'El Arrejuntao — 11:00 PM · Animalitos (77): 09 - Águila',
						'stake_usd'     => 5.00,
						'potential_usd' => 300.00,
						'amount_bs'     => round( 5.00 * $rate, 2 ),
					),
					array(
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
			return $doc;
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
	 * Busca una factura por ID o por código de ticket.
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
		if ( ! is_array( $row ) ) {
			return null;
		}
		return self::hydrate_row( $row );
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
		if ( ! is_array( $row ) ) {
			return null;
		}
		return self::hydrate_row( $row );
	}

	/**
	 * Lista facturas recientes (todas para admin, o filtradas por usuario).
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
	 * Enriquecimiento de fila DB con items decodificados, emisor y HTML.
	 *
	 * @param array<string, mixed> $row Fila cruda DB.
	 * @return array<string, mixed>
	 */
	private static function hydrate_row( array $row ): array {
		$items = json_decode( (string) ( $row['items_json'] ?? '[]' ), true );
		if ( ! is_array( $items ) ) {
			$items = array();
		}
		$row['id']       = (int) ( $row['id'] ?? 0 );
		$row['user_id']  = (int) ( $row['user_id'] ?? 0 );
		$row['subtotal'] = (float) ( $row['subtotal'] ?? 0 );
		$row['total']    = (float) ( $row['total'] ?? 0 );
		$row['items']    = $items;
		$row['issuer']   = self::get_issuer_config();

		$usd_sum = 0.0;
		foreach ( $items as $it ) {
			if ( isset( $it['stake_usd'] ) ) {
				$usd_sum += (float) $it['stake_usd'];
			}
		}
		if ( $usd_sum > 0 ) {
			$row['total_usd'] = round( $usd_sum, 2 );
		}

		$row['html']       = self::render_document_html( $row );
		$row['plain_text'] = self::render_document_text( $row );
		return $row;
	}

	/**
	 * Renderiza el documento HTML exacto del modelo fiscal (borde punteado, fuente monoespaciada limpia).
	 *
	 * @param array<string, mixed> $doc Documento hidratado o de muestra.
	 */
	public static function render_document_html( array $doc ): string {
		$issuer   = is_array( $doc['issuer'] ?? null ) ? $doc['issuer'] : self::get_issuer_config();
		$is_sale  = ( 'modelo_3' === (string) ( $doc['model'] ?? '' ) );
		$doc_lbl  = $is_sale ? 'FACTURA DIGITAL (TICKET DE VENTA):' : 'FACTURA DIGITAL (LIQUIDACIÓN OPERACIÓN):';
		$acq_head = $is_sale ? 'DATOS DEL ADQUIRENTE (APOSTADOR — TAQUILLA PROPIA):' : 'DATOS DEL ADQUIRENTE (CENTRO DE APUESTAS / COMERCIALIZADOR):';
		$col_head = $is_sale ? 'DETALLE DE JUGADAS INDIVIDUALES (EL ARREJUNTAO)' : 'CONCEPTO DE FACTURACIÓN / LIQUIDACIÓN';
		$items    = is_array( $doc['items'] ?? null ) ? $doc['items'] : array();
		$sub_fmt  = self::format_bs( (float) ( $doc['subtotal'] ?? 0 ) );
		$tot_fmt  = self::format_bs( (float) ( $doc['total'] ?? 0 ) );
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
								<small class="sbp-fiscal-doc__subnote"> · Apuesta: $<?php echo esc_html( number_format( (float) ( $it['stake_usd'] ?? 0 ), 2 ) ); ?> USD · Premio máx.: $<?php echo esc_html( number_format( (float) $it['potential_usd'], 2 ) ); ?> USD</small>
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
					<span class="sbp-fiscal-doc__amt">Bs. <?php echo esc_html( $sub_fmt ); ?></span>
				</div>
				<div class="sbp-fiscal-doc__pair sbp-fiscal-doc__grand">
					<strong>TOTAL DOCUMENTO:</strong>
					<strong class="sbp-fiscal-doc__amt">Bs. <?php echo esc_html( $tot_fmt ); ?></strong>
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
	 * Versión texto plano (lista para copiar a WhatsApp, correo o impresora térmica 80mm).
	 *
	 * @param array<string, mixed> $doc Documento hidratado o de muestra.
	 */
	public static function render_document_text( array $doc ): string {
		$issuer  = is_array( $doc['issuer'] ?? null ) ? $doc['issuer'] : self::get_issuer_config();
		$is_sale = ( 'modelo_3' === (string) ( $doc['model'] ?? '' ) );
		$sep     = str_repeat( '-', 76 );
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
		if ( ! empty( $doc['total_usd'] ) ) {
			$lines[] = 'REFERENCIA DIVISAS: $' . number_format( (float) $doc['total_usd'], 2 ) . ' USD';
		}
		$lines[] = $sep;
		$lines[] = '* Nota: Si la Operadora vende en su Taquilla Propia (Modelo 3), este encabezado se mantiene, pero el bloque "Adquirente" registra al Apostador y el detalle muestra las jugadas individuales.';

		return implode( "\n", $lines );
	}

	/**
	 * Guarda configuración fiscal del Emisor desde WP-Admin.
	 */
	public static function handle_save_issuer_config(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_save_issuer_action', 'sbp_issuer_nonce' );

		$cfg = array(
			'company_name'    => sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) ),
			'rif'             => sanitize_text_field( wp_unslash( $_POST['rif'] ?? '' ) ),
			'fiscal_address'  => sanitize_text_field( wp_unslash( $_POST['fiscal_address'] ?? '' ) ),
			'runlot_operator' => sanitize_text_field( wp_unslash( $_POST['runlot_operator'] ?? '' ) ),
			'runlot_it'       => sanitize_text_field( wp_unslash( $_POST['runlot_it'] ?? '' ) ),
			'invoice_series'  => sanitize_text_field( wp_unslash( $_POST['invoice_series'] ?? '0000' ) ),
			'control_series'  => sanitize_text_field( wp_unslash( $_POST['control_series'] ?? '00' ) ),
			'exchange_rate'   => max( 1.0, (float) ( $_POST['exchange_rate'] ?? 50.0 ) ),
			'tax_note'        => sanitize_text_field( wp_unslash( $_POST['tax_note'] ?? '' ) ),
		);
		update_option( self::ISSUER_OPTION, $cfg, false );

		if ( isset( $_POST['next_seq'] ) && absint( $_POST['next_seq'] ) > 0 ) {
			update_option( self::SEQ_OPTION, max( 0, absint( $_POST['next_seq'] ) - 1 ), false );
		}

		wp_safe_redirect( add_query_arg( 'sbp_ok', rawurlencode( 'Configuración fiscal del emisor guardada correctamente.' ), admin_url( 'admin.php?page=sbp-invoices' ) ) );
		exit;
	}

	/**
	 * Emite una Factura Digital B2B (Modelo 4) desde WP-Admin y redirige a la vista previa lista para imprimir.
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
				'page'       => 'sbp-invoices',
				'view_doc'   => (int) $doc['id'],
				'sbp_ok'     => rawurlencode( 'Factura Digital ' . $doc['invoice_number'] . ' (Control ' . $doc['control_number'] . ') emitida correctamente.' ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}
}
