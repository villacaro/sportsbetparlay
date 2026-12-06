<?php
/**
 * Plantilla de Plugin: Panel de Usuario y Billetera Única (`/mi-cuenta/`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() ) :
	$auth_mode   = isset( $_GET['modo'] ) ? sanitize_key( wp_unslash( $_GET['modo'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$is_reg_tab  = ( 'registro' === $auth_mode );
	$redirect_to = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( sanitize_text_field( wp_unslash( $_GET['redirect_to'] ) ), home_url( '/mi-cuenta/' ) ) : home_url( '/mi-cuenta/' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$auth_err    = isset( $_GET['sbp_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$auth_ok     = isset( $_GET['sbp_ok'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<section class="sbp-auth-box" data-sbp-auth-box>
		<div class="sbp-card sbp-auth-card">
			<div class="sbp-auth-card__head">
				<span class="sbp-badge sbp-badge--magenta">BILLETERA ÚNICA SPORTSBET · +18</span>
				<h1><?php echo $is_reg_tab ? 'Crea tu Cuenta (+18)' : 'Accede a Mi Cuenta'; ?></h1>
				<p>Consulta tus comprobantes de <strong>El Arrejuntao</strong>, recibe tu <strong>Factura Electrónica</strong> y gestiona recargas o retiros por Pago Móvil, Banco de Venezuela o Bancamiga.</p>
			</div>

			<div class="sbp-auth-tabs" role="tablist" aria-label="Acceso o Registro">
				<button type="button" class="sbp-auth-tab <?php echo ! $is_reg_tab ? 'is-active' : ''; ?>" data-auth-tab="login" role="tab" aria-selected="<?php echo ! $is_reg_tab ? 'true' : 'false'; ?>">
					Iniciar Sesión
				</button>
				<button type="button" class="sbp-auth-tab <?php echo $is_reg_tab ? 'is-active' : ''; ?>" data-auth-tab="registro" role="tab" aria-selected="<?php echo $is_reg_tab ? 'true' : 'false'; ?>">
					Crear Cuenta (+18)
				</button>
			</div>

			<?php if ( $auth_ok ) : ?>
				<div class="sbp-alert sbp-alert--success" style="margin-bottom:14px;"><?php echo esc_html( $auth_ok ); ?></div>
			<?php endif; ?>
			<?php if ( $auth_err ) : ?>
				<div class="sbp-alert sbp-alert--error" style="margin-bottom:14px;"><?php echo esc_html( $auth_err ); ?></div>
			<?php endif; ?>

			<!-- PANEL 1: INICIAR SESIÓN -->
			<div class="sbp-auth-panel" data-auth-panel="login" <?php echo $is_reg_tab ? 'hidden' : ''; ?>>
				<?php
				wp_login_form(
					array(
						'redirect'       => $redirect_to,
						'label_username' => 'Usuario o Correo Electrónico',
						'label_password' => 'Contraseña',
						'label_remember' => 'Recordar mi sesión',
						'label_log_in'   => 'Entrar a mi Billetera',
					)
				);
				?>
				<p class="sbp-auth-footer">
					¿Aún no tienes cuenta? <button type="button" class="sbp-auth-link-btn" data-auth-tab-jump="registro">Regístrate gratis aquí (+18)</button>
					· <a href="<?php echo esc_url( wp_lostpassword_url( home_url( '/mi-cuenta/' ) ) ); ?>">¿Olvidaste tu contraseña?</a>
				</p>
			</div>

			<!-- PANEL 2: FORMULARIO COMPLETO DE REGISTRO (+18) -->
			<div class="sbp-auth-panel" data-auth-panel="registro" <?php echo ! $is_reg_tab ? 'hidden' : ''; ?>>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form sbp-register-form" data-sbp-register-form>
					<input type="hidden" name="action" value="sbp_frontend_register" />
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
					<?php wp_nonce_field( 'sbp_register_action', 'sbp_register_nonce' ); ?>
					<!-- Campo trampa anti-bot -->
					<div style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
						<label>Sitio web <input type="text" name="sbp_company_website" tabindex="-1" autocomplete="off" /></label>
					</div>

					<label>
						Nombre y Apellido Completo *
						<input type="text" name="full_name" placeholder="Ej. María Alejandra Rodríguez" required autocomplete="name" />
					</label>

					<div class="sbp-auth-row-2">
						<label>
							Cédula / RIF (para Factura Electrónica) *
							<div class="sbp-auth-doc-row">
								<select name="doc_type" aria-label="Tipo de documento">
									<option value="V">V-</option>
									<option value="E">E-</option>
									<option value="J">J-</option>
									<option value="P">P-</option>
								</select>
								<input type="text" name="doc_number" placeholder="18.456.789" required inputmode="numeric" />
							</div>
						</label>

						<label>
							Teléfono (Pago Móvil) *
							<input type="tel" name="phone" placeholder="Ej. 0414-1234567" required autocomplete="tel" />
						</label>
					</div>

					<div class="sbp-auth-row-2">
						<label>
							Correo Electrónico *
							<input type="email" name="email" placeholder="tu@correo.com" required autocomplete="email" />
						</label>

						<label>
							Usuario (opcional)
							<input type="text" name="username" placeholder="Ej. mrodriguez" autocomplete="username" />
						</label>
					</div>

					<div class="sbp-auth-row-2">
						<label>
							Contraseña (mín. 8 caracteres) *
							<input type="password" name="password" placeholder="••••••••" minlength="8" required autocomplete="new-password" />
						</label>

						<label>
							Confirmar Contraseña *
							<input type="password" name="password_confirm" placeholder="••••••••" minlength="8" required autocomplete="new-password" />
						</label>
					</div>

					<label class="sbp-auth-check">
						<input type="checkbox" name="sbp_age_confirm" value="1" required />
						<span>Confirmo que soy <strong>mayor de 18 años (+18)</strong> y acepto los Términos de Uso y Políticas de Juego Responsable de Sportsbet Parlay.</span>
					</label>

					<div class="sbp-auth-client-err" data-register-error hidden></div>

					<button type="submit" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg">
						Crear mi Cuenta y Activar Billetera (+18)
					</button>
				</form>

				<p class="sbp-auth-footer">
					¿Ya tienes cuenta? <button type="button" class="sbp-auth-link-btn" data-auth-tab-jump="login">Inicia sesión aquí</button>
				</p>
			</div>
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
			<p>
				Billetera única compatible con El Arrejuntao (Fase 1) y Casino Online (Fase 2).
				<?php if ( ! empty( $payer_profile['cedula_rif'] ) ) : ?>
					<br /><small style="opacity:0.85;">C.I./RIF: <strong><?php echo esc_html( (string) $payer_profile['cedula_rif'] ); ?></strong><?php
					$u_phone = (string) get_user_meta( $user->ID, '_sbp_phone', true );
					if ( '' !== $u_phone ) :
						?> · Teléfono: <strong><?php echo esc_html( $u_phone ); ?></strong><?php endif; ?> · <a href="<?php echo esc_url( wp_logout_url( home_url( '/mi-cuenta/' ) ) ); ?>" style="text-decoration:underline;">Cerrar sesión</a></small>
				<?php else : ?>
					· <a href="<?php echo esc_url( wp_logout_url( home_url( '/mi-cuenta/' ) ) ); ?>" style="text-decoration:underline;">Cerrar sesión</a>
				<?php endif; ?>
			</p>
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
