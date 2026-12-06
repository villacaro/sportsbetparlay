<?php
/**
 * Template Name: Casino Online (Fase 2 — Diseño VIP estilo Stake / Betano + Sidebar Morado-Lima)
 * - Privado solo para Administradores mientras terminamos el Casino en línea.
 * - Portadas 3:4 ilustradas en estudio (cero emojis en tarjetas o menú).
 * - Menú lateral elegante con iconos SVG monocromáticos y botón activo degradado lima-morado.
 */

declare(strict_types=1);

get_header();

$is_admin_preview = is_user_logged_in() && current_user_can( 'manage_options' );
if ( ! $is_admin_preview ) :
	?>
	<main class="sbp-main">
		<div class="sbp-container" style="max-width:780px;padding-top:34px;padding-bottom:48px;">
			<section class="sbp-card" style="text-align:center;padding:38px 24px;">
				<span class="sbp-badge sbp-badge--magenta">PRÓXIMA APERTURA · FASE 2</span>
				<h1 style="margin:14px 0 10px;font-size:1.75rem;font-weight:900;">Casino Online en Configuración Final</h1>
				<p style="color:var(--sbp-muted);max-width:540px;margin:0 auto 22px;line-height:1.55;">
					Estamos afinando nuestro nuevo lobby de <strong>Slots, Ruleta en Vivo, Blackjack y Aviones Crash</strong> para ofrecerte una experiencia rápida, segura y conectada a tu Billetera Única.
				</p>
				<div style="display:flex;justify-content:center;flex-wrap:wrap;gap:10px;">
					<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" class="sbp-btn sbp-btn--primary">Ver Resultados El Arrejuntao</a>
					<a href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>" class="sbp-btn sbp-btn--outline">Ir a Deportes En Vivo</a>
				</div>
			</section>
		</div>
	</main>
	<?php
	get_footer();
	return;
endif;

$is_logged_in   = is_user_logged_in();
$wallet         = ( $is_logged_in && class_exists( 'SBP_Wallet' ) ) ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$wallet_avail   = $wallet ? (float) $wallet['balance_available'] : 0.0;
$rate_bs        = class_exists( 'SBP_Treasury_Admin' ) ? SBP_Treasury_Admin::get_exchange_rate() : 50.0;
$catalog        = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_catalog() : array();
$tournaments    = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_tournaments() : array();
$winners        = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_recent_winners( 12 ) : array();
$hero_img       = get_template_directory_uri() . '/assets/images/casino/hero-casino-vip.jpg';
$casino_reg_url = home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );
$casino_log_url = home_url( '/mi-cuenta/?redirect_to=' . rawurlencode( home_url( '/casino/' ) ) );

$slots_games = array_values( array_filter( $catalog, static fn( array $g ): bool => 'slots' === $g['section'] ) );
$live_games  = array_values( array_filter( $catalog, static fn( array $g ): bool => 'live' === $g['section'] ) );
$crash_games = array_values( array_filter( $catalog, static fn( array $g ): bool => 'crash' === $g['section'] ) );
$mini_games  = array_values( array_filter( $catalog, static fn( array $g ): bool => 'mini' === $g['section'] ) );
$new_games   = array_values( array_filter( $catalog, static fn( array $g ): bool => ! empty( $g['is_new'] ) ) );

$chev_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';

