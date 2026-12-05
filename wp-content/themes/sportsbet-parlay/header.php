<?php
/**
 * Cabecera global de Sportsbet Parlay:
 * - Barra superior de deportes + indicador de partidos en vivo
 * - Marca, navegación principal y acceso a Billetera / Login
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$live_count = class_exists( 'SBP_Live_Feed' ) ? SBP_Live_Feed::count_live() : 0;
$wallet     = ( is_user_logged_in() && class_exists( 'SBP_Wallet' ) ) ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon.svg' ); ?>" />
	<link rel="shortcut icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon.svg' ); ?>" />
	<link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg' ); ?>" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php get_template_part( 'template-parts/live-ticker' ); ?>

<div class="sbp-topbar">
	<div class="sbp-container sbp-topbar__inner">
		<nav class="sbp-topbar__sports" aria-label="Deportes rápidos">
			<a href="<?php echo esc_url( home_url( '/noticias/futbol/' ) ); ?>">⚽ Fútbol</a>
			<a href="<?php echo esc_url( home_url( '/noticias/beisbol/' ) ); ?>">⚾ Béisbol</a>
			<a href="<?php echo esc_url( home_url( '/noticias/baloncesto/' ) ); ?>">🏀 Baloncesto</a>
			<a href="<?php echo esc_url( home_url( '/noticias/tenis/' ) ); ?>">🎾 Tenis</a>
			<a href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">🏎️ Fórmula 1</a>
			<a href="<?php echo esc_url( home_url( '/noticias/boxeo/' ) ); ?>">🥊 Combate</a>
			<a href="<?php echo esc_url( home_url( '/noticias/hipica/' ) ); ?>">🏇 Hípica</a>
			<a href="<?php echo esc_url( home_url( '/noticias/esports/' ) ); ?>">🎮 eSports</a>
			<a href="<?php echo esc_url( home_url( '/noticias/tecnologia/' ) ); ?>">💻 Tecnología</a>
			<a href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">
				<span class="sbp-live-dot" aria-hidden="true"></span>
				En Vivo (<?php echo esc_html( (string) $live_count ); ?>)
			</a>
		</nav>
		<div class="sbp-topbar__sports">
			<a href="<?php echo esc_url( home_url( '/juego-responsable/' ) ); ?>">+18 Juego Responsable</a>
		</div>
	</div>
</div>

<header class="sbp-header">
	<div class="sbp-container sbp-header__inner">
		<a class="sbp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Sportsbet Parlay">
			<img
				src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg' ); ?>"
				alt="Sportsbet Parlay"
				class="sbp-brand__logo"
				width="172"
				height="52"
			/>
		</a>

		<nav class="sbp-nav" aria-label="Menú principal">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="<?php echo is_front_page() ? 'is-active' : ''; ?>">Inicio</a>
			<a href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>" class="<?php echo ( is_home() || is_archive() || is_single() ) ? 'is-active' : ''; ?>">Noticias</a>
			<a href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>" class="<?php echo is_page( 'en-vivo' ) ? 'is-active' : ''; ?>">En Vivo</a>
			<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>" class="is-highlight <?php echo is_page( 'loterias' ) ? 'is-active' : ''; ?>">🎟️ Loterías</a>
			<a href="<?php echo esc_url( home_url( '/casino/' ) ); ?>" class="<?php echo is_page( 'casino' ) ? 'is-active' : ''; ?>">Casino <small>(Pronto)</small></a>
		</nav>

		<div class="sbp-header__actions">
			<?php if ( is_user_logged_in() && $wallet ) : ?>
				<a class="sbp-wallet-chip" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">
					<span>Saldo:</span>
					<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( (float) $wallet['balance_available'], 2 ) ); ?> <?php echo esc_html( $wallet['currency'] ); ?></strong>
				</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--green" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">Recargar</a>
			<?php else : ?>
				<a class="sbp-btn sbp-btn--sm sbp-btn--ghost" href="<?php echo esc_url( wp_login_url( home_url( '/mi-cuenta/' ) ) ); ?>">Entrar</a>
				<a class="sbp-btn sbp-btn--sm sbp-btn--primary" href="<?php echo esc_url( wp_registration_url() ); ?>">Registro +18</a>
			<?php endif; ?>

			<button type="button" class="sbp-menu-toggle" data-sbp-menu-toggle aria-label="Abrir menú" aria-expanded="false">☰</button>
		</div>
	</div>

	<nav class="sbp-mobile-nav" data-sbp-mobile-nav aria-label="Menú móvil">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Inicio</a>
		<a href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>">Noticias Deportivas</a>
		<a href="<?php echo esc_url( home_url( '/noticias/futbol/' ) ); ?>">⚽ Fútbol</a>
		<a href="<?php echo esc_url( home_url( '/noticias/beisbol/' ) ); ?>">⚾ Béisbol</a>
		<a href="<?php echo esc_url( home_url( '/noticias/tenis/' ) ); ?>">🎾 Tenis</a>
		<a href="<?php echo esc_url( home_url( '/noticias/formula-1/' ) ); ?>">🏎️ Fórmula 1</a>
		<a href="<?php echo esc_url( home_url( '/en-vivo/' ) ); ?>">🔴 Partidos en Vivo</a>
		<a href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">🎟️ Loterías y Apuestas</a>
		<a href="<?php echo esc_url( home_url( '/casino/' ) ); ?>">🎰 Casino Online (Fase 2)</a>
		<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">💳 Mi Cuenta y Billetera</a>
	</nav>
</header>
