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
$plat_cfg       = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_platform_config() : array();
$plat_bi        = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_platform_bi_metrics() : array();
$admin_portal_u = home_url( '/administrativo/' );
$hero_img       = get_template_directory_uri() . '/assets/images/casino/hero-casino-vip.jpg';
$arrejuntao_logo = get_template_directory_uri() . '/assets/images/logo-el-arrejuntao.png';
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

	<!-- BARRA SUPERIOR MÓVIL / TABLET DEL CASINO (<= 980px) -->
	<div class="sbp-cvip-mbar">
		<button type="button" class="sbp-cvip-mbar__menu" data-cas-drawer-open aria-label="Abrir menú del Casino" aria-expanded="false">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
			<span>Menú Casino</span>
		</button>
		<div class="sbp-cvip-mbar__right">
			<span class="sbp-cvip-mbar__bal" data-sbp-wallet-balance>$<?php echo esc_html( number_format( $wallet_avail, 2 ) ); ?></span>
			<button type="button" class="sbp-cvip-mbar__dep" data-cas-filter-jump="recargas">+ Recargar</button>
		</div>
	</div>

	<!-- TIRA RÁPIDA HORIZONTAL MÓVIL / TABLET (1 FILA LIMPIA) -->
	<nav class="sbp-cvip-mstrip" aria-label="Accesos rápidos del Casino">
		<button type="button" class="sbp-cvip-mchip is-active" data-cas-filter="all">Lobby</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="slots">Slots</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="live">En Vivo</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="crash">Crash</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="arrejuntao" data-cas-ar-mode="combinadas">
			<img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="" class="sbp-ar-logo-mini" width="22" height="14" />
			El Arrejuntao
		</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="arrejuntao" data-cas-ar-mode="animalitos">Animalitos</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="arrejuntao" data-cas-ar-mode="resultados">Resultados</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="deportes">Parley</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="recargas">Recargas</button>
		<button type="button" class="sbp-cvip-mchip" data-cas-filter="plataforma">Plataforma</button>
	</nav>

	<div class="sbp-cvip-drawer-backdrop" data-cas-drawer-backdrop hidden></div>

	<div class="sbp-cvip-shell">
		<!-- BARRA LATERAL VERTICAL PREMIUM (EN MÓVIL SE DESPLIEGA COMO DRAWER) -->
		<aside class="sbp-cvip-side" data-cas-drawer aria-label="Navegación Casino y Juegos">
			<div class="sbp-cvip-side__mhead">
				<strong>Menú Casino VIP</strong>
				<button type="button" class="sbp-cvip-side__mclose" data-cas-drawer-close aria-label="Cerrar menú">&times;</button>
			</div>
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
					<span class="sbp-cvip-nav__arlogo">
						<img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao" width="32" height="20" loading="lazy" />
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

				<button type="button" class="sbp-cvip-nav" data-cas-filter="arrejuntao" data-cas-ar-mode="resultados">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Resultados Lotería</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="deportes">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Deportes · Parley</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="recargas">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Recargas</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>

				<button type="button" class="sbp-cvip-nav" data-cas-filter="plataforma">
					<span class="sbp-cvip-nav__ico">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
					</span>
					<span class="sbp-cvip-nav__txt">Plataforma &amp; Control</span>
					<span class="sbp-cvip-nav__chev"><?php echo $chev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>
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
						<button type="button" class="sbp-cvip-cta-glass" data-cas-filter-jump="recargas">Recargar Saldo</button>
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
					<div class="sbp-cvip-ar-head-brand">
						<span class="sbp-cvip-ar-logo-pill">
							<img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao Oficial" width="54" height="32" loading="lazy" />
						</span>
						<h2>El Arrejuntao · Lotería Oficial en el Casino</h2>
					</div>
					<div style="display:flex;gap:8px;flex-wrap:wrap;">
						<button type="button" class="sbp-cvip-sec__more" data-cas-ar-open="resultados">Resultados En Vivo</button>
						<button type="button" class="sbp-cvip-sec__more" data-cas-ar-open="combinadas">Abrir Taquilla Completa</button>
					</div>
				</div>
				<div class="sbp-cvip-ar-strip">
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--ani" data-cas-ar-open="animalitos">
						<div class="sbp-cvip-ar-card__top">
							<span class="sbp-cvip-ar-card__tag">77 ANIMALITOS · PAGA ×40</span>
							<span class="sbp-cvip-ar-card__logo"><img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao" width="44" height="26" loading="lazy" /></span>
						</div>
						<strong>Animalito El Arrejuntao</strong>
						<small>Grilla ilustrada multi-selección + Resumen de Compra en Bs.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--tri" data-cas-ar-open="combinadas">
						<div class="sbp-cvip-ar-card__top">
							<span class="sbp-cvip-ar-card__tag">MULTI-MODALIDAD · HASTA 6.000×</span>
							<span class="sbp-cvip-ar-card__logo"><img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao" width="44" height="26" loading="lazy" /></span>
						</div>
						<strong>Terminales, Triples y Arrimao</strong>
						<small>Combina varios números, horarios y Triple + Signo en un ticket.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
					<button type="button" class="sbp-cvip-ar-card sbp-cvip-ar-card--peg" data-cas-ar-open="completa9">
						<div class="sbp-cvip-ar-card__top">
							<span class="sbp-cvip-ar-card__tag">9 EN 1 · HASTA 60.000×</span>
							<span class="sbp-cvip-ar-card__logo"><img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao" width="44" height="26" loading="lazy" /></span>
						</div>
						<strong>El Pegadito · Jugada Completa</strong>
						<small>Ingresa 5 cifras y juega las 9 modalidades oficiales en 1 clic.</small>
						<span class="sbp-cvip-ar-card__go">Jugar aquí →</span>
					</button>
				</div>
			</section>

			<!-- PANEL INTERNO DE EL ARREJUNTAO (MISMA TAQUILLA, RESULTADOS EN VIVO, BILLETERA ÚNICA Y FACTURA ELECTRÓNICA) -->
			<section class="sbp-cvip-ar-panel" data-cas-section-block="arrejuntao" hidden>
				<div class="sbp-cvip-ar-panel__bar">
					<button type="button" class="sbp-cvip-cta-glass sbp-cvip-ar-back" data-cas-filter-jump="all">← Volver al Lobby Casino</button>
					<div class="sbp-cvip-ar-panel__title sbp-cvip-ar-panel__title--logo">
						<span class="sbp-cvip-ar-logo-pill sbp-cvip-ar-logo-pill--sm">
							<img src="<?php echo esc_url( $arrejuntao_logo ); ?>" alt="El Arrejuntao" width="42" height="24" loading="lazy" />
						</span>
						<div>
							<strong data-cas-ar-title>EL ARREJUNTAO</strong>
							<span data-cas-ar-subtitle>Taquilla Oficial Integrada · Billetera Única</span>
						</div>
					</div>
					<div class="sbp-cvip-ar-panel__actions">
						<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" data-cas-ar-to-taquilla hidden>Jugar El Arrejuntao →</button>
						<a class="sbp-cvip-sec__more" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">Ver en /loterias/ ↗</a>
					</div>
				</div>
				<div class="sbp-cvip-ar-panel__frame">
					<?php
					if ( defined( 'SBP_CORE_PATH' ) && file_exists( SBP_CORE_PATH . 'templates/lottery-taquilla.php' ) ) {
						include SBP_CORE_PATH . 'templates/lottery-taquilla.php';
					}
					?>
				</div>
			</section>

			<!-- PANEL INTERNO DE DEPORTES Y PARLEY (SPORTSBOOK + BETSLIP + MENTOR DE APUESTAS) -->
			<?php
			$sb_matches = array(
				array( 'id' => 'sb-1', 'sport' => 'futbol', 'league' => 'LaLiga', 'status' => 'live', 'time' => "74'", 'home' => 'FC Barcelona', 'away' => 'Real Madrid', 'score' => '1 - 2', 'o1' => 2.65, 'ox' => 3.25, 'o2' => 2.15, 'o1x' => 1.52, 'o12' => 1.28, 'ox2' => 1.38, 'ov' => 1.72, 'un' => 2.05, 'hot' => true ),
				array( 'id' => 'sb-2', 'sport' => 'futbol', 'league' => 'LaLiga', 'status' => 'upcoming', 'time' => 'Hoy 4:00 PM', 'home' => 'Sevilla FC', 'away' => 'Atlético de Madrid', 'score' => 'vs', 'o1' => 3.10, 'ox' => 3.20, 'o2' => 2.25, 'o1x' => 1.60, 'o12' => 1.32, 'ox2' => 1.34, 'ov' => 1.92, 'un' => 1.85, 'hot' => true ),
				array( 'id' => 'sb-3', 'sport' => 'futbol', 'league' => 'Premier League', 'status' => 'upcoming', 'time' => 'Hoy 5:30 PM', 'home' => 'Manchester City', 'away' => 'Arsenal', 'score' => 'vs', 'o1' => 2.05, 'ox' => 3.45, 'o2' => 3.35, 'o1x' => 1.30, 'o12' => 1.27, 'ox2' => 1.72, 'ov' => 1.78, 'un' => 1.98, 'hot' => true ),
				array( 'id' => 'sb-4', 'sport' => 'futbol', 'league' => 'Serie A', 'status' => 'upcoming', 'time' => 'Hoy 6:45 PM', 'home' => 'Inter de Milán', 'away' => 'Juventus', 'score' => 'vs', 'o1' => 1.85, 'ox' => 3.40, 'o2' => 4.20, 'o1x' => 1.22, 'o12' => 1.29, 'ox2' => 1.88, 'ov' => 1.88, 'un' => 1.90, 'hot' => false ),
				array( 'id' => 'sb-5', 'sport' => 'futbol', 'league' => 'Liga FUTVE', 'status' => 'upcoming', 'time' => 'Hoy 7:00 PM', 'home' => 'Deportivo Táchira', 'away' => 'Caracas FC', 'score' => 'vs', 'o1' => 1.95, 'ox' => 3.15, 'o2' => 3.70, 'o1x' => 1.26, 'o12' => 1.33, 'ox2' => 1.75, 'ov' => 2.05, 'un' => 1.74, 'hot' => true ),
				array( 'id' => 'sb-6', 'sport' => 'beisbol', 'league' => 'LVBP Venezuela', 'status' => 'live', 'time' => '7ma ▲', 'home' => 'Leones del Caracas', 'away' => 'Navegantes del Magallanes', 'score' => '5 - 4', 'o1' => 1.68, 'ox' => 0, 'o2' => 2.18, 'o1x' => 0, 'o12' => 0, 'ox2' => 0, 'ov' => 1.85, 'un' => 1.92, 'hot' => true ),
				array( 'id' => 'sb-7', 'sport' => 'beisbol', 'league' => 'MLB', 'status' => 'upcoming', 'time' => 'Hoy 7:10 PM', 'home' => 'New York Yankees', 'away' => 'Los Angeles Dodgers', 'score' => 'vs', 'o1' => 1.92, 'ox' => 0, 'o2' => 1.88, 'o1x' => 0, 'o12' => 0, 'ox2' => 0, 'ov' => 1.90, 'un' => 1.88, 'hot' => true ),
				array( 'id' => 'sb-8', 'sport' => 'baloncesto', 'league' => 'NBA', 'status' => 'upcoming', 'time' => 'Hoy 8:30 PM', 'home' => 'Boston Celtics', 'away' => 'Los Angeles Lakers', 'score' => 'vs', 'o1' => 1.55, 'ox' => 0, 'o2' => 2.45, 'o1x' => 0, 'o12' => 0, 'ox2' => 0, 'ov' => 1.88, 'un' => 1.90, 'hot' => true ),
				array( 'id' => 'sb-9', 'sport' => 'nfl', 'league' => 'NFL', 'status' => 'upcoming', 'time' => 'Hoy 9:20 PM', 'home' => 'Kansas City Chiefs', 'away' => 'Buffalo Bills', 'score' => 'vs', 'o1' => 1.78, 'ox' => 0, 'o2' => 2.04, 'o1x' => 0, 'o12' => 0, 'ox2' => 0, 'ov' => 1.91, 'un' => 1.87, 'hot' => true ),
				array( 'id' => 'sb-10', 'sport' => 'tenis', 'league' => 'ATP Tour', 'status' => 'upcoming', 'time' => 'Hoy 6:00 PM', 'home' => 'Carlos Alcaraz', 'away' => 'Jannik Sinner', 'score' => 'vs', 'o1' => 1.90, 'ox' => 0, 'o2' => 1.90, 'o1x' => 0, 'o12' => 0, 'ox2' => 0, 'ov' => 1.82, 'un' => 1.95, 'hot' => false ),
			);
			?>
			<section class="sbp-cvip-ar-panel" data-cas-section-block="deportes" hidden>
				<div class="sbp-cvip-ar-panel__bar">
					<button type="button" class="sbp-cvip-cta-glass sbp-cvip-ar-back" data-cas-filter-jump="all">← Volver al Lobby Casino</button>
					<div class="sbp-cvip-ar-panel__title">
						<strong>SPORTSBOOK · PARLEY EN VIVO</strong>
						<span>Cuotas Combinadas · Betslip y Mentor de Apuestas</span>
					</div>
					<a class="sbp-cvip-sec__more" href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Ver Pronósticos ↗</a>
				</div>

				<div class="sbp-sb-shell" data-sbp-casino-parley data-rate="<?php echo esc_attr( (string) $rate_bs ); ?>">
					<!-- COLUMNA PRINCIPAL: FILTROS + TABLA DE CUOTAS -->
					<div class="sbp-sb-main">
						<div class="sbp-sb-top-tabs">
							<button type="button" class="sbp-sb-tab is-active" data-sb-status="all">Todos los partidos</button>
							<button type="button" class="sbp-sb-tab" data-sb-status="live"><i class="sbp-cvip-dot"></i> En directo ahora</button>
							<button type="button" class="sbp-sb-tab" data-sb-status="upcoming">Próximos</button>
						</div>

						<div class="sbp-sb-sports-bar">
							<button type="button" class="sbp-sb-sport is-active" data-sb-sport="all">Todos</button>
							<button type="button" class="sbp-sb-sport" data-sb-sport="futbol">Fútbol</button>
							<button type="button" class="sbp-sb-sport" data-sb-sport="beisbol">Béisbol</button>
							<button type="button" class="sbp-sb-sport" data-sb-sport="baloncesto">Baloncesto</button>
							<button type="button" class="sbp-sb-sport" data-sb-sport="nfl">F. Americano</button>
							<button type="button" class="sbp-sb-sport" data-sb-sport="tenis">Tenis</button>
						</div>

						<div class="sbp-sb-board">
							<div class="sbp-sb-board__head">
								<span>Partidos · Las mejores cuotas</span>
								<div class="sbp-sb-cols-lbl">
									<span>Ganador (1 · X · 2)</span>
									<span>Doble Oportunidad</span>
									<span>Total (O / U)</span>
								</div>
							</div>

							<div class="sbp-sb-rows">
								<?php foreach ( $sb_matches as $m ) : ?>
									<?php $m_name = $m['home'] . ' vs ' . $m['away']; ?>
									<div class="sbp-sb-row" data-sb-row data-sb-sport="<?php echo esc_attr( $m['sport'] ); ?>" data-sb-status="<?php echo esc_attr( $m['status'] ); ?>">
										<div class="sbp-sb-match">
											<div class="sbp-sb-match__meta">
												<span class="sbp-sb-league"><?php echo esc_html( $m['league'] ); ?></span>
												<?php if ( 'live' === $m['status'] ) : ?>
													<span class="sbp-sb-live-tag"><i class="sbp-cvip-dot"></i> <?php echo esc_html( $m['time'] ); ?> · <?php echo esc_html( $m['score'] ); ?></span>
												<?php else : ?>
													<span class="sbp-sb-time"><?php echo esc_html( $m['time'] ); ?></span>
												<?php endif; ?>
												<?php if ( ! empty( $m['hot'] ) ) : ?>
													<span class="sbp-sb-hot">HOT</span>
												<?php endif; ?>
											</div>
											<div class="sbp-sb-teams">
												<strong><?php echo esc_html( $m['home'] ); ?></strong>
												<strong><?php echo esc_html( $m['away'] ); ?></strong>
											</div>
										</div>

										<div class="sbp-sb-odds-groups">
											<!-- Ganador 1 X 2 -->
											<div class="sbp-sb-odds-group">
												<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-1' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Ganador: <?php echo esc_attr( $m['home'] ); ?>" data-odd="<?php echo esc_attr( (string) $m['o1'] ); ?>">
													<small>1</small><strong><?php echo esc_html( number_format( (float) $m['o1'], 2 ) ); ?></strong>
												</button>
												<?php if ( $m['ox'] > 0 ) : ?>
													<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-x' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Empate (X)" data-odd="<?php echo esc_attr( (string) $m['ox'] ); ?>">
														<small>X</small><strong><?php echo esc_html( number_format( (float) $m['ox'], 2 ) ); ?></strong>
													</button>
												<?php else : ?>
													<span class="sbp-odd-empty">—</span>
												<?php endif; ?>
												<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-2' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Ganador: <?php echo esc_attr( $m['away'] ); ?>" data-odd="<?php echo esc_attr( (string) $m['o2'] ); ?>">
													<small>2</small><strong><?php echo esc_html( number_format( (float) $m['o2'], 2 ) ); ?></strong>
												</button>
											</div>

											<!-- Doble Oportunidad -->
											<div class="sbp-sb-odds-group sbp-sb-odds-group--dc">
												<?php if ( $m['o1x'] > 0 ) : ?>
													<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-1x' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Doble Oport.: 1X" data-odd="<?php echo esc_attr( (string) $m['o1x'] ); ?>">
														<small>1X</small><strong><?php echo esc_html( number_format( (float) $m['o1x'], 2 ) ); ?></strong>
													</button>
													<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-12' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Doble Oport.: 12" data-odd="<?php echo esc_attr( (string) $m['o12'] ); ?>">
														<small>12</small><strong><?php echo esc_html( number_format( (float) $m['o12'], 2 ) ); ?></strong>
													</button>
													<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-x2' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Doble Oport.: X2" data-odd="<?php echo esc_attr( (string) $m['ox2'] ); ?>">
														<small>X2</small><strong><?php echo esc_html( number_format( (float) $m['ox2'], 2 ) ); ?></strong>
													</button>
												<?php else : ?>
													<span class="sbp-odd-empty" style="grid-column:span 3;">Mercado Directo</span>
												<?php endif; ?>
											</div>

											<!-- Total Alta / Baja -->
											<div class="sbp-sb-odds-group sbp-sb-odds-group--ou">
												<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-ov' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Total: Alta (Over)" data-odd="<?php echo esc_attr( (string) $m['ov'] ); ?>">
													<small>O</small><strong><?php echo esc_html( number_format( (float) $m['ov'], 2 ) ); ?></strong>
												</button>
												<button type="button" class="sbp-odd-btn" data-sb-pick data-pick-id="<?php echo esc_attr( $m['id'] . '-un' ); ?>" data-match-id="<?php echo esc_attr( $m['id'] ); ?>" data-match="<?php echo esc_attr( $m_name ); ?>" data-market="Total: Baja (Under)" data-odd="<?php echo esc_attr( (string) $m['un'] ); ?>">
													<small>U</small><strong><?php echo esc_html( number_format( (float) $m['un'], 2 ) ); ?></strong>
												</button>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<!-- COLUMNA DERECHA: BETSLIP (CUPÓN DE PARLEY) + MENTOR DE APUESTAS -->
					<aside class="sbp-sb-slip">
						<div class="sbp-sb-slip__card">
							<div class="sbp-sb-slip__head">
								<strong>Betslip · Parley</strong>
								<span class="sbp-sb-slip__count" data-sb-count>0 logros</span>
							</div>

							<div class="sbp-sb-slip__body" data-sb-legs>
								<div class="sbp-sb-empty">
									<strong>Tu cupón está vacío</strong>
									<small>Selecciona cuotas de los partidos a la izquierda para armar tu Parley combinado.</small>
								</div>
							</div>

							<div class="sbp-sb-slip__calc">
								<div class="sbp-sb-calc-row">
									<span>Cuota Combinada:</span>
									<strong class="is-lime" data-sb-total-odd>0.00×</strong>
								</div>
								<label class="sbp-sb-stake-lbl">
									Monto a apostar ($ USD)
									<input type="number" min="0.50" max="10000" step="0.50" value="5.00" data-sb-stake />
								</label>
								<div class="sbp-sb-quick-stakes">
									<button type="button" data-sb-qstake="1">$1</button>
									<button type="button" data-sb-qstake="2">$2</button>
									<button type="button" data-sb-qstake="5" class="is-active">$5</button>
									<button type="button" data-sb-qstake="10">$10</button>
									<button type="button" data-sb-qstake="20">$20</button>
								</div>
								<div class="sbp-sb-calc-row sbp-sb-calc-row--win">
									<span>Ganancia Potencial:</span>
									<strong class="is-lime" data-sb-payout>$0.00 (Bs 0,00)</strong>
								</div>
								<div class="sbp-sb-slip__actions">
									<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" data-sb-reserve disabled>Generar Cupón Parley</button>
									<button type="button" class="sbp-cvip-sec__more" data-sb-clear style="width:100%;margin-top:6px;">Limpiar Cupón</button>
								</div>
								<div class="sbp-sb-feedback" data-sb-feedback hidden></div>
							</div>
						</div>

						<!-- MENTOR DE APUESTAS -->
						<div class="sbp-sb-mentor">
							<div class="sbp-sb-mentor__head">
								<strong>Mentor de Apuestas</strong>
								<small>Te sugiere un Parley listo según tu meta</small>
							</div>
							<div class="sbp-sb-mentor__ranges">
								<button type="button" class="is-active" data-sb-mentor-target="3">Meta ×3 – ×5 (2 logros)</button>
								<button type="button" data-sb-mentor-target="8">Meta ×6 – ×12 (3 logros)</button>
								<button type="button" data-sb-mentor-target="20">Meta ×15+ (4 logros)</button>
							</div>
							<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" data-sb-mentor-run>Mostrar oferta Parley</button>
						</div>
					</aside>
				</div>
			</section>

			<!-- PANEL INTERNO DE RECARGAS Y BILLETERA (MISMO ESTILO CASINO VIP, SIN BORRAR /mi-cuenta/) -->
			<section class="sbp-cvip-ar-panel" data-cas-section-block="recargas" hidden>
				<div class="sbp-cvip-ar-panel__bar">
					<button type="button" class="sbp-cvip-cta-glass sbp-cvip-ar-back" data-cas-filter-jump="all">← Volver al Lobby Casino</button>
					<div class="sbp-cvip-ar-panel__title">
						<strong>RECARGAS Y BILLETERA ÚNICA</strong>
						<span>Pago Móvil · Banco de Venezuela (0102) · Bancamiga (0172)</span>
					</div>
					<a class="sbp-cvip-sec__more" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">Ver en /mi-cuenta/ ↗</a>
				</div>
				<div class="sbp-cvip-ar-panel__frame sbp-cvip-embedded-wallet">
					<?php
					if ( defined( 'SBP_CORE_PATH' ) && file_exists( SBP_CORE_PATH . 'templates/account-dashboard.php' ) ) {
						include SBP_CORE_PATH . 'templates/account-dashboard.php';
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

			<!-- 7. ARQUITECTURA DE PLATAFORMA Y CONTROL INTEGRAL DEL CASINO (5 PILARES · 15 MÓDULOS) -->
			<section class="sbp-cvip-sec sbp-cvip-plat" data-cas-section-block="plataforma">
				<div class="sbp-cvip-ar-panel__bar sbp-cvip-plat__bar" data-cas-plat-solo-bar hidden>
					<button type="button" class="sbp-cvip-cta-glass sbp-cvip-ar-back" data-cas-filter-jump="all">← Volver al Lobby Casino</button>
					<div class="sbp-cvip-ar-panel__title">
						<strong>PLATAFORMA CASINO · ARQUITECTURA Y CONTROL</strong>
						<span>Núcleo, Contenido, Dinero, Crecimiento y Cumplimiento en vivo</span>
					</div>
					<div class="sbp-cvip-ar-panel__actions">
						<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" data-cas-plat-open="limites">Configurar Reglas</button>
						<a class="sbp-cvip-sec__more" href="<?php echo esc_url( $admin_portal_u ); ?>">Portal Admin ↗</a>
					</div>
				</div>

				<div class="sbp-cvip-sec__head">
					<div>
						<h2>Ecosistema &amp; Control de Plataforma Casino</h2>
						<span class="sbp-cvip-sec__sub">Núcleo, Contenido, Dinero, Crecimiento y Control en tiempo real</span>
					</div>
					<div style="display:flex;gap:8px;flex-wrap:wrap;">
						<button type="button" class="sbp-cvip-cta-lime sbp-cvip-cta-sm" style="width:auto;" data-cas-plat-open="limites">⚙ Configurar Reglas</button>
						<a class="sbp-cvip-sec__more" href="<?php echo esc_url( $admin_portal_u ); ?>">Portal Administrativo ↗</a>
					</div>
				</div>

				<!-- KPIs BI EN VIVO (GGR / NGR / RONDAS / JUGADORES) -->
				<div class="sbp-cvip-bi-strip">
					<div class="sbp-cvip-bi-kpi">
						<span>GGR Bruto</span>
						<strong class="is-lime">$<?php echo esc_html( number_format( (float) ( $plat_bi['ggr_usd'] ?? 0 ), 2 ) ); ?></strong>
						<small>Casino + Lotería</small>
					</div>
					<div class="sbp-cvip-bi-kpi">
						<span>NGR Neto Est.</span>
						<strong>$<?php echo esc_html( number_format( (float) ( $plat_bi['ngr_usd'] ?? 0 ), 2 ) ); ?></strong>
						<small>Margen operativo</small>
					</div>
					<div class="sbp-cvip-bi-kpi">
						<span>Rondas Casino</span>
						<strong><?php echo esc_html( number_format( (int) ( $plat_bi['rounds_count'] ?? 0 ) ) ); ?></strong>
						<small>RNG auditable</small>
					</div>
					<div class="sbp-cvip-bi-kpi">
						<span>Tickets Lotería</span>
						<strong><?php echo esc_html( number_format( (int) ( $plat_bi['lottery_tickets'] ?? 0 ) ) ); ?></strong>
						<small>El Arrejuntao</small>
					</div>
					<div class="sbp-cvip-bi-kpi">
						<span>Jugadores (+18)</span>
						<strong><?php echo esc_html( number_format( (int) ( $plat_bi['players_count'] ?? 0 ) ) ); ?></strong>
						<small>Cuentas activas</small>
					</div>
				</div>

				<div class="sbp-cvip-plat-matrix">
					<!-- PILAR 1: NÚCLEO -->
					<div class="sbp-cvip-plat-row">
						<div class="sbp-cvip-plat-pillar">
							<span class="sbp-cvip-plat-kicker">NÚCLEO</span>
							<h3>La columna vertebral</h3>
							<p>Cuentas, saldos y la sala en la que trabaja tu equipo.</p>
						</div>
						<div class="sbp-cvip-plat-cards">
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Cuentas de jugadores</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Un perfil único por jugador: historial, segmentos, límites diarios ($<span data-plat-val="daily_deposit_limit_usd"><?php echo esc_html( number_format( (float) ( $plat_cfg['daily_deposit_limit_usd'] ?? 500 ), 0 ) ); ?></span>), enfriamiento (<span data-plat-val="cooling_off_hours"><?php echo esc_html( (string) ( $plat_cfg['cooling_off_hours'] ?? 24 ) ); ?></span>h), autoexclusión y rastro completo de actividad.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="limites">Configurar límites</button>
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Ver clientes ↗</a>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Cartera</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Saldos en dinero real (USD / Bs.) y bonificaciones mantenidos separados; billetera única sin fisuras para Casino, El Arrejuntao y Deportes.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-filter-jump="recargas">Abrir Billetera</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Back office y roles</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Permisos granulares para soporte, finanzas y riesgo. Cada acción firmada, con marca temporal y exportable desde tu Portal Administrativo.</p>
								<div class="sbp-cvip-plat-card__foot">
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Portal Administrativo ↗</a>
								</div>
							</article>
						</div>
					</div>

					<!-- PILAR 2: CONTENIDO -->
					<div class="sbp-cvip-plat-row">
						<div class="sbp-cvip-plat-pillar">
							<span class="sbp-cvip-plat-kicker">CONTENIDO</span>
							<h3>Lo que ve el jugador</h3>
							<p>El vestíbulo, las cuotas y la parte frontal las controlas tú.</p>
						</div>
						<div class="sbp-cvip-plat-cards">
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Agregación de juegos</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Tragamonedas, casino en vivo, juegos crash, mini juegos y El Arrejuntao mediante integración unificada y control por proveedor.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-filter-jump="slots">Ver catálogo</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Sportsbook</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Cuotas previas al partido y en vivo, generador de Parley, Mentor de Apuestas, márgenes personalizados y límites por liga o mercado.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-filter-jump="deportes">Abrir Parley</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Constructor de sitios y CMS</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Lobbies, banners, páginas deportivas y contenido SEO editables sin necesidad de código, con control de apertura pública/privada.</p>
								<div class="sbp-cvip-plat-card__foot">
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( admin_url() ); ?>">Administrar CMS ↗</a>
								</div>
							</article>
						</div>
					</div>

					<!-- PILAR 3: DINERO -->
					<div class="sbp-cvip-plat-row">
						<div class="sbp-cvip-plat-pillar">
							<span class="sbp-cvip-plat-kicker">DINERO</span>
							<h3>Cobrar y sacar dinero</h3>
							<p>Por la parte por la que los jugadores te juzgan.</p>
						</div>
						<div class="sbp-cvip-plat-cards">
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Orquestación de pagos</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Enrutamiento de Pago Móvil (BDV 0102 y Bancamiga 0172), respaldo automático entre bancos y acreditación rápida con guía paso a paso.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-filter-jump="recargas">Ver Pago Móvil</button>
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Bancos ↗</a>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Cajero y pagos</h4>
									<span class="sbp-cvip-plat-badge is-cfg">REGLAS</span>
								</div>
								<p>Autoaprobación hasta $<span data-plat-val="auto_approve_payout_usd"><?php echo esc_html( number_format( (float) ( $plat_cfg['auto_approve_payout_usd'] ?? 100 ), 0 ) ); ?></span> con revisión manual por encima de $<span data-plat-val="manual_review_threshold_usd"><?php echo esc_html( number_format( (float) ( $plat_cfg['manual_review_threshold_usd'] ?? 250 ), 0 ) ); ?></span>, colas de pago y límites por agente.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="cajero">Editar umbrales</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Finanzas y conciliación</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Facturas electrónicas, comisiones Pago Móvil, movimientos bancarios y estados de cuenta por cliente exportables en PDF y CSV.</p>
								<div class="sbp-cvip-plat-card__foot">
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Ver conciliación ↗</a>
								</div>
							</article>
						</div>
					</div>

					<!-- PILAR 4: CRECIMIENTO -->
					<div class="sbp-cvip-plat-row">
						<div class="sbp-cvip-plat-pillar">
							<span class="sbp-cvip-plat-kicker">CRECIMIENTO</span>
							<h3>Recuperarlos</h3>
							<p>Adquisiciones, bonificaciones y las personas que te envían tráfico.</p>
						</div>
						<div class="sbp-cvip-plat-cards">
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Motor de bonificación</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Bienvenida (<span data-plat-val="welcome_bonus_pct"><?php echo esc_html( (string) ( $plat_cfg['welcome_bonus_pct'] ?? 100 ) ); ?></span>%), cashback (<span data-plat-val="cashback_pct"><?php echo esc_html( (string) ( $plat_cfg['cashback_pct'] ?? 10 ) ); ?></span>%), <span data-plat-val="free_spins_welcome"><?php echo esc_html( (string) ( $plat_cfg['free_spins_welcome'] ?? 50 ) ); ?></span> giros gratis y torneos Rally con rollover ×<span data-plat-val="bonus_rollover_x"><?php echo esc_html( (string) ( $plat_cfg['bonus_rollover_x'] ?? 15 ) ); ?></span>.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="bonos">Editar bonos</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>CRM y viajes</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Segmentación por frecuencia real de apuesta (Muy frecuente, Frecuente, Ocasional) con envío automático de facturas y avisos por Correo y WhatsApp.</p>
								<div class="sbp-cvip-plat-card__foot">
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Ver frecuencias ↗</a>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Afiliados y agentes</h4>
									<span class="sbp-cvip-plat-badge is-cfg">REGLAS</span>
								</div>
								<p>Árboles de agentes <strong style="text-transform:uppercase;color:#A3E635;" data-plat-val="agent_model"><?php echo esc_html( (string) ( $plat_cfg['agent_model'] ?? 'revshare' ) ); ?></strong> (<span data-plat-val="agent_revshare_pct"><?php echo esc_html( (string) ( $plat_cfg['agent_revshare_pct'] ?? 30 ) ); ?></span>% / $<span data-plat-val="agent_cpa_usd"><?php echo esc_html( number_format( (float) ( $plat_cfg['agent_cpa_usd'] ?? 15 ), 0 ) ); ?></span> CPA) hasta <span data-plat-val="agent_levels"><?php echo esc_html( (string) ( $plat_cfg['agent_levels'] ?? 3 ) ); ?></span> niveles para distribución en Latinoamérica.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="bonos">Configurar agentes</button>
								</div>
							</article>
						</div>
					</div>

					<!-- PILAR 5: CONTROL -->
					<div class="sbp-cvip-plat-row">
						<div class="sbp-cvip-plat-pillar">
							<span class="sbp-cvip-plat-kicker">CONTROL</span>
							<h3>Mantenerse alejado de los líos</h3>
							<p>Cumplimiento, fraude y los números detrás de ambos.</p>
						</div>
						<div class="sbp-cvip-plat-cards">
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>KYC y AML</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Verificación obligatoria +18 (Cédula / RIF), KYC en retiros desde $<span data-plat-val="kyc_required_payout_usd"><?php echo esc_html( number_format( (float) ( $plat_cfg['kyc_required_payout_usd'] ?? 100 ), 0 ) ); ?></span>, control de origen de fondos y pista de auditoría verificable.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="riesgo">Reglas KYC/AML</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Riesgo y fraude</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>Detección de múltiples cuentas, protección anti-abuso de bonos, límite de velocidad (<span data-plat-val="deposit_velocity_limit_hr"><?php echo esc_html( (string) ( $plat_cfg['deposit_velocity_limit_hr'] ?? 5 ) ); ?></span> dep./hora) y banderas de contracargo.</p>
								<div class="sbp-cvip-plat-card__foot">
									<button type="button" class="sbp-cvip-plat-act" data-cas-plat-open="riesgo">Reglas de riesgo</button>
								</div>
							</article>
							<article class="sbp-cvip-plat-card">
								<div class="sbp-cvip-plat-card__top">
									<h4>Informes y BI</h4>
									<span class="sbp-cvip-plat-badge is-live">ACTIVO</span>
								</div>
								<p>GGR y NGR por vertical (Casino y Lotería), volumen por cliente, frecuencia de apuesta, exportaciones PDF/CSV y API REST de lectura.</p>
								<div class="sbp-cvip-plat-card__foot">
									<a class="sbp-cvip-plat-link" href="<?php echo esc_url( $admin_portal_u ); ?>">Abrir Monitor BI ↗</a>
								</div>
							</article>
						</div>
					</div>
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

	<!-- MODAL CONFIGURADOR DE PLATAFORMA CASINO VIP (SOLO ADMIN) -->
	<div class="sbp-cas-modal" data-sbp-platform-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-plat-modal-title">
		<div class="sbp-cas-modal__backdrop" data-plat-modal-close></div>
		<div class="sbp-cas-modal__dialog sbp-plat-modal-dialog">
			<div class="sbp-cas-modal__head">
				<div>
					<h2 id="sbp-plat-modal-title" style="margin:0;font-size:1.05rem;color:#FFFFFF;">Configurador de Plataforma Casino VIP</h2>
					<small style="color:#B8AED2;">Reglas operativas con firma de auditoría en tiempo real</small>
				</div>
				<button type="button" class="sbp-cas-modal__close" data-plat-modal-close aria-label="Cerrar">&times;</button>
			</div>

			<div class="sbp-plat-modal__tabs">
				<button type="button" class="sbp-plat-tab is-active" data-plat-tab="limites">Límites &amp; Núcleo</button>
				<button type="button" class="sbp-plat-tab" data-plat-tab="cajero">Cajero &amp; Pagos</button>
				<button type="button" class="sbp-plat-tab" data-plat-tab="bonos">Bonos &amp; Agentes</button>
				<button type="button" class="sbp-plat-tab" data-plat-tab="riesgo">KYC, AML &amp; Riesgo</button>
				<button type="button" class="sbp-plat-tab" data-plat-tab="auditoria">Auditoría Firmada</button>
			</div>

			<form class="sbp-plat-form" data-sbp-platform-form>
				<div class="sbp-plat-pane" data-plat-pane="limites">
					<div class="sbp-plat-fields">
						<label>Límite diario de depósito por jugador ($ USD)<input type="number" step="10" min="10" name="daily_deposit_limit_usd" value="<?php echo esc_attr( (string) ( $plat_cfg['daily_deposit_limit_usd'] ?? 500 ) ); ?>" /></label>
						<label>Período de enfriamiento / cooling-off (horas)<input type="number" step="1" min="1" max="720" name="cooling_off_hours" value="<?php echo esc_attr( (string) ( $plat_cfg['cooling_off_hours'] ?? 24 ) ); ?>" /></label>
					</div>
					<label class="sbp-plat-check"><input type="checkbox" name="self_exclusion_enabled" value="1" <?php checked( ! empty( $plat_cfg['self_exclusion_enabled'] ) ); ?> /> Habilitar autoexclusión voluntaria (+18) desde Mi Cuenta</label>
				</div>

				<div class="sbp-plat-pane" data-plat-pane="cajero" hidden>
					<div class="sbp-plat-fields">
						<label>Autoaprobación de retiros hasta ($ USD)<input type="number" step="5" min="0" name="auto_approve_payout_usd" value="<?php echo esc_attr( (string) ( $plat_cfg['auto_approve_payout_usd'] ?? 100 ) ); ?>" /></label>
						<label>Revisión manual obligatoria desde ($ USD)<input type="number" step="10" min="10" name="manual_review_threshold_usd" value="<?php echo esc_attr( (string) ( $plat_cfg['manual_review_threshold_usd'] ?? 250 ) ); ?>" /></label>
					</div>
					<label class="sbp-plat-check"><input type="checkbox" name="payment_cascade_enabled" value="1" <?php checked( ! empty( $plat_cfg['payment_cascade_enabled'] ) ); ?> /> Cascada automática entre BDV (0102) y Bancamiga (0172) si falla un banco</label>
				</div>

				<div class="sbp-plat-pane" data-plat-pane="bonos" hidden>
					<div class="sbp-plat-fields">
						<label>Bono de Bienvenida (%)<input type="number" step="5" min="0" max="300" name="welcome_bonus_pct" value="<?php echo esc_attr( (string) ( $plat_cfg['welcome_bonus_pct'] ?? 100 ) ); ?>" /></label>
						<label>Rollover de Bonificación (×)<input type="number" step="1" min="1" max="60" name="bonus_rollover_x" value="<?php echo esc_attr( (string) ( $plat_cfg['bonus_rollover_x'] ?? 15 ) ); ?>" /></label>
						<label>Cashback Semanal (%)<input type="number" step="1" min="0" max="50" name="cashback_pct" value="<?php echo esc_attr( (string) ( $plat_cfg['cashback_pct'] ?? 10 ) ); ?>" /></label>
						<label>Giros Gratis de Bienvenida<input type="number" step="5" min="0" max="500" name="free_spins_welcome" value="<?php echo esc_attr( (string) ( $plat_cfg['free_spins_welcome'] ?? 50 ) ); ?>" /></label>
						<label>Modelo de Afiliados / Agentes
							<select name="agent_model">
								<option value="revshare" <?php selected( (string) ( $plat_cfg['agent_model'] ?? 'revshare' ), 'revshare' ); ?>>RevShare (% sobre NGR)</option>
								<option value="cpa" <?php selected( (string) ( $plat_cfg['agent_model'] ?? 'revshare' ), 'cpa' ); ?>>CPA (Pago fijo por jugador)</option>
								<option value="hibrido" <?php selected( (string) ( $plat_cfg['agent_model'] ?? 'revshare' ), 'hibrido' ); ?>>Híbrido (RevShare + CPA)</option>
							</select>
						</label>
						<label>Comisión RevShare Agentes (%)<input type="number" step="1" min="5" max="60" name="agent_revshare_pct" value="<?php echo esc_attr( (string) ( $plat_cfg['agent_revshare_pct'] ?? 30 ) ); ?>" /></label>
						<label>Bono CPA por jugador ($ USD)<input type="number" step="1" min="0" max="500" name="agent_cpa_usd" value="<?php echo esc_attr( (string) ( $plat_cfg['agent_cpa_usd'] ?? 15 ) ); ?>" /></label>
						<label>Niveles de Árbol de Agentes (1 – 5)<input type="number" step="1" min="1" max="5" name="agent_levels" value="<?php echo esc_attr( (string) ( $plat_cfg['agent_levels'] ?? 3 ) ); ?>" /></label>
					</div>
				</div>

				<div class="sbp-plat-pane" data-plat-pane="riesgo" hidden>
					<div class="sbp-plat-fields">
						<label>KYC documental obligatorio para retiros desde ($ USD)<input type="number" step="10" min="0" name="kyc_required_payout_usd" value="<?php echo esc_attr( (string) ( $plat_cfg['kyc_required_payout_usd'] ?? 100 ) ); ?>" /></label>
						<label>Límite de velocidad de depósitos por hora<input type="number" step="1" min="1" max="50" name="deposit_velocity_limit_hr" value="<?php echo esc_attr( (string) ( $plat_cfg['deposit_velocity_limit_hr'] ?? 5 ) ); ?>" /></label>
					</div>
					<label class="sbp-plat-check"><input type="checkbox" name="multi_account_block" value="1" <?php checked( ! empty( $plat_cfg['multi_account_block'] ) ); ?> /> Bloquear detección de múltiples cuentas / misma cédula o dispositivo</label>
					<label class="sbp-plat-check"><input type="checkbox" name="audit_trail_enabled" value="1" <?php checked( ! empty( $plat_cfg['audit_trail_enabled'] ) ); ?> /> Registrar pista de auditoría firmada para cada cambio operativo</label>
				</div>

				<div class="sbp-plat-pane" data-plat-pane="auditoria" hidden>
					<?php $audit_rows = class_exists( 'SBP_Casino_Engine' ) ? SBP_Casino_Engine::get_audit_log( 15 ) : array(); ?>
					<div class="sbp-audit-list">
						<?php if ( empty( $audit_rows ) ) : ?>
							<p style="margin:0;color:#9E93C0;font-size:0.82rem;">Guarda cualquier cambio en las pestañas anteriores para generar el primer registro firmado con SHA-256 y marca temporal.</p>
						<?php else : ?>
							<?php foreach ( $audit_rows as $ar ) : ?>
								<div class="sbp-audit-item">
									<div class="sbp-audit-item__top">
										<strong><?php echo esc_html( strtoupper( (string) ( $ar['action'] ?? '' ) ) ); ?></strong>
										<span><?php echo esc_html( (string) ( $ar['time'] ?? '' ) ); ?> · @<?php echo esc_html( (string) ( $ar['actor'] ?? 'admin' ) ); ?></span>
									</div>
									<p><?php echo esc_html( (string) ( $ar['detail'] ?? '' ) ); ?></p>
									<code>SHA256: <?php echo esc_html( (string) ( $ar['signature'] ?? '' ) ); ?></code>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>

				<div class="sbp-plat-feedback" data-plat-feedback hidden></div>

				<div class="sbp-plat-form__foot">
					<button type="button" class="sbp-cvip-cta-glass" data-plat-modal-close>Cerrar</button>
					<button type="submit" class="sbp-cvip-cta-lime" data-plat-save-btn>Guardar Reglas de Plataforma</button>
				</div>
			</form>
		</div>
	</div>
	<!-- BARRA INFERIOR APP MÓVIL DEL CASINO (<= 720px) -->
	<nav class="sbp-cvip-bnav" aria-label="Navegación inferior Casino">
		<button type="button" class="sbp-cvip-bnav__item is-active" data-cas-filter="all">
			<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
			<span>Lobby</span>
		</button>
		<button type="button" class="sbp-cvip-bnav__item" data-cas-filter="slots">
			<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="16" height="14" rx="2"/><line x1="7.3" y1="5" x2="7.3" y2="19"/><line x1="12.6" y1="5" x2="12.6" y2="19"/></svg>
			<span>Slots</span>
		</button>
		<button type="button" class="sbp-cvip-bnav__item" data-cas-filter="arrejuntao" data-cas-ar-mode="combinadas">
			<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="10" r="1.2"/><circle cx="12" cy="10" r="1.2"/><circle cx="16" cy="10" r="1.2"/><circle cx="8" cy="14" r="1.2"/><circle cx="12" cy="14" r="1.2"/><circle cx="16" cy="14" r="1.2"/></svg>
			<span>Lotería</span>
		</button>
		<button type="button" class="sbp-cvip-bnav__item" data-cas-filter="deportes">
			<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 14.83 4.24 4.24"/></svg>
			<span>Parley</span>
		</button>
		<button type="button" class="sbp-cvip-bnav__item" data-cas-filter="recargas">
			<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
			<span>Recargas</span>
		</button>
	</nav>
</main>
<?php
get_footer();