$render_poster = static function ( array $g ): void {
	$search_str = strtolower( $g['title'] . ' ' . $g['provider'] . ' ' . $g['section'] . ' ' . $g['engine'] );
	$img_url    = (string) ( $g['image'] ?? '' );
	$img_filter = (string) ( $g['img_filter'] ?? '' );
	$is_live    = ( 'EN VIVO' === (string) $g['badge'] );
	?>
	<article
		class="sbp-cvip-card"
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
		<div class="sbp-cvip-card__poster">
			<img
				src="<?php echo esc_url( $img_url ); ?>"
				alt="<?php echo esc_attr( (string) $g['title'] ); ?>"
				loading="lazy"
				<?php echo '' !== $img_filter ? 'style="filter:' . esc_attr( $img_filter ) . ';"' : ''; ?>
			/>
			<div class="sbp-cvip-card__scrim"></div>

			<div class="sbp-cvip-card__top">
				<span class="sbp-cvip-pill <?php echo $is_live ? 'is-live' : ''; ?>">
					<?php if ( $is_live ) : ?><i class="sbp-cvip-dot"></i><?php endif; ?>
					<?php echo esc_html( (string) $g['badge'] ); ?>
				</span>
				<button type="button" class="sbp-cvip-fav" data-cas-fav="<?php echo esc_attr( (string) $g['slug'] ); ?>" aria-label="Guardar en favoritos" title="Favorito">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
				</button>
			</div>

			<div class="sbp-cvip-card__hover">
				<button type="button" class="sbp-cvip-play-circle" data-cas-launch="real" aria-label="Jugar <?php echo esc_attr( (string) $g['title'] ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="7 4 20 12 7 20 7 4"/></svg>
				</button>
				<button type="button" class="sbp-cvip-demo-pill" data-cas-launch="demo">Probar Demo</button>
			</div>

			<div class="sbp-cvip-card__foot">
				<strong><?php echo esc_html( (string) $g['title'] ); ?></strong>
				<span><?php echo esc_html( (string) $g['provider'] ); ?> · <?php echo esc_html( (string) $g['rtp'] ); ?></span>
			</div>
		</div>
	</article>
	<?php
};
?>
<main class="sbp-cvip-wrap" data-sbp-casino-lobby data-rate="<?php echo esc_attr( (string) $rate_bs ); ?>" data-logged="<?php echo $is_logged_in ? '1' : '0'; ?>" data-balance="<?php echo esc_attr( (string) $wallet_avail ); ?>">
	<div class="sbp-cvip-admin-banner">
		<span>MODO DISEÑO PRIVADO (Solo visible para Administradores) · El botón de Lotería y Casino y este lobby están ocultos al público hasta que decidas lanzarlo.</span>
	</div>

	<div class="sbp-cvip-shell">
		<!-- BARRA LATERAL VERTICAL PREMIUM (MORADO PROFUNDO + VERDE LIMA ACTIVO + SVG MONOCROMÁTICOS) -->
		<aside class="sbp-cvip-side" aria-label="Navegación Casino y Juegos">
			<div class="sbp-cvip-side__group">
				<button type="button" class="sbp-cvip-nav is-active" data-cas-filter="all">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Lobby Casino</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="slots">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="16" height="14" rx="2"/><line x1="7.3" y1="5" x2="7.3" y2="19"/><line x1="12.6" y1="5" x2="12.6" y2="19"/><path d="M18 9h2a2 2 0 0 1 2 2v2"/><circle cx="22" cy="7" r="1.5"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Slots</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="live">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><line x1="12" y1="3" x2="12" y2="9"/><line x1="12" y1="15" x2="12" y2="21"/><line x1="3" y1="12" x2="9" y2="12"/><line x1="15" y1="12" x2="21" y2="12"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Casino en Vivo</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="crash">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Aviones / Crash</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="mini">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="4"/><line x1="6" y1="12" x2="10" y2="12"/><line x1="8" y1="10" x2="8" y2="14"/><circle cx="15.5" cy="11" r="1"/><circle cx="17.5" cy="13" r="1"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Mini Juegos</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="new">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Juego Premium</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="fav">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Mis Favoritos</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>
			</div>

			<div class="sbp-cvip-side__divider"></div>

			<div class="sbp-cvip-side__group">
				<button type="button" class="sbp-cvip-nav sbp-cvip-nav--arrejuntao" data-cas-filter="arrejuntao" data-cas-ar-mode="combinadas">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="10" r="1.2"/><circle cx="12" cy="10" r="1.2"/><circle cx="16" cy="10" r="1.2"/><circle cx="8" cy="14" r="1.2"/><circle cx="12" cy="14" r="1.2"/><circle cx="16" cy="14" r="1.2"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">El Arrejuntao</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="arrejuntao" data-cas-ar-mode="animalitos">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l3 4 4-1-1.5 4.5L21 13l-4 2 .5 4.5-4.5-2-4.5 2 .5-4.5-4-2 3.5-2.5L5 6l4 1 3-4z"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Animalitos (×40)</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="arrejuntao" data-cas-ar-mode="completa9">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><circle cx="7" cy="16" r="4"/><circle cx="17" cy="16" r="4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Triples y Pegadito</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<a class="sbp-cvip-nav" href="<?php echo esc_url( home_url( '/loterias/#resultados-arrejuntao' ) ); ?>">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Resultados Lotería</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>

				<a class="sbp-cvip-nav" href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Deportes</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>

				<a class="sbp-cvip-nav" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Recargas</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
			</div>

			<div class="sbp-cvip-side__ver">Sportsbet Casino v2.0</div>
		</aside>

		<!-- CONTENIDO PRINCIPAL DEL CASINO VIP -->
		<div class="sbp-cvip-main">
			<!-- 1. HERO BANNER CINEMATOGRÁFICO -->
			<section class="sbp-cvip-hero" data-cas-chrome style="background-image: url('<?php echo esc_url( $hero_img ); ?>');">
				<div class="sbp-cvip-hero__scrim"></div>
				<div class="sbp-cvip-hero__content">
					<span class="sbp-cvip-kicker">CASINO VIP · BILLETERA ÚNICA · +18</span>
					<h1>Juega en Grande con Pago Móvil Instantáneo</h1>
					<p>Slots de alta volatilidad, mesas de Ruleta y Blackjack en vivo, y Aviones Crash conectados en tiempo real a tu saldo de Sportsbet Parlay.</p>
					<div class="sbp-cvip-hero__actions">
						<button type="button" class="sbp-cvip-cta-lime" data-cas-quick-open="dulce-fortuna-1000">Jugar Ahora</button>
						<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" class="sbp-cvip-cta-glass">Recargar Saldo</a>
					</div>
				</div>
				<div class="sbp-cvip-hero__bal">
					<span>Saldo Disponible</span>
					<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( $wallet_avail, 2 ) ); ?> USD</strong>
					<small>≈ Bs. <?php echo esc_html( number_format( $wallet_avail * $rate_bs, 2, ',', '.' ) ); ?></small>
				</div>
			</section>

			<!-- 2. BUSCADOR ELEGANTE + ÚLTIMOS GANADORES -->
			<section class="sbp-cvip-topbar" data-cas-chrome>
				<div class="sbp-cvip-search">
					<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
					<input type="search" data-cas-search-input placeholder="Buscar juego o proveedor (Dulce Fortuna, Aviator, Ruleta...)" aria-label="Buscar juegos de casino" />
				</div>
				<div class="sbp-cvip-winners-strip" aria-label="Últimos ganadores">
					<span class="sbp-cvip-winners-tag"><i class="sbp-cvip-dot"></i> EN VIVO</span>
					<div class="sbp-cvip-winners-rail">
						<?php foreach ( $winners as $w ) : ?>
							<button type="button" class="sbp-cvip-win" data-cas-quick-open="<?php echo esc_attr( (string) $w['slug'] ); ?>">
								<small><?php echo esc_html( (string) $w['player'] ); ?></small>
								<strong>Bs <?php echo esc_html( number_format( (float) $w['payout_bs'], 2, ',', '.' ) ); ?></strong>
								<span><?php echo esc_html( (string) $w['game'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</section>

			<!-- 2B. ACCESO INTEGRADO EL ARREJUNTAO DENTRO DEL CASINO (SIN BORRAR /loterias/) -->
			<section class="sbp-cvip-sec" data-cas-section-block="arrejuntao-banner">
				<div class="sbp-cvip-sec__head">
					<h2>El Arrejuntao · Lotería Oficial en el Casino</h2>
					<button type="button" class="sbp-cvip-sec__more" data-cas-ar-open="combinadas">Abrir Taquilla Completa</button>
				</div>
				<div class="sbp-cvip-ar-strip">
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--ani" data-cas-ar-open="animalitos">
						<span class="sbp-cvip-ar-card__tag">77 ANIMALITOS · PAGA ×40</span>
						<strong>Animalito El Arrejuntao</strong>
						<small>Grilla ilustrada multi-selección + Resumen de Compra en Bs.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--tri" data-cas-ar-open="combinadas">
						<span class="sbp-cvip-ar-card__tag">MULTI-MODALIDAD · HASTA 6.000×</span>
						<strong>Terminales, Triples y Arrimao</strong>
						<small>Combina varios números, horarios y Triple + Signo en un ticket.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--peg" data-cas-ar-open="completa9">
						<span class="sbp-cvip-ar-card__tag">9 EN 1 · HASTA 60.000×</span>
						<strong>El Pegadito · Jugada Completa</strong>
						<small>Ingresa 5 cifras y juega las 9 modalidades oficiales en 1 clic.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
				</div>
			</section>

			<!-- PANEL INTERNO DE EL ARREJUNTAO (MISMA TAQUILLA, BILLETERA ÚNICA Y FACTURA ELECTRÓNICA) -->
			<section class="sbp-cvip-ar-panel" data-cas-section-block="arrejuntao" hidden>
				<div class="sbp-cvip-ar-panel__bar">
					<button type="button" class="sbp-cvip-cta-glass sbp-cvip-ar-back" data-cas-filter-jump="all">← Volver al Lobby Casino</button>
					<div class="sbp-cvip-ar-panel__title">
						<strong>EL ARREJUNTAO</strong>
						<span>Taquilla Oficial Integrada · Billetera Única</span>
					</div>
					<a class="sbp-cvip-sec__more" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Ver en /loterias/ ↗</a>
				</div>
				<div class="sbp-cvip-ar-panel__frame">
					<?php
					if ( defined( 'SBP_CORE_PATH' ) && file_exists( SBP_CORE_PATH . 'templates/lottery-taquilla.php' ) ) {
						include SBP_CORE_PATH . 'templates/lottery-taquilla.php';
					}
					?>
				</div>
			</section>

			<!-- 3. SLOTS (PORTADAS VERTICALES 3:4) -->
			<section class="sbp-cvip-sec" data-cas-section-block="slots">
				<div class="sbp-cvip-sec__head">
					<h2>Slots Destacados</h2>
					<button type="button" class="sbp-cvip-sec__more" data-cas-filter-jump="slots">Ver todos</button>
				</div>
				<div class="sbp-cvip-grid">
					<?php foreach ( $slots_games as $g ) { $render_poster( $g ); } ?>
				</div>
			</section>

			<!-- 4. CASINO EN VIVO -->
			<section class="sbp-cvip-sec" data-cas-section-block="live">
				<div class="sbp-cvip-sec__head">
					<h2>Casino en Vivo</h2>
					<button type="button" class="sbp-cvip-sec__more" data-cas-filter-jump="live">Ver mesas</button>
				</div>
				<div class="sbp-cvip-grid">
					<?php foreach ( $live_games as $g ) { $render_poster( $g ); } ?>
				</div>
			</section>

			<!-- 5. AVIONES / CRASH & MINI JUEGOS -->
			<section class="sbp-cvip-sec" data-cas-section-block="crash">
				<div class="sbp-cvip-sec__head">
					<h2>Aviones y Juegos Crash</h2>
					<button type="button" class="sbp-cvip-sec__more" data-cas-filter-jump="crash">Ver todos</button>
				</div>
				<div class="sbp-cvip-grid sbp-cvip-grid--3">
					<?php foreach ( $crash_games as $g ) { $render_poster( $g ); } ?>
				</div>
			</section>

			<section class="sbp-cvip-sec" data-cas-section-block="mini">
				<div class="sbp-cvip-sec__head">
					<h2>Mini Juegos Instantáneos</h2>
					<button type="button" class="sbp-cvip-sec__more" data-cas-filter-jump="mini">Ver todos</button>
				</div>
				<div class="sbp-cvip-grid sbp-cvip-grid--3">
					<?php foreach ( $mini_games as $g ) { $render_poster( $g ); } ?>
				</div>
			</section>

			<!-- 6. RALLY DE GIROS Y TORNEOS -->
			<section class="sbp-cvip-sec" data-cas-section-block="rally">
				<div class="sbp-cvip-sec__head">
					<h2>Torneos y Rally de Giros</h2>
					<span class="sbp-cvip-sec__sub">Premios diarios en Bolívares</span>
				</div>
				<div class="sbp-cvip-rally-grid">
					<?php foreach ( $tournaments as $tr ) : ?>
						<article class="sbp-cvip-rally">
							<div class="sbp-cvip-rally__top">
								<span class="sbp-cvip-pill <?php echo 'En curso' === $tr['status'] ? 'is-live' : ''; ?>"><?php echo esc_html( (string) $tr['status'] ); ?></span>
								<small><?php echo esc_html( (string) $tr['ends_label'] ); ?></small>
							</div>
							<h3><?php echo esc_html( (string) $tr['title'] ); ?></h3>
							<div class="sbp-cvip-rally__stats">
								<div><span>Apuesta mínima</span><strong>Bs <?php echo esc_html( number_format( (float) $tr['min_bs'], 2, ',', '.' ) ); ?></strong></div>
								<div><span>Fondo de premios</span><strong class="is-lime">Bs <?php echo esc_html( number_format( (float) $tr['prize_bs'], 2, ',', '.' ) ); ?></strong></div>
							</div>
							<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" data-cas-quick-open="<?php echo esc_attr( (string) $tr['game_slug'] ); ?>">Participar</button>
						</article>
					<?php endforeach; ?>
				</div>
			</section>

			<div class="sbp-cvip-empty" data-cas-empty hidden>
				No encontramos juegos con ese criterio. <button type="button" class="sbp-cvip-sec__more" data-cas-filter-jump="all">Mostrar todo el catálogo</button>
			</div>
		</div>
	</div>

	<!-- MODAL DE JUEGO (MODO DEMO GRATIS + DINERO REAL BILLETERA ÚNICA) -->
	<div class="sbp-cas-modal" data-sbp-casino-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-cas-modal-title">
		<div class="sbp-cas-modal__backdrop" data-cas-modal-close></div>
		<div class="sbp-cas-modal__dialog">
			<div class="sbp-cas-modal__head">
				<div class="sbp-cas-modal__brand">
					<span class="sbp-cas-modal__ico" data-cas-m-ico></span>
					<div>
						<h2 id="sbp-cas-modal-title" data-cas-m-title>Juego de Casino</h2>
						<small data-cas-m-meta>Sportsbet Originals · RTP 96.5%</small>
					</div>
				</div>
				<div class="sbp-cas-modal__mode">
					<button type="button" class="sbp-cas-mode-btn is-active" data-cas-mode="demo">Demo Gratis</button>
					<button type="button" class="sbp-cas-mode-btn" data-cas-mode="real">Dinero Real</button>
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

				<div class="sbp-cas-board" data-cas-board></div>
				<div class="sbp-cas-engine-opts" data-cas-engine-opts hidden></div>
				<div class="sbp-cas-result" data-cas-result>Selecciona tu apuesta y presiona <strong>Jugar</strong>.</div>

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
					<button type="button" class="sbp-cvip-cta-lime sbp-cas-play-btn" data-cas-play-btn>JUGAR</button>
				</div>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
