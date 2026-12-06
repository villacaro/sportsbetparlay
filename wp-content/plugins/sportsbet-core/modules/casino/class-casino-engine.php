<?php
/**
 * Motor de Casino Online Sportsbet Parlay (Fase 2 — `SBP_Casino_Engine`).
 *
 * - Catálogo curado de juegos en 5 secciones: Slots, Casino en Vivo, Rally de Giros, Crash & Instantáneos y Nuevos.
 * - Ejecución server-side segura (RNG criptográfico `random_int()`) conectada a `SBP_Wallet` (débito `casino_bet` / crédito `casino_win`).
 * - Soporte simultáneo de Modo Demo Gratis (sin débito) y Juego Real (Billetera Única).
 * - Registro contable en `wp_sbp_casino_rounds` y feed de Últimos Ganadores.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Casino_Engine {

	public const DB_VER_OPTION          = 'sbp_casino_rounds_db_v1';
	public const PLATFORM_CONFIG_OPTION = 'sbp_casino_platform_config_v1';
	public const AUDIT_LOG_OPTION       = 'sbp_casino_audit_log_v1';

	public static function init(): void {
		self::maybe_create_table();
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sbp_casino_rounds';
	}

	public static function maybe_create_table(): void {
		if ( '1' === (string) get_option( self::DB_VER_OPTION, '' ) ) {
			return;
		}
		global $wpdb;
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			game_slug VARCHAR(64) NOT NULL,
			game_title VARCHAR(120) NOT NULL,
			engine VARCHAR(32) NOT NULL DEFAULT 'slot',
			stake_usd DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			multiplier DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			payout_usd DECIMAL(14,2) NOT NULL DEFAULT 0.00,
			result_json TEXT NULL,
			round_hash VARCHAR(64) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY idx_user_id (user_id),
			KEY idx_game_slug (game_slug),
			KEY idx_created_at (created_at)
		) {$charset};";

		dbDelta( $sql );
		update_option( self::DB_VER_OPTION, '1', false );
	}

	/**
	 * Catálogo completo de juegos de Sportsbet Casino (listo para agregadores externos + motor nativo).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_catalog(): array {
		$img_base = get_template_directory_uri() . '/assets/images/casino/';
		return array(
			// ---- SLOTS ----
			array( 'slug' => 'dulce-fortuna-1000', 'title' => 'Dulce Fortuna 1000', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Sportsbet Originals', 'rtp' => '96.5%', 'icon' => '🍬', 'image' => $img_base . 'slot-dulce-fortuna.jpg', 'img_filter' => '', 'badge' => 'HOT', 'grad' => 'linear-gradient(135deg,#EC4899 0%,#F43F5E 52%,#F59E0B 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'puertas-olimpo-vip', 'title' => 'Puertas del Olimpo', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Olympus Studio', 'rtp' => '96.5%', 'icon' => '⚡', 'image' => $img_base . 'slot-olimpo-zeus.jpg', 'img_filter' => '', 'badge' => 'TOP', 'grad' => 'linear-gradient(135deg,#6366F1 0%,#7C3AED 55%,#D946EF 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'diamantes-joker', 'title' => 'Diamantes del Joker', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Royal Reels', 'rtp' => '96.2%', 'icon' => '🃏', 'image' => $img_base . 'slot-joker-diamantes.jpg', 'img_filter' => '', 'badge' => 'POPULAR', 'grad' => 'linear-gradient(135deg,#9333EA 0%,#C026D3 55%,#F59E0B 100%)', 'min_usd' => 0.25, 'max_mult' => 40, 'is_new' => false ),
			array( 'slug' => 'bufalo-megaways', 'title' => 'Búfalo Rey Megaways', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Wild Spin', 'rtp' => '96.5%', 'icon' => '🦬', 'image' => $img_base . 'slot-bufalo-oro.jpg', 'img_filter' => '', 'badge' => 'MEGA', 'grad' => 'linear-gradient(135deg,#B45309 0%,#D97706 55%,#F59E0B 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'fiebre-oro-777', 'title' => 'Fiebre de Oro 777', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Sportsbet Originals', 'rtp' => '96.8%', 'icon' => '👑', 'image' => $img_base . 'slot-joker-diamantes.jpg', 'img_filter' => 'hue-rotate(38deg) saturate(1.15)', 'badge' => 'JACKPOT', 'grad' => 'linear-gradient(135deg,#CA8A04 0%,#EAB308 50%,#EA580C 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'reino-zeus-hades', 'title' => 'Zeus vs Hades', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Olympus Studio', 'rtp' => '96.4%', 'icon' => '🔱', 'image' => $img_base . 'slot-olimpo-zeus.jpg', 'img_filter' => 'hue-rotate(-45deg) contrast(1.08)', 'badge' => 'TOP', 'grad' => 'linear-gradient(135deg,#1D4ED8 0%,#4F46E5 50%,#BE123C 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'tesoro-caribe-splash', 'title' => 'Tesoro del Caribe', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Caribe Play', 'rtp' => '96.7%', 'icon' => '🏝️', 'image' => $img_base . 'slot-dulce-fortuna.jpg', 'img_filter' => 'hue-rotate(155deg) saturate(1.1)', 'badge' => 'VIP', 'grad' => 'linear-gradient(135deg,#0284C7 0%,#06B6D4 55%,#10B981 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => false ),
			array( 'slug' => 'noche-dragones', 'title' => 'Noche de Dragones', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Dragon Forge', 'rtp' => '96.1%', 'icon' => '🐉', 'image' => $img_base . 'slot-bufalo-oro.jpg', 'img_filter' => 'hue-rotate(-28deg) saturate(1.25)', 'badge' => 'NUEVO', 'grad' => 'linear-gradient(135deg,#991B1B 0%,#DC2626 55%,#F97316 100%)', 'min_usd' => 0.25, 'max_mult' => 45, 'is_new' => true ),
			array( 'slug' => 'frutas-clasicas-777', 'title' => 'Frutas Clásicas 777', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Retro Spin', 'rtp' => '96.4%', 'icon' => '🍒', 'image' => $img_base . 'slot-dulce-fortuna.jpg', 'img_filter' => 'hue-rotate(-20deg) contrast(1.06)', 'badge' => 'CLÁSICO', 'grad' => 'linear-gradient(135deg,#BE123C 0%,#E11D48 55%,#FB7185 100%)', 'min_usd' => 0.20, 'max_mult' => 35, 'is_new' => false ),
			array( 'slug' => 'faraon-dorado', 'title' => 'Faraón Dorado', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Luxor Games', 'rtp' => '96.3%', 'icon' => '🏺', 'image' => $img_base . 'slot-bufalo-oro.jpg', 'img_filter' => 'hue-rotate(18deg) brightness(1.04)', 'badge' => 'HOT', 'grad' => 'linear-gradient(135deg,#78350F 0%,#B45309 55%,#FBBF24 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => true ),
			array( 'slug' => 'toro-salvaje-ve', 'title' => 'Toro Salvaje VIP', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Sportsbet Originals', 'rtp' => '96.6%', 'icon' => '🐂', 'image' => $img_base . 'slot-olimpo-zeus.jpg', 'img_filter' => 'hue-rotate(75deg) saturate(1.15)', 'badge' => 'NUEVO', 'grad' => 'linear-gradient(135deg,#7F1D1D 0%,#B91C1C 55%,#F59E0B 100%)', 'min_usd' => 0.25, 'max_mult' => 50, 'is_new' => true ),
			array( 'slug' => 'monedas-strike-xxl', 'title' => 'Coin Strike XXL', 'section' => 'slots', 'engine' => 'slot', 'provider' => 'Royal Reels', 'rtp' => '96.2%', 'icon' => '🪙', 'image' => $img_base . 'slot-joker-diamantes.jpg', 'img_filter' => 'hue-rotate(110deg) saturate(1.1)', 'badge' => 'NUEVO', 'grad' => 'linear-gradient(135deg,#047857 0%,#10B981 55%,#FACC15 100%)', 'min_usd' => 0.25, 'max_mult' => 45, 'is_new' => true ),

			// ---- CASINO EN VIVO ----
			array( 'slug' => 'ruleta-europea-live', 'title' => 'Ruleta Europea VIP', 'section' => 'live', 'engine' => 'roulette', 'provider' => 'Sportsbet Live', 'rtp' => '97.3%', 'icon' => '🎡', 'image' => $img_base . 'live-ruleta-vip.jpg', 'img_filter' => '', 'badge' => 'EN VIVO', 'grad' => 'linear-gradient(135deg,#064E3B 0%,#059669 55%,#10B981 100%)', 'min_usd' => 0.50, 'max_mult' => 36, 'is_new' => false ),
			array( 'slug' => 'blackjack-vip-caracas', 'title' => 'Blackjack VIP Caracas', 'section' => 'live', 'engine' => 'blackjack', 'provider' => 'Sportsbet Live', 'rtp' => '99.1%', 'icon' => '♠️', 'image' => $img_base . 'live-blackjack-vip.jpg', 'img_filter' => '', 'badge' => 'EN VIVO', 'grad' => 'linear-gradient(135deg,#0F172A 0%,#1E293B 55%,#0F766E 100%)', 'min_usd' => 1.00, 'max_mult' => 2.5, 'is_new' => false ),
			array( 'slug' => 'mega-ruleta-relampago', 'title' => 'Mega Ruleta Relámpago', 'section' => 'live', 'engine' => 'roulette', 'provider' => 'Sportsbet Live', 'rtp' => '97.3%', 'icon' => '⚡', 'image' => $img_base . 'live-ruleta-vip.jpg', 'img_filter' => 'hue-rotate(240deg) saturate(1.2)', 'badge' => 'EN VIVO', 'grad' => 'linear-gradient(135deg,#4C1D95 0%,#7C3AED 55%,#C81D77 100%)', 'min_usd' => 0.50, 'max_mult' => 36, 'is_new' => false ),
			array( 'slug' => 'blackjack-clasico-a', 'title' => 'Blackjack Clásico A', 'section' => 'live', 'engine' => 'blackjack', 'provider' => 'Sportsbet Live', 'rtp' => '99.1%', 'icon' => '🃏', 'image' => $img_base . 'live-blackjack-vip.jpg', 'img_filter' => 'hue-rotate(190deg) contrast(1.06)', 'badge' => 'EN VIVO', 'grad' => 'linear-gradient(135deg,#1E1B4B 0%,#312E81 55%,#4338CA 100%)', 'min_usd' => 0.50, 'max_mult' => 2.5, 'is_new' => false ),
			array( 'slug' => 'baccarat-speed-1', 'title' => 'Baccarat Speed 1', 'section' => 'live', 'engine' => 'blackjack', 'provider' => 'Sportsbet Live', 'rtp' => '98.9%', 'icon' => '💎', 'image' => $img_base . 'live-blackjack-vip.jpg', 'img_filter' => 'hue-rotate(-55deg) saturate(1.25)', 'badge' => 'EN VIVO', 'grad' => 'linear-gradient(135deg,#881337 0%,#BE123C 55%,#E11D48 100%)', 'min_usd' => 1.00, 'max_mult' => 2.5, 'is_new' => false ),
			array( 'slug' => 'mega-rueda-fortuna', 'title' => 'Mega Rueda VIP', 'section' => 'live', 'engine' => 'roulette', 'provider' => 'Show Live', 'rtp' => '96.5%', 'icon' => '🎯', 'image' => $img_base . 'live-ruleta-vip.jpg', 'img_filter' => 'hue-rotate(50deg) saturate(1.18)', 'badge' => 'SHOW', 'grad' => 'linear-gradient(135deg,#9D174D 0%,#DB2777 55%,#F59E0B 100%)', 'min_usd' => 0.50, 'max_mult' => 36, 'is_new' => true ),

			// ---- AVIONES / CRASH & MINI JUEGOS ----
			array( 'slug' => 'aviator-parlay', 'title' => 'Aviator Parlay', 'section' => 'crash', 'engine' => 'crash', 'provider' => 'Sportsbet Crash', 'rtp' => '97.0%', 'icon' => '✈️', 'image' => $img_base . 'crash-aviator-parlay.jpg', 'img_filter' => '', 'badge' => 'TOP CRASH', 'grad' => 'linear-gradient(135deg,#991B1B 0%,#DC2626 55%,#111827 100%)', 'min_usd' => 0.25, 'max_mult' => 100, 'is_new' => false ),
			array( 'slug' => 'cohete-x-turbo', 'title' => 'Cohete X Turbo', 'section' => 'crash', 'engine' => 'crash', 'provider' => 'Sportsbet Crash', 'rtp' => '97.0%', 'icon' => '🚀', 'image' => $img_base . 'crash-aviator-parlay.jpg', 'img_filter' => 'hue-rotate(-55deg) saturate(1.15)', 'badge' => 'HOT', 'grad' => 'linear-gradient(135deg,#312E81 0%,#6D28D9 55%,#EC4899 100%)', 'min_usd' => 0.25, 'max_mult' => 100, 'is_new' => false ),
			array( 'slug' => 'spaceman-galaxia', 'title' => 'Spaceman Galaxia', 'section' => 'crash', 'engine' => 'crash', 'provider' => 'Cosmic Games', 'rtp' => '96.8%', 'icon' => '🧑‍🚀', 'image' => $img_base . 'crash-aviator-parlay.jpg', 'img_filter' => 'hue-rotate(140deg) saturate(1.1)', 'badge' => 'POPULAR', 'grad' => 'linear-gradient(135deg,#0F172A 0%,#1D4ED8 55%,#7C3AED 100%)', 'min_usd' => 0.25, 'max_mult' => 100, 'is_new' => false ),
			array( 'slug' => 'dados-100x', 'title' => 'Dados 100x Instant', 'section' => 'mini', 'engine' => 'dice', 'provider' => 'Sportsbet Originals', 'rtp' => '98.0%', 'icon' => '🎲', 'image' => $img_base . 'mini-plinko-dados.jpg', 'img_filter' => '', 'badge' => 'INSTANT', 'grad' => 'linear-gradient(135deg,#065F46 0%,#059669 55%,#34D399 100%)', 'min_usd' => 0.25, 'max_mult' => 20, 'is_new' => true ),
			array( 'slug' => 'plinko-turbo', 'title' => 'Plinko Turbo', 'section' => 'mini', 'engine' => 'dice', 'provider' => 'Sportsbet Originals', 'rtp' => '97.5%', 'icon' => '🟣', 'image' => $img_base . 'mini-plinko-dados.jpg', 'img_filter' => 'hue-rotate(115deg) saturate(1.15)', 'badge' => 'NUEVO', 'grad' => 'linear-gradient(135deg,#581C87 0%,#9333EA 55%,#38BDF8 100%)', 'min_usd' => 0.25, 'max_mult' => 20, 'is_new' => true ),
			array( 'slug' => 'penalti-gol', 'title' => 'Penalti Gol Express', 'section' => 'mini', 'engine' => 'dice', 'provider' => 'Sportsbet Sports', 'rtp' => '97.2%', 'icon' => '⚽', 'image' => $img_base . 'mini-plinko-dados.jpg', 'img_filter' => 'hue-rotate(-70deg) brightness(1.06)', 'badge' => 'MINI JUEGO', 'grad' => 'linear-gradient(135deg,#14532D 0%,#16A34A 55%,#FACC15 100%)', 'min_usd' => 0.25, 'max_mult' => 20, 'is_new' => true ),
		);
	}

	/**
	 * Torneos / Rally de Giros activos en el lobby.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_tournaments(): array {
		return array(
			array(
				'title'      => 'Rally de Giros · Dulce Fortuna',
				'game_slug'  => 'dulce-fortuna-1000',
				'min_bs'     => 25.00,
				'prize_bs'   => 25000.00,
				'status'     => 'En curso',
				'ends_label' => 'Hoy · 11:59 PM',
				'icon'       => '🍬',
				'grad'       => 'linear-gradient(135deg,#EC4899 0%,#F59E0B 100%)',
			),
			array(
				'title'      => 'Torneo Relámpago Aviator',
				'game_slug'  => 'aviator-parlay',
				'min_bs'     => 50.00,
				'prize_bs'   => 50000.00,
				'status'     => 'En curso',
				'ends_label' => 'Hoy · 10:00 PM',
				'icon'       => '✈️',
				'grad'       => 'linear-gradient(135deg,#DC2626 0%,#7C3AED 100%)',
			),
			array(
				'title'      => 'Desafío Ruleta VIP En Vivo',
				'game_slug'  => 'ruleta-europea-live',
				'min_bs'     => 50.00,
				'prize_bs'   => 35000.00,
				'status'     => 'Próximo',
				'ends_label' => 'Comienza: 8:00 PM',
				'icon'       => '🎡',
				'grad'       => 'linear-gradient(135deg,#059669 0%,#0284C7 100%)',
			),
			array(
				'title'      => 'Copa Blackjack Caracas',
				'game_slug'  => 'blackjack-vip-caracas',
				'min_bs'     => 100.00,
				'prize_bs'   => 40000.00,
				'status'     => 'Próximo',
				'ends_label' => 'Comienza: 9:30 PM',
				'icon'       => '♠️',
				'grad'       => 'linear-gradient(135deg,#1E293B 0%,#C81D77 100%)',
			),
		);
	}

	/**
	 * Busca un juego por slug.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function find_game( string $slug ): ?array {
		foreach ( self::get_catalog() as $g ) {
			if ( $g['slug'] === $slug ) {
				return $g;
			}
		}
		return null;
	}

	/**
	 * Devuelve los Últimos Ganadores (reales de wp_sbp_casino_rounds + respaldo dinámico del lobby).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent_winners( int $limit = 14 ): array {
		global $wpdb;
		self::maybe_create_table();
		$tbl  = self::table();
		$rate = class_exists( 'SBP_Treasury_Admin' ) ? SBP_Treasury_Admin::get_exchange_rate() : 50.0;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, game_slug, game_title, payout_usd, multiplier FROM {$tbl} WHERE payout_usd > 0 ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		$out = array();
		foreach ( (array) $rows as $r ) {
			$g     = self::find_game( (string) $r['game_slug'] );
			$uid   = (int) $r['user_id'];
			$mask  = 'USR-***' . str_pad( (string) ( $uid % 100 ), 2, '0', STR_PAD_LEFT );
			$out[] = array(
				'player'    => $mask,
				'game'      => (string) $r['game_title'],
				'slug'      => (string) $r['game_slug'],
				'icon'      => (string) ( $g['icon'] ?? '🎰' ),
				'payout_bs' => round( (float) $r['payout_usd'] * $rate, 2 ),
				'mult'      => (float) $r['multiplier'],
			);
		}

		// Completar el cintillo si hay pocas rondas todavía para mostrar ejemplos de pagos.
		$fallback = array(
			array( 'player' => 'car***92', 'game' => 'Dulce Fortuna 1000', 'slug' => 'dulce-fortuna-1000', 'icon' => '🍬', 'payout_bs' => 4250.00, 'mult' => 8.5 ),
			array( 'player' => 'jua***18', 'game' => 'Aviator Parlay', 'slug' => 'aviator-parlay', 'icon' => '✈️', 'payout_bs' => 6800.00, 'mult' => 13.6 ),
			array( 'player' => 'mar***45', 'game' => 'Puertas del Olimpo', 'slug' => 'puertas-olimpo-vip', 'icon' => '⚡', 'payout_bs' => 3150.00, 'mult' => 6.3 ),
			array( 'player' => 'lui***07', 'game' => 'Ruleta Europea', 'slug' => 'ruleta-europea-live', 'icon' => '🎡', 'payout_bs' => 9000.00, 'mult' => 18.0 ),
			array( 'player' => 'and***63', 'game' => 'Diamantes del Joker', 'slug' => 'diamantes-joker', 'icon' => '🃏', 'payout_bs' => 2400.00, 'mult' => 4.8 ),
			array( 'player' => 'jos***31', 'game' => 'Blackjack VIP', 'slug' => 'blackjack-vip-caracas', 'icon' => '♠️', 'payout_bs' => 5000.00, 'mult' => 2.5 ),
			array( 'player' => 'val***74', 'game' => 'Cohete X Turbo', 'slug' => 'cohete-x-turbo', 'icon' => '🚀', 'payout_bs' => 7500.00, 'mult' => 15.0 ),
			array( 'player' => 'ric***55', 'game' => 'Búfalo Rey', 'slug' => 'bufalo-megaways', 'icon' => '🦬', 'payout_bs' => 3800.00, 'mult' => 7.6 ),
		);
		foreach ( $fallback as $fb ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			$out[] = $fb;
		}

		return $out;
	}

	/**
	 * Ejecuta una jugada real (con débito/crédito atómico en SBP_Wallet) o jugada Demo Gratis.
	 *
	 * @param int                  $user_id ID de usuario (0 en modo demo).
	 * @param array<string, mixed> $params  game_slug, stake, mode ('demo'|'real'), bet_option, target_mult.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function play_round( int $user_id, array $params ) {
		global $wpdb;
		self::maybe_create_table();

		$slug   = sanitize_key( (string) ( $params['game_slug'] ?? '' ) );
		$mode   = ( 'real' === sanitize_key( (string) ( $params['mode'] ?? 'demo' ) ) ) ? 'real' : 'demo';
		$stake  = round( (float) ( $params['stake'] ?? 1.0 ), 2 );
		$game   = self::find_game( $slug );

		if ( ! $game ) {
			return new WP_Error( 'sbp_casino_game_not_found', 'Juego no encontrado en el catálogo.' );
		}
		if ( $stake < 0.20 || $stake > 1000.0 ) {
			return new WP_Error( 'sbp_casino_invalid_stake', 'La apuesta debe estar entre $0.20 y $1,000.00.' );
		}
		if ( 'real' === $mode && $user_id <= 0 ) {
			return new WP_Error( 'sbp_casino_auth', 'Debes iniciar sesión (+18) para jugar con dinero real.' );
		}
		if ( 'real' === $mode && $user_id > 0 ) {
			$rg_check = self::assert_player_allowed_to_play( $user_id );
			if ( is_wp_error( $rg_check ) ) {
				return $rg_check;
			}
		}

		$engine = (string) $game['engine'];
		$ref    = 'CAS-' . strtoupper( wp_generate_password( 8, false, false ) );

		// 1. Si es modo REAL, debitar atómicamente primero desde SBP_Wallet.
		$wallet_after = null;
		if ( 'real' === $mode ) {
			$debit = SBP_Wallet::debit( $user_id, $stake, 'casino_bet', $ref, 'Apuesta Casino: ' . $game['title'] );
			if ( is_wp_error( $debit ) ) {
				return $debit;
			}
			$wallet_after = (float) ( $debit['balance_available'] ?? 0 );
		}

		// 2. Resolver resultado criptográficamente justo en el servidor.
		$outcome = self::resolve_engine_outcome( $engine, $params );
		$mult    = round( (float) $outcome['multiplier'], 2 );
		$payout  = round( $stake * $mult, 2 );
		$hash    = strtoupper( substr( hash( 'sha256', $ref . '|' . $slug . '|' . wp_json_encode( $outcome ) . '|' . wp_salt( 'auth' ) ), 0, 20 ) );

		// 3. Si es modo REAL y ganó, acreditar premio atómicamente en SBP_Wallet.
		if ( 'real' === $mode ) {
			if ( $payout > 0.0 ) {
				$credit = SBP_Wallet::credit( $user_id, $payout, 'casino_win', $ref . '-WIN', sprintf( 'Premio Casino (%sx): %s', $mult, $game['title'] ) );
				if ( ! is_wp_error( $credit ) ) {
					$wallet_after = (float) ( $credit['balance_available'] ?? $wallet_after );
				}
			}

			$wpdb->insert(
				self::table(),
				array(
					'user_id'     => $user_id,
					'game_slug'   => $slug,
					'game_title'  => (string) $game['title'],
					'engine'      => $engine,
					'stake_usd'   => $stake,
					'multiplier'  => $mult,
					'payout_usd'  => $payout,
					'result_json' => wp_json_encode( $outcome ),
					'round_hash'  => $hash,
					'created_at'  => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s' )
			);
		}

		$rate = class_exists( 'SBP_Treasury_Admin' ) ? SBP_Treasury_Admin::get_exchange_rate() : 50.0;

		return array(
			'ok'                => true,
			'mode'              => $mode,
			'game_slug'         => $slug,
			'game_title'        => $game['title'],
			'engine'            => $engine,
			'stake'             => $stake,
			'multiplier'        => $mult,
			'payout'            => $payout,
			'payout_bs'         => round( $payout * $rate, 2 ),
			'won'               => $payout > 0.0,
			'outcome'           => $outcome,
			'round_hash'        => $hash,
			'balance_available' => $wallet_after,
		);
	}

	/**
	 * Resuelve el resultado según el motor de juego (`slot`, `crash`, `roulette`, `blackjack`, `dice`).
	 *
	 * @param array<string, mixed> $params Parámetros específicos de la apuesta.
	 * @return array<string, mixed>
	 */
	private static function resolve_engine_outcome( string $engine, array $params ): array {
		if ( 'crash' === $engine ) {
			$target = max( 1.10, min( 50.0, round( (float) ( $params['target_mult'] ?? 2.0 ), 2 ) ) );
			// Distribución estilo Crash (RTP ~97%): 1 / (1 - U) con edge 3%.
			$r          = random_int( 1, 10000 ) / 10000.0;
			$crash_raw  = $r <= 0.03 ? 1.00 : ( 0.97 / max( 0.01, 1.0 - $r ) );
			$crash_at   = round( min( 100.0, max( 1.00, $crash_raw ) ), 2 );
			$won        = ( $crash_at >= $target );
			return array(
				'crash_point' => $crash_at,
				'target_mult' => $target,
				'multiplier'  => $won ? $target : 0.0,
				'summary'     => $won
					? sprintf( '¡Retiraste a %0.2fx! (Crash en %0.2fx)', $target, $crash_at )
					: sprintf( 'El avión explotó en %0.2fx antes de tu objetivo (%0.2fx).', $crash_at, $target ),
			);
		}

		if ( 'roulette' === $engine ) {
			$bet    = sanitize_key( (string) ( $params['bet_option'] ?? 'rojo' ) );
			$num    = random_int( 0, 36 );
			$reds   = array( 1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36 );
			$color  = ( 0 === $num ) ? 'verde' : ( in_array( $num, $reds, true ) ? 'rojo' : 'negro' );
			$mult   = 0.0;
			if ( 'rojo' === $bet && 'rojo' === $color ) {
				$mult = 2.0;
			} elseif ( 'negro' === $bet && 'negro' === $color ) {
				$mult = 2.0;
			} elseif ( 'par' === $bet && $num > 0 && 0 === $num % 2 ) {
				$mult = 2.0;
			} elseif ( 'impar' === $bet && 1 === $num % 2 ) {
				$mult = 2.0;
			} elseif ( 'verde' === $bet && 0 === $num ) {
				$mult = 36.0;
			} elseif ( str_starts_with( $bet, 'num_' ) ) {
				$pick = (int) substr( $bet, 4 );
				if ( $pick === $num ) {
					$mult = 36.0;
				}
			}
			return array(
				'number'     => $num,
				'color'      => $color,
				'bet'        => $bet,
				'multiplier' => $mult,
				'summary'    => sprintf( 'Salió el %d (%s). %s', $num, strtoupper( $color ), $mult > 0 ? '¡Ganaste ×' . $mult . '!' : 'Suerte en la próxima vuelta.' ),
			);
		}

		if ( 'blackjack' === $engine ) {
			$ranks = array( 'A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K' );
			$suits = array( '♠', '♥', '♦', '♣' );
			$draw  = static function () use ( $ranks, $suits ): array {
				$r = $ranks[ random_int( 0, 12 ) ];
				$s = $suits[ random_int( 0, 3 ) ];
				$v = 'A' === $r ? 11 : ( in_array( $r, array( 'J', 'Q', 'K' ), true ) ? 10 : (int) $r );
				return array( 'label' => $r . $s, 'val' => $v, 'is_ace' => 'A' === $r );
			};
			$score = static function ( array $hand ): int {
				$sum  = 0;
				$aces = 0;
				foreach ( $hand as $c ) {
					$sum += $c['val'];
					if ( $c['is_ace'] ) {
						++$aces;
					}
				}
				while ( $sum > 21 && $aces > 0 ) {
					$sum -= 10;
					--$aces;
				}
				return $sum;
			};

			$p_hand = array( $draw(), $draw() );
			$d_hand = array( $draw(), $draw() );
			$p_sc   = $score( $p_hand );
			// Si jugador tiene < 16 pide 1 carta automática en modo rápido.
			if ( $p_sc < 16 ) {
				$p_hand[] = $draw();
				$p_sc     = $score( $p_hand );
			}
			$d_sc = $score( $d_hand );
			while ( $d_sc < 17 && $p_sc <= 21 ) {
				$d_hand[] = $draw();
				$d_sc     = $score( $d_hand );
			}

			$mult = 0.0;
			if ( 21 === $p_sc && 2 === count( $p_hand ) && 21 !== $d_sc ) {
				$mult = 2.5;
				$msg  = '¡BLACKJACK NATURAL 21! Pagó ×2.5.';
			} elseif ( $p_sc > 21 ) {
				$msg = sprintf( 'Te pasaste con %d. Gana la casa (%d).', $p_sc, $d_sc );
			} elseif ( $d_sc > 21 || $p_sc > $d_sc ) {
				$mult = 2.0;
				$msg  = sprintf( '¡Ganaste! Tu mano %d vence a la casa (%d).', $p_sc, $d_sc );
			} elseif ( $p_sc === $d_sc ) {
				$mult = 1.0;
				$msg  = sprintf( 'Empate en %d. Se devuelve tu apuesta.', $p_sc );
			} else {
				$msg = sprintf( 'La casa gana (%d vs tu %d).', $d_sc, $p_sc );
			}

			return array(
				'player_cards' => array_column( $p_hand, 'label' ),
				'dealer_cards' => array_column( $d_hand, 'label' ),
				'player_score' => $p_sc,
				'dealer_score' => $d_sc,
				'multiplier'   => $mult,
				'summary'      => $msg,
			);
		}

		if ( 'dice' === $engine ) {
			$choice = sanitize_key( (string) ( $params['bet_option'] ?? 'over50' ) );
			$roll   = random_int( 1, 100 );
			$mult   = 0.0;
			if ( 'over50' === $choice && $roll > 50 ) {
				$mult = 1.95;
			} elseif ( 'under50' === $choice && $roll <= 50 ) {
				$mult = 1.95;
			} elseif ( 'over75' === $choice && $roll > 75 ) {
				$mult = 3.80;
			} elseif ( 'over90' === $choice && $roll > 90 ) {
				$mult = 9.50;
			}
			return array(
				'roll'       => $roll,
				'choice'     => $choice,
				'multiplier' => $mult,
				'summary'    => sprintf( 'Resultado: %d/100. %s', $roll, $mult > 0 ? '¡Acertaste ×' . $mult . '!' : 'Inténtalo de nuevo.' ),
			);
		}

		// Motor SLOTS 3×3 (3 rodillos × 3 filas, 5 líneas de premio).
		$pool = array(
			array( 'sym' => '🍒', 'w' => 30, 'pay3' => 2.5 ),
			array( 'sym' => '🍋', 'w' => 26, 'pay3' => 3.5 ),
			array( 'sym' => '🔔', 'w' => 18, 'pay3' => 6.0 ),
			array( 'sym' => '⭐', 'w' => 12, 'pay3' => 10.0 ),
			array( 'sym' => '💎', 'w' => 9, 'pay3' => 20.0 ),
			array( 'sym' => '7️⃣', 'w' => 5, 'pay3' => 50.0 ),
		);
		$pick_sym = static function () use ( $pool ): array {
			$roll = random_int( 1, 100 );
			$acc  = 0;
			foreach ( $pool as $p ) {
				$acc += $p['w'];
				if ( $roll <= $acc ) {
					return $p;
				}
			}
			return $pool[0];
		};

		$grid = array();
		for ( $r = 0; $r < 3; $r++ ) {
			$grid[ $r ] = array( $pick_sym(), $pick_sym(), $pick_sym() );
		}

		$lines = array(
			array( array( 0, 0 ), array( 0, 1 ), array( 0, 2 ) ),
			array( array( 1, 0 ), array( 1, 1 ), array( 1, 2 ) ),
			array( array( 2, 0 ), array( 2, 1 ), array( 2, 2 ) ),
			array( array( 0, 0 ), array( 1, 1 ), array( 2, 2 ) ),
			array( array( 2, 0 ), array( 1, 1 ), array( 0, 2 ) ),
		);

		$total_mult = 0.0;
		$win_lines  = array();
		foreach ( $lines as $idx => $coords ) {
			$a = $grid[ $coords[0][0] ][ $coords[0][1] ];
			$b = $grid[ $coords[1][0] ][ $coords[1][1] ];
			$c = $grid[ $coords[2][0] ][ $coords[2][1] ];
			if ( $a['sym'] === $b['sym'] && $b['sym'] === $c['sym'] ) {
				$total_mult += (float) $a['pay3'];
				$win_lines[] = $idx + 1;
			}
		}
		// Premio menor por 2 iguales en línea central (fila 1).
		if ( 0.0 === $total_mult ) {
			$m0 = $grid[1][0]['sym'];
			$m1 = $grid[1][1]['sym'];
			$m2 = $grid[1][2]['sym'];
			if ( $m0 === $m1 || $m1 === $m2 ) {
				$total_mult = 0.8;
			}
		}

		$symbols_grid = array();
		for ( $r = 0; $r < 3; $r++ ) {
			$symbols_grid[ $r ] = array( $grid[ $r ][0]['sym'], $grid[ $r ][1]['sym'], $grid[ $r ][2]['sym'] );
		}

		return array(
			'reels'      => $symbols_grid,
			'win_lines'  => $win_lines,
			'multiplier' => round( $total_mult, 2 ),
			'summary'    => $total_mult >= 1.0
				? sprintf( '¡GANASTE ×%0.2f! (%d línea%s premiada%s)', $total_mult, max( 1, count( $win_lines ) ), count( $win_lines ) > 1 ? 's' : '', count( $win_lines ) > 1 ? 's' : '' )
				: ( $total_mult > 0 ? 'Par en línea central · Recuperaste ×0.80.' : 'Sin combinación ganadora. ¡Gira de nuevo!' ),
		);
	}

	/**
	 * Configuración operativa de la Plataforma Casino VIP (Límites, Cajero, Bonos, Agentes, KYC/AML y Riesgo).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_platform_config(): array {
		$defaults = array(
			'daily_deposit_limit_usd'     => 500.00,
			'cooling_off_hours'           => 24,
			'self_exclusion_enabled'      => 1,
			'auto_approve_payout_usd'     => 100.00,
			'manual_review_threshold_usd' => 250.00,
			'payment_cascade_enabled'     => 1,
			'welcome_bonus_pct'           => 100,
			'bonus_rollover_x'            => 15,
			'cashback_pct'                => 10,
			'free_spins_welcome'          => 50,
			'agent_model'                 => 'revshare',
			'agent_revshare_pct'          => 30,
			'agent_cpa_usd'               => 15.00,
			'agent_levels'                => 3,
			'kyc_required_payout_usd'     => 100.00,
			'multi_account_block'         => 1,
			'deposit_velocity_limit_hr'   => 5,
			'audit_trail_enabled'         => 1,
			'updated_at'                  => '',
			'updated_by'                  => '',
		);
		$saved = get_option( self::PLATFORM_CONFIG_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Guarda la configuración operativa de la plataforma de Casino con pista de auditoría.
	 *
	 * @param array<string, mixed> $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public static function save_platform_config( array $input ): array {
		$cur   = self::get_platform_config();
		$model = sanitize_key( (string) ( $input['agent_model'] ?? $cur['agent_model'] ) );
		if ( ! in_array( $model, array( 'revshare', 'cpa', 'hibrido' ), true ) ) {
			$model = 'revshare';
		}

		$user = wp_get_current_user();
		$next = array(
			'daily_deposit_limit_usd'     => max( 10.0, min( 100000.0, round( (float) ( $input['daily_deposit_limit_usd'] ?? $cur['daily_deposit_limit_usd'] ), 2 ) ) ),
			'cooling_off_hours'           => max( 1, min( 720, absint( $input['cooling_off_hours'] ?? $cur['cooling_off_hours'] ) ) ),
			'self_exclusion_enabled'      => ! empty( $input['self_exclusion_enabled'] ) ? 1 : 0,
			'auto_approve_payout_usd'     => max( 0.0, min( 50000.0, round( (float) ( $input['auto_approve_payout_usd'] ?? $cur['auto_approve_payout_usd'] ), 2 ) ) ),
			'manual_review_threshold_usd' => max( 10.0, min( 100000.0, round( (float) ( $input['manual_review_threshold_usd'] ?? $cur['manual_review_threshold_usd'] ), 2 ) ) ),
			'payment_cascade_enabled'     => ! empty( $input['payment_cascade_enabled'] ) ? 1 : 0,
			'welcome_bonus_pct'           => max( 0, min( 300, absint( $input['welcome_bonus_pct'] ?? $cur['welcome_bonus_pct'] ) ) ),
			'bonus_rollover_x'            => max( 1, min( 60, absint( $input['bonus_rollover_x'] ?? $cur['bonus_rollover_x'] ) ) ),
			'cashback_pct'                => max( 0, min( 50, absint( $input['cashback_pct'] ?? $cur['cashback_pct'] ) ) ),
			'free_spins_welcome'          => max( 0, min( 500, absint( $input['free_spins_welcome'] ?? $cur['free_spins_welcome'] ) ) ),
			'agent_model'                 => $model,
			'agent_revshare_pct'          => max( 5, min( 60, absint( $input['agent_revshare_pct'] ?? $cur['agent_revshare_pct'] ) ) ),
			'agent_cpa_usd'               => max( 0.0, min( 500.0, round( (float) ( $input['agent_cpa_usd'] ?? $cur['agent_cpa_usd'] ), 2 ) ) ),
			'agent_levels'                => max( 1, min( 5, absint( $input['agent_levels'] ?? $cur['agent_levels'] ) ) ),
			'kyc_required_payout_usd'     => max( 0.0, min( 50000.0, round( (float) ( $input['kyc_required_payout_usd'] ?? $cur['kyc_required_payout_usd'] ), 2 ) ) ),
			'multi_account_block'         => ! empty( $input['multi_account_block'] ) ? 1 : 0,
			'deposit_velocity_limit_hr'   => max( 1, min( 50, absint( $input['deposit_velocity_limit_hr'] ?? $cur['deposit_velocity_limit_hr'] ) ) ),
			'audit_trail_enabled'         => ! empty( $input['audit_trail_enabled'] ) ? 1 : 0,
			'updated_at'                  => current_time( 'mysql' ),
			'updated_by'                  => ( $user && $user->exists() ) ? (string) $user->user_login : 'admin',
		);

		update_option( self::PLATFORM_CONFIG_OPTION, $next, false );
		self::log_audit(
			'platform_config_updated',
			sprintf(
				'Límite diario $%s · Auto-retiro $%s · Bono %d%% (×%d) · Agentes %s %d%% · KYC $%s',
				number_format( (float) $next['daily_deposit_limit_usd'], 0 ),
				number_format( (float) $next['auto_approve_payout_usd'], 0 ),
				(int) $next['welcome_bonus_pct'],
				(int) $next['bonus_rollover_x'],
				strtoupper( (string) $next['agent_model'] ),
				(int) $next['agent_revshare_pct'],
				number_format( (float) $next['kyc_required_payout_usd'], 0 )
			)
		);
		return $next;
	}

	/**
	 * Registra una acción operativa firmada con hash SHA-256 y marca temporal.
	 */
	public static function log_audit( string $action, string $detail, int $actor_id = 0 ): void {
		if ( $actor_id <= 0 ) {
			$actor_id = get_current_user_id();
		}
		$user  = $actor_id > 0 ? get_userdata( $actor_id ) : null;
		$actor = $user ? (string) $user->user_login : 'sistema';
		$ts    = current_time( 'mysql' );
		$sig   = strtoupper( substr( hash( 'sha256', $ts . '|' . $actor . '|' . $action . '|' . $detail . '|' . wp_salt( 'auth' ) ), 0, 16 ) );

		$log = get_option( self::AUDIT_LOG_OPTION, array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}
		array_unshift(
			$log,
			array(
				'time'      => $ts,
				'actor'     => $actor,
				'action'    => sanitize_key( $action ),
				'detail'    => sanitize_text_field( $detail ),
				'signature' => $sig,
			)
		);
		if ( count( $log ) > 120 ) {
			$log = array_slice( $log, 0, 120 );
		}
		update_option( self::AUDIT_LOG_OPTION, $log, false );
	}

	/**
	 * Obtiene la pista de auditoría firmada más reciente.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_audit_log( int $limit = 25 ): array {
		$log = get_option( self::AUDIT_LOG_OPTION, array() );
		if ( ! is_array( $log ) ) {
			return array();
		}
		return array_slice( $log, 0, max( 1, $limit ) );
	}

	/**
	 * Configuración de Juego Responsable (límites, enfriamiento y autoexclusión) por jugador.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_user_responsible_gaming( int $user_id ): array {
		$cfg   = self::get_platform_config();
		$saved = get_user_meta( $user_id, '_sbp_rg_settings', true );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array(
			'daily_limit_usd'     => isset( $saved['daily_limit_usd'] ) ? (float) $saved['daily_limit_usd'] : (float) $cfg['daily_deposit_limit_usd'],
			'cooling_off_until'   => (int) ( $saved['cooling_off_until'] ?? 0 ),
			'self_excluded_until' => (int) ( $saved['self_excluded_until'] ?? 0 ),
		);
	}

	/**
	 * Guarda límites de Juego Responsable del jugador y firma en pista de auditoría.
	 *
	 * @param array<string, mixed> $input Datos del jugador.
	 * @return array<string, mixed>
	 */
	public static function save_user_responsible_gaming( int $user_id, array $input ): array {
		$cur = self::get_user_responsible_gaming( $user_id );
		$cfg = self::get_platform_config();
		$now = time();

		$daily = isset( $input['daily_limit_usd'] )
			? max( 10.0, min( (float) $cfg['daily_deposit_limit_usd'], round( (float) $input['daily_limit_usd'], 2 ) ) )
			: (float) $cur['daily_limit_usd'];

		$cool_until = (int) $cur['cooling_off_until'];
		$cool_hours = absint( $input['cooling_off_hours'] ?? 0 );
		if ( $cool_hours > 0 ) {
			$cool_until = max( $cool_until, $now + ( min( 168, $cool_hours ) * HOUR_IN_SECONDS ) );
		}

		$excl_until = (int) $cur['self_excluded_until'];
		$excl_days  = absint( $input['self_exclude_days'] ?? 0 );
		if ( $excl_days > 0 && ! empty( $cfg['self_exclusion_enabled'] ) ) {
			$excl_until = max( $excl_until, $now + ( min( 365, $excl_days ) * DAY_IN_SECONDS ) );
		}

		$next = array(
			'daily_limit_usd'     => $daily,
			'cooling_off_until'   => $cool_until,
			'self_excluded_until' => $excl_until,
		);
		update_user_meta( $user_id, '_sbp_rg_settings', $next );

		self::log_audit(
			'responsible_gaming_updated',
			sprintf(
				'Jugador #%d · Límite diario $%s%s%s',
				$user_id,
				number_format( $daily, 2 ),
				$cool_hours > 0 ? " · Enfriamiento {$cool_hours}h" : '',
				$excl_days > 0 ? " · Autoexclusión {$excl_days}d" : ''
			),
			$user_id
		);

		return $next;
	}

	/**
	 * Verifica si el jugador puede apostar con dinero real (enfriamiento / autoexclusión).
	 *
	 * @return true|WP_Error
	 */
	public static function assert_player_allowed_to_play( int $user_id ) {
		$rg  = self::get_user_responsible_gaming( $user_id );
		$now = time();
		if ( ! empty( $rg['self_excluded_until'] ) && (int) $rg['self_excluded_until'] > $now ) {
			return new WP_Error(
				'sbp_self_excluded',
				'Tu cuenta tiene una autoexclusión voluntaria activa hasta ' . wp_date( 'd/m/Y H:i', (int) $rg['self_excluded_until'] ) . '.'
			);
		}
		if ( ! empty( $rg['cooling_off_until'] ) && (int) $rg['cooling_off_until'] > $now ) {
			return new WP_Error(
				'sbp_cooling_off',
				'Tienes un período de enfriamiento activo hasta ' . wp_date( 'd/m/Y H:i', (int) $rg['cooling_off_until'] ) . '.'
			);
		}
		return true;
	}

	/**
	 * Estadísticas de Afiliado / Agente para un usuario (código único, enlace, referidos y comisión).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_user_affiliate_stats( int $user_id ): array {
		global $wpdb;
		$cfg  = self::get_platform_config();
		$code = 'AG-' . str_pad( (string) $user_id, 5, '0', STR_PAD_LEFT );
		$link = home_url( '/mi-cuenta/?modo=registro&ref=' . rawurlencode( $code ) );

		$referred_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = '_sbp_referral_code' AND UPPER(meta_value) = %s",
				strtoupper( $code )
			)
		);

		$model = (string) ( $cfg['agent_model'] ?? 'revshare' );
		$cpa   = (float) ( $cfg['agent_cpa_usd'] ?? 15.0 );
		$rev   = (int) ( $cfg['agent_revshare_pct'] ?? 30 );
		$est   = 'cpa' === $model ? ( $referred_count * $cpa ) : ( $referred_count * ( $cpa * 0.5 ) );

		return array(
			'agent_code'     => $code,
			'referral_url'   => $link,
			'referred_count' => $referred_count,
			'model'          => strtoupper( $model ),
			'revshare_pct'   => $rev,
			'cpa_usd'        => $cpa,
			'levels'         => (int) ( $cfg['agent_levels'] ?? 3 ),
			'est_commission' => round( $est, 2 ),
		);
	}

	/**
	 * Métricas BI en vivo (GGR, NGR, rondas, tickets y jugadores registrados).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_platform_bi_metrics(): array {
		global $wpdb;

		$rounds_table  = self::table();
		$tickets_table = $wpdb->prefix . 'sbp_tickets';

		$cas_row = $wpdb->get_row(
			"SELECT COUNT(*) AS cnt, COALESCE(SUM(stake_usd),0) AS stakes, COALESCE(SUM(payout_usd),0) AS payouts FROM {$rounds_table}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$lot_row = array( 'cnt' => 0, 'stakes' => 0.0, 'payouts' => 0.0 );
		$has_lot = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tickets_table ) );
		if ( $has_lot === $tickets_table ) {
			$tmp = $wpdb->get_row(
				"SELECT COUNT(*) AS cnt, COALESCE(SUM(stake),0) AS stakes, COALESCE(SUM(CASE WHEN status='won' THEN potential_payout ELSE 0 END),0) AS payouts FROM {$tickets_table}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
			if ( is_array( $tmp ) ) {
				$lot_row = $tmp;
			}
		}

		$players_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" );

		$cas_stakes  = (float) ( $cas_row['stakes'] ?? 0 );
		$cas_payouts = (float) ( $cas_row['payouts'] ?? 0 );
		$lot_stakes  = (float) ( $lot_row['stakes'] ?? 0 );
		$lot_payouts = (float) ( $lot_row['payouts'] ?? 0 );

		$total_stakes  = $cas_stakes + $lot_stakes;
		$total_payouts = $cas_payouts + $lot_payouts;
		$ggr           = $total_stakes - $total_payouts;
		$ngr           = $ggr * 0.88; // Neto estimado tras costos operativos/bonificación.

		return array(
			'rounds_count'    => (int) ( $cas_row['cnt'] ?? 0 ),
			'lottery_tickets' => (int) ( $lot_row['cnt'] ?? 0 ),
			'players_count'   => $players_count,
			'total_stakes'    => round( $total_stakes, 2 ),
			'total_payouts'   => round( $total_payouts, 2 ),
			'ggr_usd'         => round( $ggr, 2 ),
			'ngr_usd'         => round( $ngr, 2 ),
		);
	}
}
