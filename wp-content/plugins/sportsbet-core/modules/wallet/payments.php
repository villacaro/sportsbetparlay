<?php
/**
 * Flujo de Depósitos y Retiros (Manual / Preparado para Pasarela de Pago).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Payments {

	public static function init(): void {
		add_action( 'admin_post_sbp_request_deposit', array( __CLASS__, 'handle_deposit_form' ) );
		add_action( 'admin_post_sbp_request_withdrawal', array( __CLASS__, 'handle_withdrawal_form' ) );
	}

	/**
	 * Métodos de pago autorizados en Sportsbet Parlay (Venezuela).
	 *
	 * @return array<int, string>
	 */
	public static function allowed_methods(): array {
		return array( 'Pago Móvil', 'Banco de Venezuela', 'Bancamiga' );
	}

	/**
	 * Registra una solicitud de recarga pendiente de verificación por operador.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function create_deposit_request( int $user_id, float $amount, string $method, string $reference, array $payer_meta = array() ) {
		global $wpdb;

		$method = sanitize_text_field( $method );
		if ( ! in_array( $method, self::allowed_methods(), true ) ) {
			return new WP_Error( 'sbp_invalid_method', __( 'Método no autorizado. Usa Pago Móvil, Banco de Venezuela o Bancamiga.', 'sportsbet-core' ) );
		}

		$amount = round( $amount, 2 );
		if ( $user_id <= 0 || $amount < 5.0 || $amount > 50000.0 ) {
			return new WP_Error( 'sbp_invalid_deposit', __( 'El monto de recarga debe estar entre $5.00 y $50,000.00.', 'sportsbet-core' ) );
		}

		// Extracción automática de datos fiscales y de pago para Factura Electrónica.
		if ( class_exists( 'SBP_Lottery_Invoices' ) ) {
			SBP_Lottery_Invoices::save_player_payment_profile(
				$user_id,
				array(
					'payer_name'     => (string) ( $payer_meta['payer_name'] ?? '' ),
					'payer_cedula'   => (string) ( $payer_meta['payer_cedula'] ?? '' ),
					'payer_email'    => (string) ( $payer_meta['payer_email'] ?? '' ),
					'payment_method' => $method,
					'payment_ref'    => $reference,
				)
			);
		}

		$wallet = SBP_Wallet::get_wallet( $user_id );
		$tx_tbl = SBP_Wallet::transactions_table();
		$ced    = sanitize_text_field( (string) ( $payer_meta['payer_cedula'] ?? '' ) );
		$pname  = sanitize_text_field( (string) ( $payer_meta['payer_name'] ?? '' ) );
		$notes  = sprintf( 'Método: %s', $method );
		if ( '' !== $pname ) {
			$notes .= ' | Titular: ' . $pname;
		}
		if ( '' !== $ced ) {
			$notes .= ' | C.I./RIF: ' . strtoupper( $ced );
		}

		$inserted = $wpdb->insert(
			$tx_tbl,
			array(
				'user_id'       => $user_id,
				'type'          => 'deposit',
				'amount'        => $amount,
				'balance_after' => $wallet ? $wallet['balance_available'] : 0.00,
				'reference_id'  => sanitize_text_field( $reference ),
				'notes'         => $notes,
				'status'        => 'pending',
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%f', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'sbp_deposit_db_error', __( 'No se pudo registrar tu solicitud de recarga.', 'sportsbet-core' ) );
		}

		return array(
			'transaction_id' => (int) $wpdb->insert_id,
			'status'         => 'pending',
		);
	}

	/**
	 * Registra una solicitud de retiro bloqueando el monto solicitado.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function create_withdrawal_request( int $user_id, float $amount, string $method, string $destination ) {
		$method = sanitize_text_field( $method );
		if ( ! in_array( $method, self::allowed_methods(), true ) ) {
			return new WP_Error( 'sbp_invalid_method', __( 'Método de retiro no autorizado. Usa Pago Móvil, Banco de Venezuela o Bancamiga.', 'sportsbet-core' ) );
		}

		$amount = round( $amount, 2 );
		if ( $amount < 10.0 ) {
			return new WP_Error( 'sbp_min_withdrawal', __( 'El monto mínimo de retiro es de $10.00.', 'sportsbet-core' ) );
		}

		$ref   = 'RET-' . wp_date( 'YmdHis' );
		$notes = sprintf( 'Método: %s | Destino: %s', sanitize_text_field( $method ), sanitize_text_field( $destination ) );

		return SBP_Wallet::lock_for_withdrawal( $user_id, $amount, $ref, $notes );
	}

	/**
	 * Aprueba o rechaza una solicitud pendiente desde wp-admin (operador / admin).
	 *
	 * @return bool|WP_Error
	 */
	public static function resolve_pending_transaction( int $tx_id, string $decision, string $bank_ref_override = '', ?float $custom_comm_pct = null ) {
		global $wpdb;

		if ( ! current_user_can( 'sbp_manage_payments' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'sbp_forbidden', __( 'No tienes permisos para aprobar transacciones.', 'sportsbet-core' ) );
		}

		if ( ! in_array( $decision, array( 'approve', 'reject' ), true ) ) {
			return new WP_Error( 'sbp_invalid_decision', __( 'Acción inválida.', 'sportsbet-core' ) );
		}

		$tx_tbl      = SBP_Wallet::transactions_table();
		$wallets_tbl = SBP_Wallet::wallets_table();
		$lock_clause = SBP_Wallet::supports_row_locking() ? ' FOR UPDATE' : '';

		$wpdb->query( 'START TRANSACTION' );

		try {
			$tx = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$tx_tbl} WHERE id = %d LIMIT 1{$lock_clause}", $tx_id ),
				ARRAY_A
			);

			if ( ! $tx || 'pending' !== $tx['status'] ) {
				throw new RuntimeException( 'La transacción no existe o ya fue procesada.' );
			}

			$user_id = (int) $tx['user_id'];
			$amount  = abs( round( (float) $tx['amount'], 2 ) );
			$type    = (string) $tx['type'];

			SBP_Wallet::ensure_wallet( $user_id );
			$wallet = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$wallets_tbl} WHERE user_id = %d LIMIT 1{$lock_clause}", $user_id ),
				ARRAY_A
			);

			$available = round( (float) $wallet['balance_available'], 2 );
			$locked    = round( (float) $wallet['balance_locked'], 2 );

			if ( 'deposit' === $type ) {
				if ( 'approve' === $decision ) {
					$new_available = round( $available + $amount, 2 );
					$wpdb->update(
						$wallets_tbl,
						array(
							'balance_available' => $new_available,
							'updated_at'        => current_time( 'mysql' ),
						),
						array( 'user_id' => $user_id ),
						array( '%f', '%s' ),
						array( '%d' )
					);
					$wpdb->update(
						$tx_tbl,
						array(
							'status'        => 'completed',
							'balance_after' => $new_available,
						),
						array( 'id' => $tx_id ),
						array( '%s', '%f' ),
						array( '%d' )
					);
				} else {
					$wpdb->update(
						$tx_tbl,
						array( 'status' => 'rejected' ),
						array( 'id' => $tx_id ),
						array( '%s' ),
						array( '%d' )
					);
				}
			} elseif ( 'withdrawal' === $type ) {
				$new_locked = max( 0.00, round( $locked - $amount, 2 ) );
				if ( 'approve' === $decision ) {
					$wpdb->update(
						$wallets_tbl,
						array(
							'balance_locked' => $new_locked,
							'updated_at'     => current_time( 'mysql' ),
						),
						array( 'user_id' => $user_id ),
						array( '%f', '%s' ),
						array( '%d' )
					);
					$wpdb->update(
						$tx_tbl,
						array( 'status' => 'completed' ),
						array( 'id' => $tx_id ),
						array( '%s' ),
						array( '%d' )
					);
				} else {
					$new_available = round( $available + $amount, 2 );
					$wpdb->update(
						$wallets_tbl,
						array(
							'balance_available' => $new_available,
							'balance_locked'    => $new_locked,
							'updated_at'        => current_time( 'mysql' ),
						),
						array( 'user_id' => $user_id ),
						array( '%f', '%f', '%s' ),
						array( '%d' )
					);
					$wpdb->update(
						$tx_tbl,
						array(
							'status'        => 'rejected',
							'balance_after' => $new_available,
						),
						array( 'id' => $tx_id ),
						array( '%s', '%f' ),
						array( '%d' )
					);
				}
			}

			$wpdb->query( 'COMMIT' );

			// Registrar automáticamente en el Libro Bancario con comisión Pago Móvil si fue aprobada.
			if ( 'approve' === $decision && class_exists( 'SBP_Treasury_Admin' ) && is_array( $tx ) ) {
				SBP_Treasury_Admin::record_from_approved_wallet_tx( $tx, $bank_ref_override, $custom_comm_pct );
			}

			return true;
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'sbp_resolve_tx_error', $e->getMessage() );
		}
	}

	/**
	 * Procesa formulario POST tradicional de depósito (fallback sin JS).
	 */
	public static function handle_deposit_form(): void {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		check_admin_referer( 'sbp_deposit_action', 'sbp_deposit_nonce' );

		$amount       = isset( $_POST['amount'] ) ? (float) wp_unslash( $_POST['amount'] ) : 0.0;
		$method       = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : 'Pago Móvil';
		$ref          = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
		$payer_name   = isset( $_POST['payer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['payer_name'] ) ) : '';
		$payer_cedula = isset( $_POST['payer_cedula'] ) ? sanitize_text_field( wp_unslash( $_POST['payer_cedula'] ) ) : '';

		$res = self::create_deposit_request(
			get_current_user_id(),
			$amount,
			$method,
			$ref,
			array(
				'payer_name'   => $payer_name,
				'payer_cedula' => $payer_cedula,
			)
		);
		$url = home_url( '/mi-cuenta/' );
		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_msg', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$url = add_query_arg( 'sbp_ok', rawurlencode( 'Solicitud de recarga enviada. Un operador la validará en breve.' ), $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Procesa formulario POST tradicional de retiro (fallback sin JS).
	 */
	public static function handle_withdrawal_form(): void {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		check_admin_referer( 'sbp_withdrawal_action', 'sbp_withdrawal_nonce' );

		$amount = isset( $_POST['amount'] ) ? (float) wp_unslash( $_POST['amount'] ) : 0.0;
		$method = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : 'Pago Móvil';
		$dest   = isset( $_POST['destination'] ) ? sanitize_text_field( wp_unslash( $_POST['destination'] ) ) : '';

		$res = self::create_withdrawal_request( get_current_user_id(), $amount, $method, $dest );
		$url = home_url( '/mi-cuenta/' );
		if ( is_wp_error( $res ) ) {
			$url = add_query_arg( 'sbp_msg', rawurlencode( $res->get_error_message() ), $url );
		} else {
			$url = add_query_arg( 'sbp_ok', rawurlencode( 'Solicitud de retiro registrada. El monto quedó reservado hasta su pago.' ), $url );
		}
		wp_safe_redirect( $url );
		exit;
	}
}
