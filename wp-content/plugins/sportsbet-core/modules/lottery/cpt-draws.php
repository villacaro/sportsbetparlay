<?php
/**
 * Módulo Lotería Exclusiva: EL ARREJUNTAO (Lotería de Cojedes / Servicios Integrados Triple 7).
 *
 * Producto único autorizado en Sportsbet Parlay:
 * - 5 sorteos diarios (Hora Venezuela): 10:00 AM, 1:00 PM, 4:00 PM, 7:00 PM y 11:00 PM.
 * - Modalidades oficiales: Triple A/B/C (600x), Triple + Signo (6.000x),
 *   El Arrimao 4D (6.000x), El Pegadito 5D (60.000x) y Arrejuntado Animal (40x).
 * - Sincronización de resultados oficiales desde la API de Servicios Integrados Triple 7.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_CPT {

	public const PRODUCT_SLUG = 'el-arrejuntao';
	public const PRODUCT_NAME = 'El Arrejuntao';

	public static function init(): void {
		self::register_types();
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_sbp_lottery_draw', array( __CLASS__, 'save_draw_meta' ) );
		// Migración automática: garantiza que solo existan los sorteos oficiales de El Arrejuntao.
		if ( ! get_option( 'sbp_arrejuntao_only_migrated_v1' ) ) {
			self::sync_arrejuntao_draws();
		}
	}

	/**
	 * Modalidades oficiales completas de El Arrejuntao:
	 * Terminales A/B/C, Triples A/B/C, Triple Con Signo, El Arrimao, El Pegadito y 77 Animalitos.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_arrejuntao_modalities(): array {
		return array(
			'terminal_a'         => array(
				'label'       => 'Terminal A El Arrejuntao',
				'short_label' => 'Terminal A',
				'group'       => 'combinadas',
				'short'       => '2 cifras (00–99)',
				'multiplier'  => 60,
				'placeholder' => 'Ej. 23',
				'kind'        => 'terminal',
				'digits'      => 2,
				'description' => 'Acierta las últimas 2 cifras de Triple A. Paga 60x.',
			),
			'terminal_b'         => array(
				'label'       => 'Terminal B El Arrejuntao',
				'short_label' => 'Terminal B',
				'group'       => 'combinadas',
				'short'       => '2 cifras (00–99)',
				'multiplier'  => 60,
				'placeholder' => 'Ej. 23',
				'kind'        => 'terminal',
				'digits'      => 2,
				'description' => 'Acierta las últimas 2 cifras de Triple B. Paga 60x.',
			),
			'terminal_c'         => array(
				'label'       => 'Terminal C El Arrejuntao',
				'short_label' => 'Terminal C',
				'group'       => 'combinadas',
				'short'       => '2 cifras (00–99)',
				'multiplier'  => 60,
				'placeholder' => 'Ej. 23',
				'kind'        => 'terminal',
				'digits'      => 2,
				'description' => 'Acierta las últimas 2 cifras de Triple C. Paga 60x.',
			),
			'triple_a'           => array(
				'label'       => 'Triple A El Arrejuntao',
				'short_label' => 'Triple A',
				'group'       => 'combinadas',
				'short'       => '3 cifras (000–999)',
				'multiplier'  => 600,
				'placeholder' => 'Ej. 823',
				'kind'        => 'triple',
				'digits'      => 3,
				'description' => 'Acierta las 3 cifras exactas en Triple A. Paga 600x.',
			),
			'triple_b'           => array(
				'label'       => 'Triple B El Arrejuntao',
				'short_label' => 'Triple B',
				'group'       => 'combinadas',
				'short'       => '3 cifras (000–999)',
				'multiplier'  => 600,
				'placeholder' => 'Ej. 823',
				'kind'        => 'triple',
				'digits'      => 3,
				'description' => 'Acierta las 3 cifras exactas en Triple B. Paga 600x.',
			),
			'triple_c'           => array(
				'label'       => 'Triple C El Arrejuntao',
				'short_label' => 'Triple C',
				'group'       => 'combinadas',
				'short'       => '3 cifras (000–999)',
				'multiplier'  => 600,
				'placeholder' => 'Ej. 823',
				'kind'        => 'triple',
				'digits'      => 3,
				'description' => 'Acierta las 3 cifras exactas en Triple C. Paga 600x.',
			),
			'triple_signo'       => array(
				'label'       => 'Triple Con Signo El Arrejuntao',
				'short_label' => 'Triple Con Signo',
				'group'       => 'combinadas',
				'short'       => '3 cifras + Signo',
				'multiplier'  => 6000,
				'placeholder' => 'Ej. 823 + Leo',
				'kind'        => 'zodiac',
				'digits'      => 3,
				'description' => 'Acierta las 3 cifras más el Signo Zodiacal oficial. Paga 6.000x.',
			),
			'el_arrimao'         => array(
				'label'       => 'El Arrimao El Arrejuntao',
				'short_label' => 'El Arrimao',
				'group'       => 'combinadas',
				'short'       => '4 cifras (0000–9999)',
				'multiplier'  => 6000,
				'placeholder' => 'Ej. 5823',
				'kind'        => 'arrimao',
				'digits'      => 4,
				'description' => 'Acierta las 4 cifras exactas de El Arrimao. Paga 6.000x.',
			),
			'el_pegadito'        => array(
				'label'       => 'El Pegadito El Arrejuntao',
				'short_label' => 'El Pegadito',
				'group'       => 'combinadas',
				'short'       => '5 cifras (00000–99999)',
				'multiplier'  => 60000,
				'placeholder' => 'Ej. 25823',
				'kind'        => 'pegadito',
				'digits'      => 5,
				'description' => 'Modalidad oficial de 5 cifras El Pegadito de El Arrejuntao.',
			),
			'arrejuntado_animal' => array(
				'label'       => 'Animalito El Arrejuntao',
				'short_label' => 'Animalitos (77)',
				'group'       => 'animalitos',
				'short'       => '77 Animalitos (0, 00, 01–75)',
				'multiplier'  => 40,
				'placeholder' => 'Selecciona varios animalitos a la vez',
				'kind'        => 'animal',
				'digits'      => 2,
				'description' => 'Selecciona uno o varios animalitos de la tabla oficial de 77 figuras. Paga 40x.',
			),
		);
	}

	/**
	 * Lista oficial de signos zodiacales para Triple + Signo.
	 *
	 * @return array<int, string>
	 */
	public static function get_zodiac_signs(): array {
		return array(
			'Aries', 'Tauro', 'Géminis', 'Cáncer', 'Leo', 'Virgo',
			'Libra', 'Escorpio', 'Sagitario', 'Capricornio', 'Acuario', 'Piscis',
		);
	}

	/**
	 * Tabla completa de 77 animalitos (0, 00 y 01 al 75 = 77 figuras).
	 *
	 * @return array<int, string>
	 */
	public static function get_animalitos(): array {
		return array(
			'0 - Delfín', '00 - Ballena', '01 - Carnero', '02 - Toro', '03 - Ciempiés', '04 - Alacrán',
			'05 - León', '06 - Rana', '07 - Perico', '08 - Ratón', '09 - Águila', '10 - Tigre',
			'11 - Gato', '12 - Caballo', '13 - Mono', '14 - Paloma', '15 - Zorro', '16 - Oso',
			'17 - Pavo', '18 - Burro', '19 - Chivo', '20 - Cochino', '21 - Gallo', '22 - Camello',
			'23 - Cebra', '24 - Iguana', '25 - Gallina', '26 - Vaca', '27 - Perro', '28 - Zamuro',
			'29 - Elefante', '30 - Caimán', '31 - Lapa', '32 - Ardilla', '33 - Pescado', '34 - Venado',
			'35 - Jirafa', '36 - Culebra', '37 - Tortuga', '38 - Búfalo', '39 - Lechuza', '40 - Avispa',
			'41 - Canguro', '42 - Tucán', '43 - Mariposa', '44 - Chigüire', '45 - Garza', '46 - Puma',
			'47 - Pavo Real', '48 - Puercoespín', '49 - Pereza', '50 - Canario', '51 - Pelícano', '52 - Pulpo',
			'53 - Caracol', '54 - Grillo', '55 - Oso Hormiguero', '56 - Tiburón', '57 - Pato', '58 - Hormiga',
			'59 - Pantera', '60 - Camaleón', '61 - Panda', '62 - Cachicamo', '63 - Cangrejo', '64 - Gavilán',
			'65 - Araña', '66 - Lobo', '67 - Avestruz', '68 - Jaguar', '69 - Conejo', '70 - Bisonte',
			'71 - Guacamaya', '72 - Gorila', '73 - Hipopótamo', '74 - Turpial', '75 - Guácharo',
		);
	}

	/**
	 * Devuelve la URL oficial de la ilustración PNG de cada uno de los 77 animalitos de El Arrejuntao.
	 */
	public static function get_animalito_image_url( string $raw_number ): string {
		$num = trim( $raw_number );
		if ( '00' === $num ) {
			$slug = '00';
		} elseif ( '0' === $num ) {
			$slug = '0';
		} else {
			$slug = ltrim( $num, '0' );
			if ( '' === $slug ) {
				$slug = '0';
			}
		}
		return 'https://nyc3.digitaloceanspaces.com/triple7-media/game_symbols/animalitos/el-arrejuntao/' . rawurlencode( $slug ) . '.png';
	}

	public static function register_types(): void {
		register_taxonomy(
			'tipo_loteria',
			array( 'sbp_lottery_draw' ),
			array(
				'labels'            => array(
					'name'          => __( 'Producto de Lotería', 'sportsbet-core' ),
					'singular_name' => __( 'Producto de Lotería', 'sportsbet-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'loteria-producto' ),
			)
		);

		register_post_type(
			'sbp_lottery_draw',
			array(
				'labels'       => array(
					'name'          => __( 'Sorteos El Arrejuntao', 'sportsbet-core' ),
					'singular_name' => __( 'Sorteo El Arrejuntao', 'sportsbet-core' ),
					'add_new_item'  => __( 'Nuevo Sorteo El Arrejuntao', 'sportsbet-core' ),
					'edit_item'     => __( 'Editar Sorteo El Arrejuntao', 'sportsbet-core' ),
					'menu_name'     => __( 'El Arrejuntao', 'sportsbet-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-tickets-alt',
				'supports'     => array( 'title', 'editor' ),
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'sorteo-arrejuntao' ),
				'taxonomies'   => array( 'tipo_loteria' ),
			)
		);
	}

	/**
	 * Limpia sorteos genéricos antiguos y crea los 5 horarios oficiales diarios de El Arrejuntao.
	 */
	public static function sync_arrejuntao_draws(): void {
		if ( ! term_exists( self::PRODUCT_SLUG, 'tipo_loteria' ) ) {
			wp_insert_term( 'El Arrejuntao (Lotería de Cojedes)', 'tipo_loteria', array( 'slug' => self::PRODUCT_SLUG ) );
		}

		// Eliminar sorteos de prueba que no pertenezcan a El Arrejuntao.
		$existing = get_posts(
			array(
				'post_type'      => 'sbp_lottery_draw',
				'post_status'    => 'any',
				'posts_per_page' => -1,
			)
		);
		foreach ( $existing as $p ) {
			if ( ! str_contains( strtolower( $p->post_title ), 'arrejuntao' ) ) {
				wp_delete_post( $p->ID, true );
			}
		}

		// Verificar si ya existen los 5 sorteos de El Arrejuntao.
		$current_arrejuntao = get_posts(
			array(
				'post_type'      => 'sbp_lottery_draw',
				'post_status'    => 'publish',
				'posts_per_page' => 10,
			)
		);

		if ( empty( $current_arrejuntao ) ) {
			$tz        = new DateTimeZone( 'America/Caracas' );
			$now_ve    = new DateTimeImmutable( 'now', $tz );
			$today_str = $now_ve->format( 'Y-m-d' );

			$schedules = array(
				array( 'label' => '10:00 AM', 'time' => '10:00:00', 'desc' => 'Sorteo matutino oficial de El Arrejuntao (Lotería de Cojedes).' ),
				array( 'label' => '1:00 PM',  'time' => '13:00:00', 'desc' => 'Sorteo del mediodía oficial de El Arrejuntao (Lotería de Cojedes).' ),
				array( 'label' => '4:00 PM',  'time' => '16:00:00', 'desc' => 'Sorteo vespertino oficial de El Arrejuntao (Lotería de Cojedes).' ),
				array( 'label' => '7:00 PM',  'time' => '19:00:00', 'desc' => 'Sorteo estelar de las 7:00 PM de El Arrejuntao (Lotería de Cojedes).' ),
				array( 'label' => '11:00 PM', 'time' => '23:00:00', 'desc' => 'Sorteo nocturno de cierre de El Arrejuntao (Lotería de Cojedes).' ),
			);

			foreach ( $schedules as $sched ) {
				$close_dt = new DateTimeImmutable( $today_str . ' ' . $sched['time'], $tz );
				// Si ya pasó hoy, programar para mañana para que la taquilla siempre muestre el próximo sorteo abierto.
				if ( $close_dt <= $now_ve ) {
					$close_dt = $close_dt->modify( '+1 day' );
				}

				$did = wp_insert_post(
					array(
						'post_title'   => 'El Arrejuntao — ' . $sched['label'],
						'post_content' => $sched['desc'],
						'post_status'  => 'publish',
						'post_type'    => 'sbp_lottery_draw',
					)
				);

				if ( ! is_wp_error( $did ) && $did ) {
					wp_set_object_terms( $did, array( self::PRODUCT_SLUG ), 'tipo_loteria' );
					update_post_meta( $did, '_sbp_hora_sorteo', $sched['label'] );
					update_post_meta( $did, '_sbp_hora_cierre', $close_dt->format( 'Y-m-d H:i:s' ) );
					update_post_meta( $did, '_sbp_multiplicador_pago', 600 );
					update_post_meta( $did, '_sbp_resultado_ganador', '' );
					update_post_meta( $did, '_sbp_estado_sorteo', 'abierto' );
				}
			}
		}

		update_option( 'sbp_arrejuntao_only_migrated_v1', 1 );
	}

	public static function add_meta_boxes(): void {
		add_meta_box(
			'sbp_draw_config',
			__( 'Configuración del Sorteo — El Arrejuntao', 'sportsbet-core' ),
			array( __CLASS__, 'render_draw_metabox' ),
			'sbp_lottery_draw',
			'normal',
			'high'
		);
	}

	public static function render_draw_metabox( WP_Post $post ): void {
		wp_nonce_field( 'sbp_save_draw_meta', 'sbp_draw_nonce' );

		$hora_sorteo   = (string) get_post_meta( $post->ID, '_sbp_hora_sorteo', true );
		$hora_cierre   = (string) get_post_meta( $post->ID, '_sbp_hora_cierre', true );
		$multiplicador = (string) get_post_meta( $post->ID, '_sbp_multiplicador_pago', true ) ?: '600';
		$resultado     = (string) get_post_meta( $post->ID, '_sbp_resultado_ganador', true );
		$estado        = (string) get_post_meta( $post->ID, '_sbp_estado_sorteo', true ) ?: 'abierto';
		?>
		<table class="form-table">
			<tr>
				<th><label for="sbp_hora_sorteo">Horario Oficial (Venezuela)</label></th>
				<td><input type="text" id="sbp_hora_sorteo" name="sbp_hora_sorteo" value="<?php echo esc_attr( $hora_sorteo ); ?>" class="regular-text" placeholder="10:00 AM / 1:00 PM / 4:00 PM / 7:00 PM / 11:00 PM" /></td>
			</tr>
			<tr>
				<th><label for="sbp_hora_cierre">Fecha y Hora de Cierre (YYYY-MM-DD HH:MM:SS)</label></th>
				<td><input type="text" id="sbp_hora_cierre" name="sbp_hora_cierre" value="<?php echo esc_attr( $hora_cierre ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="sbp_multiplicador_pago">Multiplicador Base Triple (ej. 600)</label></th>
				<td><input type="number" step="0.5" min="1" id="sbp_multiplicador_pago" name="sbp_multiplicador_pago" value="<?php echo esc_attr( $multiplicador ); ?>" class="small-text" /></td>
			</tr>
			<tr>
				<th><label for="sbp_resultado_ganador">Resultado Oficial Ganador</label></th>
				<td><input type="text" id="sbp_resultado_ganador" name="sbp_resultado_ganador" value="<?php echo esc_attr( $resultado ); ?>" class="regular-text" placeholder="Ej. 742 o 09 - Águila" /></td>
			</tr>
			<tr>
				<th><label for="sbp_estado_sorteo">Estado del Sorteo</label></th>
				<td>
					<select id="sbp_estado_sorteo" name="sbp_estado_sorteo">
						<option value="abierto" <?php selected( $estado, 'abierto' ); ?>>Abierto (Aceptando jugadas)</option>
						<option value="cerrado" <?php selected( $estado, 'cerrado' ); ?>>Cerrado (Esperando resultado)</option>
						<option value="liquidado" <?php selected( $estado, 'liquidado' ); ?>>Liquidado (Premios pagados)</option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function save_draw_meta( int $post_id ): void {
		if ( ! isset( $_POST['sbp_draw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbp_draw_nonce'] ) ), 'sbp_save_draw_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['sbp_hora_sorteo'] ) ) {
			update_post_meta( $post_id, '_sbp_hora_sorteo', sanitize_text_field( wp_unslash( $_POST['sbp_hora_sorteo'] ) ) );
		}
		if ( isset( $_POST['sbp_hora_cierre'] ) ) {
			update_post_meta( $post_id, '_sbp_hora_cierre', sanitize_text_field( wp_unslash( $_POST['sbp_hora_cierre'] ) ) );
		}
		if ( isset( $_POST['sbp_multiplicador_pago'] ) ) {
			$mult = max( 1.0, (float) wp_unslash( $_POST['sbp_multiplicador_pago'] ) );
			update_post_meta( $post_id, '_sbp_multiplicador_pago', $mult );
		}
		if ( isset( $_POST['sbp_resultado_ganador'] ) ) {
			update_post_meta( $post_id, '_sbp_resultado_ganador', sanitize_text_field( wp_unslash( $_POST['sbp_resultado_ganador'] ) ) );
		}
		$allowed = array( 'abierto', 'cerrado', 'liquidado' );
		$estado  = isset( $_POST['sbp_estado_sorteo'] ) ? sanitize_key( wp_unslash( $_POST['sbp_estado_sorteo'] ) ) : 'abierto';
		if ( ! in_array( $estado, $allowed, true ) ) {
			$estado = 'abierto';
		}
		update_post_meta( $post_id, '_sbp_estado_sorteo', $estado );
	}

	/**
	 * Devuelve los sorteos de El Arrejuntao ordenados por cierre más próximo.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_draws( string $status = '' ): array {
		$args = array(
			'post_type'      => 'sbp_lottery_draw',
			'post_status'    => 'publish',
			'posts_per_page' => 25,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		);

		if ( '' !== $status ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_sbp_estado_sorteo',
					'value' => sanitize_key( $status ),
				),
			);
		}

		$query = new WP_Query( $args );
		$draws = array();
		$tz    = new DateTimeZone( 'America/Caracas' );
		$now   = ( new DateTimeImmutable( 'now', $tz ) )->getTimestamp();

		foreach ( $query->posts as $post ) {
			$close_str = (string) get_post_meta( $post->ID, '_sbp_hora_cierre', true );
			$close_ts  = 0;
			if ( $close_str ) {
				try {
					$close_dt = new DateTimeImmutable( $close_str, $tz );
					$close_ts = $close_dt->getTimestamp();
				} catch ( Throwable $e ) {
					$close_ts = (int) strtotime( $close_str );
				}
			}

			$estado     = (string) get_post_meta( $post->ID, '_sbp_estado_sorteo', true ) ?: 'abierto';
			$hora_label = (string) get_post_meta( $post->ID, '_sbp_hora_sorteo', true );
			$is_open    = ( 'abierto' === $estado ) && ( ! $close_ts || $close_ts > $now );

			$draws[] = array(
				'id'            => (int) $post->ID,
				'title'         => $post->post_title,
				'description'   => wp_strip_all_tags( $post->post_content ),
				'type_slug'     => self::PRODUCT_SLUG,
				'type_name'     => 'El Arrejuntao',
				'hora_label'    => $hora_label ?: 'Horario Oficial',
				'hora_cierre'   => $close_str,
				'close_ts'      => $close_ts,
				'multiplicador' => (float) ( get_post_meta( $post->ID, '_sbp_multiplicador_pago', true ) ?: 600 ),
				'resultado'     => (string) get_post_meta( $post->ID, '_sbp_resultado_ganador', true ),
				'estado'        => $estado,
				'accepting'     => $is_open,
			);
		}

		usort(
			$draws,
			static function ( array $a, array $b ): int {
				return ( $a['close_ts'] ?: PHP_INT_MAX ) <=> ( $b['close_ts'] ?: PHP_INT_MAX );
			}
		);

		return $draws;
	}

	/**
	 * Mapa oficial de abreviaturas zodiacales de El Arrejuntao -> nombre completo e ícono.
	 *
	 * @return array<string, string>
	 */
	public static function get_zodiac_code_map(): array {
		return array(
			'ARI' => 'Aries',
			'TAU' => 'Tauro',
			'GEM' => 'Géminis',
			'CAN' => 'Cáncer',
			'LEO' => 'Leo',
			'VIR' => 'Virgo',
			'LIB' => 'Libra',
			'ESC' => 'Escorpio',
			'SAG' => 'Sagitario',
			'CAP' => 'Capricornio',
			'ACU' => 'Acuario',
			'PIS' => 'Piscis',
		);
	}

	/**
	 * Consulta los resultados oficiales publicados de El Arrejuntao (misma API de elarrejuntao.com)
	 * devolviendo los 5 horarios diarios (o 1 los domingos) con imágenes oficiales de signos y animalitos.
	 *
	 * @return array{date: string, slots: array<int, array<string, mixed>>, live_api: bool}
	 */
	public static function get_official_arrejuntao_results( string $date = '' ): array {
		$tz    = new DateTimeZone( 'America/Caracas' );
		$today = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
		if ( '' === $date || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$date = $today;
		}
		if ( $date > $today ) {
			$date = $today;
		}

		$cache_key = 'sbp_arrejuntao_v3_' . sanitize_key( $date );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && isset( $cached['slots'] ) ) {
			$cached['today'] = $today;
			return $cached;
		}

		$url  = 'https://backend.serviciosintegradostriple7.com/api/v1/products/el-arrejuntao/results/?date=' . rawurlencode( $date );
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'    => 6,
				'user-agent' => 'Mozilla/5.0 (compatible; SportsbetParlay/1.0)',
			)
		);

		$zodiac_map = self::get_zodiac_code_map();
		$by_time    = array();
		$live_api   = false;

		if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
			$json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
			if ( is_array( $json ) && isset( $json['draws'] ) && is_array( $json['draws'] ) ) {
				$live_api = true;
				foreach ( $json['draws'] as $draw ) {
					if ( empty( $draw['is_published'] ) ) {
						continue;
					}
					$raw_time = trim( (string) ( $draw['draw_time'] ?? '' ) );
					$norm_t   = ltrim( strtoupper( $raw_time ), '0' );

					$parsed_draw = array(
						'published'      => true,
						'draw_number'    => (string) ( $draw['draw_number'] ?? '' ),
						'draw_time'      => $raw_time,
						'draw_date'      => (string) ( $draw['draw_date'] ?? $date ),
						'triple_a'       => '',
						'triple_b'       => '',
						'triple_signo'   => array( 'number' => '', 'code' => '', 'name' => '', 'icon' => '' ),
						'el_arrimao'     => '',
						'el_pegadito'    => '',
						'animalito'      => array( 'number' => '', 'name' => '', 'image' => '' ),
						'official_image' => (string) ( $draw['twitter_status']['image'] ?? '' ),
					);

					foreach ( (array) ( $draw['results'] ?? array() ) as $r ) {
						$slug = strtolower( (string) ( $r['game']['slug'] ?? '' ) );
						$name = strtolower( (string) ( $r['game']['name'] ?? '' ) );
						$val  = trim( (string) ( $r['result_value'] ?? '' ) );

						if ( 'triple-a' === $slug || str_contains( $name, 'triple a' ) ) {
							$parsed_draw['triple_a'] = $val;
						} elseif ( 'triple-b' === $slug || str_contains( $name, 'triple b' ) ) {
							$parsed_draw['triple_b'] = $val;
						} elseif ( 'triple-signo' === $slug || str_contains( $name, 'signo' ) ) {
							$parts = preg_split( '/\s+/', $val );
							$num   = $parts[0] ?? $val;
							$code  = strtoupper( $parts[1] ?? '' );
							$zname = $zodiac_map[ $code ] ?? $code;
							$zicon = $code ? 'https://www.elarrejuntao.com/images/signos/' . rawurlencode( $code ) . '.png' : '';
							$parsed_draw['triple_signo'] = array(
								'number' => $num,
								'code'   => $code,
								'name'   => $zname,
								'icon'   => $zicon,
							);
						} elseif ( 'el-arrimao' === $slug || str_contains( $name, 'arrimao' ) ) {
							$parsed_draw['el_arrimao'] = $val;
						} elseif ( 'el-pegadito' === $slug || str_contains( $name, 'pegadito' ) ) {
							$parsed_draw['el_pegadito'] = $val;
						} elseif ( 'animalito' === $slug || ! empty( $r['game']['has_symbols'] ) || str_contains( $name, 'animal' ) ) {
							$aname   = (string) ( $r['symbol']['name'] ?? '' );
							$anum    = $val;
							$api_img = trim( (string) ( $r['symbol']['image'] ?? '' ) );
							$aimg    = '' !== $api_img ? $api_img : ( '' !== $anum ? 'https://www.elarrejuntao.com/images/animalitos/' . rawurlencode( $anum ) . '.png' : '' );
							$parsed_draw['animalito'] = array(
								'number' => $anum,
								'name'   => $aname,
								'image'  => $aimg,
							);
						}
					}

					$by_time[ $norm_t ] = $parsed_draw;
				}
			}
		}

		// Horarios oficiales de elarrejuntao.com: Lun–Sáb 5 sorteos, Domingos 11:00 PM.
		try {
			$dt_obj    = new DateTimeImmutable( $date, $tz );
			$is_sunday = ( '0' === $dt_obj->format( 'w' ) );
		} catch ( Throwable $e ) {
			$is_sunday = false;
		}

		$expected_times = $is_sunday
			? array( '11:00 PM' )
			: array( '10:00 AM', '1:00 PM', '4:00 PM', '7:00 PM', '11:00 PM' );

		$slots = array();
		foreach ( $expected_times as $t ) {
			$key = ltrim( strtoupper( $t ), '0' );
			if ( isset( $by_time[ $key ] ) ) {
				$slots[] = $by_time[ $key ];
			} else {
				$slots[] = array(
					'published'    => false,
					'draw_number'  => '',
					'draw_time'    => $t,
					'draw_date'    => $date,
					'triple_a'     => '',
					'triple_b'     => '',
					'triple_signo'   => array( 'number' => '', 'code' => '', 'name' => '', 'icon' => '' ),
					'el_arrimao'     => '',
					'el_pegadito'    => '',
					'animalito'      => array( 'number' => '', 'name' => '', 'image' => '' ),
					'official_image' => '',
				);
			}
		}

		$published_count = 0;
		foreach ( $slots as $s ) {
			if ( ! empty( $s['published'] ) ) {
				++$published_count;
			}
		}

		$payload = array(
			'date'            => $date,
			'today'           => $today,
			'live_api'        => $live_api,
			'published_count' => $published_count,
			'slots'           => $slots,
		);

		$is_past = ( $date < $today );
		$ttl     = ( $is_past && $live_api ) ? 6 * HOUR_IN_SECONDS : 90;
		set_transient( $cache_key, $payload, $ttl );
		return $payload;
	}

	/**
	 * Devuelve los resultados oficiales de El Arrejuntao para un rango de días anteriores (ej. Esta semana = 7 días).
	 *
	 * @return array{range: string, today: string, days: array<int, array<string, mixed>>}
	 */
	public static function get_official_arrejuntao_range( int $days = 7, string $end_date = '' ): array {
		$tz    = new DateTimeZone( 'America/Caracas' );
		$today = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
		$days  = max( 1, min( 14, $days ) );

		if ( '' === $end_date || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) || $end_date > $today ) {
			$end_date = $today;
		}

		$end_dt = new DateTimeImmutable( $end_date, $tz );
		$out    = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$d     = $end_dt->modify( '-' . $i . ' day' )->format( 'Y-m-d' );
			$out[] = self::get_official_arrejuntao_results( $d );
		}

		return array(
			'range' => 'week',
			'today' => $today,
			'days'  => $out,
		);
	}
}
