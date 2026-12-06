<?php
/**
 * Template Name: Casino Online (Fase 2)
 * Lobby completo de Casino Online Sportsbet Parlay conectado a la Billetera Única:
 * - Cintillo de Últimos Ganadores
 * - Buscador, Filtros por Categoría y Favoritos
 * - Slots, Casino en Vivo, Rally de Giros (Torneos), Juegos de Crash y Nuevos
 * - Modal interactivo jugable en Modo Demo Gratis o Dinero Real (Billetera Única)
 */

declare(strict_types=1);

get_header();

$is_logged_in   = is_user_logged_in();
$wallet         = ( $is_logged_in && class_exists( 'SBP_Wallet' ) ) ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$wallet_avail   = $wallet ? (float) $wallet['balance_available'] : 0.0;
$rate_bs        = class_exists( 'SBP_Treasury_Admin' ) ? SBP_Treasury_Admin::get_exchange_rate() : 50.0;
$catalog        = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_catalog() : array();
$tournaments    = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_tournaments() : array();
$winners        = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_recent_winners( 14 ) : array();
$casino_reg_url = home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );
$casino_log_url = home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );

$slots_games = array_values( array_filter( $catalog, static fn( array $g ): bool => 'slots' === $g['section'] ) );
$live_games  = array_values( array_filter( $catalog, static fn( array $g ): bool => 'live' === $g['section'] ) );
$crash_games = array_values( array_filter( $catalog, static fn( array $g ): bool => 'crash' === $g['section'] ) );
$new_games   = array_values( array_filter( $catalog, static fn( array $g ): bool => ! empty( $g['is_new'] ) ) );

