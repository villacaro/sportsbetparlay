<?php
/**
 * Plantilla de Plugin: Taquilla Oficial Exclusiva de EL ARREJUNTAO (`/loterias/`).
 * Distribución de 3 tarjetas superiores clicables que abren el configurador de apuesta debajo:
 *   Card 1 (Izq):    El Pegadito
 *   Card 2 (Centro): Animalito El Arrejuntao (77 animalitos)
 *   Card 3 (Der):    El Arrejuntao Triple A, B, C y Triple con Signo
 * (El Arrimao no se incluye todavía.)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$open_draws       = SBP_Lottery_CPT::get_draws( 'abierto' );
$next_draw        = $open_draws[0] ?? null;
$next_close_ts    = $next_draw ? (int) $next_draw['close_ts'] : 0;
$next_close_label = $next_draw ? (string) $next_draw['hora_label'] : '7:00 PM';
$official_results = SBP_Lottery_CPT::get_official_arrejuntao_results();
$animalitos       = SBP_Lottery_CPT::get_animalitos();
$zodiac_signs     = SBP_Lottery_CPT::get_zodiac_signs();
$is_logged_in       = is_user_logged_in();
$wallet             = $is_logged_in ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$public_betting_on  = function_exists( 'sbp_is_public_lottery_open' ) && sbp_is_public_lottery_open();
$can_use_taquilla   = function_exists( 'sbp_can_user_access_lottery_taquilla' ) && sbp_can_user_access_lottery_taquilla();
?>
<section class="sbp-taquilla" data-sbp-taquilla>
	<?php if ( ! $public_betting_on && $can_use_taquilla ) : ?>
		<div class="sbp-alert" style="background:rgba(245,158,11,0.16);border:1px solid rgba(245,158,11,0.45);color:#FDE68A;margin-bottom:18px;">
			<strong>MODO CONFIGURACIÓN (Solo visible para Administradores):</strong> Las apuestas de El Arrejuntao están <strong>bloqueadas para el público</strong>. Puedes probar y ajustar la taquilla en privado hasta habilitarla.
		</div>
	<?php endif; ?>

	<div class="sbp-taquilla__header">
		<div>
			<span class="sbp-badge sbp-badge--magenta">LOTERÍA DE COJEDES · PRODUCTO OFICIAL</span>
			<h1>EL ARREJUNTAO <?php echo $can_use_taquilla ? '— APUESTAS EN LÍNEA' : '— RESULTADOS OFICIALES'; ?></h1>
			<?php if ( $can_use_taquilla ) : ?>
				<p>Producto único autorizado. Selecciona una tarjeta para configurar tu jugada y recibe pagos automáticos en tu billetera única.</p>
			<?php else : ?>
				<p>Consulta en tiempo real los resultados oficiales de los 5 sorteos diarios de <strong>El Arrejuntao</strong>. La taquilla de apuestas online se encuentra en configuración final.</p>
			<?php endif; ?>
		</div>
		<?php if ( $can_use_taquilla ) : ?>
			<div class="sbp-taquilla__wallet-pill">
				<?php if ( $is_logged_in && $wallet ) : ?>
					<span>Saldo disponible</span>
					<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( (float) $wallet['balance_available'], 2 ) ); ?> <?php echo esc_html( $wallet['currency'] ); ?></strong>
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--green">+ Recargar</a>
				<?php else : ?>
					<span>¿Listo para jugar?</span>
					<a href="<?php echo esc_url( wp_login_url( home_url( '/loterias/' ) ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">Iniciar Sesión</a>
					<a href="<?php echo esc_url( wp_registration_url() ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--ghost">Crear Cuenta (+18)</a>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="sbp-taquilla__wallet-pill" style="border-color:rgba(245,158,11,0.4);">
				<span style="color:#FDE68A;font-weight:700;">Taquilla en Configuración</span>
				<strong style="font-size:1rem;">Apuestas Próximamente</strong>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $can_use_taquilla ) : ?>
		<div class="sbp-bet-builder" style="margin-bottom:22px;border-color:rgba(200,29,119,0.45);">
			<span class="sbp-badge sbp-badge--magenta">PRÓXIMA APERTURA · EL ARREJUNTAO</span>
			<h2 class="sbp-dark-heading" style="margin:10px 0 8px;">Taquilla de Apuestas Online en Configuración Oficial</h2>
			<p style="margin:0 0 12px;color:#C7CEE0;max-width:780px;">
				Estamos finalizando la configuración de horarios, topes y modalidades oficiales de <strong>El Arrejuntao</strong> (El Pegadito, 77 Animalitos y Triple A, B, C y Triple con Signo) para garantizar una experiencia segura y transparente.
				Mientras tanto, puedes consultar todos los <strong>resultados oficiales en vivo</strong> aquí abajo.
			</p>
			<div style="display:flex;flex-wrap:wrap;gap:10px;">
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" style="background:transparent;color:#fff;border-color:rgba(255,255,255,0.25);" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">Ver Marcadores En Vivo</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" style="background:transparent;color:#fff;border-color:rgba(255,255,255,0.25);" href="<?php echo esc_url( home_url( '/' ) ); ?>">Volver a Noticias Deportivas</a>
			</div>
		</div>
	<?php endif; ?>

	<div class="<?php echo $can_use_taquilla ? 'sbp-taquilla__grid' : 'sbp-taquilla__grid sbp-taquilla__grid--readonly'; ?>">
		<div class="sbp-taquilla__main">
			<?php if ( $can_use_taquilla ) : ?>
			<!-- Paso 1: 3 Cards Horizontales Clicables (Distribución exacta solicitada) -->
			<h2 class="sbp-dark-heading">1. Elige tu Modalidad de El Arrejuntao</h2>
			<div class="sbp-draws-grid">
				<!-- CARD 1: EL PEGADITO -->
				<button type="button" class="sbp-draw-card" data-product-card="pegadito">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">EL PEGADITO</span>
						<span class="sbp-mult">Paga 6.000x</span>
					</div>
					<h3>El Pegadito — El Arrejuntao</h3>
					<p>Jugada oficial El Pegadito con pago directo a tu billetera única en los 5 sorteos diarios.</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>

				<!-- CARD 2: ANIMALITO EL ARREJUNTAO (77) -->
				<button type="button" class="sbp-draw-card is-selected" data-product-card="animalitos">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">77 ANIMALITOS</span>
						<span class="sbp-mult">Paga 60x</span>
					</div>
					<h3>Animalito El Arrejuntao</h3>
					<p>Selecciona tu animalito de la suerte entre los 77 oficiales (0 Delfín, 00 Ballena al 75 Guácharo).</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>

				<!-- CARD 3: EL ARREJUNTAO TRIPLE A, B, C Y TRIPLE CON SIGNO -->
				<button type="button" class="sbp-draw-card" data-product-card="triples">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">TRIPLES + SIGNO</span>
						<span class="sbp-mult">Hasta 6.000x</span>
					</div>
					<h3>El Arrejuntao Triple A, B, C y Triple con Signo</h3>
					<p>Elige 3 cifras (000 al 999) en Triple A, B, C (600x) o combina con Signo Zodiacal (6.000x).</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>
			</div>

			<!-- Paso 2: Panel Dinámico que abre el configurador según la Card seleccionada -->
			<div class="sbp-bet-builder" data-bet-builder>
				<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
					<h2 class="sbp-dark-heading" style="margin:0;" data-builder-heading>2. Configura tu Jugada — Animalito El Arrejuntao (77)</h2>
					<div class="sbp-quick-picks" aria-label="Horario del sorteo">
						<span>Horario:</span>
						<?php foreach ( $open_draws as $index => $draw ) : ?>
							<button
								type="button"
								class="sbp-chip <?php echo 0 === $index ? 'sbp-chip--accent' : ''; ?>"
								data-draw-select
								data-draw-id="<?php echo esc_attr( (string) $draw['id'] ); ?>"
								data-draw-title="<?php echo esc_attr( $draw['title'] ); ?>"
							>
								<?php echo esc_html( $draw['hora_label'] ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- PANEL A: EL PEGADITO -->
				<div data-mode-panel="pegadito" hidden>
					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-pegadito-input">Número El Pegadito</label>
							<input type="text" id="sbp-pegadito-input" placeholder="Ingresa tu número Pegadito (ej. 74285)" maxlength="6" inputmode="numeric" />
						</div>
						<div class="sbp-field">
							<label for="sbp-pegadito-stake">Monto ($ USD)</label>
							<input type="number" id="sbp-pegadito-stake" value="2" min="1" max="10000" step="1" />
						</div>
						<div class="sbp-field sbp-field--action">
							<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-pegadito>
								+ Añadir al Ticket
							</button>
						</div>
					</div>
					<div class="sbp-quick-picks">
						<span>Montos rápidos:</span>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="1">$1</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="2">$2</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="5">$5</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="10">$10</button>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-digits="5" data-target="#sbp-pegadito-input">🎲 Número Aleatorio</button>
					</div>
				</div>

				<!-- PANEL B: ANIMALITO EL ARREJUNTAO (77 FIGURAS) -->
				<div data-mode-panel="animalitos">
					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-animal-selected">Animalito seleccionado (77 figuras)</label>
							<input type="text" id="sbp-animal-selected" placeholder="Selecciona un animalito abajo (ej. 09 - Águila)" readonly />
						</div>
						<div class="sbp-field">
							<label for="sbp-animal-stake">Monto ($ USD)</label>
							<input type="number" id="sbp-animal-stake" value="5" min="1" max="10000" step="1" />
						</div>
						<div class="sbp-field sbp-field--action">
							<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-animal>
								+ Añadir al Ticket
							</button>
						</div>
					</div>

					<div class="sbp-quick-picks" style="margin-bottom:12px;">
						<span>Montos rápidos:</span>
						<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="2">$2</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="5">$5</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="10">$10</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="25">$25</button>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-animal>🎲 Animalito Aleatorio</button>
						<input type="text" id="sbp-animal-search" placeholder="🔍 Filtrar entre los 77..." style="margin-left:auto;padding:6px 10px;border-radius:8px;border:1px solid var(--sbp-dark-border);background:var(--sbp-dark);color:#fff;font-size:0.8rem;min-width:170px;" />
					</div>

					<p class="sbp-muted" style="margin:0 0 6px;font-size:0.82rem;">Selector rápido de los 77 Animalitos de El Arrejuntao:</p>
					<div class="sbp-animalitos-grid sbp-animalitos-grid--77" data-animalitos-grid>
						<?php foreach ( $animalitos as $ani ) : ?>
							<button type="button" class="sbp-ani-btn" data-pick-animal="<?php echo esc_attr( $ani ); ?>">
								<?php echo esc_html( $ani ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- PANEL C: TRIPLES A, B, C Y TRIPLE CON SIGNO -->
				<div data-mode-panel="triples" hidden>
					<div class="sbp-quick-picks" style="margin-bottom:12px;">
						<span>Modalidad Triple:</span>
						<button type="button" class="sbp-chip sbp-chip--accent" data-triple-mode="triple_a" data-triple-mult="600">Triple A (600x)</button>
						<button type="button" class="sbp-chip" data-triple-mode="triple_b" data-triple-mult="600">Triple B (600x)</button>
						<button type="button" class="sbp-chip" data-triple-mode="triple_c" data-triple-mult="600">Triple C (600x)</button>
						<button type="button" class="sbp-chip" data-triple-mode="triple_signo" data-triple-mult="6000">🔮 Triple + Signo (6.000x)</button>
					</div>

					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-triple-input">Número Triple (3 dígitos: 000–999)</label>
							<input type="text" id="sbp-triple-input" placeholder="Ej. 742" maxlength="3" inputmode="numeric" />
						</div>
						<div class="sbp-field" data-zodiac-wrap hidden>
							<label for="sbp-zodiac-select">Signo Zodiacal</label>
							<select id="sbp-zodiac-select" style="width:100%;padding:11px 13px;border-radius:10px;border:1px solid var(--sbp-dark-border);background:var(--sbp-dark);color:#fff;">
								<?php foreach ( $zodiac_signs as $sign ) : ?>
									<option value="<?php echo esc_attr( $sign ); ?>"><?php echo esc_html( $sign ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="sbp-field">
							<label for="sbp-triple-stake">Monto ($ USD)</label>
							<input type="number" id="sbp-triple-stake" value="5" min="1" max="10000" step="1" />
						</div>
						<div class="sbp-field sbp-field--action">
							<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-triple>
								+ Añadir al Ticket
							</button>
						</div>
					</div>

					<div class="sbp-quick-picks">
						<span>Montos rápidos:</span>
						<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="2">$2</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="5">$5</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="10">$10</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="25">$25</button>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-digits="3" data-target="#sbp-triple-input">🎲 Número Aleatorio</button>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<!-- Resultados Oficiales en Tiempo Real de El Arrejuntao (elarrejuntao.com / API Triple 7) -->
			<div class="sbp-results-box" id="resultados-arrejuntao" data-arrejuntao-results-box>
				<div class="sbp-results-head">
					<div>
						<span class="sbp-badge sbp-badge--green">● EN DIRECTO · ELARREJUNTAO.COM</span>
						<h2 class="sbp-dark-heading" style="margin:6px 0 0;">Resultados Oficiales — El Arrejuntao</h2>
					</div>
					<div class="sbp-results-datebar">
						<label for="sbp-arrejuntao-date" style="font-size:0.78rem;color:#B4BDD6;font-weight:700;">Fecha:</label>
						<input type="date" id="sbp-arrejuntao-date" data-arrejuntao-date value="<?php echo esc_attr( $official_results['date'] ); ?>" />
					</div>
				</div>

				<div class="sbp-arrejuntao-board" data-arrejuntao-board>
					<?php foreach ( $official_results['slots'] as $slot ) : ?>
						<?php if ( ! empty( $slot['published'] ) ) : ?>
							<article class="sbp-ar-card">
								<div class="sbp-ar-card__top">
									<strong>🕒 <?php echo esc_html( $slot['draw_time'] ); ?></strong>
									<span class="sbp-ar-card__num">Sorteo #<?php echo esc_html( $slot['draw_number'] ); ?></span>
								</div>
								<div class="sbp-ar-card__body">
									<div class="sbp-ar-numbers">
										<div class="sbp-ar-stat">
											<span>Triple A</span>
											<strong><?php echo esc_html( $slot['triple_a'] ?: '---' ); ?></strong>
										</div>
										<div class="sbp-ar-stat">
											<span>Triple B</span>
											<strong><?php echo esc_html( $slot['triple_b'] ?: '---' ); ?></strong>
										</div>
										<div class="sbp-ar-stat sbp-ar-stat--wide">
											<span>Triple + Signo</span>
											<div class="sbp-ar-zodiac">
												<strong><?php echo esc_html( $slot['triple_signo']['number'] ?: '---' ); ?></strong>
												<?php if ( ! empty( $slot['triple_signo']['icon'] ) ) : ?>
													<img src="<?php echo esc_url( $slot['triple_signo']['icon'] ); ?>" alt="<?php echo esc_attr( $slot['triple_signo']['name'] ); ?>" width="22" height="22" loading="lazy" />
												<?php endif; ?>
												<small><?php echo esc_html( $slot['triple_signo']['name'] ); ?></small>
											</div>
										</div>
										<div class="sbp-ar-stat sbp-ar-stat--wide">
											<span>El Pegadito</span>
											<strong style="color:#FFD54F;"><?php echo esc_html( $slot['el_pegadito'] ?: '-----' ); ?></strong>
										</div>
									</div>

									<div class="sbp-ar-animal">
										<span class="sbp-ar-animal__kicker">Animalito</span>
										<?php if ( ! empty( $slot['animalito']['image'] ) ) : ?>
											<img src="<?php echo esc_url( $slot['animalito']['image'] ); ?>" alt="<?php echo esc_attr( $slot['animalito']['name'] ); ?>" width="72" height="72" loading="lazy" />
										<?php endif; ?>
										<strong><?php echo esc_html( $slot['animalito']['number'] ); ?></strong>
										<small><?php echo esc_html( $slot['animalito']['name'] ); ?></small>
									</div>
								</div>
							</article>
						<?php else : ?>
							<article class="sbp-ar-card sbp-ar-card--pending">
								<div class="sbp-ar-card__top">
									<strong>🕒 <?php echo esc_html( $slot['draw_time'] ); ?></strong>
									<span class="sbp-ar-pending-pill">En espera</span>
								</div>
								<div class="sbp-ar-pending-body">
									<p>Sorteo oficial pendiente de publicación en <strong>elarrejuntao.com</strong>.</p>
								</div>
							</article>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<?php if ( $can_use_taquilla ) : ?>
		<!-- Ticket Slip Derecho -->
		<aside class="sbp-ticket-slip" aria-label="Tu Ticket de El Arrejuntao">
			<div class="sbp-ticket-slip__head">
				<h3>Tu Ticket · El Arrejuntao</h3>
				<span class="sbp-badge" data-cart-count>0 jugadas</span>
			</div>
			<div class="sbp-ticket-slip__items" data-cart-items>
				<p class="sbp-muted">Selecciona una card y añade tus jugadas para armar tu comprobante oficial.</p>
			</div>
			<div class="sbp-ticket-slip__summary">
				<div class="sbp-summary-line">
					<span>Total a apostar:</span>
					<strong data-cart-total>$0.00</strong>
				</div>
				<div class="sbp-summary-line">
					<span>Premio potencial máx.:</span>
					<strong class="sbp-text-green" data-cart-payout>$0.00</strong>
				</div>
			</div>
			<div class="sbp-ticket-slip__feedback" data-cart-feedback></div>
			<?php if ( $is_logged_in ) : ?>
				<button type="button" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg" data-submit-cart disabled>
					Confirmar y Emitir Ticket
				</button>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url( home_url( '/loterias/' ) ) ); ?>" class="sbp-btn sbp-btn--primary sbp-btn--block sbp-btn--lg">
					Inicia Sesión para Apostar
				</a>
			<?php endif; ?>
			<p class="sbp-slip-legal">Solo mayores de 18 años. Producto único autorizado: El Arrejuntao (Lotería de Cojedes).</p>
		</aside>
		<?php endif; ?>
	</div>
</section>
