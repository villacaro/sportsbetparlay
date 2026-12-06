<?php
/**
 * Plantilla de Plugin: Panel de Usuario y Billetera Única (`/mi-cuenta/`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) :
	?>
	<section class="sbp-auth-box">
		<div class="sbp-card sbp-auth-card">
			<span class="sbp-badge sbp-badge--magenta">BILLETERA ÚNICA SPORTSBET</span>
			<h1>Accede a Mi Cuenta</h1>
			<p>Consulta tu saldo disponible, revisa tus comprobantes de lotería y solicita recargas o retiros al instante.</p>
			<?php
			wp_login_form(
				array(
					'redirect'       => home_url( '/mi-cuenta/' ),
					'label_username' => 'Usuario o Correo',
					'label_password' => 'Contraseña',
					'label_remember' => 'Recordar sesión',
					'label_log_in'   => 'Entrar a mi Billetera',
				)
			);
			?>
			<p class="sbp-auth-footer">
				¿Aún no tienes cuenta? <a href="<?php echo esc_url( wp_registration_url() ); ?>">Regístrate aquí (+18)</a>
			</p>
		</div>
	</section>
	<?php
	return;
endif;

$user          = wp_get_current_user();
$wallet        = SBP_Wallet::get_wallet( $user->ID );
$payer_profile = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_player_payment_profile( $user->ID ) : array();
$tickets       = SBP_Lottery_Tickets::get_user_tickets( $user->ID, 25 );
$transactions = SBP_Wallet::get_transactions( $user->ID, 25 );
$msg_ok       = isset( $_GET['sbp_ok'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$msg_err      = isset( $_GET['sbp_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<section class="sbp-account" data-sbp-account>
	<div class="sbp-account__hero">
		<div>
			<span class="sbp-badge sbp-badge--magenta">CUENTA VERIFICADA +18</span>
			<h1>Hola, <?php echo esc_html( $user->display_name ?: $user->user_login ); ?></h1>
			<p>Billetera única compatible con Loterías (Fase 1) y Casino Online (Fase 2).</p>
		</div>
		<div class="sbp-wallet-metrics">
			<div class="sbp-metric-box">
				<span>Saldo Disponible</span>
				<strong class="sbp-text-green">$<?php echo esc_html( number_format( (float) ( $wallet['balance_available'] ?? 0 ), 2 ) ); ?> <?php echo esc_html( $wallet['currency'] ?? 'USD' ); ?></strong>
			</div>
			<div class="sbp-metric-box">
				<span>Saldo Bloqueado (Retiros)</span>
				<strong>$<?php echo esc_html( number_format( (float) ( $wallet['balance_locked'] ?? 0 ), 2 ) ); ?></strong>
			</div>
		</div>
	</div>

	<?php if ( $msg_ok ) : ?>
		<div class="sbp-alert sbp-alert--success"><?php echo esc_html( $msg_ok ); ?></div>
	<?php endif; ?>
	<?php if ( $msg_err ) : ?>
		<div class="sbp-alert sbp-alert--error"><?php echo esc_html( $msg_err ); ?></div>
	<?php endif; ?>

	<div class="sbp-account__actions-grid">
		<div class="sbp-card">
			<h2>Solicitar Recarga de Saldo</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form">
				<input type="hidden" name="action" value="sbp_request_deposit" />
				<?php wp_nonce_field( 'sbp_deposit_action', 'sbp_deposit_nonce' ); ?>
				<label>
					Monto a recargar ($ USD)
					<input type="number" name="amount" min="5" max="50000" step="0.50" value="20" required />
				</label>
				<label>
					Método de pago
					<select name="method">
						<option value="Pago Móvil">Pago Móvil</option>
						<option value="Banco de Venezuela">Banco de Venezuela</option>
						<option value="Bancamiga">Bancamiga</option>
					</select>
				</label>
				<label>
					Nombre y Apellido del titular (para Factura Electrónica)
					<input type="text" name="payer_name" value="<?php echo esc_attr( (string) ( $payer_profile['full_name'] ?? '' ) ); ?>" placeholder="Ej. María Alejandra Rodríguez" required />
				</label>
				<label>
					C.I. / RIF del titular
					<input type="text" name="payer_cedula" value="<?php echo esc_attr( (string) ( $payer_profile['cedula_rif'] ?? '' ) ); ?>" placeholder="Ej. V-18.456.789" required />
				</label>
				<label>
					Número de referencia / comprobante
					<input type="text" name="reference" placeholder="Ej. REF-849201" required />
				</label>
				<p style="margin:-4px 0 6px;font-size:0.75rem;color:var(--sbp-muted);">Estos datos se extraen automáticamente al pagar para emitir tu Factura Electrónica oficial de El Arrejuntao.</p>
				<button type="submit" class="sbp-btn sbp-btn--green sbp-btn--block">Enviar Solicitud de Recarga</button>
			</form>
		</div>

		<div class="sbp-card">
			<h2>Solicitar Retiro de Premios</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form">
				<input type="hidden" name="action" value="sbp_request_withdrawal" />
				<?php wp_nonce_field( 'sbp_withdrawal_action', 'sbp_withdrawal_nonce' ); ?>
				<label>
					Monto a retirar ($ USD — mínimo $10)
					<input type="number" name="amount" min="10" max="50000" step="0.50" value="20" required />
				</label>
				<label>
					Método de retiro
					<select name="method">
						<option value="Pago Móvil">Pago Móvil</option>
						<option value="Banco de Venezuela">Banco de Venezuela</option>
						<option value="Bancamiga">Bancamiga</option>
					</select>
				</label>
				<label>
					Datos de cuenta destino
					<input type="text" name="destination" placeholder="Teléfono Pago Móvil / Cuenta Banco de Venezuela o Bancamiga" required />
				</label>
				<button type="submit" class="sbp-btn sbp-btn--dark sbp-btn--block">Solicitar Retiro</button>
			</form>
		</div>
	</div>

	<div class="sbp-card sbp-table-wrap">
		<div class="sbp-table-wrap__head">
			<h2>Historial de Tickets de Lotería</h2>
			<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">+ Jugar Nuevo Ticket</a>
		</div>
		<table class="sbp-table">
			<thead>
				<tr>
					<th>Código</th>
					<th>Sorteo</th>
					<th>Selección</th>
					<th>Apuesta</th>
					<th>Premio Potencial</th>
					<th>Estado</th>
					<th>Fecha</th>
					<th>Factura</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $tickets ) ) : ?>
					<tr><td colspan="8">Todavía no has jugado tickets de lotería. ¡Prueba suerte en la taquilla!</td></tr>
				<?php else : ?>
					<?php foreach ( $tickets as $t ) : ?>
						<tr>
							<td><code><?php echo esc_html( $t['ticket_code'] ); ?></code></td>
							<td><?php echo esc_html( $t['draw_title'] ); ?></td>
							<td><strong><?php echo esc_html( $t['selection'] ); ?></strong></td>
							<td>$<?php echo esc_html( number_format( (float) $t['stake'], 2 ) ); ?></td>
							<td class="sbp-text-green">$<?php echo esc_html( number_format( (float) $t['potential_payout'], 2 ) ); ?></td>
							<td><span class="sbp-pill-status is-<?php echo esc_attr( $t['status'] ); ?>"><?php echo esc_html( strtoupper( $t['status'] ) ); ?></span></td>
							<td><?php echo esc_html( $t['created_at'] ); ?></td>
							<td>
								<button type="button" class="sbp-btn sbp-btn--sm sbp-btn--outline" data-view-ticket-invoice="<?php echo esc_attr( (string) $t['ticket_code'] ); ?>">
									📄 Ver
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<div class="sbp-card sbp-table-wrap">
		<h2>Movimientos de Billetera (Libro Contable)</h2>
		<table class="sbp-table">
			<thead>
				<tr>
					<th>Fecha</th>
					<th>Tipo</th>
					<th>Referencia</th>
					<th>Monto</th>
					<th>Saldo Posterior</th>
					<th>Estado</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $transactions ) ) : ?>
					<tr><td colspan="6">Sin movimientos registrados.</td></tr>
				<?php else : ?>
					<?php foreach ( $transactions as $tx ) : ?>
						<?php $amt = (float) $tx['amount']; ?>
						<tr>
							<td><?php echo esc_html( $tx['created_at'] ); ?></td>
							<td><?php echo esc_html( strtoupper( str_replace( '_', ' ', $tx['type'] ) ) ); ?></td>
							<td><code><?php echo esc_html( $tx['reference_id'] ); ?></code></td>
							<td class="<?php echo $amt >= 0 ? 'sbp-text-green' : 'sbp-text-red'; ?>">
								<?php echo esc_html( ( $amt >= 0 ? '+' : '-' ) . '$' . number_format( abs( $amt ), 2 ) ); ?>
							</td>
							<td>$<?php echo esc_html( number_format( (float) $tx['balance_after'], 2 ) ); ?></td>
							<td><span class="sbp-pill-status is-<?php echo esc_attr( $tx['status'] ); ?>"><?php echo esc_html( strtoupper( $tx['status'] ) ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<div class="sbp-invoice-modal" data-sbp-invoice-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-invoice-modal-title-acc">
		<div class="sbp-invoice-modal__backdrop" data-invoice-close></div>
		<div class="sbp-invoice-modal__dialog">
			<div class="sbp-invoice-modal__head">
				<div>
					<h3 id="sbp-invoice-modal-title-acc" style="margin:0;font-size:1.05rem;">Factura Digital / Ticket de Venta</h3>
					<small style="color:var(--sbp-muted);">Servicios Integrados Triple 7, C.A. · El Arrejuntao</small>
				</div>
				<button type="button" class="sbp-invoice-modal__close" data-invoice-close aria-label="Cerrar">&times;</button>
			</div>
			<div class="sbp-invoice-modal__body" id="sbp-printable-ticket" data-invoice-render></div>
			<div class="sbp-invoice-modal__foot">
				<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--sm" data-invoice-print>🖨️ Imprimir / Guardar PDF</button>
				<button type="button" class="sbp-btn sbp-btn--outline sbp-btn--sm" data-invoice-copy>📋 Copiar Texto</button>
				<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--sm" data-invoice-close style="margin-left:auto;">Cerrar</button>
			</div>
		</div>
	</div>
</section>
