<?php
/**
 * Plantilla de Plugin: Taquilla de Loterías y Resultados Oficiales (`/loterias/`).
 * Diseño oscuro de alto contraste para agilidad en móvil y escritorio.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$open_draws    = SBP_Lottery_CPT::get_draws( 'abierto' );
$settled_draws = SBP_Lottery_CPT::get_draws( 'liquidado' );
$is_logged_in  = is_user_logged_in();
$wallet        = $is_logged_in ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$animalitos    = array(
	'00 - Ballena', '01 - Carnero', '02 - Toro', '03 - Ciempiés', '04 - Alacrán', '05 - León',
	'06 - Rana', '07 - Perico', '08 - Ratón', '09 - Águila', '10 - Tigre', '11 - Gato',
	'12 - Caballo', '13 - Mono', '14 - Paloma', '15 - Zorro', '16 - Oso', '17 - Pavo',
	'18 - Burro', '19 - Chivo', '20 - Cochino', '21 - Gallo', '22 - Camello', '23 - Cebra',
	'24 - Iguana', '25 - Gallina', '26 - Vaca', '27 - Perro', '28 - Zamuro', '29 - Elefante',
	'30 - Caimán', '31 - Lapa', '32 - Ardilla', '33 - Pescado', '34 - Venado', '35 - Jirafa', '36 - Culebra',
);
?>
<section class="sbp-taquilla" data-sbp-taquilla>
	<div class="sbp-taquilla__header">
		<div>
			<span class="sbp-badge sbp-badge--magenta">TAQUILLA OFICIAL · FASE 1</span>
			<h1>Loterías y Apuestas en Línea</h1>
			<p>Selecciona un sorteo abierto, arma tu ticket y recibe pagos automáticos en tu billetera única.</p>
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
			<h2 class="sbp-dark-heading">1. Elige un Sorteo Abierto</h2>
			<div class="sbp-draws-grid">
				<?php if ( empty( $open_draws ) ) : ?>
					<p class="sbp-muted">No hay sorteos abiertos en este instante. Revisa los próximos horarios.</p>
				<?php else : ?>
					<?php foreach ( $open_draws as $index => $draw ) : ?>
						<button
							type="button"
							class="sbp-draw-card <?php echo 0 === $index ? 'is-selected' : ''; ?>"
							data-draw-select
							data-draw-id="<?php echo esc_attr( (string) $draw['id'] ); ?>"
							data-draw-title="<?php echo esc_attr( $draw['title'] ); ?>"
							data-draw-type="<?php echo esc_attr( $draw['type_slug'] ); ?>"
							data-draw-mult="<?php echo esc_attr( (string) $draw['multiplicador'] ); ?>"
						>
							<div class="sbp-draw-card__top">
								<span class="sbp-tag"><?php echo esc_html( strtoupper( $draw['type_name'] ) ); ?></span>
								<span class="sbp-mult">Paga <?php echo esc_html( (string) $draw['multiplicador'] ); ?>x</span>
							</div>
							<h3><?php echo esc_html( $draw['title'] ); ?></h3>
							<p><?php echo esc_html( $draw['description'] ); ?></p>
							<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $draw['close_ts'] ); ?>">
								Cierra: <?php echo esc_html( $draw['hora_cierre'] ); ?>
							</div>
						</button>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<div class="sbp-bet-builder">
				<h2 class="sbp-dark-heading">2. Configura tu Jugada</h2>
				<div class="sbp-builder-row">
					<div class="sbp-field">
						<label for="sbp-selection-input">Número o Selección</label>
						<input type="text" id="sbp-selection-input" placeholder="Ej. 742 (Triple) o 09 - Águila" maxlength="40" />
					</div>
					<div class="sbp-field">
						<label for="sbp-stake-input">Monto ($ USD)</label>
						<input type="number" id="sbp-stake-input" value="5" min="1" max="10000" step="1" />
					</div>
					<div class="sbp-field sbp-field--action">
						<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-to-cart>
							+ Añadir al Ticket
						</button>
					</div>
				</div>

				<div class="sbp-quick-picks">
					<span>Montos rápidos:</span>
					<button type="button" class="sbp-chip" data-quick-stake="2">$2</button>
					<button type="button" class="sbp-chip" data-quick-stake="5">$5</button>
					<button type="button" class="sbp-chip" data-quick-stake="10">$10</button>
					<button type="button" class="sbp-chip" data-quick-stake="25">$25</button>
					<button type="button" class="sbp-chip sbp-chip--accent" data-random-triple>🎲 Número Aleatorio</button>
				</div>

				<div class="sbp-animalitos-picker" data-animalitos-picker hidden>
					<p class="sbp-muted">Selector rápido de Animalitos:</p>
					<div class="sbp-animalitos-grid">
						<?php foreach ( $animalitos as $ani ) : ?>
							<button type="button" class="sbp-ani-btn" data-pick-animal="<?php echo esc_attr( $ani ); ?>">
								<?php echo esc_html( $ani ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<div class="sbp-results-box">
				<h2 class="sbp-dark-heading">Últimos Resultados Oficiales</h2>
				<div class="sbp-results-list">
					<?php if ( empty( $settled_draws ) ) : ?>
						<p class="sbp-muted">Sin resultados publicados todavía.</p>
					<?php else : ?>
						<?php foreach ( $settled_draws as $sd ) : ?>
							<div class="sbp-result-row">
								<div>
									<strong><?php echo esc_html( $sd['title'] ); ?></strong>
									<small><?php echo esc_html( $sd['type_name'] . ' · ' . $sd['hora_cierre'] ); ?></small>
								</div>
								<span class="sbp-winning-ball"><?php echo esc_html( $sd['resultado'] ?: 'Pendiente' ); ?></span>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<aside class="sbp-ticket-slip" aria-label="Carrito de Jugadas">
			<div class="sbp-ticket-slip__head">
				<h3>Tu Ticket de Lotería</h3>
				<span class="sbp-badge" data-cart-count>0 jugadas</span>
			</div>
			<div class="sbp-ticket-slip__items" data-cart-items>
				<p class="sbp-muted">Añade uno o más números para armar tu comprobante.</p>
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
			<p class="sbp-slip-legal">Solo mayores de 18 años. El descuento se realiza de forma atómica sobre tu billetera única.</p>
		</aside>
	</div>
</section>
