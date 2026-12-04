<?php
/**
 * Módulo Billetera Única (SBP_Wallet).
 *
 * Opera sobre `wp_sbp_wallets` y `wp_sbp_transactions` utilizando transacciones SQL
 * (`START TRANSACTION` + `SELECT ... FOR UPDATE`) para garantizar integridad financiera,
 * evitar doble gasto y servir tanto a Loterías (Fase 1) como a Casino Online (Fase 2).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Wallet {

	public static function wallets_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_wallets';
	}

	public static function transactions_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_transactions';
	}

	/**
	 * Detecta si el motor activo es SQLite (por ejemplo WordPress Playground).
	 */
	public static function is_sqlite(): bool {
		global $wpdb;
		if ( defined( 'DB_ENGINE' ) && 'sqlite' === strtolower( (string) DB_ENGINE ) ) {
			return true;
		}
		if ( defined( 'DATABASE_TYPE' ) && 'sqlite' === strtolower( (string) DATABASE_TYPE ) ) {
			return true;
		}
		return is_object( $wpdb ) && str_contains( strtolower( get_class( $wpdb ) ), 'sqlite' );
	}

	/**
	 * Detecta si la base de datos soporta bloqueo de filas InnoDB (`FOR UPDATE`).
	 */
	public static function supports_row_locking(): bool {
		return ! self::is_sqlite();
	}

	/**
	 * Garantiza que exista una fila de billetera para el usuario.
	 */
	public static function ensure_wallet( int $user_id, string $currency = 'USD' ): bool {
		global $wpdb;

		if ( $user_id <= 0 ) {
			return false;
		}

		$table    = self::wallets_table();
		$existing = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d LIMIT 1", $user_id )
		);

		if ( $existing ) {
			return true;
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'           => $user_id,
				'currency'          => sanitize_text_field( $currency ),
				'balance_available' => 0.00,
				'balance_locked'    => 0.00,
				'updated_at'        => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%f', '%s' )
		);

		return false !== $inserted;
	}

	/**
	 * Obtiene la billetera actual del usuario.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_wallet( int $user_id ): ?array {
		global $wpdb;

		if ( $user_id <= 0 ) {
			return null;
		}

		self::ensure_wallet( $user_id );
		$table = self::wallets_table();

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d LIMIT 1", $user_id ),
			ARRAY_A
		);

		if ( ! $row ) {
			return null;
		}

		return array(
			'id'                => (int) $row['id'],
			'user_id'           => (int) $row['user_id'],
			'currency'          => (string) $row['currency'],
			'balance_available' => round( (float) $row['balance_available'], 2 ),
			'balance_locked'    => round( (float) $row['balance_locked'], 2 ),
			'updated_at'        => (string) $row['updated_at'],
		);
	}

	/**
	 * Acredita saldo disponible de forma atómica y registra asiento en el libro contable.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function credit(
		int $user_id,
		float $amount,
		string $type = 'deposit',
		string $reference_id = '',
		string $notes = ''
	) {
		global $wpdb;

		$amount = round( $amount, 2 );
		if ( $user_id <= 0 || $amount <= 0.0 ) {
			return new WP_Error( 'sbp_invalid_amount', __( 'El monto a acreditar debe ser mayor a cero.', 'sportsbet-core' ) );
		}

		$allowed_types = array( 'deposit', 'lottery_win', 'casino_win', 'adjustment' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'adjustment';
		}

		self::ensure_wallet( $user_id );

		$wallets_table = self::wallets_table();
		$tx_table      = self::transactions_table();
		$lock_clause   = self::supports_row_locking() ? ' FOR UPDATE' : '';

		$wpdb->query( 'START TRANSACTION' );

		try {
			$wallet = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d LIMIT 1{$lock_clause}", $user_id ),
				ARRAY_A
			);

			if ( ! $wallet ) {
				throw new RuntimeException( 'Billetera no encontrada.' );
			}

			$new_balance = round( (float) $wallet['balance_available'] + $amount, 2 );

			$updated = $wpdb->update(
				$wallets_table,
				array(
					'balance_available' => $new_balance,
					'updated_at'        => current_time( 'mysql' ),
				),
				array( 'user_id' => $user_id ),
				array( '%f', '%s' ),
				array( '%d' )
			);

			if ( false === $updated ) {
				throw new RuntimeException( 'No se pudo actualizar el saldo.' );
			}

			$inserted = $wpdb->insert(
				$tx_table,
				array(
					'user_id'       => $user_id,
					'type'          => $type,
					'amount'        => $amount,
					'balance_after' => $new_balance,
					'reference_id'  => sanitize_text_field( $reference_id ),
					'notes'         => sanitize_textarea_field( $notes ),
					'status'        => 'completed',
					'created_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%f', '%s', '%s', '%s', '%s' )
			);

			if ( false === $inserted ) {
				throw new RuntimeException( 'No se pudo registrar la transacción.' );
			}

			$tx_id = (int) $wpdb->insert_id;
			$wpdb->query( 'COMMIT' );

			return array(
				'transaction_id'    => $tx_id,
				'balance_available' => $new_balance,
			);
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'sbp_wallet_credit_error', $e->getMessage() );
		}
	}

	/**
	 * Debita saldo disponible con bloqueo de fila (`FOR UPDATE`) impidiendo saldos negativos.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function debit(
		int $user_id,
		float $amount,
		string $type = 'lottery_bet',
		string $reference_id = '',
		string $notes = ''
	) {
		global $wpdb;

		$amount = round( $amount, 2 );
		if ( $user_id <= 0 || $amount <= 0.0 ) {
			return new WP_Error( 'sbp_invalid_amount', __( 'El monto a debitar debe ser mayor a cero.', 'sportsbet-core' ) );
		}

		$allowed_types = array( 'lottery_bet', 'casino_bet', 'withdrawal', 'adjustment' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'adjustment';
		}

		self::ensure_wallet( $user_id );

		$wallets_table = self::wallets_table();
		$tx_table      = self::transactions_table();
		$lock_clause   = self::supports_row_locking() ? ' FOR UPDATE' : '';

		$wpdb->query( 'START TRANSACTION' );

		try {
			$wallet = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d LIMIT 1{$lock_clause}", $user_id ),
				ARRAY_A
			);

			if ( ! $wallet ) {
				throw new RuntimeException( 'Billetera no encontrada.' );
			}

			$available = round( (float) $wallet['balance_available'], 2 );
			if ( $available < $amount ) {
				throw new RuntimeException( 'Saldo disponible insuficiente para realizar esta operación.' );
			}

			$new_balance = round( $available - $amount, 2 );

			$updated = $wpdb->update(
				$wallets_table,
				array(
					'balance_available' => $new_balance,
					'updated_at'        => current_time( 'mysql' ),
				),
				array( 'user_id' => $user_id ),
				array( '%f', '%s' ),
				array( '%d' )
			);

			if ( false === $updated ) {
				throw new RuntimeException( 'No se pudo actualizar el saldo.' );
			}

			$inserted = $wpdb->insert(
				$tx_table,
				array(
					'user_id'       => $user_id,
					'type'          => $type,
					'amount'        => -$amount,
					'balance_after' => $new_balance,
					'reference_id'  => sanitize_text_field( $reference_id ),
					'notes'         => sanitize_textarea_field( $notes ),
					'status'        => 'completed',
					'created_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%f', '%s', '%s', '%s', '%s' )
			);

			if ( false === $inserted ) {
				throw new RuntimeException( 'No se pudo registrar el movimiento contable.' );
			}

			$tx_id = (int) $wpdb->insert_id;
			$wpdb->query( 'COMMIT' );

			return array(
				'transaction_id'    => $tx_id,
				'balance_available' => $new_balance,
			);
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'sbp_wallet_debit_error', $e->getMessage() );
		}
	}

	/**
	 * Bloquea fondos disponibles mientras un retiro está pendiente de aprobación.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function lock_for_withdrawal( int $user_id, float $amount, string $reference_id = '', string $notes = '' ) {
		global $wpdb;

		$amount = round( $amount, 2 );
		if ( $user_id <= 0 || $amount <= 0.0 ) {
			return new WP_Error( 'sbp_invalid_amount', __( 'Monto de retiro inválido.', 'sportsbet-core' ) );
		}

		self::ensure_wallet( $user_id );
		$wallets_table = self::wallets_table();
		$tx_table      = self::transactions_table();
		$lock_clause   = self::supports_row_locking() ? ' FOR UPDATE' : '';

		$wpdb->query( 'START TRANSACTION' );

		try {
			$wallet = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$wallets_table} WHERE user_id = %d LIMIT 1{$lock_clause}", $user_id ),
				ARRAY_A
			);

			if ( ! $wallet ) {
				throw new RuntimeException( 'Billetera no encontrada.' );
			}

			$available = round( (float) $wallet['balance_available'], 2 );
			$locked    = round( (float) $wallet['balance_locked'], 2 );

			if ( $available < $amount ) {
				throw new RuntimeException( 'Saldo insuficiente para solicitar este retiro.' );
			}

			$new_available = round( $available - $amount, 2 );
			$new_locked    = round( $locked + $amount, 2 );

			$updated = $wpdb->update(
				$wallets_table,
				array(
					'balance_available' => $new_available,
					'balance_locked'    => $new_locked,
					'updated_at'        => current_time( 'mysql' ),
				),
				array( 'user_id' => $user_id ),
				array( '%f', '%f', '%s' ),
				array( '%d' )
			);

			if ( false === $updated ) {
				throw new RuntimeException( 'Error al bloquear saldo para retiro.' );
			}

			$wpdb->insert(
				$tx_table,
				array(
					'user_id'       => $user_id,
					'type'          => 'withdrawal',
					'amount'        => -$amount,
					'balance_after' => $new_available,
					'reference_id'  => sanitize_text_field( $reference_id ),
					'notes'         => sanitize_textarea_field( $notes ),
					'status'        => 'pending',
					'created_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%f', '%f', '%s', '%s', '%s', '%s' )
			);

			$tx_id = (int) $wpdb->insert_id;
			$wpdb->query( 'COMMIT' );

			return array(
				'transaction_id'    => $tx_id,
				'balance_available' => $new_available,
				'balance_locked'    => $new_locked,
			);
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'sbp_withdrawal_lock_error', $e->getMessage() );
		}
	}

	/**
	 * Devuelve el historial de movimientos del usuario.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_transactions( int $user_id, int $limit = 25 ): array {
		global $wpdb;

		$tx_table = self::transactions_table();
		$limit    = max( 1, min( 100, $limit ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tx_table} WHERE user_id = %d ORDER BY id DESC LIMIT %d",
				$user_id,
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}
}
