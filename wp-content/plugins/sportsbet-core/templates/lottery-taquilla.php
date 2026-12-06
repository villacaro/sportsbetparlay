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
$ar_today_iso     = (string) ( $official_results['today'] ?? $official_results['date'] );
$ar_date_iso      = (string) $official_results['date'];
$ar_days_es       = array( 'dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb' );
$ar_months_es     = array( 1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic' );
try {
	$ar_dt_obj     = new DateTimeImmutable( $ar_date_iso, new DateTimeZone( 'America/Caracas' ) );
	$ar_date_human = sprintf(
		'Hoy · %s, %d %s',
		$ar_days_es[ (int) $ar_dt_obj->format( 'w' ) ],
		(int) $ar_dt_obj->format( 'j' ),
		$ar_months_es[ (int) $ar_dt_obj->format( 'n' ) ]
	);
} catch ( Throwable $e ) {
	$ar_date_human = 'Hoy · ' . $ar_date_iso;
}
$animalitos       = SBP_Lottery_CPT::get_animalitos();
$zodiac_signs     = SBP_Lottery_CPT::get_zodiac_signs();
$is_logged_in       = is_user_logged_in();
$wallet             = $is_logged_in ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$payer_profile      = ( $is_logged_in && class_exists( 'SBP_Lottery_Invoices' ) ) ? SBP_Lottery_Invoices::get_player_payment_profile( get_current_user_id() ) : array();
$issuer_cfg         = class_exists( 'SBP_Lottery_Invoices' ) ? SBP_Lottery_Invoices::get_issuer_config() : array();
$exchange_rate_bs   = max( 1.0, (float) ( $issuer_cfg['exchange_rate'] ?? 50.0 ) );
$public_betting_on  = function_exists( 'sbp_is_public_lottery_open' ) && sbp_is_public_lottery_open();
$can_use_taquilla   = function_exists( 'sbp_can_user_access_lottery_taquilla' ) && sbp_can_user_access_lottery_taquilla();
?>
<section class="sbp-taquilla" data-sbp-taquilla data-exchange-rate="<?php echo esc_attr( (string) $exchange_rate_bs ); ?>">
	<?php if ( ! $public_betting_on && $can_use_taquilla ) : ?>
		<div class="sbp-alert sbp-notice-amber" style="margin-bottom:18px;">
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
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">Iniciar Sesión</a>
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--ghost">Crear Cuenta (+18)</a>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="sbp-taquilla__wallet-pill sbp-taquilla__wallet-pill--config">
				<?php if ( $is_logged_in && $wallet ) : ?>
					<span>Saldo disponible</span>
					<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( (float) $wallet['balance_available'], 2 ) ); ?> <?php echo esc_html( $wallet['currency'] ); ?></strong>
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--green">Mi Billetera</a>
				<?php else : ?>
					<span>¿Quieres jugar El Arrejuntao?</span>
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--primary">Crear Cuenta (+18)</a>
					<a href="<?php echo esc_url( home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" class="sbp-btn sbp-btn--sm sbp-btn--ghost">Iniciar Sesión</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $can_use_taquilla ) : ?>
		<div class="sbp-bet-builder sbp-bet-builder--readonly" style="margin-bottom:22px;">
			<span class="sbp-badge sbp-badge--magenta">PRÓXIMA APERTURA · EL ARREJUNTAO</span>
			<h2 class="sbp-dark-heading" style="margin:10px 0 8px;">Taquilla de Apuestas Online en Configuración Oficial</h2>
			<p class="sbp-taquilla-readonly-desc">
				Estamos finalizando la configuración de horarios, topes y modalidades oficiales de <strong>El Arrejuntao</strong> (El Pegadito, 77 Animalitos y Triple A, B, C y Triple con Signo) para garantizar una experiencia segura y transparente.
				Mientras tanto, puedes crear tu cuenta <strong>(+18)</strong> para recibir tu <strong>Factura Electrónica</strong> por <strong>Correo o WhatsApp</strong> y consultar todos los resultados oficiales en vivo aquí abajo.
			</p>
			<div style="display:flex;flex-wrap:wrap;gap:10px;">
				<?php if ( ! $is_logged_in ) : ?>
					<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>">Crear Cuenta (+18)</a>
					<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>">Iniciar Sesión</a>
				<?php endif; ?>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">Ver Marcadores En Vivo</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>">Volver a Noticias Deportivas</a>
			</div>
		</div>
	<?php endif; ?>

	<div class="<?php echo $can_use_taquilla ? 'sbp-taquilla__grid' : 'sbp-taquilla__grid sbp-taquilla__grid--readonly'; ?>">
		<div class="sbp-taquilla__main">
			<?php if ( $can_use_taquilla ) : ?>
			<!-- Paso 1: 3 Cards Horizontales Clicables (Multi-Modalidad, 77 Animalitos y Combinada Completa) -->
			<h2 class="sbp-dark-heading">1. Elige cómo quieres jugar El Arrejuntao</h2>
			<div class="sbp-draws-grid">
				<!-- CARD 1: MULTI-MODALIDAD (TERMINALES, TRIPLES, ARRIMAO Y PEGADITO) -->
				<button type="button" class="sbp-draw-card is-selected" data-product-card="combinadas">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">MULTI-MODALIDAD</span>
						<span class="sbp-mult">Hasta 60.000x</span>
					</div>
					<h3>Terminales, Triples, Arrimao y Pegadito</h3>
					<p>Apuesta varios números y combina múltiples modalidades (A, B, C, Signo, Arrimao y Pegadito) en un solo ticket.</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>

				<!-- CARD 2: ANIMALITO EL ARREJUNTAO (77 — MULTI-SELECCIÓN) -->
				<button type="button" class="sbp-draw-card" data-product-card="animalitos">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">77 ANIMALITOS</span>
						<span class="sbp-mult">Paga ×40</span>
					</div>
					<h3>Animalito El Arrejuntao (Multi-Selección)</h3>
					<p>Marca varios animalitos a la vez entre los 77 oficiales con ilustración y Resumen de Compra en Bs.</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>

				<!-- CARD 3: JUGADA COMPLETA 5 CIFRAS (LAS 9 MODALIDADES EN 1 CLIC) -->
				<button type="button" class="sbp-draw-card" data-product-card="completa9">
					<div class="sbp-draw-card__top">
						<span class="sbp-tag">9 EN 1 · COMPLETA</span>
						<span class="sbp-mult">Terminal + Triple + Pegadito</span>
					</div>
					<h3>Jugada Completa (Todas las Modalidades)</h3>
					<p>Ingresa uno o varios números de 5 cifras (ej. 25823) y juégalos en las 9 modalidades a la vez.</p>
					<div class="sbp-draw-card__timer" data-countdown="<?php echo esc_attr( (string) $next_close_ts ); ?>">
						Próximo cierre: <?php echo esc_html( $next_close_label ); ?>
					</div>
				</button>
			</div>

			<!-- Paso 2: Configurador Multi-Número, Multi-Modalidad y Multi-Horario -->
			<div class="sbp-bet-builder" data-bet-builder>
				<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
					<h2 class="sbp-dark-heading" style="margin:0;" data-builder-heading>2. Configura tus Números y Modalidades</h2>
					<div class="sbp-quick-picks" aria-label="Horarios del sorteo (selección múltiple)">
						<span>Horarios:</span>
						<?php foreach ( $open_draws as $index => $draw ) : ?>
							<button
								type="button"
								class="sbp-chip <?php echo 0 === $index ? 'sbp-chip--accent' : ''; ?>"
								data-draw-select
								data-draw-id="<?php echo esc_attr( (string) $draw['id'] ); ?>"
								data-draw-title="<?php echo esc_attr( $draw['title'] ); ?>"
								data-draw-hora="<?php echo esc_attr( $draw['hora_label'] ); ?>"
							>
								<?php echo esc_html( $draw['hora_label'] ); ?>
							</button>
						<?php endforeach; ?>
						<button type="button" class="sbp-chip" data-draw-all>Todos</button>
					</div>
				</div>

				<!-- PANEL A: MULTI-NÚMERO Y MULTI-MODALIDAD (9 MODALIDADES NUMÉRICAS) -->
				<div data-mode-panel="combinadas">
					<div class="sbp-mod-selector">
						<div class="sbp-mod-selector__head">
							<span><strong>Modalidades activas</strong> (marca una o varias a la vez):</span>
							<div class="sbp-mod-selector__presets">
								<button type="button" class="sbp-chip sbp-chip--sm" data-mod-preset="all">✓ Todas (9)</button>
								<button type="button" class="sbp-chip sbp-chip--sm" data-mod-preset="triples">Solo Triples</button>
								<button type="button" class="sbp-chip sbp-chip--sm" data-mod-preset="terminales">Solo Terminales</button>
								<button type="button" class="sbp-chip sbp-chip--sm" data-mod-preset="clear">Limpiar</button>
							</div>
						</div>
						<div class="sbp-mod-grid" data-mod-grid>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="terminal_a" data-digits="2" data-mult="60" data-label="Terminal A El Arrejuntao">Terminal A <small>2D · 60x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="terminal_b" data-digits="2" data-mult="60" data-label="Terminal B El Arrejuntao">Terminal B <small>2D · 60x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="terminal_c" data-digits="2" data-mult="60" data-label="Terminal C El Arrejuntao">Terminal C <small>2D · 60x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="triple_a" data-digits="3" data-mult="600" data-label="Triple A El Arrejuntao">Triple A <small>3D · 600x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="triple_b" data-digits="3" data-mult="600" data-label="Triple B El Arrejuntao">Triple B <small>3D · 600x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="triple_c" data-digits="3" data-mult="600" data-label="Triple C El Arrejuntao">Triple C <small>3D · 600x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="triple_signo" data-digits="3" data-mult="6000" data-label="Triple Con Signo El Arrejuntao">Triple Con Signo <small>3D · 6.000x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="el_arrimao" data-digits="4" data-mult="6000" data-label="El Arrimao El Arrejuntao">El Arrimao <small>4D · 6.000x</small></button>
							<button type="button" class="sbp-mod-pill is-active" data-mod-toggle="el_pegadito" data-digits="5" data-mult="60000" data-label="El Pegadito El Arrejuntao">El Pegadito <small>5D · 60.000x</small></button>
						</div>
					</div>

					<div class="sbp-builder-row">
						<div class="sbp-field">
							<label for="sbp-multi-numbers">Números a apostar (uno o varios separados por espacio o coma)</label>
							<input type="text" id="sbp-multi-numbers" placeholder="Ej. 25823  o varios: 25823, 14742, 09823" autocomplete="off" />
							<small class="sbp-field-hint">Si escribes 5 cifras (ej. <strong>25823</strong>), el sistema arma automáticamente Terminal (<strong>23</strong>), Triple (<strong>823</strong>), Arrimao (<strong>5823</strong>) y Pegadito (<strong>25823</strong>).</small>
						</div>
						<div class="sbp-field" data-zodiac-wrap>
							<label for="sbp-zodiac-select">Signo (para Triple Con Signo)</label>
							<select id="sbp-zodiac-select" class="sbp-zodiac-select">
								<option value="">Solo 3 cifras (estándar)</option>
								<?php foreach ( $zodiac_signs as $sign ) : ?>
									<option value="<?php echo esc_attr( $sign ); ?>"><?php echo esc_html( $sign ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="sbp-field">
							<label for="sbp-multi-stake">Monto por jugada ($ USD · Bs <?php echo esc_html( number_format( $exchange_rate_bs, 2, '.', ',' ) ); ?>/USD)</label>
							<input type="number" id="sbp-multi-stake" value="1" min="1" max="10000" step="0.5" />
						</div>
						<div class="sbp-field sbp-field--action">
							<button type="button" class="sbp-btn sbp-btn--primary sbp-btn--block" data-add-multi>
								+ Añadir al Ticket
							</button>
						</div>
					</div>

					<div class="sbp-quick-picks">
						<span>Monto por jugada:</span>
						<button type="button" class="sbp-chip" data-set-input="#sbp-multi-stake" data-val="1">$1 (Bs <?php echo esc_html( number_format( 1 * $exchange_rate_bs, 0 ) ); ?>)</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-multi-stake" data-val="2">$2 (Bs <?php echo esc_html( number_format( 2 * $exchange_rate_bs, 0 ) ); ?>)</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-multi-stake" data-val="5">$5</button>
						<button type="button" class="sbp-chip" data-set-input="#sbp-multi-stake" data-val="10">$10</button>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-digits="5" data-target="#sbp-multi-numbers">🎲 Aleatorio 5 cifras</button>
						<span class="sbp-live-calc-pill" data-multi-preview></span>
					</div>
				</div>

				<!-- PANEL B: ANIMALITO EL ARREJUNTAO (77 FIGURAS + RESUMEN DE COMPRA EN BS.) -->
				<div data-mode-panel="animalitos" hidden>
					<div class="sbp-quick-picks" style="margin-bottom:12px;">
						<span>Toca uno o varios animalitos (<strong data-animal-sel-count>0 seleccionados</strong>):</span>
						<button type="button" class="sbp-chip sbp-chip--accent" data-rnd-animal>🎲 +1 Aleatorio</button>
						<button type="button" class="sbp-chip" data-clear-animals>Limpiar</button>
						<input type="text" id="sbp-animal-search" class="sbp-animal-search-input" placeholder="🔍 Filtrar entre los 77..." />
					</div>

					<div class="sbp-animalitos-grid sbp-animalitos-grid--77 sbp-animalitos-grid--visual" data-animalitos-grid>
						<?php
						foreach ( $animalitos as $ani ) :
							$parts   = explode( ' - ', $ani, 2 );
							$ani_num = trim( (string) ( $parts[0] ?? '' ) );
							$ani_nom = trim( (string) ( $parts[1] ?? $ani ) );
							$ani_img = SBP_Lottery_CPT::get_animalito_image_url( $ani_num );
							?>
							<button
								type="button"
								class="sbp-ani-btn sbp-ani-btn--visual"
								data-pick-animal="<?php echo esc_attr( $ani ); ?>"
								data-ani-num="<?php echo esc_attr( $ani_num ); ?>"
								data-ani-name="<?php echo esc_attr( $ani_nom ); ?>"
								data-ani-img="<?php echo esc_attr( $ani_img ); ?>"
							>
								<img src="<?php echo esc_url( $ani_img ); ?>" alt="<?php echo esc_attr( $ani_nom ); ?>" width="36" height="36" loading="lazy" />
								<span class="sbp-ani-btn__meta">
									<strong>#<?php echo esc_html( $ani_num ); ?></strong>
									<small><?php echo esc_html( $ani_nom ); ?></small>
								</span>
							</button>
						<?php endforeach; ?>
					</div>

					<!-- Tarjeta Resumen de Compra (Estilo Oficial El Arrejuntao — Animalito ×40 en Bs.) -->
					<div class="sbp-ani-summary" data-ani-summary>
						<div class="sbp-ani-summary__title">⚡ Resumen de Compra</div>

						<div class="sbp-ani-summary__card">
							<div class="sbp-ani-summary__hero">
								<img
									src="<?php echo esc_url( SBP_Lottery_CPT::get_animalito_image_url( '43' ) ); ?>"
									alt="Mariposa"
									class="sbp-ani-summary__img"
									data-ani-sum-img
									width="72"
									height="72"
								/>
								<div class="sbp-ani-summary__info">
									<span class="sbp-ani-summary__kicker">EL ARREJUNTAO - ANIMALITO</span>
									<strong class="sbp-ani-summary__name" data-ani-sum-name>Selecciona un animalito</strong>
									<span class="sbp-ani-summary__num" data-ani-sum-num>#43 · Mariposa</span>
								</div>
							</div>

							<div class="sbp-ani-summary__meta-row">
								<span class="sbp-ani-summary__time">🕒 Sorteo: <strong data-ani-sum-time>23:00:00</strong></span>
								<span class="sbp-ani-summary__mult-badge">×40</span>
							</div>
						</div>

						<div class="sbp-ani-summary__amount-block">
							<label for="sbp-animal-stake-bs" class="sbp-ani-summary__label">MONTO A APOSTAR (BS.)</label>
							<div class="sbp-bs-stepper">
								<button type="button" class="sbp-bs-stepper__btn" data-bs-step="-10" aria-label="Restar 10 Bs.">−</button>
								<input type="number" id="sbp-animal-stake-bs" class="sbp-bs-stepper__input" value="50" min="20" max="5000" step="10" />
								<button type="button" class="sbp-bs-stepper__btn" data-bs-step="10" aria-label="Sumar 10 Bs.">+</button>
							</div>
							<div class="sbp-ani-summary__limits">Mín: Bs. 20.00 — Máx: Bs. 5000.00 (por animalito)</div>

							<div class="sbp-bs-presets" role="group" aria-label="Montos rápidos en Bolívares">
								<button type="button" class="sbp-bs-preset" data-bs-preset="20">20</button>
								<button type="button" class="sbp-bs-preset is-active" data-bs-preset="50">50</button>
								<button type="button" class="sbp-bs-preset" data-bs-preset="100">100</button>
								<button type="button" class="sbp-bs-preset" data-bs-preset="200">200</button>
							</div>

							<div class="sbp-ani-summary__stats">
								<div class="sbp-ani-stat-box">
									<span>MULTIPLICADOR</span>
									<strong>×40</strong>
								</div>
								<div class="sbp-ani-stat-box sbp-ani-stat-box--payout">
									<span>GANANCIA POTENCIAL</span>
									<strong data-ani-sum-payout>Bs. 2000.00</strong>
								</div>
							</div>
						</div>

						<div class="sbp-ani-summary__total-bar">
							<span>Total a debitar</span>
							<strong data-ani-sum-total>Bs. 50.00</strong>
						</div>

						<button type="button" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg" style="margin-top:12px;" data-add-animal>
							+ Añadir Animalito(s) al Ticket
						</button>
					</div>
				</div>
			</div>
			<?php endif; ?>

			<!-- Resultados Oficiales en Tiempo Real de El Arrejuntao (elarrejuntao.com / API Triple 7) -->
			<div class="sbp-results-box sbp-ar-results-shell" id="resultados-arrejuntao" data-arrejuntao-results-box data-ar-today="<?php echo esc_attr( $ar_today_iso ); ?>" data-ar-selected="<?php echo esc_attr( $ar_date_iso ); ?>">
				<div class="sbp-ar-toolbar">
					<div class="sbp-ar-toolbar__title-row">
						<h2 class="sbp-ar-toolbar__heading">Resultados</h2>
						<span class="sbp-ar-live-pill"><span class="sbp-ar-live-dot" aria-hidden="true"></span> EN VIVO</span>
						<span class="sbp-ar-toolbar__brand">El Arrejuntao · Lotería de Cojedes</span>
					</div>

					<div class="sbp-ar-search-wrap">
						<svg class="sbp-ar-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
						<input
							type="search"
							id="sbp-ar-search-input"
							class="sbp-ar-search-input"
							data-ar-search
							placeholder="Buscar número, animal o modalidad..."
							autocomplete="off"
							aria-label="Buscar número, animal o modalidad en los resultados de El Arrejuntao"
						/>
						<button type="button" class="sbp-ar-search-clear" data-ar-search-clear hidden aria-label="Limpiar búsqueda">&times;</button>
					</div>

					<div class="sbp-ar-presets" role="tablist" aria-label="Filtro rápido de fechas">
						<button type="button" class="sbp-ar-preset is-active" data-ar-preset="today" role="tab" aria-selected="true">Hoy</button>
						<button type="button" class="sbp-ar-preset" data-ar-preset="yesterday" role="tab" aria-selected="false">Ayer</button>
						<button type="button" class="sbp-ar-preset" data-ar-preset="week" role="tab" aria-selected="false">Esta semana</button>
						<button type="button" class="sbp-ar-preset" data-ar-preset="archive" role="tab" aria-selected="false">Anteriores</button>
					</div>

					<div class="sbp-ar-date-nav">
						<button type="button" class="sbp-ar-date-nav__arrow" data-ar-prev-day aria-label="Día anterior">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
						</button>
						<button type="button" class="sbp-ar-date-nav__center" data-ar-cal-toggle aria-expanded="false" aria-controls="sbp-ar-calendar-popover">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
							<span data-ar-date-label><?php echo esc_html( $ar_date_human ); ?></span>
						</button>
						<button type="button" class="sbp-ar-date-nav__arrow" data-ar-next-day disabled aria-label="Día siguiente">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
						</button>
					</div>

					<div class="sbp-ar-cal-popover" id="sbp-ar-calendar-popover" data-ar-calendar hidden>
						<div class="sbp-ar-cal__head">
							<button type="button" class="sbp-ar-cal__nav" data-ar-cal-prev-month aria-label="Mes anterior">&#8249;</button>
							<strong class="sbp-ar-cal__month" data-ar-cal-month-label>Diciembre 2026</strong>
							<button type="button" class="sbp-ar-cal__nav" data-ar-cal-next-month aria-label="Mes siguiente">&#8250;</button>
						</div>
						<div class="sbp-ar-cal__weekdays" aria-hidden="true">
							<span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span><span>Sá</span><span>Do</span>
						</div>
						<div class="sbp-ar-cal__grid" data-ar-cal-grid></div>
						<div class="sbp-ar-cal__foot">
							<button type="button" class="sbp-ar-cal__quick" data-ar-cal-jump="today">Ir a Hoy</button>
							<button type="button" class="sbp-ar-cal__quick" data-ar-cal-jump="yesterday">Ver Ayer</button>
							<button type="button" class="sbp-ar-cal__quick sbp-ar-cal__quick--close" data-ar-cal-close>Cerrar</button>
						</div>
					</div>
					<input type="hidden" id="sbp-arrejuntao-date" data-arrejuntao-date value="<?php echo esc_attr( $ar_date_iso ); ?>" />
				</div>

				<div class="sbp-ar-status-bar" data-ar-status-bar hidden></div>

				<div class="sbp-arrejuntao-board" data-arrejuntao-board>
					<?php foreach ( $official_results['slots'] as $slot ) : ?>
						<?php if ( ! empty( $slot['published'] ) ) : ?>
							<?php
							$search_blob = strtolower(
								implode(
									' ',
									array(
										'el arrejuntao',
										$slot['draw_time'] ?? '',
										$slot['draw_number'] ?? '',
										$slot['draw_date'] ?? $ar_date_iso,
										$slot['triple_a'] ?? '',
										$slot['triple_b'] ?? '',
										$slot['triple_signo']['number'] ?? '',
										$slot['triple_signo']['name'] ?? '',
										$slot['el_arrimao'] ?? '',
										$slot['el_pegadito'] ?? '',
										$slot['animalito']['number'] ?? '',
										$slot['animalito']['name'] ?? '',
									)
								)
							);
							?>
							<article class="sbp-ar-card" data-ar-search-text="<?php echo esc_attr( $search_blob ); ?>">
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
										<?php if ( ! empty( $slot['el_arrimao'] ) ) : ?>
											<div class="sbp-ar-stat">
												<span>El Arrimao</span>
												<strong class="sbp-ar-arrimao-val"><?php echo esc_html( $slot['el_arrimao'] ); ?></strong>
											</div>
											<div class="sbp-ar-stat">
												<span>El Pegadito</span>
												<strong class="sbp-ar-pegadito-val"><?php echo esc_html( $slot['el_pegadito'] ?: '-----' ); ?></strong>
											</div>
										<?php else : ?>
											<div class="sbp-ar-stat sbp-ar-stat--wide">
												<span>El Pegadito</span>
												<strong class="sbp-ar-pegadito-val"><?php echo esc_html( $slot['el_pegadito'] ?: '-----' ); ?></strong>
											</div>
										<?php endif; ?>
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
							<article class="sbp-ar-card sbp-ar-card--pending" data-ar-search-text="<?php echo esc_attr( strtolower( 'en espera ' . ( $slot['draw_time'] ?? '' ) . ' ' . $ar_date_iso ) ); ?>">
								<div class="sbp-ar-card__top">
									<strong>🕒 <?php echo esc_html( $slot['draw_time'] ); ?></strong>
									<span class="sbp-ar-pending-pill">En espera</span>
								</div>
								<div class="sbp-ar-pending-body">
									<p>Sorteo oficial pendiente de publicación en <strong>elarrejuntao.com</strong>.</p>
									<button type="button" class="sbp-ar-pending-cta" data-ar-preset-jump="yesterday">Ver resultados de ayer →</button>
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
				<div class="sbp-payer-extract-box">
					<div class="sbp-payer-extract-box__title">Datos y Envío de Factura Electrónica (Correo / WhatsApp)</div>
					<input type="text" id="sbp-payer-name" data-payer-name value="<?php echo esc_attr( (string) ( $payer_profile['full_name'] ?? '' ) ); ?>" placeholder="Nombre y Apellido" />
					<div class="sbp-payer-extract-box__row">
						<input type="text" id="sbp-payer-cedula" data-payer-cedula value="<?php echo esc_attr( (string) ( $payer_profile['cedula_rif'] ?? '' ) ); ?>" placeholder="C.I. / RIF (Ej. V-18.456.789)" />
						<select id="sbp-payer-method" data-payer-method aria-label="Método de pago">
							<?php
							$cur_pm = (string) ( $payer_profile['payment_method'] ?? 'Pago Móvil' );
							foreach ( array( 'Pago Móvil', 'Banco de Venezuela', 'Bancamiga' ) as $pm_opt ) :
								?>
								<option value="<?php echo esc_attr( $pm_opt ); ?>" <?php selected( $cur_pm, $pm_opt ); ?>><?php echo esc_html( $pm_opt ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="sbp-payer-extract-box__row">
						<input type="tel" id="sbp-payer-phone" data-payer-phone value="<?php echo esc_attr( (string) ( $payer_profile['phone'] ?? '' ) ); ?>" placeholder="WhatsApp (Ej. 0414-1234567)" />
						<select id="sbp-payer-delivery" data-payer-delivery aria-label="Envío de factura electrónica">
							<?php
							$cur_deliv = (string) ( $payer_profile['invoice_delivery'] ?? 'both' );
							?>
							<option value="both" <?php selected( $cur_deliv, 'both' ); ?>>📧 + 💬 Correo y WhatsApp</option>
							<option value="email" <?php selected( $cur_deliv, 'email' ); ?>>📧 Solo por Correo</option>
							<option value="whatsapp" <?php selected( $cur_deliv, 'whatsapp' ); ?>>💬 Solo por WhatsApp</option>
						</select>
					</div>
				</div>
				<button type="button" class="sbp-btn sbp-btn--green sbp-btn--block sbp-btn--lg" data-submit-cart disabled>
					Confirmar y Emitir Ticket
				</button>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" class="sbp-btn sbp-btn--primary sbp-btn--block sbp-btn--lg">
					Regístrate o Inicia Sesión (+18)
				</a>
			<?php endif; ?>
			<button type="button" class="sbp-btn sbp-btn--outline sbp-btn--block sbp-btn--sm" style="margin-top:10px;" data-open-invoice-sample="modelo_web">
				📄 Ver Modelo de Factura / Ticket
			</button>
			<p class="sbp-slip-legal">Solo mayores de 18 años. Producto único autorizado: El Arrejuntao (Lotería de Cojedes).</p>
		</aside>
		<?php endif; ?>
	</div>

	<!-- Modal de Factura Digital / Ticket de Venta Oficial (Imprimible / PDF) -->
	<div class="sbp-invoice-modal" data-sbp-invoice-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-invoice-modal-title">
		<div class="sbp-invoice-modal__backdrop" data-invoice-close></div>
		<div class="sbp-invoice-modal__dialog">
			<div class="sbp-invoice-modal__head">
				<div>
					<h3 id="sbp-invoice-modal-title" style="margin:0;font-size:1.05rem;">Factura Electrónica / Ticket de Venta</h3>
					<small style="color:var(--sbp-muted);">Canal Virtual + Operadora Servicios Integrados Triple 7, C.A.</small>
				</div>
				<button type="button" class="sbp-invoice-modal__close" data-invoice-close aria-label="Cerrar">&times;</button>
			</div>
			<div class="sbp-invoice-modal__tabs" data-invoice-model-tabs hidden>
				<button type="button" class="sbp-chip sbp-chip--accent" data-invoice-switch="modelo_web">Factura Electrónica (Canal Virtual)</button>
				<button type="button" class="sbp-chip" data-invoice-switch="modelo_3">Modelo 3 · Taquilla Propia</button>
				<button type="button" class="sbp-chip" data-invoice-switch="modelo_4">Modelo 4 · B2B Liquidación</button>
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
</section>
