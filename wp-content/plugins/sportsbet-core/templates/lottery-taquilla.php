<?php
/**
 * Plantilla de Plugin: Taquilla Oficial Exclusiva de EL ARREJUNTAO (`/loterias/`).
 * Producto único autorizado (Lotería de Cojedes / Servicios Integrados Triple 7).
 * Separado en 3 tarjetas independientes:
 *   1) Triples (Triple A, Triple B, Triple + Signo)
 *   2) Animalitos (77 Animalitos: 0, 00 y 01–75)
 *   3) El Pegadito
 * (El Arrimao no se incluye todavía.)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$open_draws       = SBP_Lottery_CPT::get_draws( 'abierto' );
$official_results = SBP_Lottery_CPT::get_official_arrejuntao_results();
$animalitos       = SBP_Lottery_CPT::get_animalitos();
$zodiac_signs     = SBP_Lottery_CPT::get_zodiac_signs();
$is_logged_in     = is_user_logged_in();
$wallet           = $is_logged_in ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
?>
<section class="sbp-taquilla" data-sbp-taquilla>
	<div class="sbp-taquilla__header">
		<div>
			<span class="sbp-badge sbp-badge--magenta">TAQUILLA OFICIAL AUTORIZADA · LOTERÍA DE COJEDES</span>
			<h1>🍀 El Arrejuntao — Taquilla Oficial</h1>
			<p>Producto único autorizado. 5 sorteos diarios (10:00 AM · 1:00 PM · 4:00 PM · 7:00 PM · 11:00 PM, hora Venezuela).</p>
		</div>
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
	</div>

	<div class="sbp-taquilla__grid">
		<div class="sbp-taquilla__main">
			<!-- Paso 1: Horario del Sorteo de El Arrejuntao -->
			<h2 class="sbp-dark-heading">1. Elige el Horario de El Arrejuntao</h2>
			<div class="sbp-schedule-grid">
				<?php foreach ( $open_draws as $index => $draw ) : ?>
					<button
						type="button"
						class="sbp-schedule-pill <?php echo 0 === $index ? 'is-selected' : ''; ?>"
						data-draw-select
						data-draw-id="<?php echo esc_attr( (string) $draw['id'] ); ?>"
						data-draw-title="<?php echo esc_attr( $draw['title'] ); ?>"
					>
						<strong>🕒 <?php echo esc_html( $draw['hora_label'] ); ?></strong>
						<span data-countdown="<?php echo esc_attr( (string) $draw['close_ts'] ); ?>">
							<?php echo esc_html( $draw['hora_cierre'] ); ?>
						</span>
					</button>
				<?php endforeach; ?>
			</div>

			<!-- Paso 2: Las 3 Tarjetas Separadas de El Arrejuntao -->
			<h2 class="sbp-dark-heading" style="margin-top:22px;">2. Elige tu Modalidad de El Arrejuntao</h2>

			<div class="sbp-arrejuntao-cards">
				<!-- CARD 1: TRIPLES -->
				<div class="sbp-modality-card" data-card-triples>
					<div class="sbp-modality-card__head">
						<div>
							<span class="sbp-tag" style="background:rgba(200,29,119,0.28);color:#FF92CC;">CARD 1 · TRIPLES</span>
							<h3>🎯 Triples de El Arrejuntao</h3>
						</div>
						<span class="sbp-mult" data-triple-mult-badge>Paga 600x</span>
					</div>
					<p class="sbp-modality-card__desc">Juega Triple A, Triple B o combina 3 cifras con Signo Zodiacal (paga 6.000x).</p>

					<div class="sbp-quick-picks" style="margin-bottom:12px;">
						<button type="button" class="sbp-chip sbp-chip--accent" data-triple-mode="triple_a" data-triple-mult="600">Triple A (600x)</button>
						<button type="button" class="sbp-chip" data-triple-mode="triple_b" data-triple-mult="600">Triple B (600x)</button>
						<button type="button" class="sbp-chip" data-triple-mode="triple_signo" data-triple-mult="6000">🔮 Triple + Signo (6.000x)</button>
					</div>

					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-triple-input">Número Triple (3 cifras: 000–999)</label>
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
					</div>

					<div class="sbp-modality-card__foot">
						<div class="sbp-quick-picks">
							<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="2">$2</button>
							<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="5">$5</button>
							<button type="button" class="sbp-chip" data-set-input="#sbp-triple-stake" data-val="10">$10</button>
							<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-digits="3" data-target="#sbp-triple-input">🎲 Aleatorio</button>
						</div>
						<button type="button" class="sbp-btn sbp-btn--primary" data-add-triple>+ Añadir Triple al Ticket</button>
					</div>
				</div>

				<!-- CARD 2: 77 ANIMALITOS -->
				<div class="sbp-modality-card" data-card-animalitos>
					<div class="sbp-modality-card__head">
						<div>
							<span class="sbp-tag" style="background:rgba(15,157,88,0.25);color:#4CF09C;">CARD 2 · 77 ANIMALITOS</span>
							<h3>🐾 Animalitos de El Arrejuntao (77 Figuras)</h3>
						</div>
						<span class="sbp-mult">Paga 60x</span>
					</div>
					<p class="sbp-modality-card__desc">Tabla completa oficial de los <strong>77 animalitos</strong> (0 Delfín, 00 Ballena y del 01 al 75).</p>

					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-animal-selected">Animalito seleccionado</label>
							<input type="text" id="sbp-animal-selected" placeholder="Haz clic en un animalito abajo" readonly />
						</div>
						<div class="sbp-field">
							<label for="sbp-animal-search">Buscar entre los 77</label>
							<input type="text" id="sbp-animal-search" placeholder="Ej. 09, Águila, 75, Guácharo..." />
						</div>
						<div class="sbp-field">
							<label for="sbp-animal-stake">Monto ($ USD)</label>
							<input type="number" id="sbp-animal-stake" value="5" min="1" max="10000" step="1" />
						</div>
					</div>

					<div class="sbp-animalitos-grid sbp-animalitos-grid--77" data-animalitos-grid>
						<?php foreach ( $animalitos as $ani ) : ?>
							<button type="button" class="sbp-ani-btn" data-pick-animal="<?php echo esc_attr( $ani ); ?>">
								<?php echo esc_html( $ani ); ?>
							</button>
						<?php endforeach; ?>
					</div>

					<div class="sbp-modality-card__foot" style="margin-top:12px;">
						<div class="sbp-quick-picks">
							<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="2">$2</button>
							<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="5">$5</button>
							<button type="button" class="sbp-chip" data-set-input="#sbp-animal-stake" data-val="10">$10</button>
							<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-animal>🎲 Animalito Aleatorio</button>
						</div>
						<button type="button" class="sbp-btn sbp-btn--green" data-add-animal>+ Añadir Animalito al Ticket</button>
					</div>
				</div>

				<!-- CARD 3: EL PEGADITO -->
				<div class="sbp-modality-card" data-card-pegadito>
					<div class="sbp-modality-card__head">
						<div>
							<span class="sbp-tag" style="background:rgba(255,193,7,0.22);color:#FFD54F;">CARD 3 · EL PEGADITO</span>
							<h3>📌 El Pegadito de El Arrejuntao</h3>
						</div>
						<span class="sbp-mult">Paga 6.000x</span>
					</div>
					<p class="sbp-modality-card__desc">Juega tu combinación especial de <strong>El Pegadito</strong> en el horario oficial seleccionado.</p>

					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-pegadito-input">Número El Pegadito</label>
							<input type="text" id="sbp-pegadito-input" placeholder="Ej. 74285" maxlength="6" inputmode="numeric" />
						</div>
						<div class="sbp-field">
							<label for="sbp-pegadito-stake">Monto ($ USD)</label>
							<input type="number" id="sbp-pegadito-stake" value="2" min="1" max="10000" step="1" />
						</div>
						<div class="sbp-field sbp-field--action">
							<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-pegadito>
								+ Añadir Pegadito al Ticket
							</button>
						</div>
					</div>

					<div class="sbp-quick-picks">
						<span>Montos rápidos:</span>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="1">$1</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="2">$2</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-pegadito-stake" data-val="5">$5</button>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-digits="5" data-target="#sbp-pegadito-input">🎲 Número Aleatorio</button>
					</div>
				</div>
			</div>

			<!-- Resultados Oficiales en Vivo de El Arrejuntao (API Triple 7) -->
			<div class="sbp-results-box" style="margin-top:26px;">
				<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
					<h2 class="sbp-dark-heading" style="margin:0;">Resultados Oficiales — El Arrejuntao</h2>
					<span class="sbp-tag">Lotería de Cojedes · Servicios Integrados Triple 7</span>
				</div>
				<div class="sbp-results-list">
					<?php foreach ( $official_results as $res ) : ?>
						<div class="sbp-arrejuntao-result-card">
							<div class="sbp-arrejuntao-result-card__head">
								<strong>🍀 El Arrejuntao · <?php echo esc_html( $res['draw_time'] ); ?></strong>
								<small>Sorteo N° <?php echo esc_html( $res['draw_number'] ); ?> · <?php echo esc_html( $res['draw_date'] ); ?></small>
							</div>
							<div class="sbp-arrejuntao-result-pills">
								<?php foreach ( $res['items'] as $it ) : ?>
									<div class="sbp-res-chip">
										<span><?php echo esc_html( $it['game'] ); ?></span>
										<strong><?php echo esc_html( $it['value'] ); ?></strong>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- Ticket Slip Derecho -->
		<aside class="sbp-ticket-slip" aria-label="Ticket de El Arrejuntao">
			<div class="sbp-ticket-slip__head">
				<h3>Tu Ticket · El Arrejuntao</h3>
				<span class="sbp-badge" data-cart-count>0 jugadas</span>
			</div>
			<div class="sbp-ticket-slip__items" data-cart-items>
				<p class="sbp-muted">Agrega jugadas de Triples, Animalitos (77) o El Pegadito para armar tu comprobante oficial.</p>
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
	</div>
</section>
