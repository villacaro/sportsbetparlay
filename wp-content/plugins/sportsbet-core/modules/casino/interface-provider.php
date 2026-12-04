<?php
/**
 * Fase 2 — Contrato de Integración para Proveedores / Agregadores de Casino Online.
 *
 * Permite conectar cualquier agregador externo (SoftSwiss, Pragmatic, Evolution, etc.)
 * sincronizando la billetera única `wp_sbp_wallets` sin modificar el núcleo de usuarios.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SBP_Casino_Provider_Interface {

	/**
	 * Identificador único del proveedor (ej. 'pragmatic', 'evolution').
	 */
	public function get_provider_slug(): string;

	/**
	 * Devuelve el catálogo de juegos sincronizable al CPT `sbp_casino_game`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function fetch_catalog(): array;

	/**
	 * Crea una sesión autenticada y devuelve la URL segura para lanzar el juego en iframe/lobby.
	 *
	 * @return array{launch_url: string, session_token: string}|WP_Error
	 */
	public function create_launch_session( int $user_id, string $game_code, string $currency = 'USD' );

	/**
	 * Procesa callbacks de billetera (seamless wallet: balance, bet, win, rollback)
	 * delegando en SBP_Wallet::debit() y SBP_Wallet::credit().
	 *
	 * @param array<string, mixed> $payload Datos firmados del agregador.
	 * @return array<string, mixed>|WP_Error
	 */
	public function handle_seamless_callback( array $payload );
}
