<?php
/**
 * Activador de Sportsbet Core:
 * - Crea tablas SQL personalizadas (wallets, transactions, lottery_tickets)
 * - Registra roles y capacidades
 * - Crea páginas base del sitemap, taxonomías deportivas y datos de demostración
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Activator {

	public static function activate(): void {
		self::create_tables();
		SBP_Roles::register();

		// Registrar CPTs y taxonomías antes de sembrar y limpiar permalinks.
		SBP_Sports_CPT::register_types();
		SBP_Lottery_CPT::register_types();
		SBP_Casino_CPT::register_types();

		self::seed_taxonomies();
		self::seed_pages();
		self::seed_demo_content();

		// Asegurar billetera para el administrador actual y usuarios demo.
		$admins = get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) );
		foreach ( $admins as $admin_id ) {
			SBP_Wallet::ensure_wallet( (int) $admin_id );
			$wallet = SBP_Wallet::get_wallet( (int) $admin_id );
			if ( $wallet && (float) $wallet['balance_available'] <= 0.0 ) {
				SBP_Wallet::credit(
					(int) $admin_id,
					250.00,
					'deposit',
					'BONO-INICIAL-DEMO',
					'Saldo inicial de demostración para pruebas de taquilla'
				);
			}
		}

		update_option( 'sbp_core_db_version', SBP_CORE_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Crea las 3 tablas financieras y de tickets usando dbDelta.
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$wallets_table      = $wpdb->prefix . 'sbp_wallets';
		$transactions_table = $wpdb->prefix . 'sbp_transactions';
		$tickets_table      = $wpdb->prefix . 'sbp_lottery_tickets';

		$sql_wallets = "CREATE TABLE {$wallets_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			currency VARCHAR(10) NOT NULL DEFAULT 'USD',
			balance_available DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			balance_locked DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) {$charset_collate};";

		$sql_transactions = "CREATE TABLE {$transactions_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			type VARCHAR(30) NOT NULL,
			amount DECIMAL(14,2) NOT NULL,
			balance_after DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			reference_id VARCHAR(120) DEFAULT '',
			notes TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'completed',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_created (user_id, created_at),
			KEY status_type (status, type)
		) {$charset_collate};";

		$sql_tickets = "CREATE TABLE {$tickets_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ticket_code VARCHAR(40) NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			draw_id BIGINT(20) UNSIGNED NOT NULL,
			bet_type VARCHAR(40) NOT NULL DEFAULT 'triple_exacto',
			selection VARCHAR(120) NOT NULL,
			stake DECIMAL(12,2) NOT NULL,
			potential_payout DECIMAL(12,2) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'open',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY ticket_code (ticket_code),
			KEY draw_status (draw_id, status),
			KEY user_created (user_id, created_at)
		) {$charset_collate};";

		dbDelta( $sql_wallets );
		dbDelta( $sql_transactions );
		dbDelta( $sql_tickets );
	}

	/**
	 * Crea los términos base de deportes, tipos de lotería y categorías de casino.
	 */
	private static function seed_taxonomies(): void {
		$sports = array(
			'futbol'    => 'Fútbol',
			'beisbol'   => 'Béisbol',
			'tenis'     => 'Tenis',
			'formula-1' => 'Fórmula 1',
		);

		foreach ( $sports as $slug => $name ) {
			if ( ! term_exists( $slug, 'deporte' ) ) {
				wp_insert_term( $name, 'deporte', array( 'slug' => $slug ) );
			}
			// También en categorías nativas para compatibilidad con URLs de blog.
			if ( ! term_exists( $slug, 'category' ) ) {
				wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
			}
		}

		$lottery_types = array(
			'triples'       => 'Triples',
			'animalitos'    => 'Animalitos',
			'internacional' => 'Internacional',
		);
		foreach ( $lottery_types as $slug => $name ) {
			if ( ! term_exists( $slug, 'tipo_loteria' ) ) {
				wp_insert_term( $name, 'tipo_loteria', array( 'slug' => $slug ) );
			}
		}

		$casino_cats = array(
			'slots'     => 'Slots',
			'ruleta'    => 'Ruleta',
			'blackjack' => 'Blackjack',
			'en-vivo'   => 'Casino en Vivo',
		);
		foreach ( $casino_cats as $slug => $name ) {
			if ( ! term_exists( $slug, 'categoria_casino' ) ) {
				wp_insert_term( $name, 'categoria_casino', array( 'slug' => $slug ) );
			}
		}
	}

	/**
	 * Crea las páginas obligatorias del sitemap y configura portada estática.
	 */
	private static function seed_pages(): void {
		$pages = array(
			array(
				'slug'     => 'inicio',
				'title'    => 'Inicio',
				'content'  => '',
				'template' => '',
			),
			array(
				'slug'     => 'noticias',
				'title'    => 'Noticias Deportivas',
				'content'  => '',
				'template' => '',
			),
			array(
				'slug'     => 'en-vivo',
				'title'    => 'Partidos en Vivo',
				'content'  => '[sbp_live_scoreboard]',
				'template' => 'page-en-vivo.php',
			),
			array(
				'slug'     => 'loterias',
				'title'    => 'Loterías y Apuestas',
				'content'  => '[sbp_lottery_taquilla]',
				'template' => 'page-loterias.php',
			),
			array(
				'slug'     => 'casino',
				'title'    => 'Casino Online',
				'content'  => '',
				'template' => 'page-casino.php',
			),
			array(
				'slug'     => 'mi-cuenta',
				'title'    => 'Mi Cuenta y Billetera',
				'content'  => '[sbp_account_dashboard]',
				'template' => 'page-mi-cuenta.php',
			),
			array(
				'slug'     => 'juego-responsable',
				'title'    => 'Juego Responsable',
				'content'  => self::get_responsible_gaming_content(),
				'template' => '',
			),
			array(
				'slug'     => 'contacto',
				'title'    => 'Contacto y Soporte',
				'content'  => self::get_contact_page_content(),
				'template' => '',
			),
		);

		$created_ids = array();
		foreach ( $pages as $page ) {
			$existing = get_page_by_path( $page['slug'] );
			if ( $existing ) {
				$page_id = $existing->ID;
			} else {
				$page_id = wp_insert_post(
					array(
						'post_title'   => $page['title'],
						'post_name'    => $page['slug'],
						'post_content' => $page['content'],
						'post_status'  => 'publish',
						'post_type'    => 'page',
					)
				);
			}

			if ( ! is_wp_error( $page_id ) && $page_id ) {
				$created_ids[ $page['slug'] ] = (int) $page_id;
				if ( ! empty( $page['template'] ) ) {
					update_post_meta( $page_id, '_wp_page_template', $page['template'] );
				}
			}
		}

		// Configurar portada estática y página de entradas.
		if ( ! empty( $created_ids['inicio'] ) && ! empty( $created_ids['noticias'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $created_ids['inicio'] );
			update_option( 'page_for_posts', $created_ids['noticias'] );
		}
	}

	/**
	 * Siembra noticias, partidos en vivo y sorteos iniciales (una sola vez).
	 */
	private static function seed_demo_content(): void {
		if ( get_option( 'sbp_demo_seeded' ) ) {
			return;
		}

		// 1. Noticias deportivas por categoría (Fútbol, Béisbol, Tenis, Fórmula 1).
		$articles = array(
			array(
				'title'    => 'Real Madrid y Barcelona definen el liderato en un Clásico de máxima tensión táctica',
				'sport'    => 'futbol',
				'featured' => '1',
				'excerpt'  => 'Ambos clubes llegan separados por apenas dos puntos en la tabla y con sus figuras ofensivas en estado de gracia para el duelo estelar de la jornada.',
				'content'  => '<p>La expectativa en Europa alcanza su punto máximo antes de un nuevo enfrentamiento entre Real Madrid y FC Barcelona. Los cuerpos técnicos han afinado la presión alta y las transiciones rápidas como claves decisivas para romper el equilibrio en el mediocampo.</p><p>Según el análisis previo de <strong>Sportsbet Parlay</strong>, el rendimiento en los primeros 25 minutos y la efectividad en balón parado marcarán la diferencia en un partido que promete emociones de principio a fin.</p><h3>Claves tácticas del partido</h3><ul><li>Dominio de la posesión frente a verticalidad por bandas.</li><li>Solidez defensiva en las coberturas tras pérdida.</li><li>Impacto de los revulsivos en el último cuarto de hora.</li></ul>',
			),
			array(
				'title'    => 'Vinotinto ajusta convocatoria y acelera preparación para la doble fecha eliminatoria',
				'sport'    => 'futbol',
				'featured' => '1',
				'excerpt'  => 'El cuerpo técnico apuesta por velocidad por los costados y un bloque compacto para sumar puntos vitales fuera de casa.',
				'content'  => '<p>La selección nacional completó su tercera sesión de entrenamiento con plantel completo. El énfasis estuvo puesto en la salida limpia desde el fondo y la definición en espacios reducidos.</p><p>La afición sigue de cerca la evolución física de los referentes ofensivos que llegan con ritmo de competición desde Europa y Sudamérica.</p>',
			),
			array(
				'title'    => 'Champions League: los favoritos afianzan su pase a cuartos con goleadas categóricas',
				'sport'    => 'futbol',
				'featured' => '0',
				'excerpt'  => 'La jornada continental dejó récords de efectividad y varias sorpresas en los marcadores globales.',
				'content'  => '<p>Una fecha inolvidable en el torneo de clubes más exigente del planeta dejó claro qué equipos llegan en mejor forma física al tramo decisivo de la temporada.</p>',
			),
			array(
				'title'    => 'Premier League al rojo vivo: tres clubes pelean palmo a palmo por la cima',
				'sport'    => 'futbol',
				'featured' => '0',
				'excerpt'  => 'La recta final del campeonato inglés promete un cierre de infarto con enfrentamientos directos en las próximas semanas.',
				'content'  => '<p>Con una diferencia mínima en la parte alta, cada punto cuenta en la Premier League. Las rotaciones serán determinantes ante el calendario comprimido.</p>',
			),
			array(
				'title'    => 'Ronald Acuña Jr. enciende los maderos y lidera ofensiva explosiva en las Grandes Ligas',
				'sport'    => 'beisbol',
				'featured' => '1',
				'excerpt'  => 'Con par de cuadrangulares y tres bases robadas en la serie, el jardinero venezolano vuelve a colocarse en la conversación por el MVP.',
				'content'  => '<p>La potencia y velocidad en las bases volvieron a combinarse en una noche estelar en la MLB. El bateador estelar conectó dos vuelacercas de más de 420 pies y lideró la remontada en la séptima entrada.</p><p>El cuerpo de relevistas respaldó la ofensiva retirando en orden los últimos dos episodios para asegurar la serie.</p>',
			),
			array(
				'title'    => 'LVBP: Leones y Navegantes protagonizan duelo de pitcheo decidido en extrainnings',
				'sport'    => 'beisbol',
				'featured' => '0',
				'excerpt'  => 'Un imparable remolcador en el décimo episodio desató la celebración en un estadio completamente lleno.',
				'content'  => '<p>Los eternos rivales regalaron uno de los mejores compromisos de la campaña invernal. Ambos abridores trabajaron seis entradas sólidas antes de entregar la bola al bullpen.</p>',
			),
			array(
				'title'    => 'Yankees y Dodgers proyectan rotaciones de lujo para una temporada histórica de MLB',
				'sport'    => 'beisbol',
				'featured' => '0',
				'excerpt'  => 'Las dos franquicias más mediáticas del béisbol han reforzado sus cuerpos de lanzadores con brazos de élite.',
				'content'  => '<p>El mercado de lanzadores dejó movimientos que reconfiguran el panorama tanto en la Liga Americana como en la Liga Nacional.</p>',
			),
			array(
				'title'    => 'Salvador Pérez supera marca histórica de impulsadas entre receptores latinoamericanos',
				'sport'    => 'beisbol',
				'featured' => '0',
				'excerpt'  => 'El capitán continúa escribiendo páginas doradas con liderazgo detrás del plato y oportuno bateo de poder.',
				'content'  => '<p>Con un doblete barre-bases en la quinta entrada, el receptor alcanzó un nuevo hito en su brillante trayectoria en las Mayores.</p>',
			),
			array(
				'title'    => 'Alcaraz y Sinner reeditan la rivalidad del momento en una final vibrante a cinco sets',
				'sport'    => 'tenis',
				'featured' => '0',
				'excerpt'  => 'Intercambios maratónicos, dejadas milimétricas y más de cuatro horas de tenis de altísimo voltaje en la pista central.',
				'content'  => '<p>El circuito ATP vive una nueva era dorada encabezada por dos jugadores que llevan la intensidad física y táctica al límite en cada torneo grande.</p>',
			),
			array(
				'title'    => 'Masters 1000: sorpresas en el cuadro principal abren la puerta a nuevas raquetas',
				'sport'    => 'tenis',
				'featured' => '0',
				'excerpt'  => 'Varios cabezas de serie cayeron en tercera ronda ante rivales jóvenes con servicios demoledores.',
				'content'  => '<p>La superficie rápida ha favorecido a los sacadores agresivos, dejando partidos resueltos en emocionantes tie-breaks.</p>',
			),
			array(
				'title'    => 'WTA: la lucha por el número uno se aprieta rumbo a la gira sobre polvo de ladrillo',
				'sport'    => 'tenis',
				'featured' => '0',
				'excerpt'  => 'El cambio de superficie pondrá a prueba la consistencia desde el fondo de la cancha de las mejores del ranking.',
				'content'  => '<p>Con menos de 400 puntos de margen en la cima del ranking femenino, cada ronda en la gira europea será decisiva.</p>',
			),
			array(
				'title'    => 'Copa Davis: calendario confirmado y sedes listas para la fase de grupos internacional',
				'sport'    => 'tenis',
				'featured' => '0',
				'excerpt'  => 'Las principales selecciones ya anunciaron sus capitanes y preselecciones de cara a los cruces eliminatorios.',
				'content'  => '<p>El formato de series cortas promete ambiente eléctrico y duelos estratégicos en los puntos de dobles.</p>',
			),
			array(
				'title'    => 'Fórmula 1: Ferrari y Red Bull sorprenden con mejoras aerodinámicas antes de la clasificación',
				'sport'    => 'formula-1',
				'featured' => '0',
				'excerpt'  => 'Los tiempos de las prácticas libres muestran menos de dos décimas entre los cuatro primeros monoplazas de la parrilla.',
				'content'  => '<p>El nuevo paquete de suelo y alerón trasero presentado este fin de semana ha optimizado la carga aerodinámica en curvas rápidas sin penalizar la velocidad punta en recta.</p><p>La degradación de neumáticos medios será el factor determinante para la estrategia a una o dos paradas del domingo.</p>',
			),
			array(
				'title'    => 'McLaren consolida ritmo de carrera y apunta al podio doble en el próximo Gran Premio',
				'sport'    => 'formula-1',
				'featured' => '0',
				'excerpt'  => 'Las tandas largas con tanque lleno dejaron registros consistentes que ilusionan al equipo británico.',
				'content'  => '<p>El equilibrio del chasis en sectores técnicos vuelve a posicionar a McLaren como contendiente serio a la victoria.</p>',
			),
			array(
				'title'    => 'Mercedes ajusta configuración de suspensión para dominar la gestión de gomas en carrera',
				'sport'    => 'formula-1',
				'featured' => '0',
				'excerpt'  => 'Los ingenieros encontraron una ventana térmica ideal que reduce el sobrecalentamiento en el eje trasero.',
				'content'  => '<p>Tras intensas pruebas en el simulador, la escudería alemana confía en recortar la brecha en clasificación.</p>',
			),
			array(
				'title'    => 'Calendario F1: claves del circuito urbano y zonas DRS donde se decidirán los adelantamientos',
				'sport'    => 'formula-1',
				'featured' => '0',
				'excerpt'  => 'Muros cercanos, frenadas exigentes y alta probabilidad de coche de seguridad convierten la cita en un desafío total.',
				'content'  => '<p>La precisión en la vuelta rápida del sábado será vital en un trazado donde adelantar exige valentía y máxima tracción a la salida de las chicanes.</p>',
			),
		);

		foreach ( $articles as $idx => $art ) {
			$post_id = wp_insert_post(
				array(
					'post_title'   => $art['title'],
					'post_excerpt' => $art['excerpt'],
					'post_content' => $art['content'],
					'post_status'  => 'publish',
					'post_type'    => 'post',
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $idx * 3600 ) ),
				)
			);
			if ( ! is_wp_error( $post_id ) && $post_id ) {
				wp_set_object_terms( $post_id, array( $art['sport'] ), 'deporte' );
				$cat = get_category_by_slug( $art['sport'] );
				if ( $cat ) {
					wp_set_post_categories( $post_id, array( (int) $cat->term_id ) );
				}
				update_post_meta( $post_id, '_sbp_etiqueta_destacada', $art['featured'] );
			}
		}

		// 2. Partidos en Vivo y Programados (CPT sbp_match).
		$matches = array(
			array(
				'title'     => 'Real Madrid vs FC Barcelona',
				'sport'     => 'futbol',
				'liga'      => 'LaLiga EA Sports',
				'local'     => 'Real Madrid',
				'visitante' => 'FC Barcelona',
				'marcador'  => '2 - 1',
				'minuto'    => "74'",
				'estado'    => 'en_vivo',
				'stream'    => 'https://sportbetparley.com/en-vivo/#stream-clasico',
			),
			array(
				'title'     => 'Manchester City vs Arsenal',
				'sport'     => 'futbol',
				'liga'      => 'Premier League',
				'local'     => 'Man City',
				'visitante' => 'Arsenal',
				'marcador'  => '1 - 1',
				'minuto'    => "58'",
				'estado'    => 'en_vivo',
				'stream'    => 'https://sportbetparley.com/en-vivo/#stream-premier',
			),
			array(
				'title'     => 'Braves vs Dodgers',
				'sport'     => 'beisbol',
				'liga'      => 'MLB Regular Season',
				'local'     => 'Atlanta Braves',
				'visitante' => 'LA Dodgers',
				'marcador'  => '5 - 4',
				'minuto'    => '7ma Alta',
				'estado'    => 'en_vivo',
				'stream'    => 'https://sportbetparley.com/en-vivo/#stream-mlb',
			),
			array(
				'title'     => 'Leones del Caracas vs Navegantes del Magallanes',
				'sport'     => 'beisbol',
				'liga'      => 'LVBP',
				'local'     => 'Leones',
				'visitante' => 'Magallanes',
				'marcador'  => '0 - 0',
				'minuto'    => 'Hoy 19:00',
				'estado'    => 'programado',
				'stream'    => '',
			),
			array(
				'title'     => 'Carlos Alcaraz vs Jannik Sinner',
				'sport'     => 'tenis',
				'liga'      => 'ATP Masters 1000',
				'local'     => 'C. Alcaraz',
				'visitante' => 'J. Sinner',
				'marcador'  => '6-4, 4-6, 5-4',
				'minuto'    => '3er Set',
				'estado'    => 'en_vivo',
				'stream'    => 'https://sportbetparley.com/en-vivo/#stream-atp',
			),
			array(
				'title'     => 'Gran Premio Nocturno — Clasificación Q3',
				'sport'     => 'formula-1',
				'liga'      => 'Fórmula 1 Mundial',
				'local'     => 'VER 1:28.412',
				'visitante' => 'LEC +0.084',
				'marcador'  => 'Q3',
				'minuto'    => 'Vuelta 14',
				'estado'    => 'en_vivo',
				'stream'    => 'https://sportbetparley.com/en-vivo/#stream-f1',
			),
			array(
				'title'     => 'Inter Milan vs AC Milan',
				'sport'     => 'futbol',
				'liga'      => 'Serie A',
				'local'     => 'Inter Milan',
				'visitante' => 'AC Milan',
				'marcador'  => '3 - 1',
				'minuto'    => 'FIN',
				'estado'    => 'finalizado',
				'stream'    => '',
			),
		);

		foreach ( $matches as $m ) {
			$mid = wp_insert_post(
				array(
					'post_title'  => $m['title'],
					'post_status' => 'publish',
					'post_type'   => 'sbp_match',
				)
			);
			if ( ! is_wp_error( $mid ) && $mid ) {
				wp_set_object_terms( $mid, array( $m['sport'] ), 'deporte' );
				update_post_meta( $mid, '_sbp_liga', $m['liga'] );
				update_post_meta( $mid, '_sbp_equipo_local', $m['local'] );
				update_post_meta( $mid, '_sbp_equipo_visitante', $m['visitante'] );
				update_post_meta( $mid, '_sbp_marcador', $m['marcador'] );
				update_post_meta( $mid, '_sbp_minuto', $m['minuto'] );
				update_post_meta( $mid, '_sbp_estado', $m['estado'] );
				update_post_meta( $mid, '_sbp_url_transmision', $m['stream'] );
			}
		}

		// 3. Sorteos de Lotería (CPT sbp_lottery_draw).
		$now_ts = current_time( 'timestamp' );
		$draws  = array(
			array(
				'title'        => 'Triple Parlay Estelar — 7:00 PM',
				'tipo'         => 'triples',
				'hora_cierre'  => wp_date( 'Y-m-d H:i:s', $now_ts + 2 * HOUR_IN_SECONDS ),
				'multiplicador'=> 600,
				'resultado'    => '',
				'estado'       => 'abierto',
				'descripcion'  => 'Elige un número de 3 dígitos (000 al 999). Paga 600x al acierto exacto.',
			),
			array(
				'title'        => 'Animalitos Express — 8:00 PM',
				'tipo'         => 'animalitos',
				'hora_cierre'  => wp_date( 'Y-m-d H:i:s', $now_ts + 3 * HOUR_IN_SECONDS ),
				'multiplicador'=> 30,
				'resultado'    => '',
				'estado'       => 'abierto',
				'descripcion'  => 'Selecciona tu animalito de la suerte (00 Ballena al 36 Culebra). Paga 30x.',
			),
			array(
				'title'        => 'Lotería Internacional Mega Pick 3 — Nocturno',
				'tipo'         => 'internacional',
				'hora_cierre'  => wp_date( 'Y-m-d H:i:s', $now_ts + 5 * HOUR_IN_SECONDS ),
				'multiplicador'=> 500,
				'resultado'    => '',
				'estado'       => 'abierto',
				'descripcion'  => 'Sorteo internacional verificado con pagos instantáneos a tu billetera única.',
			),
			array(
				'title'        => 'Triple Parlay Mediodía — 1:00 PM',
				'tipo'         => 'triples',
				'hora_cierre'  => wp_date( 'Y-m-d H:i:s', $now_ts - 4 * HOUR_IN_SECONDS ),
				'multiplicador'=> 600,
				'resultado'    => '742',
				'estado'       => 'liquidado',
				'descripcion'  => 'Sorteo oficial del mediodía ya liquidado.',
			),
			array(
				'title'        => 'Animalitos Tarde — 4:00 PM',
				'tipo'         => 'animalitos',
				'hora_cierre'  => wp_date( 'Y-m-d H:i:s', $now_ts - 1 * HOUR_IN_SECONDS ),
				'multiplicador'=> 30,
				'resultado'    => '09 - Águila',
				'estado'       => 'liquidado',
				'descripcion'  => 'Resultado oficial verificado.',
			),
		);

		foreach ( $draws as $d ) {
			$did = wp_insert_post(
				array(
					'post_title'   => $d['title'],
					'post_content' => $d['descripcion'],
					'post_status'  => 'publish',
					'post_type'    => 'sbp_lottery_draw',
				)
			);
			if ( ! is_wp_error( $did ) && $did ) {
				wp_set_object_terms( $did, array( $d['tipo'] ), 'tipo_loteria' );
				update_post_meta( $did, '_sbp_hora_cierre', $d['hora_cierre'] );
				update_post_meta( $did, '_sbp_multiplicador_pago', $d['multiplicador'] );
				update_post_meta( $did, '_sbp_resultado_ganador', $d['resultado'] );
				update_post_meta( $did, '_sbp_estado_sorteo', $d['estado'] );
			}
		}

		update_option( 'sbp_demo_seeded', 1 );
	}

	private static function get_responsible_gaming_content(): string {
		return '<h2>Compromiso con el Juego Responsable (+18)</h2>'
			. '<p>En <strong>Sportsbet Parlay (sportbetparley.com)</strong> promovemos el entretenimiento seguro, transparente y controlado. El acceso a la taquilla de loterías y a los futuros juegos de casino está estrictamente prohibido para menores de 18 años.</p>'
			. '<h3>Principios clave</h3>'
			. '<ul>'
			. '<li><strong>Edad mínima +18:</strong> Verificamos la declaración de mayoría de edad durante el registro y antes de procesar retiros.</li>'
			. '<li><strong>Límites personales:</strong> Establece un presupuesto semanal de entretenimiento y nunca apuestes dinero destinado a gastos esenciales.</li>'
			. '<li><strong>Autoexclusión:</strong> Puedes solicitar la pausa temporal o cierre definitivo de tu cuenta en cualquier momento desde el canal de soporte.</li>'
			. '<li><strong>Canales de ayuda:</strong> Si sientes que el juego dejó de ser divertido, busca apoyo profesional inmediato en líneas de atención especializada.</li>'
			. '</ul>';
	}

	private static function get_contact_page_content(): string {
		return '<h2>Atención al Cliente y Soporte 24/7</h2>'
			. '<p>¿Tienes dudas sobre tu billetera, un ticket de lotería o una solicitud de recarga/retiro? Nuestro equipo de soporte está disponible todos los días.</p>'
			. '<div class="sbp-contact-grid">'
			. '<div class="sbp-card"><h3>Correo de Soporte</h3><p>soporte@sportbetparley.com</p></div>'
			. '<div class="sbp-card"><h3>WhatsApp Oficial</h3><p>+58 412-000-7777 (Atención de taquilla y pagos)</p></div>'
			. '<div class="sbp-card"><h3>Horario</h3><p>Lunes a Domingo — 8:00 AM a 11:30 PM</p></div>'
			. '</div>';
	}
}
