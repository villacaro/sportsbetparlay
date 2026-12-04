<?php
/**
 * Módulo Lotería: CPT `sbp_lottery_draw` y taxonomía `tipo_loteria`.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_CPT {

	public static function init(): void {
		self::register_types();
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_sbp_lottery_draw', array( __CLASS__, 'save_draw_meta' ) );
	}

	public static function register_types(): void {
		register_taxonomy(
			'tipo_loteria',
			array( 'sbp_lottery_draw' ),
			array(
				'labels'            => array(
					'name'          => __( 'Tipos de Lotería', 'sportsbet-core' ),
					'singular_name' => __( 'Tipo de Lotería', 'sportsbet-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'tipo-loteria' ),
			)
		);

		register_post_type(
			'sbp_lottery_draw',
			array(
				'labels'       => array(
					'name'          => __( 'Sorteos de Lotería', 'sportsbet-core' ),
					'singular_name' => __( 'Sorteo', 'sportsbet-core' ),
					'add_new_item'  => __( 'Nuevo Sorteo', 'sportsbet-core' ),
					'edit_item'     => __( 'Editar Sorteo', 'sportsbet-core' ),
					'menu_name'     => __( 'Sorteos Lotería', 'sportsbet-core' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-tickets-alt',
				'supports'     => array( 'title', 'editor' ),
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'sorteo' ),
				'taxonomies'   => array( 'tipo_loteria' ),
			)
		);
	}

	public static function add_meta_boxes(): void {
		add_meta_box(
			'sbp_draw_config',
			__( 'Configuración del Sorteo de Lotería', 'sportsbet-core' ),
			array( __CLASS__, 'render_draw_metabox' ),
			'sbp_lottery_draw',
			'normal',
			'high'
		);
	}

	public static function render_draw_metabox( WP_Post $post ): void {
		wp_nonce_field( 'sbp_save_draw_meta', 'sbp_draw_nonce' );

		$hora_cierre   = (string) get_post_meta( $post->ID, '_sbp_hora_cierre', true );
		$multiplicador = (string) get_post_meta( $post->ID, '_sbp_multiplicador_pago', true ) ?: '600';
		$resultado     = (string) get_post_meta( $post->ID, '_sbp_resultado_ganador', true );
		$estado        = (string) get_post_meta( $post->ID, '_sbp_estado_sorteo', true ) ?: 'abierto';
		?>
		<table class="form-table">
			<tr>
				<th><label for="sbp_hora_cierre">Fecha y Hora de Cierre (YYYY-MM-DD HH:MM:SS)</label></th>
				<td><input type="text" id="sbp_hora_cierre" name="sbp_hora_cierre" value="<?php echo esc_attr( $hora_cierre ); ?>" class="regular-text" placeholder="2026-12-04 19:00:00" /></td>
			</tr>
			<tr>
				<th><label for="sbp_multiplicador_pago">Multiplicador de Pago (ej. 600 = 600x)</label></th>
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
	 * Devuelve los sorteos ordenados por estado y hora de cierre.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_draws( string $status = '' ): array {
		$args = array(
			'post_type'      => 'sbp_lottery_draw',
			'post_status'    => 'publish',
			'posts_per_page' => 25,
			'orderby'        => 'date',
			'order'          => 'DESC',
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
		$now   = current_time( 'timestamp' );

		foreach ( $query->posts as $post ) {
			$terms      = wp_get_object_terms( $post->ID, 'tipo_loteria' );
			$type_slug  = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->slug : 'triples';
			$type_name  = ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0]->name : 'Triples';
			$close_str  = (string) get_post_meta( $post->ID, '_sbp_hora_cierre', true );
			$close_ts   = $close_str ? strtotime( $close_str ) : 0;
			$estado     = (string) get_post_meta( $post->ID, '_sbp_estado_sorteo', true ) ?: 'abierto';
			$is_open    = ( 'abierto' === $estado ) && ( ! $close_ts || $close_ts > $now );

			$draws[] = array(
				'id'            => (int) $post->ID,
				'title'         => $post->post_title,
				'description'   => wp_strip_all_tags( $post->post_content ),
				'type_slug'     => $type_slug,
				'type_name'     => $type_name,
				'hora_cierre'   => $close_str,
				'close_ts'      => $close_ts,
				'multiplicador' => (float) ( get_post_meta( $post->ID, '_sbp_multiplicador_pago', true ) ?: 600 ),
				'resultado'     => (string) get_post_meta( $post->ID, '_sbp_resultado_ganador', true ),
				'estado'        => $estado,
				'accepting'     => $is_open,
			);
		}

		return $draws;
	}
}
