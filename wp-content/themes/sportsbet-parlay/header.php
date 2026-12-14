<?php
/**
 * Cabecera global unificada de Sportsbet Parlay (Sin repeticiones):
 * - Cabezote superior de marcadores estilo ESPN
 * - Barra principal unificada con botón ☰ (Mega-Menú Diario AS de 2 paneles),
 *   navegación deportiva horizontal con Mega-Dropdown estilo ESPN al pasar el cursor,
 *   y accesos directos a En Vivo, Loterías (El Arrejuntao), Casino y Billetera.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$live_count = class_exists( 'SBP_Live_Feed' ) ? SBP_Live_Feed::count_live() : 0;
$wallet     = ( is_user_logged_in() && class_exists( 'SBP_Wallet' ) ) ? SBP_Wallet::get_wallet( get_current_user_id() ) : null;
$base_news  = home_url( '/noticias/' );
$base_live  = home_url( '/en-vivo/' );

$mega_menus = array(
	'futbol'     => array(
		'label'   => 'Fútbol',
		'url'     => $base_news . 'futbol/',
		'sidebar' => array(
			array( 'Portada', $base_news . 'futbol/' ),
			array( 'Resultados', $base_live . '?liga=laliga' ),
			array( 'Calendario', $base_live . '#calendario' ),
			array( 'Equipos', $base_news . 'futbol/?vista=equipos' ),
			array( 'Posiciones', $base_live . '#posiciones' ),
			array( 'Todos los torneos', $base_news . 'futbol/' ),
			array( 'Altas y bajas', $base_news . 'futbol/?liga=fichajes' ),
		),
		'leagues' => array(
			array( 'code' => 'LL', 'bg' => '#FF4B44', 'name' => 'LALIGA EA SPORTS', 'slug' => 'laliga' ),
			array( 'code' => 'VE', 'bg' => '#6D28D9', 'name' => 'PRIMERA DIVISIÓN DE VENEZUELA', 'slug' => 'futve' ),
			array( 'code' => 'PL', 'bg' => '#3B0764', 'name' => 'PREMIER LEAGUE', 'slug' => 'premier' ),
			array( 'code' => 'CL', 'bg' => '#B45309', 'name' => 'CONMEBOL LIBERTADORES', 'slug' => 'libertadores' ),
			array( 'code' => 'UCL', 'bg' => '#1D4ED8', 'name' => 'UEFA CHAMPIONS LEAGUE', 'slug' => 'champions' ),
			array( 'code' => 'MLS', 'bg' => '#DC2626', 'name' => 'MLS', 'slug' => 'mls' ),
			array( 'code' => 'BL', 'bg' => '#B91C1C', 'name' => 'BUNDESLIGA', 'slug' => 'bundesliga' ),
			array( 'code' => 'CON', 'bg' => '#0284C7', 'name' => 'ELIMINATORIAS CONMEBOL', 'slug' => 'eliminatorias' ),
			array( 'code' => 'SA', 'bg' => '#0369A1', 'name' => 'SERIE A', 'slug' => 'serie-a' ),
			array( 'code' => 'SUD', 'bg' => '#475569', 'name' => 'CONMEBOL SUDAMERICANA', 'slug' => 'sudamericana' ),
			array( 'code' => 'UEL', 'bg' => '#EA580C', 'name' => 'UEFA EUROPA LEAGUE', 'slug' => 'europa' ),
			array( 'code' => 'LPF', 'bg' => '#0EA5E9', 'name' => 'LIGA PROFESIONAL DE ARGENTINA', 'slug' => 'liga-argentina', 'custom_url' => $base_news . 'futbol-argentino/' ),
			array( 'code' => 'LMX', 'bg' => '#0F9D58', 'name' => 'LIGA MX (FÚTBOL MEXICANO)', 'slug' => 'liga-mx', 'custom_url' => $base_news . 'futbol-mexicano/' ),
			array( 'code' => 'BRA', 'bg' => '#CA8A04', 'name' => 'BRASILEIRÃO (FÚTBOL BRASILEÑO)', 'slug' => 'brasileirao', 'custom_url' => $base_news . 'futbol-brasileno/' ),
		),
	),
	'baloncesto' => array(
		'label'   => 'Básquetbol',
		'url'     => $base_news . 'baloncesto/',
		'sidebar' => array(
			array( 'Portada', $base_news . 'baloncesto/' ),
			array( 'Resultados', $base_live . '?liga=nba' ),
			array( 'Calendario', $base_live . '?liga=nba' ),
			array( 'Posiciones', $base_live . '#posiciones' ),
			array( 'Playoffs NBA', $base_news . 'baloncesto/?liga=nba' ),
		),
		'leagues' => array(
			array( 'code' => 'NBA', 'bg' => '#1D4ED8', 'name' => 'NBA TEMPORADA REGULAR', 'slug' => 'nba' ),
			array( 'code' => 'EUR', 'bg' => '#EA580C', 'name' => 'EUROLIGA', 'slug' => 'euroliga' ),
			array( 'code' => 'ACB', 'bg' => '#0F766E', 'name' => 'LIGA ENDESA ACB', 'slug' => 'acb' ),
			array( 'code' => 'SPB', 'bg' => '#7C3AED', 'name' => 'SPB VENEZUELA', 'slug' => 'spb' ),
			array( 'code' => 'FIB', 'bg' => '#0369A1', 'name' => 'SELECCIONES FIBA', 'slug' => 'fiba' ),
			array( 'code' => 'WNB', 'bg' => '#C2410C', 'name' => 'WNBA', 'slug' => 'wnba' ),
		),
	),
	'beisbol'    => array(
		'label'   => 'Béisbol',
		'url'     => $base_news . 'beisbol/',
		'sidebar' => array(
			array( 'Portada', $base_news . 'beisbol/' ),
			array( 'Resultados', $base_live . '?liga=mlb' ),
			array( 'Calendario', $base_live . '?liga=mlb' ),
			array( 'Posiciones', $base_live . '#posiciones' ),
			array( 'Venezolanos en MLB', $base_news . 'beisbol/' ),
		),
		'leagues' => array(
			array( 'code' => 'MLB', 'bg' => '#1E3A8A', 'name' => 'MLB GRANDES LIGAS', 'slug' => 'mlb' ),
			array( 'code' => 'LVB', 'bg' => '#B91C1C', 'name' => 'LVBP VENEZUELA', 'slug' => 'lvbp' ),
			array( 'code' => 'SDC', 'bg' => '#0F766E', 'name' => 'SERIE DEL CARIBE', 'slug' => 'serie-caribe' ),
			array( 'code' => 'LID', 'bg' => '#1D4ED8', 'name' => 'LIDOM DOMINICANA', 'slug' => 'lidom' ),
			array( 'code' => 'LMB', 'bg' => '#15803D', 'name' => 'LIGA MEXICANA (LMB)', 'slug' => 'lmb' ),
			array( 'code' => 'WBC', 'bg' => '#C81D77', 'name' => 'CLÁSICO MUNDIAL', 'slug' => 'wbc' ),
		),
	),
	'nfl'        => array(
		'label'   => 'F. Americano',
		'url'     => $base_news . 'futbol-americano/',
		'sidebar' => array(
			array( 'Portada NFL', $base_news . 'futbol-americano/' ),
			array( 'Resultados', $base_live ),
			array( 'Calendario', $base_live ),
			array( 'Super Bowl', $base_news . 'futbol-americano/' ),
		),
		'leagues' => array(
			array( 'code' => 'NFL', 'bg' => '#1E3A8A', 'name' => 'NFL TEMPORADA REGULAR', 'slug' => 'nfl' ),
			array( 'code' => 'SB', 'bg' => '#B45309', 'name' => 'SUPER BOWL', 'slug' => 'super-bowl' ),
			array( 'code' => 'NCA', 'bg' => '#0F766E', 'name' => 'NCAA COLLEGE FOOTBALL', 'slug' => 'ncaa' ),
			array( 'code' => 'PO', 'bg' => '#DC2626', 'name' => 'PLAYOFFS NFL', 'slug' => 'nfl-playoffs' ),
		),
	),
	'motor'      => array(
		'label'   => 'Motor',
		'url'     => $base_news . 'formula-1/',
		'sidebar' => array(
			array( 'Portada F1', $base_news . 'formula-1/' ),
			array( 'Calendario GP', $base_live ),
			array( 'Mundial Pilotos', $base_live . '#posiciones' ),
			array( 'MotoGP', $base_news . 'motogp/' ),
		),
		'leagues' => array(
			array( 'code' => 'F1', 'bg' => '#E11D48', 'name' => 'FÓRMULA 1 MUNDIAL FIA', 'slug' => 'f1' ),
			array( 'code' => 'MGP', 'bg' => '#111827', 'name' => 'MOTOGP', 'slug' => 'motogp', 'custom_url' => $base_news . 'motogp/' ),
			array( 'code' => 'NAS', 'bg' => '#CA8A04', 'name' => 'NASCAR CUP SERIES', 'slug' => 'nascar', 'custom_url' => $base_news . 'nascar-indycar/' ),
			array( 'code' => 'IND', 'bg' => '#0284C7', 'name' => 'INDYCAR SERIES', 'slug' => 'indycar', 'custom_url' => $base_news . 'nascar-indycar/' ),
		),
	),
	'tenis'      => array(
		'label'   => 'Tenis',
		'url'     => $base_news . 'tenis/',
		'sidebar' => array(
			array( 'Portada Tenis', $base_news . 'tenis/' ),
			array( 'Ranking ATP', $base_live . '#posiciones' ),
			array( 'Ranking WTA', $base_news . 'tenis/' ),
			array( 'Grand Slam', $base_news . 'tenis/' ),
		),
		'leagues' => array(
			array( 'code' => 'ATP', 'bg' => '#1D4ED8', 'name' => 'ATP TOUR', 'slug' => 'atp' ),
			array( 'code' => 'WTA', 'bg' => '#9333EA', 'name' => 'WTA TOUR', 'slug' => 'wta' ),
			array( 'code' => 'GS', 'bg' => '#15803D', 'name' => 'GRAND SLAM', 'slug' => 'grand-slam' ),
			array( 'code' => 'DAV', 'bg' => '#0F766E', 'name' => 'COPA DAVIS', 'slug' => 'copa-davis' ),
		),
	),
	'combate'    => array(
		'label'   => 'Combate',
		'url'     => $base_news . 'boxeo/',
		'sidebar' => array(
			array( 'Boxeo Mundial', $base_news . 'boxeo/' ),
			array( 'UFC / MMA', $base_news . 'mma-ufc/' ),
			array( 'Carteleras', $base_news . 'boxeo/' ),
			array( 'Rankings', $base_news . 'mma-ufc/' ),
		),
		'leagues' => array(
			array( 'code' => 'BOX', 'bg' => '#B91C1C', 'name' => 'BOXEO CAMPEONATO MUNDIAL', 'slug' => 'boxeo', 'custom_url' => $base_news . 'boxeo/' ),
			array( 'code' => 'UFC', 'bg' => '#111827', 'name' => 'UFC / ARTES MARCIALES MIXTAS', 'slug' => 'mma-ufc', 'custom_url' => $base_news . 'mma-ufc/' ),
		),
	),
	'mas'        => array(
		'label'   => 'Más Deportes',
		'url'     => $base_news,
		'sidebar' => array(
			array( 'Todas las Noticias', $base_news ),
			array( 'Pronósticos Parley', home_url( '/pronosticos-parley/' ) ),
			array( 'Resultados En Vivo', $base_live ),
			array( 'Cabina Comentaristas', $base_live ),
			array( 'Tecnología', $base_news . 'tecnologia/' ),
			array( 'Juego Responsable +18', home_url( '/juego-responsable/' ) ),
		),
		'leagues' => array(
			array( 'code' => 'CIC', 'bg' => '#CA8A04', 'name' => 'CICLISMO · TOUR / GIRO / VUELTA', 'slug' => 'ciclismo', 'custom_url' => $base_news . 'ciclismo/' ),
			array( 'code' => 'HIP', 'bg' => '#7C2D12', 'name' => 'HÍPICA · DERBY Y CLÁSICO DEL CARIBE', 'slug' => 'hipica', 'custom_url' => $base_news . 'hipica/' ),
			array( 'code' => 'GLF', 'bg' => '#15803D', 'name' => 'GOLF · PGA TOUR Y MAJORS', 'slug' => 'golf', 'custom_url' => $base_news . 'golf/' ),
			array( 'code' => 'VOL', 'bg' => '#0284C7', 'name' => 'VOLEIBOL INTERNACIONAL', 'slug' => 'voleibol', 'custom_url' => $base_news . 'voleibol/' ),
			array( 'code' => 'ATL', 'bg' => '#B91C1C', 'name' => 'ATLETISMO Y JJ.OO.', 'slug' => 'atletismo', 'custom_url' => $base_news . 'atletismo/' ),
			array( 'code' => 'ESP', 'bg' => '#7C3AED', 'name' => 'ESPORTS · LOL, CS2 Y EA FC', 'slug' => 'esports', 'custom_url' => $base_news . 'esports/' ),
			array( 'code' => 'TEC', 'bg' => '#0F172A', 'name' => 'TECNOLOGÍA · IA Y GADGETS', 'slug' => 'tecnologia', 'custom_url' => $base_news . 'tecnologia/' ),
		),
	),
);
?>
<!doctype html>
<html <?php language_attributes(); ?> data-sbp-theme="light">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<script>(function(){try{var t=localStorage.getItem('sbp_theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-sbp-theme',t);}}catch(e){}})();</script>
	<link rel="icon" href="<?php echo esc_url( home_url( '/favicon.ico?v=20261206' ) ); ?>" sizes="48x48" />
	<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon-192x192.png?v=20261206' ); ?>" />
	<link rel="icon" type="image/png" sizes="96x96" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon-96x96.png?v=20261206' ); ?>" />
	<link rel="icon" type="image/png" sizes="48x48" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon-48x48.png?v=20261206' ); ?>" />
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/favicon-180x180.png?v=20261206' ); ?>" />
	<link rel="manifest" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/site.webmanifest?v=20261206' ); ?>" />
	<meta name="theme-color" content="#260736" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
if ( current_user_can( 'manage_options' ) && class_exists( 'SBP_Social_Autoposter' ) ) :
	$sbp_social_status = SBP_Social_Autoposter::get_status_payload();
	$sbp_auto_on       = ! empty( $sbp_social_status['active'] );
	?>
	<div class="sbp-admin-social-bar" role="region" aria-label="Control de Auto-Publicación en Redes">
		<div class="sbp-container sbp-admin-social-bar__inner">
			<div class="sbp-admin-social-bar__left">
				<span class="sbp-admin-social-bar__badge">ADMIN</span>
				<span class="sbp-admin-social-bar__info">
					Redes: <strong><?php echo esc_html( (string) $sbp_social_status['x_account'] ); ?></strong>
					· X hoy: <strong><?php echo esc_html( (string) $sbp_social_status['today_x'] ); ?>/<?php echo esc_html( (string) $sbp_social_status['limit_x'] ); ?></strong>
					· IG hoy: <strong><?php echo esc_html( (string) $sbp_social_status['today_ig'] ); ?>/<?php echo esc_html( (string) $sbp_social_status['limit_ig'] ); ?></strong>
				</span>
			</div>
			<div class="sbp-admin-social-bar__right">
				<a class="sbp-admin-social-bar__cfg" href="<?php echo esc_url( home_url( '/administrativo/' ) ); ?>" rel="nofollow">
					🏦 Portal Administrativo
				</a>
				<a class="sbp-admin-social-bar__cfg" href="<?php echo esc_url( admin_url( 'options-general.php?page=sbp-matchday-videos' ) ); ?>" rel="nofollow">
					🎬 Videos Portada
				</a>
				<?php if ( class_exists( 'SBP_SEO_Guardian' ) ) :
					$seo_rep = SBP_SEO_Guardian::get_last_report();
					$seo_ok  = 'ok' === (string) ( $seo_rep['overall'] ?? 'ok' );
					$seo_lbl = $seo_ok
						? sprintf( '🛡️ SEO: OK (%d/%d)', (int) ( $seo_rep['ok_count'] ?? 0 ), (int) ( $seo_rep['total'] ?? 0 ) )
						: sprintf( '⚠️ SEO: %d alerta(s)', (int) ( ( $seo_rep['critical_count'] ?? 0 ) + ( $seo_rep['warn_count'] ?? 0 ) ) );
					?>
					<a class="sbp-admin-social-bar__cfg" href="<?php echo esc_url( admin_url( 'options-general.php?page=sbp-seo-guardian' ) ); ?>" rel="nofollow">
						<?php echo esc_html( $seo_lbl ); ?>
					</a>
				<?php endif; ?>
				<a class="sbp-admin-social-bar__cfg" href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-social-autoposter' ) ); ?>" rel="nofollow">
					Configurar X / IG
				</a>
				<button
					type="button"
					class="sbp-autopub-toggle <?php echo $sbp_auto_on ? 'is-active' : ''; ?>"
					data-sbp-autopub-toggle
					aria-pressed="<?php echo $sbp_auto_on ? 'true' : 'false'; ?>"
				>
					<span class="sbp-autopub-toggle__icon" aria-hidden="true"></span>
					<span class="sbp-autopub-toggle__label"><?php echo $sbp_auto_on ? 'Auto-Publicar: ACTIVO' : 'Auto-Publicar: PAUSADO'; ?></span>
				</button>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php get_template_part( 'template-parts/live-ticker' ); ?>

<header class="sbp-header" data-sbp-header>
	<div class="sbp-container sbp-header__inner">
		<div class="sbp-header__left">
			<button
				type="button"
				class="sbp-drawer-trigger"
				data-sbp-drawer-open
				aria-label="Abrir menú de categorías"
				aria-expanded="false"
				title="Todas las categorías y ligas"
			>
				<span class="sbp-hamburger-lines" aria-hidden="true"><span></span><span></span><span></span></span>
			</button>

			<a class="sbp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Sportsbet Parlay">
				<img
					src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-sportsbet-official.jpg' ); ?>"
					alt="Sportsbet Parlay"
					class="sbp-brand__logo"
					width="156"
					height="46"
				/>
			</a>
		</div>

		<!-- Menú Horizontal Deportivo Único con Mega-Dropdown estilo ESPN (cero repeticiones) -->
		<nav class="sbp-mega-nav" aria-label="Deportes y competiciones">
			<?php foreach ( $mega_menus as $m_key => $m_data ) : ?>
				<div class="sbp-mega-item" data-mega-item>
					<a class="sbp-mega-item__link" href="<?php echo esc_url( $m_data['url'] ); ?>">
						<?php echo esc_html( $m_data['label'] ); ?>
					</a>

					<div class="sbp-mega-drop" role="region" aria-label="Submenú <?php echo esc_attr( $m_data['label'] ); ?>">
						<div class="sbp-mega-drop__caret" aria-hidden="true"></div>
						<div class="sbp-mega-drop__inner">
							<div class="sbp-mega-drop__sidebar">
								<?php foreach ( $m_data['sidebar'] as $s_link ) :
									$is_param = false !== strpos( (string) $s_link[1], '?' );
									?>
									<a href="<?php echo esc_url( $s_link[1] ); ?>"<?php echo $is_param ? ' rel="nofollow"' : ''; ?>><?php echo esc_html( $s_link[0] ); ?></a>
								<?php endforeach; ?>
							</div>
							<div class="sbp-mega-drop__comp">
								<div class="sbp-mega-drop__comp-title">Competiciones</div>
								<div class="sbp-mega-drop__grid">
									<?php foreach ( $m_data['leagues'] as $lg ) :
										$lg_url    = ! empty( $lg['custom_url'] ) ? $lg['custom_url'] : $m_data['url'] . '?liga=' . $lg['slug'];
										$lg_param  = false !== strpos( (string) $lg_url, '?' );
										$lg_rel    = $lg_param ? ' rel="nofollow"' : '';
										?>
										<div class="sbp-mega-league">
											<a class="sbp-mega-league__badge" href="<?php echo esc_url( $lg_url ); ?>"<?php echo $lg_rel; ?> style="background: <?php echo esc_attr( $lg['bg'] ); ?>;">
												<?php echo esc_html( $lg['code'] ); ?>
											</a>
											<div class="sbp-mega-league__info">
												<a class="sbp-mega-league__name" href="<?php echo esc_url( $lg_url ); ?>"<?php echo $lg_rel; ?>>
													<?php echo esc_html( $lg['name'] ); ?>
												</a>
												<div class="sbp-mega-league__links">
													<a href="<?php echo esc_url( $base_live . '?liga=' . $lg['slug'] ); ?>" rel="nofollow">Resultados</a>
													<span>|</span>
													<a href="<?php echo esc_url( $base_live . '?liga=' . $lg['slug'] . '#posiciones' ); ?>" rel="nofollow">Posiciones</a>
													<span>|</span>
													<a href="<?php echo esc_url( $lg_url ); ?>"<?php echo $lg_rel; ?>>Calendario</a>
												</div>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</nav>

		<!-- Accesos de Plataforma (En Vivo, Pronósticos, Botón Especial Lotería y Casino, Tema, Cuenta) -->
		<div class="sbp-header__actions">
			<div class="sbp-header__pills-group">
				<a class="sbp-header-pill sbp-header-pill--live <?php echo is_page( 'en-vivo' ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( $base_live ); ?>">
					<span class="sbp-live-dot" aria-hidden="true"></span>
					En Vivo <small>(<?php echo esc_html( (string) $live_count ); ?>)</small>
				</a>
				<a class="sbp-header-pill sbp-header-pill--parley <?php echo is_page( 'pronosticos-parley' ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">
					Pronósticos
				</a>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<button
						type="button"
						class="sbp-header-special-play <?php echo is_page( array( 'loterias', 'casino' ) ) ? 'is-active' : ''; ?>"
						data-sbp-play-hub-open
						aria-haspopup="dialog"
						aria-controls="sbp-play-hub-modal"
						title="Solo visible para Administradores mientras terminamos el Casino"
					>
						<span class="sbp-header-special-play__icon" aria-hidden="true">🎰</span>
						<span class="sbp-header-special-play__txt">Lotería y Casino</span>
					</button>
				<?php else : ?>
					<a class="sbp-header-pill sbp-header-pill--loto <?php echo is_page( 'loterias' ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
						Loterías
					</a>
				<?php endif; ?>
			</div>

			<div class="sbp-header__util-group">
				<button
					type="button"
					class="sbp-theme-toggle"
					data-sbp-theme-toggle
					aria-label="Cambiar entre tema claro y oscuro"
					title="Cambiar tema Claro / Oscuro"
				>
					<span class="sbp-theme-toggle__icon" data-theme-icon aria-hidden="true">🌙</span>
					<span class="sbp-theme-toggle__label" data-theme-label>Oscuro</span>
				</button>

				<?php if ( is_user_logged_in() && $wallet ) : ?>
					<a class="sbp-wallet-chip" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">
						<span>Saldo:</span>
						<strong data-sbp-wallet-balance>$<?php echo esc_html( number_format( (float) $wallet['balance_available'], 2 ) ); ?></strong>
					</a>
				<?php else : ?>
					<a class="sbp-btn sbp-btn--sm sbp-btn--ghost sbp-header-login-btn" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" rel="nofollow">Entrar</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<!-- Modal Especial Responsive: Lotería y Casino (+18) con Acceso a Registro -->
<div class="sbp-play-modal" id="sbp-play-hub-modal" data-sbp-play-hub-modal hidden role="dialog" aria-modal="true" aria-labelledby="sbp-play-hub-title">
	<div class="sbp-play-modal__backdrop" data-sbp-play-hub-close></div>
	<div class="sbp-play-modal__dialog">
		<div class="sbp-play-modal__head">
			<div>
				<span class="sbp-badge sbp-badge--magenta">ZONA DE JUEGO OFICIAL · +18</span>
				<h2 id="sbp-play-hub-title">Lotería y Casino Sportsbet Parlay</h2>
				<p>Elige dónde quieres jugar o crea tu cuenta única en menos de 1 minuto.</p>
			</div>
			<button type="button" class="sbp-play-modal__close" data-sbp-play-hub-close aria-label="Cerrar">&times;</button>
		</div>

		<div class="sbp-play-modal__grid">
			<a class="sbp-play-choice sbp-play-choice--loto" href="<?php echo esc_url( home_url( '/loterias/' ) ); ?>">
				<div class="sbp-play-choice__top">
					<span class="sbp-ar-logo-badge-modal">
						<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-el-arrejuntao.png' ); ?>" alt="El Arrejuntao Oficial" width="56" height="34" loading="lazy" />
					</span>
					<span class="sbp-play-choice__pill">OFICIAL · EN VIVO</span>
				</div>
				<h3>Loterías · El Arrejuntao</h3>
				<p>Resultados en vivo, 77 Animalitos (×40), Triples, Arrimao y El Pegadito hasta 60.000x.</p>
				<span class="sbp-play-choice__go">Entrar a Loterías →</span>
			</a>

			<a class="sbp-play-choice sbp-play-choice--casino" href="<?php echo esc_url( home_url( '/casino/' ) ); ?>">
				<div class="sbp-play-choice__top">
					<span class="sbp-play-choice__ico" aria-hidden="true">🎰</span>
					<span class="sbp-play-choice__pill">FASE 2 · VIP</span>
				</div>
				<h3>Casino Online</h3>
				<p>Slots HD, Ruleta en Vivo, Blackjack y Mesas VIP conectadas a tu Billetera Única.</p>
				<span class="sbp-play-choice__go">Entrar al Casino →</span>
			</a>
		</div>

		<?php if ( ! is_user_logged_in() ) : ?>
			<div class="sbp-play-modal__auth">
				<div>
					<strong>¿Aún no tienes cuenta para jugar?</strong>
					<small>Regístrate (+18) para recargar por Pago Móvil (BDV / Bancamiga) y recibir tu <strong>Factura Electrónica por Correo o WhatsApp</strong>.</small>
				</div>
				<div class="sbp-play-modal__auth-btns">
					<a class="sbp-btn sbp-btn--cta-gold sbp-btn--lg" href="<?php echo esc_url( home_url( '/mi-cuenta/?modo=registro&redirect_to=' . rawurlencode( home_url( '/loterias/' ) ) ) ); ?>" rel="nofollow">
						✨ Crear Cuenta (+18)
					</a>
					<a class="sbp-btn sbp-btn--outline" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" rel="nofollow">
						Iniciar Sesión
					</a>
				</div>
			</div>
		<?php else : ?>
			<div class="sbp-play-modal__auth sbp-play-modal__auth--logged">
				<div>
					<strong>Tu Billetera Única está activa</strong>
					<small>Saldo disponible: <strong class="sbp-text-green">$<?php echo esc_html( number_format( (float) ( $wallet['balance_available'] ?? 0 ), 2 ) ); ?> USD</strong> · Factura Electrónica por Correo o WhatsApp.</small>
				</div>
				<div class="sbp-play-modal__auth-btns">
					<a class="sbp-btn sbp-btn--green" href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" rel="nofollow">
						💳 Recargar / Mi Billetera
					</a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>

<?php get_template_part( 'template-parts/mega-menu' ); ?>
