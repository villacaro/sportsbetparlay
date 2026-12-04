<?php
/**
 * Gestión de roles y capacidades personalizadas de Sportsbet Parlay.
 *
 * Roles:
 * - sbp_jugador: Usuario apostador (billetera propia, compra de tickets, recargas/retiros).
 * - sbp_operador_loteria: Operador de sorteos (carga resultados, liquida tickets, aprueba recargas).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Roles {

	public static function register(): void {
		// Rol Jugador.
		add_role(
			'sbp_jugador',
			__( 'Jugador Sportsbet', 'sportsbet-core' ),
			array(
				'read'                => true,
				'sbp_play_lottery'    => true,
				'sbp_view_own_wallet' => true,
			)
		);

		// Rol Operador de Lotería.
		add_role(
			'sbp_operador_loteria',
			__( 'Operador de Lotería', 'sportsbet-core' ),
			array(
				'read'                     => true,
				'edit_posts'               => true,
				'publish_posts'            => true,
				'sbp_manage_lottery'       => true,
				'sbp_settle_draws'         => true,
				'sbp_manage_payments'      => true,
				'sbp_manage_matches'       => true,
				'sbp_view_all_tickets'     => true,
			)
		);

		// Conceder todas las capacidades personalizadas al Administrador.
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$caps = array(
				'sbp_play_lottery',
				'sbp_view_own_wallet',
				'sbp_manage_lottery',
				'sbp_settle_draws',
				'sbp_manage_payments',
				'sbp_manage_matches',
				'sbp_view_all_tickets',
			);
			foreach ( $caps as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	public static function remove(): void {
		remove_role( 'sbp_jugador' );
		remove_role( 'sbp_operador_loteria' );
	}
}
