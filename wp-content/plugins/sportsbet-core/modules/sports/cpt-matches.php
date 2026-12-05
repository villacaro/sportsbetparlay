<?php
/**
 * Módulo Deportes: CPT sbp_match, taxonomía `deporte` y metaboxes administrativos.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Sports_CPT {

	public static function init(): void {
		self::register_types();
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_sbp_match', array( __CLASS__, 'save_match_meta' ) );
		add_action( 'save_post_post', array( __CLASS__, 'save_post_featured_meta' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_sport_archive_to_news' ) );
		if ( ! get_option( 'sbp_global_sports_seeded_v1' ) ) {
			self::sync_global_sports_catalog();
		}
		if ( ! get_option( 'sbp_latam_futbol_terms_v1' ) ) {
			self::sync_latam_futbol_terms();
		}
	}

	/**
	 * Registra las taxonomías dedicadas de Fútbol Mexicano, Argentino y Brasileño.
	 */
	public static function sync_latam_futbol_terms(): void {
		$latam = array(
			'futbol-mexicano'  => 'Fútbol Mexicano (Liga MX)',
			'futbol-argentino' => 'Fútbol Argentino (Liga Profesional)',
			'futbol-brasileno' => 'Fútbol Brasileño (Brasileirão)',
		);
		foreach ( $latam as $slug => $name ) {
			if ( ! term_exists( $slug, 'deporte' ) ) {
				wp_insert_term( $name, 'deporte', array( 'slug' => $slug ) );
			}
			if ( ! term_exists( $slug, 'category' ) ) {
				wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
			}
		}
		update_option( 'sbp_latam_futbol_terms_v1', 1 );
	}

	/**
	 * Catálogo global de las 5 grandes categorías y 16 disciplinas deportivas principales.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_sports_catalog(): array {
		return array(
			'conjunto'     => array(
				'group_label' => '1. Deportes de Conjunto',
				'sports'      => array(
					'futbol'           => array( 'name' => 'Fútbol', 'icon' => '⚽', 'note' => 'FIFA, Champions, LaLiga, Premier, Liga FUTVE' ),
					'futbol-mexicano'  => array( 'name' => 'Fútbol Mexicano', 'icon' => '⚽', 'note' => 'Liga MX · Apertura y Clausura' ),
					'futbol-argentino' => array( 'name' => 'Fútbol Argentino', 'icon' => '⚽', 'note' => 'Liga Profesional · Boca, River y Selección' ),
					'futbol-brasileno' => array( 'name' => 'Fútbol Brasileño', 'icon' => '⚽', 'note' => 'Brasileirão · Copa do Brasil y Libertadores' ),
					'baloncesto'       => array( 'name' => 'Baloncesto', 'icon' => '🏀', 'note' => 'NBA y Euroliga' ),
					'beisbol'          => array( 'name' => 'Béisbol', 'icon' => '⚾', 'note' => 'MLB y LVBP' ),
					'futbol-americano' => array( 'name' => 'Fútbol Americano', 'icon' => '🏈', 'note' => 'NFL y Super Bowl' ),
					'voleibol'         => array( 'name' => 'Voleibol', 'icon' => '🏐', 'note' => 'Selecciones y Ligas Pro' ),
				),
			),
			'individuales' => array(
				'group_label' => '2. Deportes Individuales de Élite',
				'sports'      => array(
					'tenis'     => array( 'name' => 'Tenis', 'icon' => '🎾', 'note' => 'Grand Slam, ATP y WTA' ),
					'golf'      => array( 'name' => 'Golf', 'icon' => '⛳', 'note' => 'Majors y PGA Tour' ),
					'atletismo' => array( 'name' => 'Atletismo', 'icon' => '🏃', 'note' => 'Juegos Olímpicos y Diamond League' ),
				),
			),
			'motor'        => array(
				'group_label' => '3. Deportes de Motor',
				'sports'      => array(
					'formula-1'      => array( 'name' => 'Fórmula 1', 'icon' => '🏎️', 'note' => 'Campeonato Mundial FIA F1' ),
					'motogp'         => array( 'name' => 'MotoGP', 'icon' => '🏍️', 'note' => 'Mundial de Motociclismo' ),
					'nascar-indycar' => array( 'name' => 'NASCAR e IndyCar', 'icon' => '🏁', 'note' => 'Velocidad en Norteamérica' ),
				),
			),
			'combate'      => array(
				'group_label' => '4. Deportes de Combate',
				'sports'      => array(
					'boxeo'   => array( 'name' => 'Boxeo', 'icon' => '🥊', 'note' => 'Peleas por Títulos Mundiales' ),
					'mma-ufc' => array( 'name' => 'MMA / UFC', 'icon' => '🥋', 'note' => 'Artes Marciales Mixtas' ),
				),
			),
			'otros'        => array(
				'group_label' => '5. Otros Deportes de Gran Seguimiento',
				'sports'      => array(
					'ciclismo'   => array( 'name' => 'Ciclismo', 'icon' => '🚴', 'note' => 'Tour, Giro y Vuelta a España' ),
					'hipica'     => array( 'name' => 'Hípica', 'icon' => '🏇', 'note' => 'Kentucky Derby y Clásico del Caribe' ),
					'esports'    => array( 'name' => 'eSports', 'icon' => '🎮', 'note' => 'LoL, Counter-Strike y EA Sports FC' ),
					'tecnologia' => array( 'name' => 'Tecnología', 'icon' => '💻', 'note' => 'IA, Smartphones, Gadgets y Tech' ),
				),
			),
		);
	}

	/**
	 * Siembra todas las categorías deportivas globales y noticias iniciales para los bloques pareados.
	 */
	public static function sync_global_sports_catalog(): void {
		$catalog = self::get_sports_catalog();
		foreach ( $catalog as $group ) {
			foreach ( $group['sports'] as $slug => $meta ) {
				if ( ! term_exists( $slug, 'deporte' ) ) {
					wp_insert_term( $meta['name'], 'deporte', array( 'slug' => $slug ) );
				}
				if ( ! term_exists( $slug, 'category' ) ) {
					wp_insert_term( $meta['name'], 'category', array( 'slug' => $slug ) );
				}
			}
		}

		$extra_articles = array(
			// Baloncesto y NFL
			array( 'sport' => 'baloncesto', 'title' => 'NBA Playoffs: Celtics y Lakers encienden la carrera por el anillo con triples decisivos', 'excerpt' => 'Las superestrellas toman el control en el último cuarto con promedios históricos de eficiencia ofensiva.' ),
			array( 'sport' => 'baloncesto', 'title' => 'Euroliga: Real Madrid y Panathinaikos lideran una fase regular de altísimo voltaje', 'excerpt' => 'La defensa perimetral y el rebote ofensivo marcan diferencias en la lucha por el Final Four.' ),
			array( 'sport' => 'futbol-americano', 'title' => 'NFL rumbo al Super Bowl: los mariscales de campo estrella dominan las jugadas aéreas', 'excerpt' => 'Las ofensivas verticales y las defensas agresivas definen los puestos de comodín en ambas conferencias.' ),
			array( 'sport' => 'voleibol', 'title' => 'Voleibol internacional: potencias sudamericanas y europeas definen la liga de naciones', 'excerpt' => 'Bloqueos determinantes y saques de potencia marcan el ritmo de la temporada de selecciones.' ),
			// Combate (Boxeo & MMA/UFC)
			array( 'sport' => 'boxeo', 'title' => 'Boxeo de campeonato: unificación de cinturones en peso wélter promete guerra de 12 asaltos', 'excerpt' => 'Ambos campeones invictos cumplieron en el pesaje y prometen nocaut en una cartelera estelar en Las Vegas.' ),
			array( 'sport' => 'mma-ufc', 'title' => 'UFC pelea estelar: choque de estilos entre golpeador élite y especialista en sumisiones', 'excerpt' => 'El octágono recibe una defensa titular donde el control en la jaula y el alcance serán factores decisivos.' ),
			array( 'sport' => 'boxeo', 'title' => 'Ranking libra por libra: los pegadores latinoamericanos escalan posiciones tras nocauts clave', 'excerpt' => 'El boxeo hispano atraviesa un gran momento con campeones vigentes en múltiples divisiones.' ),
			array( 'sport' => 'mma-ufc', 'title' => 'Calendario UFC: las cinco peleas confirmadas que sacudirán las divisiones de peso ligero y pluma', 'excerpt' => 'Nuevos contendientes buscan asegurar su boleto directo a una oportunidad por el cinturón.' ),
			// Otros (Hípica, Ciclismo, eSports)
			array( 'sport' => 'hipica', 'title' => 'Hípica Internacional: favoritos listos para la recta final del Clásico del Caribe y Derby', 'excerpt' => 'Los purasangres con mejor remate en los últimos 400 metros encabezan las preferencias de los especialistas.' ),
			array( 'sport' => 'ciclismo', 'title' => 'Grandes Vueltas: escaladores definen estrategias clave para las etapas reina de alta montaña', 'excerpt' => 'El pelotón se prepara para rampas de más del 12% donde se decidirán las clasificaciones generales.' ),
			array( 'sport' => 'esports', 'title' => 'eSports Mundial: finales de League of Legends, Counter-Strike 2 y EA Sports FC rompen récords', 'excerpt' => 'Millones de espectadores en vivo siguen las series al mejor de cinco con bolsas millonarias en juego.' ),
			array( 'sport' => 'golf', 'title' => 'PGA Tour y Majors: duelo cerrado en los últimos hoyos rumbo a la chaqueta verde', 'excerpt' => 'La precisión en el juego corto y lectura de greens deciden el liderato del torneo.' ),
		);

		foreach ( $extra_articles as $idx => $art ) {
			$exists = get_page_by_title( $art['title'], OBJECT, 'post' );
			if ( $exists ) {
				continue;
			}
			$pid = wp_insert_post(
				array(
					'post_title'   => $art['title'],
					'post_excerpt' => $art['excerpt'],
					'post_content' => '<p>' . esc_html( $art['excerpt'] ) . '</p><p>Sigue toda la cobertura actualizada, estadísticas en vivo y análisis de especialistas aquí en <strong>Sportsbet Parlay</strong>.</p>',
					'post_status'  => 'publish',
					'post_type'    => 'post',
					'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( ( $idx + 5 ) * 1800 ) ),
				)
			);
			if ( ! is_wp_error( $pid ) && $pid ) {
				wp_set_object_terms( $pid, array( $art['sport'] ), 'deporte' );
				$cat = get_category_by_slug( $art['sport'] );
				if ( $cat ) {
					wp_set_post_categories( $pid, array( (int) $cat->term_id ) );
				}
			}
		}

		update_option( 'sbp_global_sports_seeded_v1', 1 );
	}

	/**
	 * Asegura que los archivos `/noticias/<deporte>/` muestren únicamente noticias (`post`) y no partidos (`sbp_match`).
	 */
	public static function filter_sport_archive_to_news( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tax( 'deporte' ) ) {
			$query->set( 'post_type', 'post' );
			$query->set( 'posts_per_page', 14 );
		}
	}

	public static function register_types(): void {
		// Taxonomía deportiva compartida por noticias (post) y partidos (sbp_match).
		register_taxonomy(
			'deporte',
			array( 'post', 'sbp_match' ),
			array(
				'labels'            => array(
					'name'          => __( 'Deportes', 'sportsbet-core' ),
					'singular_name' => __( 'Deporte', 'sportsbet-core' ),
					'menu_name'     => __( 'Deportes', 'sportsbet-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'noticias', 'with_front' => false ),
			)
		);

		// Custom Post Type: Partidos en Vivo.
		register_post_type(
			'sbp_match',
			array(
				'labels'        => array(
					'name'          => __( 'Partidos en Vivo', 'sportsbet-core' ),
					'singular_name' => __( 'Partido', 'sportsbet-core' ),
					'add_new_item'  => __( 'Añadir Partido', 'sportsbet-core' ),
					'edit_item'     => __( 'Editar Partido', 'sportsbet-core' ),
					'menu_name'     => __( 'Partidos en Vivo', 'sportsbet-core' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-awards',
				'supports'      => array( 'title', 'thumbnail' ),
				'has_archive'   => false,
				'rewrite'       => array( 'slug' => 'partido' ),
				'taxonomies'    => array( 'deporte' ),
			)
		);
	}

	public static function add_meta_boxes(): void {
		add_meta_box(
			'sbp_match_details',
			__( 'Datos del Partido y Marcador en Vivo', 'sportsbet-core' ),
			array( __CLASS__, 'render_match_metabox' ),
			'sbp_match',
			'normal',
			'high'
		);

		add_meta_box(
			'sbp_post_featured',
			__( 'Opciones Editoriales Sportsbet', 'sportsbet-core' ),
			array( __CLASS__, 'render_post_metabox' ),
			'post',
			'side',
			'high'
		);
	}

	public static function render_match_metabox( WP_Post $post ): void {
		wp_nonce_field( 'sbp_save_match_meta', 'sbp_match_nonce' );

		$liga      = (string) get_post_meta( $post->ID, '_sbp_liga', true );
		$local     = (string) get_post_meta( $post->ID, '_sbp_equipo_local', true );
		$visitante = (string) get_post_meta( $post->ID, '_sbp_equipo_visitante', true );
		$marcador  = (string) get_post_meta( $post->ID, '_sbp_marcador', true );
		$minuto    = (string) get_post_meta( $post->ID, '_sbp_minuto', true );
		$estado    = (string) get_post_meta( $post->ID, '_sbp_estado', true ) ?: 'programado';
		$stream    = (string) get_post_meta( $post->ID, '_sbp_url_transmision', true );
		?>
		<table class="form-table">
			<tr>
				<th><label for="sbp_liga">Liga / Torneo</label></th>
				<td><input type="text" id="sbp_liga" name="sbp_liga" value="<?php echo esc_attr( $liga ); ?>" class="regular-text" placeholder="Ej. LaLiga, MLB, ATP, F1" /></td>
			</tr>
			<tr>
				<th><label for="sbp_equipo_local">Equipo / Piloto Local</label></th>
				<td><input type="text" id="sbp_equipo_local" name="sbp_equipo_local" value="<?php echo esc_attr( $local ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="sbp_equipo_visitante">Equipo / Piloto Visitante</label></th>
				<td><input type="text" id="sbp_equipo_visitante" name="sbp_equipo_visitante" value="<?php echo esc_attr( $visitante ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="sbp_marcador">Marcador</label></th>
				<td><input type="text" id="sbp_marcador" name="sbp_marcador" value="<?php echo esc_attr( $marcador ); ?>" class="regular-text" placeholder="Ej. 2 - 1" /></td>
			</tr>
			<tr>
				<th><label for="sbp_minuto">Minuto / Inning / Set</label></th>
				<td><input type="text" id="sbp_minuto" name="sbp_minuto" value="<?php echo esc_attr( $minuto ); ?>" class="regular-text" placeholder="Ej. 74', 7ma Alta, Q3" /></td>
			</tr>
			<tr>
				<th><label for="sbp_estado">Estado</label></th>
				<td>
					<select id="sbp_estado" name="sbp_estado">
						<option value="programado" <?php selected( $estado, 'programado' ); ?>>Programado</option>
						<option value="en_vivo" <?php selected( $estado, 'en_vivo' ); ?>>EN VIVO</option>
						<option value="finalizado" <?php selected( $estado, 'finalizado' ); ?>>Finalizado</option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="sbp_url_transmision">URL de Transmisión / Stream</label></th>
				<td><input type="url" id="sbp_url_transmision" name="sbp_url_transmision" value="<?php echo esc_url( $stream ); ?>" class="large-text" placeholder="https://..." /></td>
			</tr>
		</table>
		<?php
	}

	public static function save_match_meta( int $post_id ): void {
		if ( ! isset( $_POST['sbp_match_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbp_match_nonce'] ) ), 'sbp_save_match_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'sbp_liga'             => '_sbp_liga',
			'sbp_equipo_local'     => '_sbp_equipo_local',
			'sbp_equipo_visitante' => '_sbp_equipo_visitante',
			'sbp_marcador'         => '_sbp_marcador',
			'sbp_minuto'           => '_sbp_minuto',
		);

		foreach ( $fields as $post_key => $meta_key ) {
			if ( isset( $_POST[ $post_key ] ) ) {
				update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) ) );
			}
		}

		$allowed_states = array( 'programado', 'en_vivo', 'finalizado' );
		$estado         = isset( $_POST['sbp_estado'] ) ? sanitize_key( wp_unslash( $_POST['sbp_estado'] ) ) : 'programado';
		if ( ! in_array( $estado, $allowed_states, true ) ) {
			$estado = 'programado';
		}
		update_post_meta( $post_id, '_sbp_estado', $estado );

		if ( isset( $_POST['sbp_url_transmision'] ) ) {
			update_post_meta( $post_id, '_sbp_url_transmision', esc_url_raw( wp_unslash( $_POST['sbp_url_transmision'] ) ) );
		}
	}

	public static function render_post_metabox( WP_Post $post ): void {
		wp_nonce_field( 'sbp_save_post_featured', 'sbp_post_featured_nonce' );
		$featured = (string) get_post_meta( $post->ID, '_sbp_etiqueta_destacada', true );
		?>
		<label>
			<input type="checkbox" name="sbp_etiqueta_destacada" value="1" <?php checked( $featured, '1' ); ?> />
			<?php esc_html_e( 'Destacar en el bloque Hero de portada', 'sportsbet-core' ); ?>
		</label>
		<?php
	}

	public static function save_post_featured_meta( int $post_id ): void {
		if ( ! isset( $_POST['sbp_post_featured_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbp_post_featured_nonce'] ) ), 'sbp_save_post_featured' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$value = ! empty( $_POST['sbp_etiqueta_destacada'] ) ? '1' : '0';
		update_post_meta( $post_id, '_sbp_etiqueta_destacada', $value );
	}
}
