<?php
/**
 * Panel Administrativo de Sportsbet Parlay en wp-admin:
 * - Liquidación de sorteos de lotería y pago automático de premios
 * - Aprobación/Rechazo de solicitudes de recarga y retiro
 * - Auditoría de tickets emitidos
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_sbp_admin_settle_draw', array( __CLASS__, 'handle_settle_draw' ) );
		add_action( 'admin_post_sbp_admin_resolve_tx', array( __CLASS__, 'handle_resolve_tx' ) );
	}

	public static function register_menu(): void {
		add_menu_page(
			__( 'Sportsbet Parlay', 'sportsbet-core' ),
			__( 'Sportsbet Parlay', 'sportsbet-core' ),
			'sbp_manage_lottery',
			'sbp-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-chart-area',
			26
		);

		add_submenu_page(
			'sbp-dashboard',
			__( 'Liquidar Sorteos', 'sportsbet-core' ),
			__( 'Liquidar Sorteos', 'sportsbet-core' ),
			'sbp_settle_draws',
			'sbp-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'sbp-dashboard',
			__( 'Recargas y Retiros', 'sportsbet-core' ),
			__( 'Recargas y Retiros', 'sportsbet-core' ),
			'sbp_manage_payments',
			'sbp-payments',
			array( __CLASS__, 'render_payments_page' )
		);

		add_submenu_page(
			'sbp-dashboard',
			__( 'Factura Digital y Tickets', 'sportsbet-core' ),
			__( 'Factura Digital y Tickets', 'sportsbet-core' ),
			'sbp_manage_lottery',
			'sbp-invoices',
			array( __CLASS__, 'render_invoices_page' )
		);
	}

	public static function handle_settle_draw(): void {
		if ( ! current_user_can( 'sbp_settle_draws' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_settle_draw_action', 'sbp_settle_nonce' );

		$draw_id = isset( $_POST['draw_id'] ) ? absint( $_POST['draw_id'] ) : 0;
		$winner  = isset( $_POST['winning_result'] ) ? sanitize_text_field( wp_unslash( $_POST['winning_result'] ) ) : '';

		$res = SBP_Lottery_Tickets::settle_draw( $draw_id, $winner );
		$url = admin_url( 'admin.php?page=sbp-dashboard' );

		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_err', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$msg = sprintf(
				'Sorteo liquidado (%s). Ganadores: %d | Perdedores: %d | Total pagado: $%0.2f',
				$res['winning_result'],
				$res['won_count'],
				$res['lost_count'],
				$res['total_paid']
			);
			$url = add_query_arg( 'sbp_ok', rawurlencode( $msg ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	public static function handle_resolve_tx(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_resolve_tx_action', 'sbp_tx_nonce' );

		$tx_id    = isset( $_POST['tx_id'] ) ? absint( $_POST['tx_id'] ) : 0;
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

		$res = SBP_Payments::resolve_pending_transaction( $tx_id, $decision );
		$url = admin_url( 'admin.php?page=sbp-payments' );

		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_err', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$url = add_query_arg( 'sbp_ok', rawurlencode( 'Transacción procesada correctamente.' ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	public static function render_dashboard_page(): void {
		global $wpdb;

		$draws       = SBP_Lottery_CPT::get_draws();
		$tickets_tbl = SBP_Lottery_Tickets::table();
		$recent      = $wpdb->get_results( "SELECT * FROM {$tickets_tbl} ORDER BY id DESC LIMIT 20", ARRAY_A );
		?>
		<div class="wrap">
			<h1>Sportsbet Parlay — Operación y Liquidación de Loterías</h1>
			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<h2>Cargar Resultado Oficial y Liquidar Premios</h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Sorteo</th>
						<th>Tipo</th>
						<th>Cierre</th>
						<th>Pago</th>
						<th>Estado</th>
						<th>Resultado / Liquidar</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $draws as $draw ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $draw['title'] ); ?></strong></td>
							<td><?php echo esc_html( $draw['type_name'] ); ?></td>
							<td><?php echo esc_html( $draw['hora_cierre'] ); ?></td>
							<td><?php echo esc_html( (string) $draw['multiplicador'] ); ?>x</td>
							<td><code><?php echo esc_html( strtoupper( $draw['estado'] ) ); ?></code></td>
							<td>
								<?php if ( 'liquidado' === $draw['estado'] ) : ?>
									<strong style="color:#0F9D58;">Ganador: <?php echo esc_html( $draw['resultado'] ); ?></strong>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;">
										<input type="hidden" name="action" value="sbp_admin_settle_draw" />
										<input type="hidden" name="draw_id" value="<?php echo esc_attr( (string) $draw['id'] ); ?>" />
										<?php wp_nonce_field( 'sbp_settle_draw_action', 'sbp_settle_nonce' ); ?>
										<input type="text" name="winning_result" placeholder="Ej. 742" required style="width:120px;" />
										<button type="submit" class="button button-primary">Publicar y Pagar</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2 style="margin-top:28px;">Últimos Tickets Emitidos</h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Código</th>
						<th>Jugador ID</th>
						<th>Sorteo</th>
						<th>Jugada</th>
						<th>Monto</th>
						<th>Premio Potencial</th>
						<th>Estado</th>
						<th>Fecha</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $recent ) ) : ?>
						<tr><td colspan="8">Aún no se han emitido tickets.</td></tr>
					<?php else : ?>
						<?php foreach ( $recent as $t ) : ?>
							<tr>
								<td><code><?php echo esc_html( $t['ticket_code'] ); ?></code></td>
								<td>#<?php echo esc_html( (string) $t['user_id'] ); ?></td>
								<td><?php echo esc_html( get_the_title( (int) $t['draw_id'] ) ); ?></td>
								<td><strong><?php echo esc_html( $t['selection'] ); ?></strong></td>
								<td>$<?php echo esc_html( number_format( (float) $t['stake'], 2 ) ); ?></td>
								<td>$<?php echo esc_html( number_format( (float) $t['potential_payout'], 2 ) ); ?></td>
								<td><code><?php echo esc_html( strtoupper( $t['status'] ) ); ?></code></td>
								<td><?php echo esc_html( $t['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_payments_page(): void {
		global $wpdb;

		$tx_tbl  = SBP_Wallet::transactions_table();
		$pending = $wpdb->get_results(
			"SELECT * FROM {$tx_tbl} WHERE status = 'pending' AND type IN ('deposit', 'withdrawal') ORDER BY id DESC",
			ARRAY_A
		);
		?>
		<div class="wrap">
			<h1>Sportsbet Parlay — Solicitudes de Recarga y Retiro</h1>
			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Usuario</th>
						<th>Tipo</th>
						<th>Monto</th>
						<th>Referencia / Detalles</th>
						<th>Fecha</th>
						<th>Acciones</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $pending ) ) : ?>
						<tr><td colspan="7">No hay solicitudes pendientes en este momento.</td></tr>
					<?php else : ?>
						<?php foreach ( $pending as $tx ) : ?>
							<?php $u = get_userdata( (int) $tx['user_id'] ); ?>
							<tr>
								<td>#<?php echo esc_html( (string) $tx['id'] ); ?></td>
								<td><?php echo esc_html( $u ? $u->user_login : 'Usuario #' . $tx['user_id'] ); ?></td>
								<td><strong><?php echo esc_html( strtoupper( $tx['type'] ) ); ?></strong></td>
								<td>$<?php echo esc_html( number_format( abs( (float) $tx['amount'] ), 2 ) ); ?></td>
								<td><code><?php echo esc_html( $tx['reference_id'] ); ?></code><br /><small><?php echo esc_html( (string) $tx['notes'] ); ?></small></td>
								<td><?php echo esc_html( $tx['created_at'] ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
										<input type="hidden" name="action" value="sbp_admin_resolve_tx" />
										<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $tx['id'] ); ?>" />
										<input type="hidden" name="decision" value="approve" />
										<?php wp_nonce_field( 'sbp_resolve_tx_action', 'sbp_tx_nonce' ); ?>
										<button type="submit" class="button button-primary">Aprobar</button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-left:6px;">
										<input type="hidden" name="action" value="sbp_admin_resolve_tx" />
										<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $tx['id'] ); ?>" />
										<input type="hidden" name="decision" value="reject" />
										<?php wp_nonce_field( 'sbp_resolve_tx_action', 'sbp_tx_nonce' ); ?>
										<button type="submit" class="button">Rechazar</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Pantalla WP-Admin: Modelo de Factura Digital B2B (Modelo 4), Ticket de Venta (Modelo 3) e Historial.
	 */
	public static function render_invoices_page(): void {
		if ( ! class_exists( 'SBP_Lottery_Invoices' ) ) {
			echo '<div class="wrap"><h1>Módulo de facturación no disponible.</h1></div>';
			return;
		}

		$cfg          = SBP_Lottery_Invoices::get_issuer_config();
		$next_seq     = (int) get_option( SBP_Lottery_Invoices::SEQ_OPTION, 12450 ) + 1;
		$next_web_seq = (int) get_option( SBP_Lottery_Invoices::WEB_SEQ_OPT, 98411 ) + 1;
		$view_id      = isset( $_GET['view_doc'] ) ? absint( $_GET['view_doc'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab_mod      = isset( $_GET['preview_model'] ) ? sanitize_key( wp_unslash( $_GET['preview_model'] ) ) : 'modelo_web'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $tab_mod, array( 'modelo_web', 'modelo_3', 'modelo_4' ), true ) ) {
			$tab_mod = 'modelo_web';
		}
		$active       = $view_id > 0 ? SBP_Lottery_Invoices::get_invoice( $view_id ) : null;
		if ( ! $active ) {
			$active = SBP_Lottery_Invoices::get_sample_document( $tab_mod );
		}
		$history  = SBP_Lottery_Invoices::get_invoices( 0, 30 );
		$tz       = new DateTimeZone( 'America/Caracas' );
		$now      = new DateTimeImmutable( 'now', $tz );
		?>
		<div class="wrap sbp-admin-invoices-wrap">
			<style>
				.sbp-fiscal-doc {
					max-width: 820px;
					background: #F8FAFC;
					color: #0F172A;
					border: 2px dashed #475569;
					border-radius: 10px;
					padding: 22px 26px;
					font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
					font-size: 13.5px;
					line-height: 1.55;
				}
				.sbp-fiscal-doc__header { text-align: center; }
				.sbp-fiscal-doc__company { font-size: 15px; font-weight: 800; letter-spacing: 0.03em; }
				.sbp-fiscal-doc__meta { font-weight: 700; margin-top: 2px; }
				.sbp-fiscal-doc__rule { border: 0; border-top: 1.5px dashed #64748B; margin: 12px 0; }
				.sbp-fiscal-doc__pair { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; flex-wrap: wrap; }
				.sbp-fiscal-doc__section-title { font-weight: 800; margin-bottom: 4px; }
				.sbp-fiscal-doc__items-head { margin-bottom: 6px; }
				.sbp-fiscal-doc__item-row { margin-bottom: 5px; }
				.sbp-fiscal-doc__subnote { display: block; color: #475569; font-size: 12px; }
				.sbp-fiscal-doc__amt { font-variant-numeric: tabular-nums; white-space: nowrap; }
				.sbp-fiscal-doc__grand { margin-top: 4px; font-size: 14.5px; }
				.sbp-fiscal-doc__usdref { margin-top: 4px; color: #475569; font-size: 12px; }
				.sbp-fiscal-doc__footnote { font-size: 12px; color: #334155; }
				.sbp-fiscal-doc__hash { margin-top: 4px; word-break: break-word; }
				.sbp-fiscal-doc__web-row { display: grid; grid-template-columns: 54px minmax(0, 1fr) auto; gap: 10px; align-items: baseline; }
				.sbp-fiscal-doc__web-footer { display: flex; justify-content: space-between; align-items: center; gap: 14px; }
				.sbp-fiscal-doc__ticket-detail { margin: 4px 0; }
				.sbp-fiscal-doc__td-head { display: flex; justify-content: space-between; padding-bottom: 6px; border-bottom: 2px solid #0F172A; margin-bottom: 8px; font-weight: 800; }
				.sbp-fiscal-doc__td-item { padding: 7px 0; border-bottom: 1px dashed #CBD5E1; }
				.sbp-fiscal-doc__td-top { display: flex; justify-content: space-between; gap: 12px; font-weight: 700; color: #0F172A; }
				.sbp-fiscal-doc__td-sub { color: #2563EB; font-size: 12.5px; margin-top: 2px; }
				.sbp-fiscal-doc__td-total { display: flex; justify-content: space-between; padding-top: 8px; margin-top: 4px; border-top: 2px solid #0F172A; font-size: 15px; font-weight: 800; color: #0F172A; }
				.sbp-inv-grid { display: grid; grid-template-columns: 1fr; gap: 22px; margin-top: 18px; }
				@media (min-width: 1120px) { .sbp-inv-grid { grid-template-columns: 1.3fr 1fr; align-items: start; } }
				.sbp-inv-card { background: #fff; border: 1px solid #dcdcde; border-radius: 10px; padding: 18px; }
				.sbp-inv-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; align-items: center; }
				@media print {
					body * { visibility: hidden !important; }
					#sbp-printable-invoice, #sbp-printable-invoice * { visibility: visible !important; }
					#sbp-printable-invoice { position: fixed; left: 0; top: 0; width: 100%; max-width: 100%; margin: 0; border-color: #000; background: #fff; }
				}
			</style>

			<h1>Factura Digital y Ticket de Venta — El Arrejuntao (Servicios Integrados Triple 7, C.A.)</h1>

			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>

			<div class="sbp-inv-grid">
				<div class="sbp-inv-card">
					<div class="sbp-inv-actions">
						<a class="button <?php echo ( 0 === $view_id && 'modelo_web' === $tab_mod ) ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-invoices&preview_model=modelo_web' ) ); ?>">
							Factura Electrónica (Canal Virtual)
						</a>
						<a class="button <?php echo ( 0 === $view_id && 'modelo_4' === $tab_mod ) ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-invoices&preview_model=modelo_4' ) ); ?>">
							Modelo 4: B2B Liquidación
						</a>
						<a class="button <?php echo ( 0 === $view_id && 'modelo_3' === $tab_mod ) ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-invoices&preview_model=modelo_3' ) ); ?>">
							Modelo 3: Taquilla Propia
						</a>
						<button type="button" class="button button-primary" onclick="window.print()" style="margin-left:auto;">
							Imprimir / Guardar PDF
						</button>
						<button type="button" class="button" id="sbp-copy-doc-text">
							Copiar Texto
						</button>
					</div>

					<div id="sbp-printable-invoice">
						<?php echo SBP_Lottery_Invoices::render_document_html( $active ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<textarea id="sbp-doc-plain-text" hidden><?php echo esc_textarea( SBP_Lottery_Invoices::render_document_text( $active ) ); ?></textarea>
					<script>
					(function(){
						var btn = document.getElementById('sbp-copy-doc-text');
						var txt = document.getElementById('sbp-doc-plain-text');
						if (btn && txt) {
							btn.addEventListener('click', function(){
								navigator.clipboard && navigator.clipboard.writeText(txt.value).then(function(){
									btn.textContent = '¡Copiado!';
									setTimeout(function(){ btn.textContent = 'Copiar Texto'; }, 1800);
								});
							});
						}
					})();
					</script>
				</div>

				<div style="display:flex;flex-direction:column;gap:18px;">
					<div class="sbp-inv-card">
						<h2 style="margin-top:0;">Emitir Factura Digital B2B (Modelo 4)</h2>
						<p class="description">Genera y guarda un documento oficial con correlativo automático (próximo: <code><?php echo esc_html( $cfg['invoice_series'] . '-' . str_pad( (string) $next_seq, 8, '0', STR_PAD_LEFT ) ); ?></code>).</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="sbp_emit_b2b_invoice" />
							<?php wp_nonce_field( 'sbp_emit_b2b_action', 'sbp_b2b_nonce' ); ?>
							<table class="form-table" style="margin-top:8px;">
								<tr>
									<th><label for="sbp_b2b_date">Fecha Emisión</label></th>
									<td><input type="text" id="sbp_b2b_date" name="emission_date" value="<?php echo esc_attr( $now->format( 'd/m/Y' ) ); ?>" class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_mod">Modalidad</label></th>
									<td><input type="text" id="sbp_b2b_mod" name="modality" value="Liquidación Semanal" class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_name">Razón Social Adquirente</label></th>
									<td><input type="text" id="sbp_b2b_name" name="acquirer_name" value="INVERSIONES Y APUESTAS EL TREBOL DE ORO, C.A." class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_rif">RIF Adquirente</label></th>
									<td><input type="text" id="sbp_b2b_rif" name="acquirer_rif" value="J-30987654-2" class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_runlot">Licencia RUNLOT</label></th>
									<td><input type="text" id="sbp_b2b_runlot" name="acquirer_runlot" value="CNL-CA-2026-00142" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_addr">Dirección Fiscal</label></th>
									<td><input type="text" id="sbp_b2b_addr" name="acquirer_address" value="Av. Principal de Sabana Grande, Local 14, Caracas." class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_concept">Concepto</label></th>
									<td><input type="text" id="sbp_b2b_concept" name="concept" value="<?php echo esc_attr( 'Participación Operadora / Servicio Plataforma IT (Producto: El Arrejuntao - Semana ' . $now->format( 'W' ) . ')' ); ?>" class="large-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_b2b_amt">Monto (Bs.)</label></th>
									<td><input type="text" id="sbp_b2b_amt" name="amount_bs" value="45.000,00" class="regular-text" required /></td>
								</tr>
							</table>
							<p><button type="submit" class="button button-primary button-large">Emitir y Guardar Factura Digital</button></p>
						</form>
					</div>

					<div class="sbp-inv-card">
						<h2 style="margin-top:0;">Datos Fiscales del Emisor (Encabezado Oficial)</h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="sbp_save_issuer_config" />
							<?php wp_nonce_field( 'sbp_save_issuer_action', 'sbp_issuer_nonce' ); ?>
							<table class="form-table" style="margin-top:8px;">
								<tr>
									<th><label for="sbp_iss_name">Razón Social</label></th>
									<td><input type="text" id="sbp_iss_name" name="company_name" value="<?php echo esc_attr( (string) $cfg['company_name'] ); ?>" class="large-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_rif">RIF</label></th>
									<td><input type="text" id="sbp_iss_rif" name="rif" value="<?php echo esc_attr( (string) $cfg['rif'] ); ?>" class="regular-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_addr">Dirección Fiscal</label></th>
									<td><input type="text" id="sbp_iss_addr" name="fiscal_address" value="<?php echo esc_attr( (string) $cfg['fiscal_address'] ); ?>" class="large-text" required /></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_op">Licencia Operador RUNLOT</label></th>
									<td><input type="text" id="sbp_iss_op" name="runlot_operator" value="<?php echo esc_attr( (string) $cfg['runlot_operator'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_it">Licencia Programa IT</label></th>
									<td><input type="text" id="sbp_iss_it" name="runlot_it" value="<?php echo esc_attr( (string) $cfg['runlot_it'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_rate">Tasa Referencial (Bs./USD)</label></th>
									<td><input type="number" step="0.01" min="1" id="sbp_iss_rate" name="exchange_rate" value="<?php echo esc_attr( (string) $cfg['exchange_rate'] ); ?>" class="small-text" /> <span class="description">Usada para expresar en Bs. los tickets de venta (Modelo 3).</span></td>
								</tr>
								<tr>
									<th><label for="sbp_iss_seq">Próximo Correlativo</label></th>
									<td>
										<input type="text" name="invoice_series" value="<?php echo esc_attr( (string) $cfg['invoice_series'] ); ?>" style="width:65px;" /> -
										<input type="number" min="1" id="sbp_iss_seq" name="next_seq" value="<?php echo esc_attr( (string) $next_seq ); ?>" style="width:110px;" />
										&nbsp; Control: <input type="text" name="control_series" value="<?php echo esc_attr( (string) $cfg['control_series'] ); ?>" style="width:48px;" />
									</td>
								</tr>
								<tr>
									<th><label for="sbp_iss_tax">Nota Fiscal Subtotal</label></th>
									<td><input type="text" id="sbp_iss_tax" name="tax_note" value="<?php echo esc_attr( (string) $cfg['tax_note'] ); ?>" class="large-text" /></td>
								</tr>
								<tr>
									<th colspan="2" style="padding-top:16px;border-top:1px solid #e2e8f0;"><strong>Canal Virtual — Centro de Apuestas Virtual (Factura Electrónica WEB-)</strong></th>
								</tr>
								<tr>
									<th><label for="sbp_virt_co">Razón Social Plataforma</label></th>
									<td><input type="text" id="sbp_virt_co" name="virtual_company" value="<?php echo esc_attr( (string) $cfg['virtual_company'] ); ?>" class="large-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_virt_rif">RIF Plataforma Virtual</label></th>
									<td><input type="text" id="sbp_virt_rif" name="virtual_rif" value="<?php echo esc_attr( (string) $cfg['virtual_rif'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_virt_portal">Portal Web Autorizado</label></th>
									<td><input type="text" id="sbp_virt_portal" name="virtual_portal" value="<?php echo esc_attr( (string) $cfg['virtual_portal'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_virt_cav">Licencia RUNLOT CAV</label></th>
									<td><input type="text" id="sbp_virt_cav" name="virtual_runlot_cav" value="<?php echo esc_attr( (string) $cfg['virtual_runlot_cav'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_virt_seq">Correlativo WEB</label></th>
									<td>
										<input type="text" name="web_series" value="<?php echo esc_attr( (string) $cfg['web_series'] ); ?>" style="width:65px;" /> -
										<input type="number" min="1" id="sbp_virt_seq" name="next_web_seq" value="<?php echo esc_attr( (string) $next_web_seq ); ?>" style="width:110px;" />
										&nbsp; Control: <input type="text" name="web_control_series" value="<?php echo esc_attr( (string) $cfg['web_control_series'] ); ?>" style="width:48px;" />
									</td>
								</tr>
								<tr>
									<th><label for="sbp_virt_snat">Providencia SNAT</label></th>
									<td><input type="text" id="sbp_virt_snat" name="snat_providencia" value="<?php echo esc_attr( (string) $cfg['snat_providencia'] ); ?>" class="regular-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_virt_imp">Imprenta Digital</label></th>
									<td><input type="text" id="sbp_virt_imp" name="digital_printer_info" value="<?php echo esc_attr( (string) $cfg['digital_printer_info'] ); ?>" class="large-text" /></td>
								</tr>
								<tr>
									<th><label for="sbp_def_sale">Modelo al Emitir Ticket</label></th>
									<td>
										<select id="sbp_def_sale" name="default_sale_model">
											<option value="modelo_web" <?php selected( (string) ( $cfg['default_sale_model'] ?? 'modelo_web' ), 'modelo_web' ); ?>>Factura Electrónica Canal Virtual (WEB- + Hash CONALOT + QR)</option>
											<option value="modelo_3" <?php selected( (string) ( $cfg['default_sale_model'] ?? 'modelo_web' ), 'modelo_3' ); ?>>Modelo 3 — Taquilla Propia Operadora (0000-)</option>
										</select>
									</td>
								</tr>
							</table>
							<p><button type="submit" class="button">Guardar Datos Fiscales</button></p>
						</form>
					</div>
				</div>
			</div>

			<div class="sbp-inv-card" style="margin-top:22px;">
				<h2 style="margin-top:0;">Historial de Facturas Digitales y Tickets Emitidos</h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th>N.° Factura</th>
							<th>N.° Control</th>
							<th>Modelo</th>
							<th>Adquirente</th>
							<th>Modalidad</th>
							<th>Total (Bs.)</th>
							<th>Fecha</th>
							<th>Acción</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $history ) ) : ?>
							<tr><td colspan="8">Aún no hay facturas digitales emitidas. Usa el formulario superior o confirma un ticket en <code>/loterias/</code>.</td></tr>
						<?php else : ?>
							<?php foreach ( $history as $h ) : ?>
								<tr>
									<td><code><?php echo esc_html( (string) $h['invoice_number'] ); ?></code></td>
									<td><code><?php echo esc_html( (string) $h['control_number'] ); ?></code></td>
									<td><strong><?php echo 'modelo_web' === $h['model'] ? 'Canal Virtual · WEB' : ( 'modelo_3' === $h['model'] ? 'Modelo 3 · Taquilla' : 'Modelo 4 · B2B' ); ?></strong></td>
									<td><?php echo esc_html( (string) $h['acquirer_name'] ); ?></td>
									<td><?php echo esc_html( (string) $h['modality'] ); ?></td>
									<td><strong>Bs. <?php echo esc_html( SBP_Lottery_Invoices::format_bs( (float) $h['total'] ) ); ?></strong></td>
									<td><?php echo esc_html( (string) $h['emission_date'] ); ?></td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-invoices&view_doc=' . (int) $h['id'] ) ); ?>">Ver / Imprimir</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
