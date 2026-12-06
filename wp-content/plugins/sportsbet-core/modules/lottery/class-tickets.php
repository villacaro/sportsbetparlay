<?php
/**
 * Motor de Boletos de Lotería (`wp_sbp_lottery_tickets`).
 *
 * Emisión con validación de hora de cierre, débito atómico en billetera
 * y liquidación automática de ganadores.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Lottery_Tickets {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_lottery_tickets';
	}

	/**
	 * Genera un código único de comprobante de jugada.
	 */
	private static function generate_ticket_code(): string {
		return 'SBP-' . wp_date( 'Ymd' ) . '-' . strtoupper( substr( wp_generate_password( 8, false, false ), 0, 6 ) );
	}

	/**
	 * Registra una jugada individual o múltiples jugadas de un carrito validando saldo y cierre.
	 *
	 * @param int                             $user_id Usuario apostador.
	 * @param array<int, array<string,mixed>> $items   Lista de jugadas: draw_id, bet_type, selection, stake.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function place_cart( int $user_id, array $items, array $payer_data = array() ) {
		global $wpdb;

		if ( function_exists( 'sbp_is_public_lottery_open' ) && ! sbp_is_public_lottery_open() && ! user_can( $user_id, 'manage_options' ) ) {
			return new WP_Error(
				'sbp_lottery_locked',
				__( 'La taquilla de apuestas de El Arrejuntao está temporalmente en configuración oficial y no admite jugadas públicas todavía.', 'sportsbet-core' )
			);
		}

		if ( $user_id <= 0 ) {
			return new WP_Error( 'sbp_unauthenticated', __( 'Debes iniciar sesión para realizar jugadas.', 'sportsbet-core' ) );
		}

		if ( empty( $items ) || count( $items ) > 100 ) {
			return new WP_Error( 'sbp_invalid_cart', __( 'El ticket debe contener entre 1 y 100 jugadas.', 'sportsbet-core' ) );
		}

		$validated  = array();
		$total      = 0.00;
		$tz         = new DateTimeZone( 'America/Caracas' );
		$now_ts     = ( new DateTimeImmutable( 'now', $tz ) )->getTimestamp();
		$modalities = SBP_Lottery_CPT::get_arrejuntao_modalities();

		foreach ( $items as $item ) {
			$draw_id   = isset( $item['draw_id'] ) ? absint( $item['draw_id'] ) : 0;
			$bet_type  = isset( $item['bet_type'] ) ? sanitize_key( (string) $item['bet_type'] ) : 'triple_a';
			$selection = isset( $item['selection'] ) ? sanitize_text_field( (string) $item['selection'] ) : '';
			$stake     = isset( $item['stake'] ) ? round( (float) $item['stake'], 2 ) : 0.0;

			if ( ! isset( $modalities[ $bet_type ] ) ) {
				return new WP_Error( 'sbp_invalid_modality', __( 'Modalidad no autorizada. Solo se permiten jugadas oficiales de El Arrejuntao.', 'sportsbet-core' ) );
			}

			$draw = get_post( $draw_id );
			if ( ! $draw || 'sbp_lottery_draw' !== $draw->post_type || 'publish' !== $draw->post_status ) {
				return new WP_Error( 'sbp_invalid_draw', __( 'El horario de El Arrejuntao seleccionado no existe.', 'sportsbet-core' ) );
			}

			$estado   = (string) get_post_meta( $draw_id, '_sbp_estado_sorteo', true );
			$close_at = (string) get_post_meta( $draw_id, '_sbp_hora_cierre', true );
			$close_ts = 0;
			if ( $close_at ) {
				try {
					$close_ts = ( new DateTimeImmutable( $close_at, $tz ) )->getTimestamp();
				} catch ( Throwable $e ) {
					$close_ts = (int) strtotime( $close_at );
				}
			}

			if ( 'abierto' !== $estado || ( $close_ts && $close_ts <= $now_ts ) ) {
				return new WP_Error(
					'sbp_draw_closed',
					sprintf( __( 'El sorteo "%s" ya cerró sus apuestas.', 'sportsbet-core' ), $draw->post_title )
				);
			}

			if ( '' === $selection || strlen( $selection ) > 60 ) {
				return new WP_Error( 'sbp_invalid_selection', __( 'Debes indicar un número o animalito válido.', 'sportsbet-core' ) );
			}

			if ( $stake < 0.20 || $stake > 10000.00 ) {
				return new WP_Error( 'sbp_invalid_stake', __( 'El monto por jugada debe estar entre $0.20 (Bs. 10) y $10,000.00.', 'sportsbet-core' ) );
			}

			$multiplier       = (float) $modalities[ $bet_type ]['multiplier'];
			$potential_payout = round( $stake * $multiplier, 2 );
			$hora_label       = (string) get_post_meta( $draw_id, '_sbp_hora_sorteo', true ) ?: '11:00 PM';

			$validated[] = array(
				'draw_id'          => $draw_id,
				'draw_title'       => $draw->post_title . ' · ' . $modalities[ $bet_type ]['label'],
				'modality_label'   => (string) $modalities[ $bet_type ]['label'],
				'hora_label'       => $hora_label,
				'bet_type'         => $bet_type,
				'selection'        => $selection,
				'stake'            => $stake,
				'potential_payout' => $potential_payout,
			);
			$total = round( $total + $stake, 2 );
		}

		// Validar saldo disponible antes de debitar.
		$wallet = SBP_Wallet::get_wallet( $user_id );
		if ( ! $wallet || $wallet['balance_available'] < $total ) {
			return new WP_Error( 'sbp_insufficient_balance', __( 'Saldo insuficiente en tu billetera para cubrir el total del ticket.', 'sportsbet-core' ) );
		}

		$created_tickets = array();
		$table           = self::table();

		foreach ( $validated as $v ) {
			$code  = self::generate_ticket_code();
			$debit = SBP_Wallet::debit(
				$user_id,
				$v['stake'],
				'lottery_bet',
				$code,
				sprintf( 'Jugada %s — %s (%s)', $v['selection'], $v['draw_title'], $v['bet_type'] )
			);

			if ( is_wp_error( $debit ) ) {
				return $debit;
			}

			$inserted = $wpdb->insert(
				$table,
				array(
					'ticket_code'      => $code,
					'user_id'          => $user_id,
					'draw_id'          => $v['draw_id'],
					'bet_type'         => $v['bet_type'],
					'selection'        => $v['selection'],
					'stake'            => $v['stake'],
					'potential_payout' => $v['potential_payout'],
					'status'           => 'open',
					'created_at'       => current_time( 'mysql' ),
				),
				array( '%s', '%d', '%d', '%s', '%s', '%f', '%f', '%s', '%s' )
			);

			if ( false === $inserted ) {
				// Reembolso compensatorio si falla la inserción del boleto.
				SBP_Wallet::credit( $user_id, $v['stake'], 'adjustment', $code, 'Reverso automático por error de registro de ticket' );
				return new WP_Error( 'sbp_ticket_db_error', __( 'Error al emitir el ticket. Tu saldo fue resguardado.', 'sportsbet-core' ) );
			}

			$created_tickets[] = array(
				'id'               => (int) $wpdb->insert_id,
				'ticket_code'      => $code,
				'draw_id'          => $v['draw_id'],
				'draw_title'       => $v['draw_title'],
				'modality_label'   => $v['modality_label'],
				'hora_label'       => $v['hora_label'],
				'bet_type'         => $v['bet_type'],
				'selection'        => $v['selection'],
				'stake'            => $v['stake'],
				'potential_payout' => $v['potential_payout'],
				'status'           => 'open',
			);
		}

		$updated_wallet = SBP_Wallet::get_wallet( $user_id );
		$invoice        = class_exists( 'SBP_Lottery_Invoices' )
			? SBP_Lottery_Invoices::create_sale_ticket_invoice( $user_id, $created_tickets, $total, $payer_data )
			: null;

		return array(
			'tickets'           => $created_tickets,
			'total_staked'      => $total,
			'balance_available' => $updated_wallet ? $updated_wallet['balance_available'] : 0.00,
			'invoice'           => $invoice,
		);
	}

	/**
	 * Publica el resultado ganador de un sorteo y liquida todos los tickets abiertos.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function settle_draw( int $draw_id, string $winning_result ) {
		global $wpdb;

		if ( ! current_user_can( 'sbp_settle_draws' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'sbp_forbidden', __( 'No tienes permisos para liquidar sorteos.', 'sportsbet-core' ) );
		}

		$winning_result = trim( sanitize_text_field( $winning_result ) );
		if ( '' === $winning_result ) {
			return new WP_Error( 'sbp_empty_result', __( 'Debes ingresar el resultado oficial ganador.', 'sportsbet-core' ) );
		}

		$draw = get_post( $draw_id );
		if ( ! $draw || 'sbp_lottery_draw' !== $draw->post_type ) {
			return new WP_Error( 'sbp_invalid_draw', __( 'Sorteo no encontrado.', 'sportsbet-core' ) );
		}

		update_post_meta( $draw_id, '_sbp_resultado_ganador', $winning_result );
		update_post_meta( $draw_id, '_sbp_estado_sorteo', 'liquidado' );

		$table   = self::table();
		$tickets = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE draw_id = %d AND status = 'open'", $draw_id ),
			ARRAY_A
		);

		$won_count   = 0;
		$lost_count  = 0;
		$total_paid  = 0.00;
		$norm_winner = strtolower( $winning_result );

		foreach ( (array) $tickets as $ticket ) {
			$norm_sel = strtolower( trim( (string) $ticket['selection'] ) );
			$is_win   = ( $norm_sel === $norm_winner );

			if ( $is_win ) {
				$payout = round( (float) $ticket['potential_payout'], 2 );
				$wpdb->update(
					$table,
					array( 'status' => 'won' ),
					array( 'id' => (int) $ticket['id'] ),
					array( '%s' ),
					array( '%d' )
				);

				SBP_Wallet::credit(
					(int) $ticket['user_id'],
					$payout,
					'lottery_win',
					(string) $ticket['ticket_code'],
					sprintf( 'Premio ganador sorteo %s (Resultado: %s)', $draw->post_title, $winning_result )
				);

				++$won_count;
				$total_paid = round( $total_paid + $payout, 2 );
			} else {
				$wpdb->update(
					$table,
					array( 'status' => 'lost' ),
					array( 'id' => (int) $ticket['id'] ),
					array( '%s' ),
					array( '%d' )
				);
				++$lost_count;
			}
		}

		return array(
			'draw_id'        => $draw_id,
			'winning_result' => $winning_result,
			'won_count'      => $won_count,
			'lost_count'     => $lost_count,
			'total_paid'     => $total_paid,
		);
	}

	/**
	 * Devuelve los tickets de un usuario con el título del sorteo.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_user_tickets( int $user_id, int $limit = 30 ): array {
		global $wpdb;

		$table = self::table();
		$limit = max( 1, min( 100, $limit ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d",
				$user_id,
				$limit
			),
			ARRAY_A
		);

		$result = array();
		foreach ( (array) $rows as $row ) {
			$draw_title         = get_the_title( (int) $row['draw_id'] ) ?: 'Sorteo #' . (int) $row['draw_id'];
			$row['draw_title']  = $draw_title;
			$row['draw_result'] = (string) get_post_meta( (int) $row['draw_id'], '_sbp_resultado_ganador', true );
			$result[]           = $row;
		}

		return $result;
	}
}
