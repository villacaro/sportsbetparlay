<?php
/**
 * Panel Administrativo de Sportsbet Parlay en wp-admin:
 * - Liquidación de sorteos de lotería y pago automático de premios
 * - Aprobación/Rechazo de solicitudes de recarga y retiro
 * - Auditoría de tickets emitidos
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_sbp_admin_settle_draw', array( __CLASS__, 'handle_settle_draw' ) );
		add_action( 'admin_post_sbp_admin_resolve_tx', array( __CLASS__, 'handle_resolve_tx' ) );
	}

	public static function register_menu(): void {
		add_menu_page(
			__( 'Sportsbet Parlay', 'sportsbet-core' ),
			__( 'Sportsbet Parlay', 'sportsbet-core' ),
			'sbp_manage_lottery',
			'sbp-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-chart-area',
			26
		);

		add_submenu_page(
			'sbp-dashboard',
			__( 'Liquidar Sorteos', 'sportsbet-core' ),
			__( 'Liquidar Sorteos', 'sportsbet-core' ),
			'sbp_settle_draws',
			'sbp-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'sbp-dashboard',
			__( 'Recargas y Retiros', 'sportsbet-core' ),
			__( 'Recargas y Retiros', 'sportsbet-core' ),
			'sbp_manage_payments',
			'sbp-payments',
			array( __CLASS__, 'render_payments_page' )
		);
	}

	public static function handle_settle_draw(): void {
		if ( ! current_user_can( 'sbp_settle_draws' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_settle_draw_action', 'sbp_settle_nonce' );

		$draw_id = isset( $_POST['draw_id'] ) ? absint( $_POST['draw_id'] ) : 0;
		$winner  = isset( $_POST['winning_result'] ) ? sanitize_text_field( wp_unslash( $_POST['winning_result'] ) ) : '';

		$res = SBP_Lottery_Tickets::settle_draw( $draw_id, $winner );
		$url = admin_url( 'admin.php?page=sbp-dashboard' );

		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_err', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$msg = sprintf(
				'Sorteo liquidado (%s). Ganadores: %d | Perdedores: %d | Total pagado: $%0.2f',
				$res['winning_result'],
				$res['won_count'],
				$res['lost_count'],
				$res['total_paid']
			);
			$url = add_query_arg( 'sbp_ok', rawurlencode( $msg ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	public static function handle_resolve_tx(): void {
		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'sportsbet-core' ) );
		}
		check_admin_referer( 'sbp_resolve_tx_action', 'sbp_tx_nonce' );

		$tx_id    = isset( $_POST['tx_id'] ) ? absint( $_POST['tx_id'] ) : 0;
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

		$res = SBP_Payments::resolve_pending_transaction( $tx_id, $decision );
		$url = admin_url( 'admin.php?page=sbp-payments' );

		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_err', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$url = add_query_arg( 'sbp_ok', rawurlencode( 'Transacción procesada correctamente.' ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	public static function render_dashboard_page(): void {
		global $wpdb;

		$draws       = SBP_Lottery_CPT::get_draws();
		$tickets_tbl = SBP_Lottery_Tickets::table();
		$recent      = $wpdb->get_results( "SELECT * FROM {$tickets_tbl} ORDER BY id DESC LIMIT 20", ARRAY_A );
		?>
		<div class="wrap">
			<h1>Sportsbet Parlay — Operación y Liquidación de Loterías</h1>
			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<h2>Cargar Resultado Oficial y Liquidar Premios</h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Sorteo</th>
						<th>Tipo</th>
						<th>Cierre</th>
						<th>Pago</th>
						<th>Estado</th>
						<th>Resultado / Liquidar</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $draws as $draw ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $draw['title'] ); ?></strong></td>
							<td><?php echo esc_html( $draw['type_name'] ); ?></td>
							<td><?php echo esc_html( $draw['hora_cierre'] ); ?></td>
							<td><?php echo esc_html( (string) $draw['multiplicador'] ); ?>x</td>
							<td><code><?php echo esc_html( strtoupper( $draw['estado'] ) ); ?></code></td>
							<td>
								<?php if ( 'liquidado' === $draw['estado'] ) : ?>
									<strong style="color:#0F9D58;">Ganador: <?php echo esc_html( $draw['resultado'] ); ?></strong>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;">
										<input type="hidden" name="action" value="sbp_admin_settle_draw" />
										<input type="hidden" name="draw_id" value="<?php echo esc_attr( (string) $draw['id'] ); ?>" />
										<?php wp_nonce_field( 'sbp_settle_draw_action', 'sbp_settle_nonce' ); ?>
										<input type="text" name="winning_result" placeholder="Ej. 742" required style="width:120px;" />
										<button type="submit" class="button button-primary">Publicar y Pagar</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2 style="margin-top:28px;">Últimos Tickets Emitidos</h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Código</th>
						<th>Jugador ID</th>
						<th>Sorteo</th>
						<th>Jugada</th>
						<th>Monto</th>
						<th>Premio Potencial</th>
						<th>Estado</th>
						<th>Fecha</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $recent ) ) : ?>
						<tr><td colspan="8">Aún no se han emitido tickets.</td></tr>
					<?php else : ?>
						<?php foreach ( $recent as $t ) : ?>
							<tr>
								<td><code><?php echo esc_html( $t['ticket_code'] ); ?></code></td>
								<td>#<?php echo esc_html( (string) $t['user_id'] ); ?></td>
								<td><?php echo esc_html( get_the_title( (int) $t['draw_id'] ) ); ?></td>
								<td><strong><?php echo esc_html( $t['selection'] ); ?></strong></td>
								<td>$<?php echo esc_html( number_format( (float) $t['stake'], 2 ) ); ?></td>
								<td>$<?php echo esc_html( number_format( (float) $t['potential_payout'], 2 ) ); ?></td>
								<td><code><?php echo esc_html( strtoupper( $t['status'] ) ); ?></code></td>
								<td><?php echo esc_html( $t['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_payments_page(): void {
		global $wpdb;

		$tx_tbl  = SBP_Wallet::transactions_table();
		$pending = $wpdb->get_results(
			"SELECT * FROM {$tx_tbl} WHERE status = 'pending' AND type IN ('deposit', 'withdrawal') ORDER BY id DESC",
			ARRAY_A
		);
		?>
		<div class="wrap">
			<h1>Sportsbet Parlay — Solicitudes de Recarga y Retiro</h1>
			<?php if ( ! empty( $_GET['sbp_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_ok'] ) ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['sbp_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sbp_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Usuario</th>
						<th>Tipo</th>
						<th>Monto</th>
						<th>Referencia / Detalles</th>
						<th>Fecha</th>
						<th>Acciones</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $pending ) ) : ?>
						<tr><td colspan="7">No hay solicitudes pendientes en este momento.</td></tr>
					<?php else : ?>
						<?php foreach ( $pending as $tx ) : ?>
							<?php $u = get_userdata( (int) $tx['user_id'] ); ?>
							<tr>
								<td>#<?php echo esc_html( (string) $tx['id'] ); ?></td>
								<td><?php echo esc_html( $u ? $u->user_login : 'Usuario #' . $tx['user_id'] ); ?></td>
								<td><strong><?php echo esc_html( strtoupper( $tx['type'] ) ); ?></strong></td>
								<td>$<?php echo esc_html( number_format( abs( (float) $tx['amount'] ), 2 ) ); ?></td>
								<td><code><?php echo esc_html( $tx['reference_id'] ); ?></code><br /><small><?php echo esc_html( (string) $tx['notes'] ); ?></small></td>
								<td><?php echo esc_html( $tx['created_at'] ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
										<input type="hidden" name="action" value="sbp_admin_resolve_tx" />
										<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $tx['id'] ); ?>" />
										<input type="hidden" name="decision" value="approve" />
										<?php wp_nonce_field( 'sbp_resolve_tx_action', 'sbp_tx_nonce' ); ?>
										<button type="submit" class="button button-primary">Aprobar</button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-left:6px;">
										<input type="hidden" name="action" value="sbp_admin_resolve_tx" />
										<input type="hidden" name="tx_id" value="<?php echo esc_attr( (string) $tx['id'] ); ?>" />
										<input type="hidden" name="decision" value="reject" />
										<?php wp_nonce_field( 'sbp_resolve_tx_action', 'sbp_tx_nonce' ); ?>
										<button type="submit" class="button">Rechazar</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