$render_card = static function ( array $g ): void {
	$search_str = strtolower( $g['title'] . ' ' . $g['provider'] . ' ' . $g['section'] . ' ' . $g['engine'] );
	?>
	<article
		class="sbp-cas-card"
		data-cas-card
		data-cas-slug="<?php echo esc_attr( (string) $g['slug'] ); ?>"
		data-cas-title="<?php echo esc_attr( (string) $g['title'] ); ?>"
		data-cas-engine="<?php echo esc_attr( (string) $g['engine'] ); ?>"
		data-cas-provider="<?php echo esc_attr( (string) $g['provider'] ); ?>"
		data-cas-rtp="<?php echo esc_attr( (string) $g['rtp'] ); ?>"
		data-cas-icon="<?php echo esc_attr( (string) $g['icon'] ); ?>"
		data-cas-section="<?php echo esc_attr( (string) $g['section'] ); ?>"
		data-cas-new="<?php echo ! empty( $g['is_new'] ) ? '1' : '0'; ?>"
		data-cas-search="<?php echo esc_attr( $search_str ); ?>"
	>
		<div class="sbp-cas-card__art" style="background: <?php echo esc_attr( (string) $g['grad'] ); ?>;">
			<div class="sbp-cas-card__top">
				<span class="sbp-cas-badge <?php echo 'EN VIVO' === $g['badge'] ? 'is-live' : ''; ?>">
					<?php echo 'EN VIVO' === $g['badge'] ? '● ' : ''; ?><?php echo esc_html( (string) $g['badge'] ); ?>
				</span>
				<button type="button" class="sbp-cas-fav" data-cas-fav="<?php echo esc_attr( (string) $g['slug'] ); ?>" aria-label="Guardar en favoritos" title="Favorito">☆</button>
			</div>
			<div class="sbp-cas-card__emblem" aria-hidden="true"><?php echo esc_html( (string) $g['icon'] ); ?></div>
			<div class="sbp-cas-card__rtp">RTP <?php echo esc_html( (string) $g['rtp'] ); ?></div>
			<div class="sbp-cas-card__overlay">
				<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--sm sbp-btn--block" data-cas-launch="real">▶ Jugar</button>
				<button type="button" class="sbp-btn sbp-btn--ghost sbp-btn--sm sbp-btn--block sbp-cas-demo-btn" data-cas-launch="demo">🎮 Demo Gratis</button>
			</div>
		</div>
		<div class="sbp-cas-card__meta">
			<strong class="sbp-cas-card__title"><?php echo esc_html( (string) $g['title'] ); ?></strong>
			<small class="sbp-cas-card__prov"><?php echo esc_html( (string) $g['provider'] ); ?></small>
		</div>
	</article>
	<?php
};
?>
<main class="sbp-main sbp-casino-page" data-sbp-casino-lobby data-rate="<?php echo esc_attr( (string) $rate_bs ); ?>" data-logged="<?php echo $is_logged_in ? '1' : '0'; ?>" data-balance="<?php echo esc_attr( (string) $wallet_avail ); ?>">
	<div class="sbp-container">
		<!-- 1. CINTILLO DE ÚLTIMOS GANADORES -->
		<section class="sbp-cas-winners" aria-label="Últimos ganadores del Casino">
			<div class="sbp-cas-winners__lbl">🏆 Últimos ganadores</div>
			<div class="sbp-cas-winners__track">
				<?php foreach ( $winners as $w ) : ?>
					<button type="button" class="sbp-cas-win-chip" data-cas-quick-open="<?php echo esc_attr( (string) $w['slug'] ); ?>">
						<span class="sbp-cas-win-chip__ico" aria-hidden="true"><?php echo esc_html( (string) $w['icon'] ); ?></span>
						<span class="sbp-cas-win-chip__info">
							<small><?php echo esc_html( (string) $w['player'] ); ?></small>
							<strong>Bs <?php echo esc_html( number_format( (float) $w['payout_bs'], 2, ',', '.' ) ); ?></strong>
							<em><?php echo esc_html( (string) $w['game'] ); ?></em>
						</span>
					</button>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- 2. ENCABEZADO DEL CASINO + BILLETERA / REGISTRO (+18) -->
		<section class="sbp-cas-hero">
			<div class="sbp-cas-hero__left">
				<span class="sbp-badge sbp-badge--magenta">CASINO ONLINE · BILLETERA ÚNICA · +18</span>
				<h1>Casino Sportsbet Parlay</h1>
				<p>Juega <strong>Slots, Ruleta en Vivo, Blackjack y Aviator Crash</strong> en modo <strong>Demo Gratis</strong> o con saldo real de tu <strong>Billetera Única</strong> (Pago Móvil BDV / Bancamiga).</p>
			</div>
			<div class="sbp-cas-hero__right">
				<?php if ( $is_logged_in ) : ?>
					<div class="sbp-cas-wallet-box">
						<span>Saldo disponible</span>
						<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( $wallet_avail, 2 ) ); ?> USD</strong>
						<small>≈ Bs. <?php echo esc_html( number_format( $wallet_avail * $rate_bs, 2, ',', '.' ) ); ?></small>
						<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" class="sbp-btn sbp-btn--green sbp-btn--sm sbp-btn--block" style="margin-top:8px;">+ Depositar Saldo</a>
					</div>
				<?php else : ?>
					<div class="sbp-cas-wallet-box">
						<span>¿Listo para ganar en real?</span>
						<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--cta-gold sbp-btn--sm sbp-btn--block" style="margin-top:6px;">✨ Crear Cuenta (+18)</a>
						<a href="<?php echo esc_url( $casino_log_url ); ?>" class="sbp-btn sbp-btn--outline sbp-btn--sm sbp-btn--block" style="margin-top:6px;">Iniciar Sesión</a>
					</div>
				<?php endif; ?>
			</div>
		</section>

		<!-- 3. BARRA DE BÚSQUEDA Y FILTROS DE CATEGORÍA -->
		<section class="sbp-cas-toolbar">
			<div class="sbp-cas-search">
				<span aria-hidden="true">🔍</span>
				<input type="search" data-cas-search-input placeholder="Buscar juego (Dulce Fortuna, Aviator, Ruleta, Blackjack...)" aria-label="Buscar juegos de casino" />
			</div>
			<div class="sbp-cas-cats" role="tablist" aria-label="Categorías de Casino">
				<button type="button" class="sbp-cas-cat is-active" data-cas-filter="all">Todos (<?php echo esc_html( (string) count( $catalog ) ); ?>)</button>
				<button type="button" class="sbp-cas-cat" data-cas-filter="slots">🎰 Slots</button>
				<button type="button" class="sbp-cas-cat" data-cas-filter="live">🎥 Casino en Vivo</button>
				<button type="button" class="sbp-cas-cat" data-cas-filter="crash">🚀 Juegos de Crash</button>
				<button type="button" class="sbp-cas-cat" data-cas-filter="new">✨ Nuevos</button>
				<button type="button" class="sbp-cas-cat" data-cas-filter="fav">⭐ Favoritos</button>
			</div>
		</section>

		<!-- 4. SECCIÓN SLOTS -->
		<section class="sbp-cas-section" data-cas-section-block="slots">
			<div class="sbp-cas-sec-head">
				<h2>🎰 Slots</h2>
				<button type="button" class="sbp-cas-all-btn" data-cas-filter-jump="slots">Todos →</button>
			</div>
			<div class="sbp-cas-grid">
				<?php foreach ( $slots_games as $g ) { $render_card( $g ); } ?>
			</div>
		</section>

		<!-- 5. SECCIÓN CASINO EN VIVO -->
		<section class="sbp-cas-section" data-cas-section-block="live">
			<div class="sbp-cas-sec-head">
				<h2>🎥 Casino en Vivo</h2>
				<button type="button" class="sbp-cas-all-btn" data-cas-filter-jump="live">Todos →</button>
			</div>
			<div class="sbp-cas-grid sbp-cas-grid--6">
				<?php foreach ( $live_games as $g ) { $render_card( $g ); } ?>
			</div>
		</section>

		<!-- 6. RALLY DE GIROS / TORNEOS ACTIVOS -->
		<section class="sbp-cas-section" data-cas-section-block="rally">
			<div class="sbp-cas-sec-head">
				<h2>🔥 Rally de Giros y Torneos</h2>
				<span class="sbp-cas-sec-sub">Premios diarios en Bolívares</span>
			</div>
			<div class="sbp-cas-rally-grid">
				<?php foreach ( $tournaments as $tr ) : ?>
					<article class="sbp-cas-rally-card">
						<div class="sbp-cas-rally-card__top">
							<span class="sbp-cas-rally-badge <?php echo 'En curso' === $tr['status'] ? 'is-live' : ''; ?>">
								<?php echo esc_html( (string) $tr['status'] ); ?>
							</span>
							<small><?php echo esc_html( (string) $tr['ends_label'] ); ?></small>
						</div>
						<div class="sbp-cas-rally-card__body">
							<div class="sbp-cas-rally-card__ico" style="background: <?php echo esc_attr( (string) $tr['grad'] ); ?>;" aria-hidden="true">
								<?php echo esc_html( (string) $tr['icon'] ); ?>
							</div>
							<div>
								<h3><?php echo esc_html( (string) $tr['title'] ); ?></h3>
								<div class="sbp-cas-rally-meta">Apuesta mínima: <strong>Bs <?php echo esc_html( number_format( (float) $tr['min_bs'], 2, ',', '.' ) ); ?></strong></div>
								<div class="sbp-cas-rally-meta">Fondo de premios: <strong class="sbp-text-green">Bs <?php echo esc_html( number_format( (float) $tr['prize_bs'], 2, ',', '.' ) ); ?></strong></div>
							</div>
						</div>
						<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--sm sbp-btn--block" data-cas-quick-open="<?php echo esc_attr( (string) $tr['game_slug'] ); ?>">
							Jugar Torneo →
						</button>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- 7. JUEGOS DE CRASH & INSTANTÁNEOS -->
		<section class="sbp-cas-section" data-cas-section-block="crash">
			<div class="sbp-cas-sec-head">
				<h2>🚀 Juegos de Crash e Instantáneos</h2>
				<button type="button" class="sbp-cas-all-btn" data-cas-filter-jump="crash">Todos →</button>
			</div>
			<div class="sbp-cas-grid sbp-cas-grid--6">
				<?php foreach ( $crash_games as $g ) { $render_card( $g ); } ?>
			</div>
		</section>

		<!-- 8. NUEVOS LANZAMIENTOS -->
		<section class="sbp-cas-section" data-cas-section-block="new">
			<div class="sbp-cas-sec-head">
				<h2>✨ Nuevos</h2>
				<button type="button" class="sbp-cas-all-btn" data-cas-filter-jump="new">Ver nuevos →</button>
			</div>
			<div class="sbp-cas-grid sbp-cas-grid--6">
				<?php foreach ( $new_games as $g ) { $render_card( $g ); } ?>
			</div>
		</section>

		<div class="sbp-cas-empty" data-cas-empty hidden>
			No encontramos juegos con ese filtro. <button type="button" class="sbp-auth-link-btn" data-cas-filter-jump="all">Ver todo el catálogo</button>
		</div>
	</div>

	<!-- PÍLDORA PROMOCIONAL INFERIOR (DESCARTABLE) -->
	<div class="sbp-cas-promo-dock" data-cas-promo-dock>
		<div class="sbp-cas-promo-dock__inner">
			<span class="sbp-cas-promo-dock__ico" aria-hidden="true">🎁</span>
			<div class="sbp-cas-promo-dock__txt">
				<strong>Bono de Bienvenida Casino (+18)</strong>
				<small>Recarga rápido con Pago Móvil · BDV (0102) · Bancamiga (0172)</small>
			</div>
			<a href="<?php echo esc_url( $is_logged_in ? home_url( '/mi-cuenta/' ) : $casino_reg_url ); ?>" class="sbp-btn sbp-btn--cta-gold sbp-btn--sm">
				<?php echo $is_logged_in ? 'Depositar' : 'Crear Cuenta (+18)'; ?>
			</a>
			<button type="button" class="sbp-cas-promo-dock__close" data-cas-promo-close aria-label="Cerrar aviso">&times;</button>
		</div>
	</div>

	<!-- MODAL INTERACTIVO DE JUEGO (MODO DEMO GRATIS + DINERO REAL BILLETERA ÚNICA) -->
	<div class="sbp-cas-modal" data-sbp-casino-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-cas-modal-title">
		<div class="sbp-cas-modal__backdrop" data-cas-modal-close></div>
		<div class="sbp-cas-modal__dialog">
			<div class="sbp-cas-modal__head">
				<div class="sbp-cas-modal__brand">
					<span class="sbp-cas-modal__ico" data-cas-m-ico>🎰</span>
					<div>
						<h2 id="sbp-cas-modal-title" data-cas-m-title>Juego de Casino</h2>
						<small data-cas-m-meta>Sportsbet Originals · RTP 96.5%</small>
					</div>
				</div>
				<div class="sbp-cas-modal__mode">
					<button type="button" class="sbp-cas-mode-btn is-active" data-cas-mode="demo">🎮 Demo Gratis</button>
					<button type="button" class="sbp-cas-mode-btn" data-cas-mode="real">💳 Dinero Real</button>
				</div>
				<button type="button" class="sbp-cas-modal__close" data-cas-modal-close aria-label="Cerrar juego">&times;</button>
			</div>

			<div class="sbp-cas-stage">
				<div class="sbp-cas-stage__balbar">
					<div>
						<span data-cas-bal-label>Saldo Demo Virtual</span>
						<strong data-cas-bal-val>$1,000.00</strong>
					</div>
					<div>
						<span>Último Premio</span>
						<strong class="sbp-text-green" data-cas-last-win>$0.00</strong>
					</div>
				</div>

				<!-- ESCENARIO DINÁMICO DEL MOTOR -->
				<div class="sbp-cas-board" data-cas-board></div>

				<!-- CONTROLES ESPECÍFICOS POR MOTOR (Crash / Ruleta / Dados) -->
				<div class="sbp-cas-engine-opts" data-cas-engine-opts hidden></div>

				<!-- RESULTADO Y HASH PROVABLY FAIR -->
				<div class="sbp-cas-result" data-cas-result>Elige tu apuesta y presiona <strong>Jugar</strong> para comenzar.</div>

				<!-- BARRA DE APUESTA -->
				<div class="sbp-cas-controls">
					<div class="sbp-cas-stakes">
						<span>Apuesta ($ USD):</span>
						<div class="sbp-cas-stake-pills">
							<button type="button" class="sbp-chip" data-cas-stake="0.50">$0.50</button>
							<button type="button" class="sbp-chip sbp-chip--accent" data-cas-stake="1.00">$1.00</button>
							<button type="button" class="sbp-chip" data-cas-stake="2.00">$2.00</button>
							<button type="button" class="sbp-chip" data-cas-stake="5.00">$5.00</button>
							<button type="button" class="sbp-chip" data-cas-stake="10.00">$10.00</button>
						</div>
						<small data-cas-stake-bs>≈ Bs. <?php echo esc_html( number_format( $rate_bs, 2, ',', '.' ) ); ?></small>
					</div>
					<button type="button" class="sbp-btn sbp-btn--cta-gold sbp-btn--lg sbp-cas-play-btn" data-cas-play-btn>
						▶ GIRAR / JUGAR
					</button>
				</div>

				<?php if ( ! $is_logged_in ) : ?>
					<div class="sbp-cas-auth-note" data-cas-auth-note hidden>
						Para jugar con dinero real necesitas tu cuenta única (+18).
						<a href="<?php echo esc_url( $casino_reg_url ); ?>" class="sbp-btn sbp-btn--primary sbp-btn--sm">Crear Cuenta (+18)</a>
						<a href="<?php echo esc_url( $casino_log_url ); ?>" class="sbp-btn sbp-btn--outline sbp-btn--sm">Entrar</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
