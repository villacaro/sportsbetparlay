<?php
/**
 * Plantilla de Plugin: Acceso, Registro (+18), Asistente Post-Registro y Panel Moderno de Usuario (`/mi-cuenta/`).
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
				<h1><?php echo $is_reg_tab ? '¡Regístrate y empieza a ganar!' : 'Accede a Mi Cuenta'; ?></h1>
				<p>Regístrate rápido, activa tu billetera en minutos y recibe tu <strong>Factura Electrónica</strong> oficial de <strong>El Arrejuntao</strong>.</p>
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
					¿Aún no tienes cuenta? <button type="button" class="sbp-auth-link-btn" data-auth-tab-jump="registro">Regístrate gratis (+18)</button>
					· <a href="<?php echo esc_url( wp_lostpassword_url( home_url( '/mi-cuenta/' ) ) ); ?>">¿Olvidaste tu contraseña?</a>
				</p>
			</div>

			<!-- PANEL 2: REGISTRO EN 2 PASOS (+18) -->
			<div class="sbp-auth-panel" data-auth-panel="registro" <?php echo ! $is_reg_tab ? 'hidden' : ''; ?>>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form sbp-register-form" data-sbp-register-form>
					<input type="hidden" name="action" value="sbp_frontend_register" />
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
					<?php wp_nonce_field( 'sbp_register_action', 'sbp_register_nonce' ); ?>
					<div style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
						<label>Sitio web <input type="text" name="sbp_company_website" tabindex="-1" autocomplete="off" /></label>
					</div>

					<div class="sbp-reg-progress" aria-hidden="true">
						<span class="sbp-reg-progress__bar is-active" data-reg-prog="1">1. Verifica tu identidad</span>
						<span class="sbp-reg-progress__bar" data-reg-prog="2">2. Acceso y datos</span>
					</div>

					<!-- PASO 1: CÉDULA +18 -->
					<div class="sbp-reg-step" data-reg-step="1">
						<div class="sbp-id-banner">
							<span class="sbp-id-banner__icon" aria-hidden="true">
								<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							</span>
							<div>
								<strong>Verifica tu identidad</strong>
								<p>Necesitamos tu cédula para confirmar que eres mayor de <strong>18 años</strong> antes de continuar.</p>
							</div>
						</div>

						<label>
							Tipo y número de cédula
							<div class="sbp-auth-doc-row">
								<select name="doc_type" data-reg-doc-type aria-label="Tipo de cédula">
									<option value="V">V</option>
									<option value="E">E</option>
									<option value="J">J</option>
									<option value="P">P</option>
								</select>
								<input type="text" name="doc_number" data-reg-doc-num placeholder="Ej. 18456789" required inputmode="numeric" autocomplete="off" />
							</div>
						</label>

						<label class="sbp-auth-check">
							<input type="checkbox" name="sbp_age_confirm" data-reg-age value="1" required />
							<span>Confirmo que soy <strong>mayor de 18 años (+18)</strong> y acepto los Términos de Uso y Políticas de Juego Responsable.</span>
						</label>

						<div class="sbp-auth-client-err" data-reg-step1-err hidden></div>

						<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--block sbp-btn--lg" data-reg-next>
							Continuar →
						</button>
					</div>

					<!-- PASO 2: USUARIO, CONTRASEÑA Y DATOS PERSONALES -->
					<div class="sbp-reg-step" data-reg-step="2" hidden>
						<div class="sbp-verified-doc-box">
							<div class="sbp-verified-doc-box__label">Cédula verificada</div>
							<div class="sbp-verified-doc-box__pill">
								<span aria-hidden="true">🔒</span>
								<strong data-reg-verified-doc>V-18456789</strong>
								<button type="button" class="sbp-verified-doc-box__edit" data-reg-back>Cambiar</button>
							</div>
							<small class="sbp-verified-doc-box__note">Documento verificado para tu Billetera Única y Factura Electrónica.</small>
						</div>

						<div class="sbp-reg-subhead">Usuario y contraseña</div>
						<label>
							Correo electrónico
							<div class="sbp-input-icon-wrap">
								<span class="sbp-input-icon" aria-hidden="true">✉</span>
								<input type="email" name="email" placeholder="correo@ejemplo.com" required autocomplete="email" />
							</div>
						</label>

						<div class="sbp-auth-row-2">
							<label>
								Contraseña
								<div class="sbp-input-icon-wrap">
									<span class="sbp-input-icon" aria-hidden="true">🔒</span>
									<input type="password" name="password" data-reg-pass placeholder="Mínimo 6 caracteres" minlength="6" required autocomplete="new-password" />
									<button type="button" class="sbp-eye-btn" data-toggle-pass aria-label="Mostrar contraseña">👁</button>
								</div>
							</label>
							<label>
								Repite contraseña
								<div class="sbp-input-icon-wrap">
									<span class="sbp-input-icon" aria-hidden="true">🔒</span>
									<input type="password" name="password_confirm" data-reg-pass2 placeholder="Repite tu contraseña" minlength="6" required autocomplete="new-password" />
									<button type="button" class="sbp-eye-btn" data-toggle-pass aria-label="Mostrar confirmación">👁</button>
								</div>
							</label>
						</div>

						<div class="sbp-reg-subhead">Datos personales</div>
						<div class="sbp-auth-row-2">
							<label>
								Nombre y apellido
								<input type="text" name="full_name" placeholder="Ej. María Alejandra Rodríguez" autocomplete="name" />
							</label>
							<label>
								Número de teléfono (Pago Móvil / WhatsApp)
								<div class="sbp-auth-phone-row">
									<span class="sbp-phone-prefix">VE +58</span>
									<input type="tel" name="phone" placeholder="0414-1234567" autocomplete="tel" />
								</div>
							</label>
						</div>

						<div class="sbp-delivery-picker">
							<span class="sbp-delivery-picker__label">¿Dónde deseas recibir tu Factura Electrónica?</span>
							<div class="sbp-delivery-pills" role="radiogroup" aria-label="Canal de entrega de Factura Electrónica">
								<label class="sbp-delivery-pill">
									<input type="radio" name="invoice_delivery" value="both" checked />
									<span>📧 + 💬 Correo y WhatsApp</span>
								</label>
								<label class="sbp-delivery-pill">
									<input type="radio" name="invoice_delivery" value="email" />
									<span>📧 Correo</span>
								</label>
								<label class="sbp-delivery-pill">
									<input type="radio" name="invoice_delivery" value="whatsapp" />
									<span>💬 WhatsApp</span>
								</label>
							</div>
						</div>

						<div class="sbp-auth-country-pill">
							<span>País de residencia</span>
							<strong>🇻🇪 VE Venezuela</strong>
						</div>

						<?php $ref_from_url = isset( $_GET['ref'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
						<input type="hidden" name="referral_code" value="<?php echo esc_attr( $ref_from_url ); ?>" />

						<div class="sbp-auth-client-err" data-register-error hidden></div>

						<button type="submit" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg">
							Crear mi cuenta →
						</button>
					</div>
				</form>

				<p class="sbp-auth-footer">
					¿Ya tienes cuenta? <button type="button" class="sbp-auth-link-btn" data-auth-tab-jump="login">Inicia sesión</button>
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
$tickets       = SBP_Lottery_Tickets::get_user_tickets( $user->ID, 30 );
$transactions  = SBP_Wallet::get_transactions( $user->ID, 30 );
$payment_txs   = array_values(
	array_filter(
		$transactions,
		static function ( array $tx ): bool {
			return in_array( (string) ( $tx['type'] ?? '' ), array( 'deposit', 'withdrawal' ), true );
		}
	)
);
$msg_ok        = isset( $_GET['sbp_ok'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$msg_err       = isset( $_GET['sbp_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['sbp_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$force_wizard  = isset( $_GET['configurar'] ) && '1' === sanitize_key( wp_unslash( $_GET['configurar'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$pending_wiz   = '1' === (string) get_user_meta( $user->ID, '_sbp_onboarding_pending', true );
$dismissed_wiz = '1' === (string) get_user_meta( $user->ID, '_sbp_onboarding_dismissed', true );
$open_wizard   = $force_wizard || ( $pending_wiz && ! $dismissed_wiz );
$u_first       = (string) get_user_meta( $user->ID, 'first_name', true );
$u_last        = (string) get_user_meta( $user->ID, 'last_name', true );
$u_birth       = (string) get_user_meta( $user->ID, '_sbp_birth_date', true );
$u_gender      = (string) get_user_meta( $user->ID, '_sbp_gender', true );
$u_phone       = (string) get_user_meta( $user->ID, '_sbp_phone', true );
$u_ref         = (string) get_user_meta( $user->ID, '_sbp_referral_code', true );
$u_ced         = (string) ( $payer_profile['cedula_rif'] ?? '' );
$u_delivery    = (string) ( $payer_profile['invoice_delivery'] ?? 'both' );
$u_deliv_lbl   = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::delivery_label( $u_delivery ) : 'Correo electrónico y WhatsApp';
$u_code        = (string) ( $payer_profile['user_code'] ?? ( 'USR-' . str_pad( (string) $user->ID, 5, '0', STR_PAD_LEFT ) ) );
$is_verified   = ( '' !== $u_ced && '' !== $u_phone );
$bank_cfg      = class_exists( 'SBP_Treasury_Admin' ) ? SBP_Treasury_Admin::get_bank_config() : array();
$bdv_label     = (string) ( $bank_cfg['bdv_label'] ?? 'BANCO DE VENEZUELA (0102) PAGO A COMERCIOS' );
$bdv_phone     = (string) ( $bank_cfg['bdv_phone'] ?? '0412-0000102' );
$bdv_rif       = (string) ( $bank_cfg['bdv_rif'] ?? 'J-40618734-8' );
$bm_label      = (string) ( $bank_cfg['bm_label'] ?? 'BANCAMIGA (0172) PAGO MÓVIL COMERCIOS' );
$bm_phone      = (string) ( $bank_cfg['bm_phone'] ?? '0414-0000172' );
$bm_rif        = (string) ( $bank_cfg['bm_rif'] ?? 'J-40618734-8' );
$rg_user       = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_user_responsible_gaming( $user->ID ) : array();
$aff_stats     = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_user_affiliate_stats( $user->ID ) : array();
?>
<section class="sbp-account" data-sbp-account>
	<?php if ( $msg_ok ) : ?>
		<div class="sbp-alert sbp-alert--success" style="margin-bottom:14px;"><?php echo esc_html( $msg_ok ); ?></div>
	<?php endif; ?>
	<?php if ( $msg_err ) : ?>
		<div class="sbp-alert sbp-alert--error" style="margin-bottom:14px;"><?php echo esc_html( $msg_err ); ?></div>
	<?php endif; ?>

	<div class="sbp-acc-shell" data-acc-shell>
		<!-- BARRA LATERAL DEL JUGADOR -->
		<aside class="sbp-acc-sidebar" aria-label="Menú de Mi Cuenta">
			<div class="sbp-acc-usercard">
				<div class="sbp-acc-usercard__avatar" aria-hidden="true">
					<?php echo esc_html( strtoupper( mb_substr( (string) ( $user->display_name ?: $user->user_login ), 0, 1 ) ) ); ?>
				</div>
				<div class="sbp-acc-usercard__info">
					<strong><?php echo esc_html( $user->user_email ?: $user->display_name ); ?></strong>
					<small>ID: <?php echo esc_html( $u_code ); ?></small>
					<span class="sbp-acc-ver-pill <?php echo $is_verified ? 'is-ok' : 'is-warn'; ?>">
						<?php echo $is_verified ? 'Cuenta Verificada +18' : 'Perfil por completar'; ?>
					</span>
				</div>
			</div>

			<nav class="sbp-acc-nav">
				<button type="button" class="sbp-acc-nav-btn is-active" data-acc-section="pagos">
					<span>💳</span> Pagos y Billetera
				</button>
				<button type="button" class="sbp-acc-nav-btn" data-acc-section="bonos">
					<span>🎁</span> Bonos
					<small class="sbp-acc-nav-count">2</small>
				</button>
				<button type="button" class="sbp-acc-nav-btn" data-acc-section="historial">
					<span>📋</span> Mi Historial
					<small class="sbp-acc-nav-count"><?php echo esc_html( (string) count( $tickets ) ); ?></small>
				</button>
				<button type="button" class="sbp-acc-nav-btn" data-acc-section="perfil">
					<span>👤</span> Perfil y Facturación
				</button>
				<button type="button" class="sbp-acc-nav-btn" data-acc-section="afiliados">
					<span>🤝</span> Afiliados y Agentes
					<small class="sbp-acc-nav-count"><?php echo esc_html( (string) ( $aff_stats['referred_count'] ?? 0 ) ); ?></small>
				</button>
				<button type="button" class="sbp-acc-nav-btn" data-open-onboarding-wizard>
					<span>⚙️</span> Configurar cuenta
				</button>
				<?php if ( current_user_can( 'sbp_manage_payments' ) || current_user_can( 'manage_options' ) ) : ?>
					<a class="sbp-acc-nav-btn" href="<?php echo esc_url( home_url( '/administrativo/' ) ); ?>" style="border-color:rgba(124,58,237,0.35);color:#7C3AED;">
						<span>🏦</span> Portal Administrativo
					</a>
				<?php endif; ?>
				<a class="sbp-acc-nav-btn sbp-acc-nav-btn--logout" href="<?php echo esc_url( wp_logout_url( home_url( '/mi-cuenta/' ) ) ); ?>">
					<span>🚪</span> Cerrar sesión
				</a>
			</nav>
		</aside>

		<!-- CONTENIDO PRINCIPAL -->
		<div class="sbp-acc-main">
			<!-- RESUMEN DE SALDO SUPERIOR -->
			<div class="sbp-account__hero" style="margin-bottom:18px;">
				<div>
					<span class="sbp-badge sbp-badge--magenta">BILLETERA ÚNICA · +18</span>
					<h1>Hola, <?php echo esc_html( $user->display_name ?: $user->user_login ); ?></h1>
					<p>Gestiona tus recargas, retiros, tickets de <strong>El Arrejuntao</strong> y <strong>Facturas Electrónicas</strong>.</p>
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

			<!-- SECCIÓN 1: PAGOS Y BILLETERA (Depósito · Retiro · Saldo) -->
			<div data-acc-pane="pagos">
				<div class="sbp-card">
					<h2 style="margin:0 0 12px;">Pagos</h2>
					<div class="sbp-acc-subtabs" role="tablist">
						<button type="button" class="sbp-acc-subtab is-active" data-pay-tab="deposito">Depósito</button>
						<button type="button" class="sbp-acc-subtab" data-pay-tab="retiro">Retiro</button>
						<button type="button" class="sbp-acc-subtab" data-pay-tab="saldo">Saldo</button>
					</div>

					<!-- SUB-TAB DEPÓSITO (2 COLUMNAS DIDÁCTICAS: MÉTODOS + GUÍA PASO A PASO) -->
					<div data-pay-pane="deposito">
						<div class="sbp-dep-split">
							<div class="sbp-dep-split__left">
								<p class="sbp-muted" style="margin:0 0 12px;">Elige cómo quieres recargar tu saldo en tu Billetera Única:</p>
								<div class="sbp-bank-tiles" role="group" aria-label="Selecciona banco para Pago Móvil">
									<button type="button" class="sbp-bank-tile is-active" data-bank-pick="bdv" data-bank-name="<?php echo esc_attr( $bdv_label ); ?>" data-bank-phone="<?php echo esc_attr( $bdv_phone ); ?>" data-bank-rif="<?php echo esc_attr( $bdv_rif ); ?>" data-bank-method="Banco de Venezuela">
										<span class="sbp-bank-tile__rec">RECOMENDADO</span>
										<span class="sbp-bank-tile__badge sbp-bank-tile__badge--bdv">BDV</span>
										<strong>Pago Móvil · Banco de Venezuela</strong>
										<small>VES (0102) · ✓ Inmediato</small>
									</button>
									<button type="button" class="sbp-bank-tile" data-bank-pick="bancamiga" data-bank-name="<?php echo esc_attr( $bm_label ); ?>" data-bank-phone="<?php echo esc_attr( $bm_phone ); ?>" data-bank-rif="<?php echo esc_attr( $bm_rif ); ?>" data-bank-method="Bancamiga">
										<span class="sbp-bank-tile__badge sbp-bank-tile__badge--bm">BM</span>
										<strong>Pago Móvil · Bancamiga</strong>
										<small>VES (0172) · ✓ Con referencia</small>
									</button>
								</div>

								<div class="sbp-copy-rows" data-bank-copy-box>
									<div class="sbp-copy-row">
										<div>
											<small>Banco</small>
											<strong data-bank-show-name><?php echo esc_html( $bdv_label ); ?></strong>
										</div>
										<button type="button" class="sbp-copy-icon-btn" data-copy-target="[data-bank-show-name]" title="Copiar banco">📋</button>
									</div>
									<div class="sbp-copy-row">
										<div>
											<small>Nro. Teléfono</small>
											<strong data-bank-show-phone><?php echo esc_html( $bdv_phone ); ?></strong>
										</div>
										<button type="button" class="sbp-copy-icon-btn" data-copy-target="[data-bank-show-phone]" title="Copiar teléfono">📋</button>
									</div>
									<div class="sbp-copy-row">
										<div>
											<small>Cédula / RIF</small>
											<strong data-bank-show-rif><?php echo esc_html( $bdv_rif ); ?></strong>
										</div>
										<button type="button" class="sbp-copy-icon-btn" data-copy-target="[data-bank-show-rif]" title="Copiar RIF">📋</button>
									</div>
								</div>

								<p class="sbp-pay-warn-note">
									ⓘ USA SOLO PAGO MÓVIL AFILIADO A TU CÉDULA REGISTRADA. No se aceptan cuentas de terceros. Recuerda el cierre bancario de 23:30 a 00:30.
								</p>

								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form" style="margin-top:14px;">
									<input type="hidden" name="action" value="sbp_request_deposit" />
									<?php wp_nonce_field( 'sbp_deposit_action', 'sbp_deposit_nonce' ); ?>
									<div class="sbp-auth-row-2">
										<label>
											Monto a recargar ($ USD)
											<input type="number" name="amount" min="5" max="50000" step="0.50" value="20" required />
										</label>
										<label>
											Método de pago
											<select name="method" data-deposit-method-select>
												<option value="Banco de Venezuela">Banco de Venezuela</option>
												<option value="Bancamiga">Bancamiga</option>
												<option value="Pago Móvil">Pago Móvil</option>
											</select>
										</label>
									</div>
									<div class="sbp-auth-row-2">
										<label>
											Nombre y Apellido del titular (Factura Electrónica)
											<input type="text" name="payer_name" value="<?php echo esc_attr( (string) ( $payer_profile['full_name'] ?? '' ) ); ?>" placeholder="Ej. María Alejandra Rodríguez" required />
										</label>
										<label>
											C.I. / RIF del titular
											<input type="text" name="payer_cedula" value="<?php echo esc_attr( $u_ced ); ?>" placeholder="Ej. V-18.456.789" required />
										</label>
									</div>
									<label>
										Número de referencia / comprobante
										<input type="text" name="reference" placeholder="Ej. REF-849201" required />
									</label>
									<button type="submit" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg">Continuar y Reportar Pago →</button>
								</form>
							</div>

							<aside class="sbp-dep-guide" aria-label="¿Cómo funciona Pago Móvil?">
								<div class="sbp-dep-guide__head">
									<span class="sbp-dep-guide__q" aria-hidden="true">?</span>
									<strong>¿Cómo funciona Pago Móvil?</strong>
								</div>
								<ol class="sbp-dep-steps">
									<li>
										<span class="sbp-dep-step-num">1</span>
										<div>
											<strong>Registra tu información personal</strong>
											<small>Completa tus datos y cédula una sola vez para agilizar tus recargas y Factura Electrónica.</small>
										</div>
									</li>
									<li>
										<span class="sbp-dep-step-num">2</span>
										<div>
											<strong>Añade tu cuenta de Pago Móvil</strong>
											<small>Banco, teléfono y cédula del titular.</small>
											<?php if ( ! $is_verified ) : ?>
												<button type="button" class="sbp-dep-guide__cta" data-open-onboarding-wizard>
													ⓘ ¿Aún no has registrado tu cuenta de pago? <u>Hazlo aquí</u>
												</button>
											<?php else : ?>
												<span class="sbp-dep-guide__ok">✓ Cuenta Pago Móvil registrada (<?php echo esc_html( $u_phone ); ?>)</span>
											<?php endif; ?>
										</div>
									</li>
									<li>
										<span class="sbp-dep-step-num">3</span>
										<div>
											<strong>Paga desde tu banco y reporta</strong>
											<small>Copia los datos de BDV o Bancamiga, envía tu Pago Móvil y reporta el número de referencia para acreditar tu saldo.</small>
										</div>
									</li>
								</ol>
								<div class="sbp-dep-guide__trust">🛡️ Pago seguro · Tus datos están protegidos</div>
							</aside>
						</div>
					</div>

					<!-- SUB-TAB RETIRO -->
					<div data-pay-pane="retiro" hidden>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sbp-form">
							<input type="hidden" name="action" value="sbp_request_withdrawal" />
							<?php wp_nonce_field( 'sbp_withdrawal_action', 'sbp_withdrawal_nonce' ); ?>
							<div class="sbp-auth-row-2">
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
							</div>
							<label>
								Datos de cuenta destino (a nombre del titular)
								<input type="text" name="destination" value="<?php echo esc_attr( $u_phone ); ?>" placeholder="Teléfono Pago Móvil / Cuenta Banco de Venezuela o Bancamiga" required />
							</label>
							<button type="submit" class="sbp-btn sbp-btn--primary sbp-btn--block sbp-btn--lg">Solicitar Retiro de Premios</button>
						</form>
					</div>

					<!-- SUB-TAB SALDO -->
					<div data-pay-pane="saldo" hidden>
						<div class="sbp-wiz-summary">
							<div><span>Saldo Disponible para Jugar:</span><strong class="sbp-text-green">$<?php echo esc_html( number_format( (float) ( $wallet['balance_available'] ?? 0 ), 2 ) ); ?> USD</strong></div>
							<div><span>Saldo Reservado (Retiros en proceso):</span><strong>$<?php echo esc_html( number_format( (float) ( $wallet['balance_locked'] ?? 0 ), 2 ) ); ?> USD</strong></div>
							<div><span>Moneda Base de Billetera:</span><strong><?php echo esc_html( $wallet['currency'] ?? 'USD' ); ?> (equiv. Bs. en Factura Electrónica)</strong></div>
							<div><span>Métodos Habilitados:</span><strong>Pago Móvil · Banco de Venezuela · Bancamiga</strong></div>
						</div>
					</div>
				</div>
			</div>

			<!-- SECCIÓN BONOS Y PROMOCIONES -->
			<div data-acc-pane="bonos" hidden>
				<div class="sbp-card">
					<h2 style="margin:0 0 12px;">Bonos y Promociones</h2>
					<div class="sbp-acc-subtabs" role="tablist">
						<button type="button" class="sbp-acc-subtab is-active" data-bonus-tab="disponibles">Bonos disponibles (2)</button>
						<button type="button" class="sbp-acc-subtab" data-bonus-tab="activos">Bonos activos</button>
						<button type="button" class="sbp-acc-subtab" data-bonus-tab="histbonos">Historial de bonos</button>
					</div>

					<div class="sbp-bonos-grid" data-bonus-pane="disponibles">
						<article class="sbp-bono-card">
							<span class="sbp-badge sbp-badge--magenta">EL ARREJUNTAO</span>
							<div class="sbp-bono-card__head">
								<span class="sbp-bono-card__gift" aria-hidden="true">🎁</span>
								<div>
									<h3>Bono Recarga del Día</h3>
									<strong class="sbp-bono-card__highlight">20% extra en tu recarga de hoy</strong>
								</div>
							</div>
							<div class="sbp-bono-card__box">
								<strong>Condiciones para activar:</strong>
								<ul>
									<li>Depósito mínimo desde $10.00 (o equiv. en Bs.)</li>
									<li>Válido por Pago Móvil, BDV y Bancamiga</li>
									<li>Aplica en El Arrejuntao y jugadas deportivas</li>
								</ul>
							</div>
							<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--block" data-jump-deposit>Ir a Depósito →</button>
						</article>

						<article class="sbp-bono-card">
							<span class="sbp-badge sbp-badge--green">PRIMER DEPÓSITO</span>
							<div class="sbp-bono-card__head">
								<span class="sbp-bono-card__gift" aria-hidden="true">🏆</span>
								<div>
									<h3>Bienvenida Sportsbet Parlay</h3>
									<strong class="sbp-bono-card__highlight">Bono especial de primer depósito (+18)</strong>
								</div>
							</div>
							<div class="sbp-bono-card__box">
								<strong>Condiciones para activar:</strong>
								<ul>
									<li>Exclusivo para cuentas verificadas (+18)</li>
									<li>Acreditación automática al aprobar tu primera recarga</li>
									<li>Compatible con Billetera Única (Fase 1 y Fase 2)</li>
								</ul>
							</div>
							<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--block" data-jump-deposit>Activar con Depósito →</button>
						</article>
					</div>

					<div data-bonus-pane="activos" hidden>
						<p class="sbp-muted" style="margin:8px 0;">No tienes bonos activos en este momento. Activa uno desde <strong>Bonos disponibles</strong> realizando un depósito.</p>
					</div>

					<div data-bonus-pane="histbonos" hidden>
						<p class="sbp-muted" style="margin:8px 0;">Aún no registras bonos canjeados en tu cuenta.</p>
					</div>
				</div>
			</div>

			<!-- SECCIÓN 2: MI HISTORIAL (CON SUB-PESTAÑAS) -->
			<div data-acc-pane="historial" hidden>
				<div class="sbp-card">
					<div class="sbp-table-wrap__head" style="margin-bottom:14px;">
						<h2 style="margin:0;">Mi Historial</h2>
						<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">+ Jugar El Arrejuntao</a>
					</div>

					<div class="sbp-acc-subtabs" role="tablist">
						<button type="button" class="sbp-acc-subtab is-active" data-hist-tab="loteria">Historial de la Lotería</button>
						<button type="button" class="sbp-acc-subtab" data-hist-tab="pagos">Historial de Pagos</button>
						<button type="button" class="sbp-acc-subtab" data-hist-tab="movimientos">Libro Contable</button>
					</div>

					<div class="sbp-table-wrap" data-hist-pane="loteria">
						<div class="sbp-hist-filterbar">
							<label for="sbp-hist-status-filter">Filtrar por estado:</label>
							<select id="sbp-hist-status-filter" data-hist-status-filter>
								<option value="">Todas las jugadas</option>
								<option value="open">Activas / En curso</option>
								<option value="won">Ganadas</option>
								<option value="lost">Perdidas</option>
							</select>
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
									<tr><td colspan="8">Todavía no has jugado tickets de El Arrejuntao. ¡Prueba suerte en la taquilla!</td></tr>
								<?php else : ?>
									<?php foreach ( $tickets as $t ) : ?>
										<tr data-ticket-status="<?php echo esc_attr( strtolower( (string) $t['status'] ) ); ?>">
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

					<div class="sbp-table-wrap" data-hist-pane="pagos" hidden>
						<table class="sbp-table">
							<thead>
								<tr>
									<th>Fecha</th>
									<th>Tipo</th>
									<th>Referencia</th>
									<th>Monto</th>
									<th>Estado</th>
								</tr>
							</thead>
							<tbody>
								<?php if ( empty( $payment_txs ) ) : ?>
									<tr><td colspan="5">No hay recargas ni retiros registrados todavía.</td></tr>
								<?php else : ?>
									<?php foreach ( $payment_txs as $tx ) : ?>
										<?php $amt = (float) $tx['amount']; ?>
										<tr>
											<td><?php echo esc_html( $tx['created_at'] ); ?></td>
											<td><strong><?php echo 'deposit' === $tx['type'] ? 'RECARGA' : 'RETIRO'; ?></strong></td>
											<td><code><?php echo esc_html( $tx['reference_id'] ); ?></code></td>
											<td class="<?php echo $amt >= 0 ? 'sbp-text-green' : 'sbp-text-red'; ?>">$<?php echo esc_html( number_format( abs( $amt ), 2 ) ); ?></td>
											<td><span class="sbp-pill-status is-<?php echo esc_attr( $tx['status'] ); ?>"><?php echo esc_html( strtoupper( $tx['status'] ) ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

					<div class="sbp-table-wrap" data-hist-pane="movimientos" hidden>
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
				</div>
			</div>

			<!-- SECCIÓN 3: MI PERFIL (Información general / Cambiar contraseña / Verificación) -->
			<div data-acc-pane="perfil" hidden>
				<div class="sbp-card">
					<div class="sbp-table-wrap__head" style="margin-bottom:14px;">
						<h2 style="margin:0;">Mi Perfil</h2>
						<button type="button" class="sbp-btn sbp-btn--sm sbp-btn--outline" data-open-onboarding-wizard>🚀 Abrir Asistente Rápido</button>
					</div>

					<div class="sbp-acc-subtabs" role="tablist">
						<button type="button" class="sbp-acc-subtab is-active" data-prof-tab="general">Información general</button>
						<button type="button" class="sbp-acc-subtab" data-prof-tab="password">Cambiar contraseña</button>
						<button type="button" class="sbp-acc-subtab" data-prof-tab="verificacion">Verificación (+18)</button>
						<button type="button" class="sbp-acc-subtab" data-prof-tab="rg">Juego Responsable</button>
					</div>

					<div data-prof-pane="general">
						<form class="sbp-form" data-sbp-profile-form>
							<label>
								Correo electrónico (verificado)
								<div class="sbp-input-icon-wrap">
									<span class="sbp-input-icon" aria-hidden="true">🔒</span>
									<input type="email" value="<?php echo esc_attr( (string) $user->user_email ); ?>" readonly />
								</div>
							</label>

							<div class="sbp-auth-row-2">
								<label>
									Teléfono (Pago Móvil / WhatsApp) *
									<div class="sbp-auth-phone-row">
										<span class="sbp-phone-prefix">🇻🇪 +58</span>
										<input type="tel" data-prof-phone value="<?php echo esc_attr( $u_phone ); ?>" placeholder="0414-1234567" required />
									</div>
								</label>
								<label>
									Fecha de nacimiento
									<input type="date" data-prof-birth value="<?php echo esc_attr( $u_birth ); ?>" />
								</label>
							</div>

							<div class="sbp-auth-row-2">
								<label>
									Nombre *
									<input type="text" data-prof-first value="<?php echo esc_attr( $u_first ?: $user->display_name ); ?>" placeholder="Tu nombre" required />
								</label>
								<label>
									Apellido *
									<input type="text" data-prof-last value="<?php echo esc_attr( $u_last ); ?>" placeholder="Tu apellido" required />
								</label>
							</div>

							<div class="sbp-auth-row-2">
								<label>
									Número de identificación fiscal (C.I. / RIF)
									<input type="text" data-prof-cedula value="<?php echo esc_attr( $u_ced ); ?>" placeholder="Ej. V-18.456.789" />
								</label>
								<label>
									Género
									<select data-prof-gender>
										<option value="">Selecciona una opción</option>
										<option value="Femenino" <?php selected( $u_gender, 'Femenino' ); ?>>Femenino</option>
										<option value="Masculino" <?php selected( $u_gender, 'Masculino' ); ?>>Masculino</option>
										<option value="Prefiero no indicar" <?php selected( $u_gender, 'Prefiero no indicar' ); ?>>Prefiero no indicar</option>
									</select>
								</label>
							</div>

							<label>
								Envío de Factura Electrónica (Correo o WhatsApp)
								<select data-prof-delivery>
									<option value="both" <?php selected( $u_delivery, 'both' ); ?>>📧 + 💬 Correo electrónico y WhatsApp (Recomendado)</option>
									<option value="email" <?php selected( $u_delivery, 'email' ); ?>>📧 Solo por Correo electrónico</option>
									<option value="whatsapp" <?php selected( $u_delivery, 'whatsapp' ); ?>>💬 Solo por WhatsApp</option>
								</select>
							</label>

							<div data-prof-feedback></div>
							<button type="submit" class="sbp-btn sbp-btn--cta-gold sbp-btn--block sbp-btn--lg">Guardar cambios</button>
						</form>
					</div>

					<div data-prof-pane="password" hidden>
						<form class="sbp-form" data-sbp-password-form>
							<label>
								Contraseña actual *
								<input type="password" data-pw-current required autocomplete="current-password" />
							</label>
							<div class="sbp-auth-row-2">
								<label>
									Nueva contraseña (mín. 6 caracteres) *
									<input type="password" data-pw-new minlength="6" required autocomplete="new-password" />
								</label>
								<label>
									Repetir nueva contraseña *
									<input type="password" data-pw-confirm minlength="6" required autocomplete="new-password" />
								</label>
							</div>
							<div data-pw-feedback></div>
							<button type="submit" class="sbp-btn sbp-btn--primary sbp-btn--block">Actualizar contraseña</button>
						</form>
					</div>

					<div data-prof-pane="verificacion" hidden>
						<div class="sbp-wiz-summary">
							<div><span>Estado de la cuenta:</span><strong style="color:#0F9D58;"><?php echo $is_verified ? 'Verificada (+18)' : 'Pendiente por completar'; ?></strong></div>
							<div><span>ID de Jugador:</span><strong><?php echo esc_html( $u_code ); ?></strong></div>
							<div><span>Cédula / RIF registrado:</span><strong><?php echo esc_html( $u_ced ?: 'Pendiente' ); ?></strong></div>
							<div><span>Teléfono Pago Móvil:</span><strong><?php echo esc_html( $u_phone ?: 'Pendiente' ); ?></strong></div>
							<div><span>Factura Electrónica (CONALOT):</span><strong><?php echo $is_verified ? 'Habilitada automáticamente' : 'Completa tu C.I. y teléfono'; ?></strong></div>
							<div><span>Canal de entrega de Factura:</span><strong><?php echo esc_html( $u_deliv_lbl ); ?></strong></div>
						</div>
					</div>

					<div data-prof-pane="rg" hidden>
						<p class="sbp-muted" style="margin:0 0 14px;">Controla tu juego en todo momento. Los límites, pausas de enfriamiento y autoexclusión se aplican inmediatamente en <strong>Casino</strong> y <strong>Taquilla</strong>.</p>
						<?php if ( ! empty( $rg_user['self_excluded_until'] ) && (int) $rg_user['self_excluded_until'] > time() ) : ?>
							<div class="sbp-alert sbp-alert--error" style="margin-bottom:12px;">
								Autoexclusión voluntaria activa hasta <strong><?php echo esc_html( wp_date( 'd/m/Y H:i', (int) $rg_user['self_excluded_until'] ) ); ?></strong>.
							</div>
						<?php elseif ( ! empty( $rg_user['cooling_off_until'] ) && (int) $rg_user['cooling_off_until'] > time() ) : ?>
							<div class="sbp-alert sbp-notice-amber" style="margin-bottom:12px;">
								Período de enfriamiento activo hasta <strong><?php echo esc_html( wp_date( 'd/m/Y H:i', (int) $rg_user['cooling_off_until'] ) ); ?></strong>.
							</div>
						<?php endif; ?>

						<form class="sbp-form" data-sbp-rg-form>
							<label>
								Límite diario de depósito ($ USD)
								<input type="number" step="10" min="10" max="50000" data-rg-daily value="<?php echo esc_attr( (string) ( $rg_user['daily_limit_usd'] ?? 500 ) ); ?>" />
							</label>
							<div class="sbp-auth-row-2">
								<label>
									Activar Enfriamiento (Pausa temporal)
									<select data-rg-cool>
										<option value="0">Sin pausa temporal</option>
										<option value="24">Pausar 24 horas</option>
										<option value="72">Pausar 72 horas (3 días)</option>
										<option value="168">Pausar 7 días</option>
									</select>
								</label>
								<label>
									Autoexclusión Voluntaria (+18)
									<select data-rg-exclude>
										<option value="0">No activar autoexclusión</option>
										<option value="30">Autoexcluirme 30 días</option>
										<option value="90">Autoexcluirme 90 días</option>
										<option value="180">Autoexcluirme 6 meses</option>
									</select>
								</label>
							</div>
							<div data-rg-feedback></div>
							<button type="submit" class="sbp-btn sbp-btn--primary sbp-btn--block">Guardar Controles de Juego Responsable</button>
						</form>
					</div>
				</div>
			</div>

			<!-- SECCIÓN 4: RED DE AFILIADOS Y AGENTES (REVSHARE / CPA / HÍBRIDO) -->
			<div data-acc-pane="afiliados" hidden>
				<div class="sbp-card">
					<div class="sbp-table-wrap__head" style="margin-bottom:14px;">
						<div>
							<h2 style="margin:0;">Programa de Afiliados y Agentes</h2>
							<p class="sbp-muted" style="margin:4px 0 0;">Comparte tu código o enlace oficial y genera comisiones por jugadores activos en Latinoamérica.</p>
						</div>
						<span class="sbp-badge sbp-badge--magenta"><?php echo esc_html( (string) ( $aff_stats['model'] ?? 'REVSHARE' ) ); ?> · <?php echo esc_html( (string) ( $aff_stats['levels'] ?? 3 ) ); ?> NIVELES</span>
					</div>

					<div class="sbp-wallet-metrics" style="margin-bottom:16px;">
						<div class="sbp-metric-box">
							<span>Tu Código de Agente</span>
							<strong id="sbp-my-agent-code"><?php echo esc_html( (string) ( $aff_stats['agent_code'] ?? 'AG-00000' ) ); ?></strong>
						</div>
						<div class="sbp-metric-box">
							<span>Jugadores Referidos</span>
							<strong><?php echo esc_html( (string) ( $aff_stats['referred_count'] ?? 0 ) ); ?></strong>
						</div>
						<div class="sbp-metric-box">
							<span>Plan Activo</span>
							<strong class="sbp-text-green"><?php echo esc_html( (string) ( $aff_stats['revshare_pct'] ?? 30 ) ); ?>% Rev / $<?php echo esc_html( number_format( (float) ( $aff_stats['cpa_usd'] ?? 15 ), 0 ) ); ?> CPA</strong>
						</div>
					</div>

					<div class="sbp-copy-row" style="margin-bottom:12px;">
						<div style="min-width:0;overflow:hidden;text-overflow:ellipsis;">
							<small style="display:block;color:var(--sbp-muted);">Tu Enlace de Invitación Oficial</small>
							<strong id="sbp-my-ref-url" style="word-break:break-all;font-size:0.84rem;"><?php echo esc_html( (string) ( $aff_stats['referral_url'] ?? home_url( '/mi-cuenta/?modo=registro' ) ) ); ?></strong>
						</div>
						<button type="button" class="sbp-btn sbp-btn--sm sbp-btn--primary" data-copy-target="#sbp-my-ref-url">Copiar enlace</button>
					</div>
					<p class="sbp-muted" style="font-size:0.8rem;margin:0;">Cuando un jugador se registra usando tu enlace o ingresa tu código <strong><?php echo esc_html( (string) ( $aff_stats['agent_code'] ?? '' ) ); ?></strong> en el asistente de cuenta, queda vinculado automáticamente a tu árbol de agentes.</p>
				</div>
			</div>
		</div>
	</div>

	<!-- MODAL FACTURA DIGITAL -->
	<div class="sbp-invoice-modal" data-sbp-invoice-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-invoice-modal-title-acc">
		<div class="sbp-invoice-modal__backdrop" data-invoice-close></div>
		<div class="sbp-invoice-modal__dialog">
			<div class="sbp-invoice-modal__head">
				<div>
					<h3 id="sbp-invoice-modal-title-acc" style="margin:0;font-size:1.05rem;">Factura Electrónica / Ticket de Venta</h3>
					<small style="color:var(--sbp-muted);">Servicios Integrados Triple 7, C.A. · El Arrejuntao</small>
				</div>
				<button type="button" class="sbp-invoice-modal__close" data-invoice-close aria-label="Cerrar">&times;</button>
			</div>
			<div class="sbp-invoice-modal__body" id="sbp-printable-ticket" data-invoice-render></div>
			<div class="sbp-invoice-modal__status" data-invoice-send-status hidden></div>
			<div class="sbp-invoice-modal__foot">
				<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--sm" data-invoice-send-email>📧 Enviar por Correo</button>
				<a href="#" target="_blank" rel="noopener noreferrer" class="sbp-btn sbp-btn--whatsapp sbp-btn--sm" data-invoice-whatsapp>💬 Enviar por WhatsApp</a>
				<button type="button" class="sbp-btn sbp-btn--outline sbp-btn--sm" data-invoice-print>🖨️ Imprimir / PDF</button>
				<button type="button" class="sbp-btn sbp-btn--outline sbp-btn--sm" data-invoice-copy>📋 Copiar</button>
				<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--sm" data-invoice-close style="margin-left:auto;">Cerrar</button>
			</div>
		</div>
	</div>

	<!-- ASISTENTE POST-REGISTRO: CONFIGURA TU CUENTA (5 PASOS + CONFIRMACIÓN DE OMISIÓN) -->
	<div class="sbp-onboard-modal" data-sbp-onboard-modal <?php echo $open_wizard ? '' : 'hidden'; ?> role="dialog" aria-modal="true" aria-labelledby="sbp-onboard-title">
		<div class="sbp-onboard-modal__backdrop" data-onboard-request-skip></div>
		<div class="sbp-onboard-modal__dialog">
			<div class="sbp-onboard-head">
				<div class="sbp-onboard-head__brand">
					<span class="sbp-onboard-head__icon" aria-hidden="true">🚀</span>
					<div>
						<h3 id="sbp-onboard-title">Configura tu cuenta</h3>
						<small>Empieza a jugar en minutos</small>
					</div>
				</div>
				<button type="button" class="sbp-onboard-close" data-onboard-request-skip aria-label="Omitir configuración">&times;</button>
			</div>

			<div class="sbp-onboard-stepper" role="list" aria-label="Pasos de configuración">
				<div class="sbp-onboard-step is-done" data-wiz-ind="1"><span>🛡️ Cédula</span></div>
				<div class="sbp-onboard-step is-active" data-wiz-ind="2"><span>👤 Datos personales</span></div>
				<div class="sbp-onboard-step" data-wiz-ind="3"><span>📱 Pago Móvil</span></div>
				<div class="sbp-onboard-step" data-wiz-ind="4"><span>🎁 Referido</span></div>
				<div class="sbp-onboard-step" data-wiz-ind="5"><span>✓ Confirmar</span></div>
			</div>

			<div class="sbp-onboard-body" data-wiz-main>
				<div class="sbp-wiz-pane" data-wiz-pane="2">
					<h4>Datos personales</h4>
					<p class="sbp-wiz-desc">Estos datos aparecen en tu perfil verificado y en tus <strong>Facturas Electrónicas</strong> de El Arrejuntao.</p>
					<div class="sbp-form">
						<div class="sbp-auth-row-2">
							<label>Nombre * <input type="text" data-wiz-first value="<?php echo esc_attr( $u_first ?: $user->display_name ); ?>" placeholder="Ej. María Alejandra" required /></label>
							<label>Apellido * <input type="text" data-wiz-last value="<?php echo esc_attr( $u_last ); ?>" placeholder="Ej. Rodríguez" required /></label>
						</div>
						<div class="sbp-auth-row-2">
							<label>Cédula / RIF <input type="text" data-wiz-cedula value="<?php echo esc_attr( $u_ced ); ?>" placeholder="V-18.456.789" /></label>
							<label>Fecha de nacimiento <input type="date" data-wiz-birth value="<?php echo esc_attr( $u_birth ); ?>" /></label>
						</div>
					</div>
				</div>

				<div class="sbp-wiz-pane" data-wiz-pane="3" hidden>
					<h4>Datos de Pago Móvil</h4>
					<p class="sbp-wiz-desc">Usaremos estos datos para agilizar tus recargas y retiros por Pago Móvil, Banco de Venezuela o Bancamiga.</p>
					<div class="sbp-form">
						<label>Teléfono Pago Móvil / WhatsApp * <input type="tel" data-wiz-phone value="<?php echo esc_attr( $u_phone ); ?>" placeholder="Ej. 0414-1234567" required /></label>
						<label>Banco / Método preferido
							<select data-wiz-bank>
								<?php
								$cur_b = (string) ( $payer_profile['payment_method'] ?? 'Pago Móvil' );
								foreach ( array( 'Pago Móvil', 'Banco de Venezuela', 'Bancamiga' ) as $bk ) :
									?>
									<option value="<?php echo esc_attr( $bk ); ?>" <?php selected( $cur_b, $bk ); ?>><?php echo esc_html( $bk ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>¿Dónde enviamos tu Factura Electrónica?
							<select data-wiz-delivery>
								<option value="both" <?php selected( $u_delivery, 'both' ); ?>>📧 + 💬 Correo electrónico y WhatsApp</option>
								<option value="email" <?php selected( $u_delivery, 'email' ); ?>>📧 Solo por Correo electrónico</option>
								<option value="whatsapp" <?php selected( $u_delivery, 'whatsapp' ); ?>>💬 Solo por WhatsApp</option>
							</select>
						</label>
					</div>
				</div>

				<div class="sbp-wiz-pane" data-wiz-pane="4" hidden>
					<h4>Código de Referido (opcional)</h4>
					<p class="sbp-wiz-desc">¿Te invitó un amigo o taquilla autorizada? Ingresa su código aquí o continúa directamente.</p>
					<div class="sbp-form">
						<label>Código promocional o referido <input type="text" data-wiz-ref value="<?php echo esc_attr( $u_ref ); ?>" placeholder="Ej. ARREJUNTAO2026 (opcional)" /></label>
					</div>
				</div>

				<div class="sbp-wiz-pane" data-wiz-pane="5" hidden>
					<h4>Confirma tus datos</h4>
					<p class="sbp-wiz-desc">Verifica que todo esté correcto antes de activar tu perfil completo.</p>
					<div class="sbp-wiz-summary" data-wiz-summary></div>
				</div>

				<div class="sbp-auth-client-err" data-wiz-err hidden style="margin-top:12px;"></div>

				<div class="sbp-onboard-foot">
					<button type="button" class="sbp-btn sbp-btn--outline" data-wiz-prev hidden>← Volver</button>
					<button type="button" class="sbp-btn sbp-btn--ghost" data-onboard-request-skip>Omitir por ahora</button>
					<button type="button" class="sbp-btn sbp-btn--primary" style="margin-left:auto;" data-wiz-next>Siguiente →</button>
					<button type="button" class="sbp-btn sbp-btn--green" style="margin-left:auto;" data-wiz-save hidden>✓ Guardar y Activar</button>
				</div>
			</div>

			<div class="sbp-onboard-skip-view" data-wiz-skip-view hidden>
				<div class="sbp-onboard-skip__icon" aria-hidden="true">🙈</div>
				<h4>¿Deseas omitir la configuración?</h4>
				<p>Puedes completar tus datos más tarde desde tu perfil. Sin ellos no podrás hacer depósitos ni emitir facturas electrónicas. Si omites ahora, te lo volveremos a pedir en tu próxima sesión.</p>
				<label class="sbp-onboard-skip__check">
					<input type="checkbox" data-wiz-dont-show value="1" />
					<span>No volver a mostrar al iniciar sesión</span>
				</label>
				<div class="sbp-onboard-skip__actions">
					<button type="button" class="sbp-btn sbp-btn--outline sbp-btn--block" data-wiz-cancel-skip>Volver</button>
					<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--block" data-wiz-confirm-skip>Omitir</button>
				</div>
			</div>
		</div>
	</div>
</section>
