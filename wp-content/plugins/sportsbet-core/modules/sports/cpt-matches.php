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
	}

	/**
	 * Asegura que los archivos `/noticias/<deporte>/` muestren únicamente noticias (`post`) y no partidos (`sbp_match`).
	 */
	public static function filter_sport_archive_to_news( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tax( 'deporte' ) ) {
			$query->set( 'post_type', 'post' );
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
