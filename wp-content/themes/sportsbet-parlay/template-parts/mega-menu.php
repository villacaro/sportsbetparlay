<?php
/**
 * Template Part: Mega-Menú Desplegable de 2 Paneles (Estilo Diario AS) + Ediciones + Acordeones.
 * Se activa desde el botón hamburguesa (☰) del encabezado en escritorio y móvil.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_news  = home_url( '/noticias/' );
$base_live  = home_url( '/en-vivo/' );
$base_loto  = home_url( '/loterias/' );
$base_cas   = home_url( '/casino/' );
$base_home  = home_url( '/' );

$editions = array(
	array( 'flag' => 'VE', 'label' => 'Venezuela', 'active' => true ),
	array( 'flag' => 'ES', 'label' => 'España', 'active' => false ),
	array( 'flag' => 'CO', 'label' => 'Colombia', 'active' => false ),
	array( 'flag' => 'MX', 'label' => 'México', 'active' => false ),
	array( 'flag' => 'CL', 'label' => 'Chile', 'active' => false ),
	array( 'flag' => 'US', 'label' => 'USA', 'active' => false ),
	array( 'flag' => 'LA', 'label' => 'USA Latino', 'active' => false ),
	array( 'flag' => 'AM', 'label' => 'América', 'active' => false ),
);

$drawer_categories = array(
	'resultados' => array( 'label' => 'Resultados', 'url' => $base_live ),
	'futbol'     => array( 'label' => 'Fútbol', 'url' => $base_news . 'futbol/' ),
	'baloncesto' => array( 'label' => 'Baloncesto', 'url' => $base_news . 'baloncesto/' ),
	'beisbol'    => array( 'label' => 'Béisbol', 'url' => $base_news . 'beisbol/' ),
	'motor'      => array( 'label' => 'Motor', 'url' => $base_news . 'formula-1/' ),
	'tenis'      => array( 'label' => 'Tenis', 'url' => $base_news . 'tenis/' ),
	'ciclismo'   => array( 'label' => 'Ciclismo', 'url' => $base_news . 'ciclismo/' ),
	'mas'        => array( 'label' => 'Más Deporte', 'url' => $base_news ),
	'tecnologia' => array( 'label' => 'Tecnología', 'url' => $base_news . 'tecnologia/' ),
	'loterias'   => array( 'label' => 'Loterías El Arrejuntao', 'url' => $base_loto ),
);
if ( current_user_can( 'manage_options' ) ) {
	$drawer_categories['casino'] = array( 'label' => 'Casino Online (Admin)', 'url' => $base_cas );
}

$resultados_groups = array(
	array(
		array( 'name' => 'LaLiga EA Sports', 'slug' => 'laliga', 'open' => true, 'sub' => array( 'Todo LaLiga EA Sports', 'Resultados', 'Clasificación', 'Calendario', 'Rankings' ) ),
		array( 'name' => 'LaLiga Hypermotion', 'slug' => 'laliga-hypermotion', 'open' => false, 'sub' => array( 'Todo LaLiga Hypermotion', 'Resultados', 'Clasificación', 'Calendario' ) ),
		array( 'name' => 'Primera Federación', 'slug' => 'primera-federacion', 'open' => true, 'sub' => array( 'Todo Primera Federación', 'Calendario', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Segunda RFEF', 'slug' => 'segunda-rfef', 'open' => false, 'sub' => array( 'Todo Segunda RFEF', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Tercera RFEF', 'slug' => 'tercera-rfef', 'open' => false, 'sub' => array( 'Todo Tercera RFEF', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Copa del Rey', 'slug' => 'copa-del-rey', 'open' => false, 'sub' => array( 'Todo Copa del Rey', 'Resultados', 'Cuadro' ) ),
		array( 'name' => 'Liga F Moeve', 'slug' => 'liga-f', 'open' => false, 'sub' => array( 'Todo Liga F', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Comparador', 'slug' => 'comparador', 'link_only' => $base_live ),
	),
	array(
		array( 'name' => 'Champions League', 'slug' => 'champions', 'open' => true, 'sub' => array( 'Todo Champions League', 'Resultados', 'Clasificación', 'Calendario', 'Rankings' ) ),
		array( 'name' => 'Europa League', 'slug' => 'europa', 'open' => false, 'sub' => array( 'Todo Europa League', 'Resultados', 'Clasificación', 'Calendario' ) ),
		array( 'name' => 'Conference League', 'slug' => 'conference', 'open' => false, 'sub' => array( 'Todo Conference League', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Premier League', 'slug' => 'premier', 'open' => false, 'sub' => array( 'Todo Premier League', 'Resultados', 'Clasificación', 'Calendario' ) ),
		array( 'name' => 'Serie A', 'slug' => 'serie-a', 'open' => false, 'sub' => array( 'Todo Serie A', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Bundesliga', 'slug' => 'bundesliga', 'open' => false, 'sub' => array( 'Todo Bundesliga', 'Resultados', 'Clasificación' ) ),
		array( 'name' => 'Ligue 1', 'slug' => 'ligue-1', 'open' => false, 'sub' => array( 'Todo Ligue 1', 'Resultados', 'Clasificación' ) ),
	),
	array(
		array( 'name' => 'Primera División Venezuela (FUTVE)', 'slug' => 'futve', 'open' => false, 'sub' => array( 'Todo Liga FUTVE', 'Resultados', 'Posiciones' ) ),
		array( 'name' => 'MLB / LVBP Béisbol', 'slug' => 'mlb', 'open' => false, 'sub' => array( 'Resultados MLB', 'LVBP Venezuela', 'Posiciones' ) ),
		array( 'name' => 'NBA Baloncesto', 'slug' => 'nba', 'open' => false, 'sub' => array( 'Resultados NBA', 'Posiciones', 'Playoffs' ) ),
		array( 'name' => 'Fórmula 1', 'slug' => 'f1', 'open' => false, 'sub' => array( 'Calendario GP', 'Mundial Pilotos', 'Constructores' ) ),
	),
);

$futbol_groups = array(
	array(
		array( 'name' => 'LaLiga EA Sports', 'slug' => 'laliga', 'acc' => true ),
		array( 'name' => 'LaLiga Hypermotion', 'slug' => 'laliga-hypermotion', 'acc' => true ),
		array( 'name' => 'Primera Federación', 'slug' => 'primera-federacion', 'acc' => true ),
		array( 'name' => 'Segunda RFEF', 'slug' => 'segunda-rfef', 'acc' => true ),
		array( 'name' => 'Tercera RFEF', 'slug' => 'tercera-rfef', 'acc' => true ),
		array( 'name' => 'Copa del Rey', 'slug' => 'copa-del-rey', 'acc' => true ),
		array( 'name' => 'Fútbol Femenino', 'slug' => 'futbol-femenino', 'acc' => true ),
		array( 'name' => 'Selección Española', 'slug' => 'seleccion-espanola', 'acc' => true ),
	),
	array(
		array( 'name' => 'Champions League', 'slug' => 'champions', 'acc' => true ),
		array( 'name' => 'Europa League', 'slug' => 'europa', 'acc' => true ),
		array( 'name' => 'Conference League', 'slug' => 'conference', 'acc' => true ),
	),
	array(
		array( 'name' => 'Premier League', 'slug' => 'premier', 'acc' => true ),
		array( 'name' => 'Serie A', 'slug' => 'serie-a', 'acc' => true ),
		array( 'name' => 'Bundesliga', 'slug' => 'bundesliga', 'acc' => true ),
		array( 'name' => 'Ligue 1', 'slug' => 'ligue-1', 'acc' => true ),
	),
	array(
		array( 'name' => 'Eurocopa', 'slug' => 'eurocopa', 'acc' => true ),
		array( 'name' => 'Liga de Naciones', 'slug' => 'nations-league', 'acc' => false ),
		array( 'name' => 'Mundial', 'slug' => 'mundial', 'acc' => true ),
		array( 'name' => 'Mundial de Clubes', 'slug' => 'mundial-clubes', 'acc' => false ),
		array( 'name' => 'Copa América', 'slug' => 'copa-america', 'acc' => false ),
	),
	array(
		array( 'name' => 'Primera División Venezuela (FUTVE)', 'slug' => 'futve', 'acc' => false ),
		array( 'name' => 'CONMEBOL Libertadores', 'slug' => 'libertadores', 'acc' => false ),
		array( 'name' => 'CONMEBOL Sudamericana', 'slug' => 'sudamericana', 'acc' => false ),
		array( 'name' => 'Eliminatorias CONMEBOL', 'slug' => 'eliminatorias', 'acc' => false ),
		array( 'name' => 'Liga Profesional Argentina', 'slug' => 'liga-argentina', 'acc' => false, 'url' => $base_news . 'futbol-argentino/' ),
		array( 'name' => 'Brasileirão (Fútbol Brasileño)', 'slug' => 'brasileirao', 'acc' => false, 'url' => $base_news . 'futbol-brasileno/' ),
		array( 'name' => 'Liga BetPlay I', 'slug' => 'betplay-1', 'acc' => false ),
		array( 'name' => 'Liga BetPlay II', 'slug' => 'betplay-2', 'acc' => false ),
		array( 'name' => 'Liga Chilena', 'slug' => 'liga-chilena', 'acc' => false ),
		array( 'name' => 'Liga Mexicana Apertura', 'slug' => 'liga-mx-apertura', 'acc' => false, 'url' => $base_news . 'futbol-mexicano/' ),
		array( 'name' => 'Liga Mexicana Clausura', 'slug' => 'liga-mx-clausura', 'acc' => false, 'url' => $base_news . 'futbol-mexicano/' ),
		array( 'name' => 'MLS', 'slug' => 'mls', 'acc' => false ),
	),
	array(
		array( 'name' => 'Comparador', 'slug' => 'comparador', 'acc' => false ),
		array( 'name' => 'Mercado de fichajes', 'slug' => 'fichajes', 'acc' => false ),
		array( 'name' => 'Cabina En Vivo', 'slug' => 'cabina', 'acc' => false, 'url' => $base_live ),
	),
);

$simple_panels = array(
	'baloncesto' => array(
		'title' => 'Todo Baloncesto',
		'url'   => $base_news . 'baloncesto/',
		'items' => array(
			array( 'name' => 'NBA', 'url' => $base_news . 'baloncesto/?liga=nba', 'sub' => array( 'Resultados', 'Posiciones', 'Playoffs', 'Calendario' ) ),
			array( 'name' => 'Euroliga', 'url' => $base_news . 'baloncesto/?liga=euroliga', 'sub' => array( 'Resultados', 'Clasificación', 'Calendario' ) ),
			array( 'name' => 'Liga Endesa ACB', 'url' => $base_news . 'baloncesto/?liga=acb', 'sub' => array( 'Resultados', 'Clasificación' ) ),
			array( 'name' => 'SPB Venezuela', 'url' => $base_news . 'baloncesto/?liga=spb' ),
			array( 'name' => 'Selecciones FIBA', 'url' => $base_news . 'baloncesto/?liga=fiba' ),
			array( 'name' => 'WNBA', 'url' => $base_news . 'baloncesto/?liga=wnba' ),
		),
	),
	'beisbol'    => array(
		'title' => 'Todo Béisbol',
		'url'   => $base_news . 'beisbol/',
		'items' => array(
			array( 'name' => 'MLB Grandes Ligas', 'url' => $base_news . 'beisbol/?liga=mlb', 'sub' => array( 'Resultados', 'Posiciones', 'Calendario', 'Playoffs' ) ),
			array( 'name' => 'LVBP Venezuela', 'url' => $base_news . 'beisbol/?liga=lvbp', 'sub' => array( 'Resultados', 'Tabla', 'Calendario' ) ),
			array( 'name' => 'Serie del Caribe', 'url' => $base_news . 'beisbol/?liga=serie-caribe' ),
			array( 'name' => 'LIDOM República Dominicana', 'url' => $base_news . 'beisbol/?liga=lidom' ),
			array( 'name' => 'LMB Liga Mexicana', 'url' => $base_news . 'beisbol/?liga=lmb' ),
			array( 'name' => 'Clásico Mundial de Béisbol', 'url' => $base_news . 'beisbol/?liga=wbc' ),
		),
	),
	'motor'      => array(
		'title' => 'Todo Motor',
		'url'   => $base_news . 'formula-1/',
		'items' => array(
			array( 'name' => 'Fórmula 1', 'url' => $base_news . 'formula-1/', 'sub' => array( 'Calendario GP', 'Mundial Pilotos', 'Constructores', 'Resultados' ) ),
			array( 'name' => 'MotoGP', 'url' => $base_news . 'motogp/', 'sub' => array( 'Calendario', 'Clasificación' ) ),
			array( 'name' => 'NASCAR e IndyCar', 'url' => $base_news . 'nascar-indycar/' ),
			array( 'name' => 'WRC Rally & Dakar', 'url' => $base_news . 'formula-1/?liga=rally' ),
		),
	),
	'tenis'      => array(
		'title' => 'Todo Tenis',
		'url'   => $base_news . 'tenis/',
		'items' => array(
			array( 'name' => 'ATP Tour', 'url' => $base_news . 'tenis/?liga=atp', 'sub' => array( 'Ranking ATP', 'Calendario', 'Resultados' ) ),
			array( 'name' => 'WTA Tour', 'url' => $base_news . 'tenis/?liga=wta', 'sub' => array( 'Ranking WTA', 'Calendario' ) ),
			array( 'name' => 'Grand Slam (Australia, Roland Garros, Wimbledon, US Open)', 'url' => $base_news . 'tenis/?liga=grand-slam' ),
			array( 'name' => 'Masters 1000', 'url' => $base_news . 'tenis/?liga=masters-1000' ),
			array( 'name' => 'Copa Davis', 'url' => $base_news . 'tenis/?liga=copa-davis' ),
		),
	),
	'ciclismo'   => array(
		'title' => 'Todo Ciclismo',
		'url'   => $base_news . 'ciclismo/',
		'items' => array(
			array( 'name' => 'Tour de Francia', 'url' => $base_news . 'ciclismo/?liga=tour' ),
			array( 'name' => 'Giro de Italia', 'url' => $base_news . 'ciclismo/?liga=giro' ),
			array( 'name' => 'Vuelta a España', 'url' => $base_news . 'ciclismo/?liga=vuelta' ),
			array( 'name' => 'Clásicas y Monumentos', 'url' => $base_news . 'ciclismo/?liga=clasicas' ),
		),
	),
	'mas'        => array(
		'title' => 'Todo Más Deporte',
		'url'   => $base_news,
		'items' => array(
			array( 'name' => 'Fútbol Americano (NFL)', 'url' => $base_news . 'futbol-americano/', 'sub' => array( 'Resultados NFL', 'Super Bowl', 'Posiciones' ) ),
			array( 'name' => 'Boxeo Mundial', 'url' => $base_news . 'boxeo/', 'sub' => array( 'Carteleras', 'Campeones', 'Libra por Libra' ) ),
			array( 'name' => 'MMA / UFC', 'url' => $base_news . 'mma-ufc/', 'sub' => array( 'Próximos Eventos', 'Rankings UFC' ) ),
			array( 'name' => 'Hípica (Clásico del Caribe & Derby)', 'url' => $base_news . 'hipica/' ),
			array( 'name' => 'Golf (PGA Tour & Majors)', 'url' => $base_news . 'golf/' ),
			array( 'name' => 'Voleibol Internacional', 'url' => $base_news . 'voleibol/' ),
			array( 'name' => 'Atletismo y JJ.OO.', 'url' => $base_news . 'atletismo/' ),
			array( 'name' => 'eSports (LoL, CS2, EA FC)', 'url' => $base_news . 'esports/' ),
		),
	),
	'tecnologia' => array(
		'title' => 'Todo Tecnología',
		'url'   => $base_news . 'tecnologia/',
		'items' => array(
			array( 'name' => 'Inteligencia Artificial', 'url' => $base_news . 'tecnologia/?tema=ia' ),
			array( 'name' => 'Smartphones y Apps', 'url' => $base_news . 'tecnologia/?tema=moviles' ),
			array( 'name' => 'Gadgets y Wearables', 'url' => $base_news . 'tecnologia/?tema=gadgets' ),
			array( 'name' => 'Ciberseguridad y Cloud', 'url' => $base_news . 'tecnologia/?tema=seguridad' ),
			array( 'name' => 'Videojuegos y Hardware', 'url' => $base_news . 'tecnologia/?tema=gaming' ),
		),
	),
	'loterias'   => array(
		'title' => 'El Arrejuntao (Oficial)',
		'url'   => $base_loto,
		'items' => array(
			array( 'name' => 'Taquilla Oficial de Jugadas', 'url' => $base_loto ),
			array( 'name' => 'Resultados Oficiales de Hoy (elarrejuntao.com)', 'url' => $base_loto . '#resultados-arrejuntao' ),
			array( 'name' => 'El Pegadito (5 sorteos diarios)', 'url' => $base_loto ),
			array( 'name' => 'Animalito El Arrejuntao (77 figuras)', 'url' => $base_loto ),
			array( 'name' => 'Triple A, B, C y Triple con Signo', 'url' => $base_loto ),
			array( 'name' => 'Mi Cuenta y Billetera Única', 'url' => home_url( '/mi-cuenta/' ) ),
		),
	),
	'casino'     => array(
		'title' => 'Casino Online (Fase 2)',
		'url'   => $base_cas,
		'items' => array(
			array( 'name' => 'Vista Previa Casino Live & Slots', 'url' => $base_cas ),
			array( 'name' => 'Unirme a la Lista VIP', 'url' => $base_cas ),
			array( 'name' => 'Juego Responsable +18', 'url' => home_url( '/juego-responsable/' ) ),
		),
	),
);
?>
<div class="sbp-drawer-backdrop" data-sbp-drawer-backdrop hidden></div>
<aside class="sbp-drawer" data-sbp-drawer aria-label="Menú completo de categorías" aria-hidden="true">
	<!-- PANEL IZQUIERDO (Ediciones + Categorías Principales + Temas) -->
	<div class="sbp-drawer__left">
		<div class="sbp-drawer__top">
			<a class="sbp-drawer__brand" href="<?php echo esc_url( $base_home ); ?>">
				<strong>SPORTSBET</strong><span>PARLAY</span>
			</a>
			<button type="button" class="sbp-drawer__close" data-sbp-drawer-close aria-label="Cerrar menú">✕</button>
		</div>

		<div class="sbp-drawer__section">
			<div class="sbp-drawer__label">Ediciones</div>
			<div class="sbp-editions-grid">
				<?php foreach ( $editions as $ed ) : ?>
					<button type="button" class="sbp-edition-btn <?php echo $ed['active'] ? 'is-active' : ''; ?>" data-sbp-edition="<?php echo esc_attr( $ed['label'] ); ?>">
						<span aria-hidden="true"><?php echo esc_html( $ed['flag'] ); ?></span>
						<span><?php echo esc_html( $ed['label'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<nav class="sbp-drawer__cats" aria-label="Categorías principales">
			<?php foreach ( $drawer_categories as $cat_key => $cat ) : ?>
				<button
					type="button"
					class="sbp-drawer-cat <?php echo 'futbol' === $cat_key ? 'is-active' : ''; ?>"
					data-drawer-cat="<?php echo esc_attr( $cat_key ); ?>"
				>
					<span class="sbp-drawer-cat__label">
						<?php if ( 'loterias' === $cat_key ) : ?>
							<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo-el-arrejuntao.png' ); ?>" alt="El Arrejuntao" class="sbp-drawer-ar-logo" width="28" height="17" loading="lazy" />
						<?php endif; ?>
						<?php echo esc_html( $cat['label'] ); ?>
					</span>
					<span class="sbp-drawer-cat__arrow" aria-hidden="true">&rsaquo;</span>
				</button>
			<?php endforeach; ?>
		</nav>

		<div class="sbp-drawer__extras">
			<a href="<?php echo esc_url( home_url( '/pronosticos-parley/' ) ); ?>">Pronósticos para Parley</a>
			<a href="<?php echo esc_url( $base_live ); ?>">Cabina En Vivo (Comentaristas)</a>
			<a href="<?php echo esc_url( $base_news ); ?>">Actualidad Deportiva</a>
			<a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>">Mi Cuenta y Billetera</a>
			<a href="<?php echo esc_url( home_url( '/juego-responsable/' ) ); ?>">Juego Responsable +18</a>
		</div>

		<div class="sbp-drawer__section sbp-drawer__themes">
			<div class="sbp-drawer__label">Temas</div>
			<div class="sbp-themes-list">
				<a href="<?php echo esc_url( $base_news . 'futbol/' ); ?>">LaLiga EA Sports</a>
				<a href="<?php echo esc_url( $base_news . 'futbol/' ); ?>">Champions League</a>
				<a href="<?php echo esc_url( $base_news . 'futbol/' ); ?>">Vinotinto</a>
				<a href="<?php echo esc_url( $base_news . 'beisbol/' ); ?>">MLB &amp; LVBP</a>
				<a href="<?php echo esc_url( $base_loto ); ?>">El Arrejuntao</a>
				<a href="<?php echo esc_url( $base_news . 'baloncesto/' ); ?>">NBA Playoffs</a>
				<a href="<?php echo esc_url( $base_news . 'formula-1/' ); ?>">Fórmula 1</a>
				<a href="<?php echo esc_url( $base_news . 'futbol/' ); ?>">Mercado de fichajes</a>
				<a href="<?php echo esc_url( $base_news . 'tecnologia/' ); ?>">Tecnología &amp; IA</a>
			</div>
		</div>

		<div class="sbp-drawer__section">
			<div class="sbp-drawer__label">Síguenos en</div>
			<div class="sbp-themes-list">
				<a href="https://x.com/SportsbetOficia" target="_blank" rel="noopener noreferrer" style="font-weight:700;">X · @SportsbetOficia</a>
			</div>
		</div>
	</div>

	<!-- PANEL DERECHO (Subcategorías Dinámicas + Acordeones por Liga) -->
	<div class="sbp-drawer__right">
		<!-- Panel: RESULTADOS -->
		<div class="sbp-drawer-panel" data-drawer-panel="resultados" hidden>
			<a class="sbp-drawer-panel__title" href="<?php echo esc_url( $base_live ); ?>">Todo Resultados</a>
			<?php foreach ( $resultados_groups as $g_idx => $group ) : ?>
				<div class="sbp-drawer-group">
					<?php foreach ( $group as $item ) : ?>
						<?php if ( ! empty( $item['link_only'] ) ) : ?>
							<a class="sbp-drawer-link" href="<?php echo esc_url( $item['link_only'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
						<?php else : ?>
							<div class="sbp-drawer-acc <?php echo ! empty( $item['open'] ) ? 'is-open' : ''; ?>" data-drawer-acc>
								<button type="button" class="sbp-drawer-acc__btn" data-drawer-acc-toggle aria-expanded="<?php echo ! empty( $item['open'] ) ? 'true' : 'false'; ?>">
									<span><?php echo esc_html( $item['name'] ); ?></span>
									<span class="sbp-drawer-acc__chev" aria-hidden="true">⌄</span>
								</button>
								<div class="sbp-drawer-acc__body" <?php echo empty( $item['open'] ) ? 'hidden' : ''; ?>>
									<?php foreach ( $item['sub'] as $s_idx => $sub_label ) : ?>
										<a class="<?php echo 0 === $s_idx ? 'is-bold' : ''; ?>" href="<?php echo esc_url( $base_live . '?liga=' . $item['slug'] ); ?>">
											<?php echo esc_html( $sub_label ); ?>
										</a>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Panel: FÚTBOL (activo por defecto) -->
		<div class="sbp-drawer-panel" data-drawer-panel="futbol">
			<a class="sbp-drawer-panel__title" href="<?php echo esc_url( $base_news . 'futbol/' ); ?>">Todo Fútbol</a>
			<?php foreach ( $futbol_groups as $group ) : ?>
				<div class="sbp-drawer-group">
					<?php foreach ( $group as $item ) :
						$item_url = ! empty( $item['url'] ) ? $item['url'] : $base_news . 'futbol/?liga=' . $item['slug'];
						?>
						<?php if ( ! empty( $item['acc'] ) ) : ?>
							<div class="sbp-drawer-acc" data-drawer-acc>
								<button type="button" class="sbp-drawer-acc__btn" data-drawer-acc-toggle aria-expanded="false">
									<span><?php echo esc_html( $item['name'] ); ?></span>
									<span class="sbp-drawer-acc__chev" aria-hidden="true">⌄</span>
								</button>
								<div class="sbp-drawer-acc__body" hidden>
									<a class="is-bold" href="<?php echo esc_url( $item_url ); ?>">Todo <?php echo esc_html( $item['name'] ); ?></a>
									<a href="<?php echo esc_url( $base_live . '?liga=' . $item['slug'] ); ?>">Resultados</a>
									<a href="<?php echo esc_url( $base_live . '?liga=' . $item['slug'] . '#posiciones' ); ?>">Clasificación</a>
									<a href="<?php echo esc_url( $base_live . '?liga=' . $item['slug'] . '#calendario' ); ?>">Calendario</a>
								</div>
							</div>
						<?php else : ?>
							<a class="sbp-drawer-link" href="<?php echo esc_url( $item_url ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Paneles Restantes (Baloncesto, Béisbol, Motor, Tenis, Ciclismo, Más Deporte, Tecnología, Loterías, Casino) -->
		<?php foreach ( $simple_panels as $p_key => $panel ) : ?>
			<div class="sbp-drawer-panel" data-drawer-panel="<?php echo esc_attr( $p_key ); ?>" hidden>
				<a class="sbp-drawer-panel__title" href="<?php echo esc_url( $panel['url'] ); ?>"><?php echo esc_html( $panel['title'] ); ?></a>
				<div class="sbp-drawer-group">
					<?php foreach ( $panel['items'] as $item ) : ?>
						<?php if ( ! empty( $item['sub'] ) ) : ?>
							<div class="sbp-drawer-acc is-open" data-drawer-acc>
								<button type="button" class="sbp-drawer-acc__btn" data-drawer-acc-toggle aria-expanded="true">
									<span><?php echo esc_html( $item['name'] ); ?></span>
									<span class="sbp-drawer-acc__chev" aria-hidden="true">⌄</span>
								</button>
								<div class="sbp-drawer-acc__body">
									<a class="is-bold" href="<?php echo esc_url( $item['url'] ); ?>">Todo <?php echo esc_html( $item['name'] ); ?></a>
									<?php foreach ( $item['sub'] as $sub_lbl ) : ?>
										<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $sub_lbl ); ?></a>
									<?php endforeach; ?>
								</div>
							</div>
						<?php else : ?>
							<a class="sbp-drawer-link" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</aside>
