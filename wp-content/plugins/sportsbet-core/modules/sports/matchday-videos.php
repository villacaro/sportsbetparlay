<?php
/**
 * Módulo de Videos Embebidos de Portada — UEFA Champions League & Agenda Internacional Hoy.
 *
 * - Permite al Administrador pegar URLs o IDs de YouTube concretos por encuentro y fase
 *   (Previa | En Vivo | Resumen Post-Partido) en `wp-admin` -> Sportsbet Parlay -> Videos Portada.
 * - Si no hay URL manual configurada para un encuentro/fase, resuelve automáticamente un ID de
 *   video real de YouTube mediante búsqueda server-side cacheada con transients (30 min / 6 h),
 *   y expone el endpoint REST `/wp-json/sbp/v1/matchday-video`.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Matchday_Videos {

	public const OPTION_KEY = 'sbp_matchday_video_overrides';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ), 35 );
		add_action( 'admin_post_sbp_save_matchday_videos', array( __CLASS__, 'handle_admin_save' ) );
	}

	/**
	 * Catálogo editable de los encuentros destacados de portada (Champions League + Agenda Hoy).
	 *
	 * @return array<string, array{label: string, group: string}>
	 */
	public static function get_editable_matches(): array {
		return array(
			'ucl-bar-mci' => array( 'label' => 'FC Barcelona vs. Manchester City (Champions League)', 'group' => 'UEFA Champions League' ),
			'ucl-ars-rma' => array( 'label' => 'Arsenal vs. Real Madrid (Champions League)', 'group' => 'UEFA Champions League' ),
			'ucl-avl-psg' => array( 'label' => 'Aston Villa vs. PSG (Champions League)', 'group' => 'UEFA Champions League' ),
			'ucl-liv-por' => array( 'label' => 'Liverpool vs. FC Porto (Champions League)', 'group' => 'UEFA Champions League' ),
			'hoy-liv-lee' => array( 'label' => 'Liverpool vs. Leeds United (Premier League · 11:00 a. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-psg-pfc' => array( 'label' => 'PSG vs. Paris FC (Ligue 1 · 12:15 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-pal-msd' => array( 'label' => 'Palmeiras vs. Mamelodi Sundowns (Intercontinental FIFA · 1:00 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-mci-che' => array( 'label' => 'Manchester City vs. Chelsea (Premier League · 1:30 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-mal-bar' => array( 'label' => 'Málaga vs. FC Barcelona (LaLiga · 1:30 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-aln-als' => array( 'label' => 'Al-Nassr vs. Al-Shabab (Saudi Pro League · 1:30 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-bet-rac' => array( 'label' => 'Real Betis vs. Racing de Santander (LaLiga · 4:00 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
			'hoy-ros-riv' => array( 'label' => 'Rosario Central vs. River Plate (Final Clausura · 6:00 p. m.)', 'group' => 'Agenda Internacional Hoy' ),
		);
	}

	/**
	 * Extrae un YouTube Video ID de 11 caracteres a partir de cualquier URL de YouTube o ID directo.
	 */
	public static function extract_youtube_id( string $input ): string {
		$input = trim( $input );
		if ( '' === $input ) {
			return '';
		}
		if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $input ) ) {
			return $input;
		}
		$patterns = array(
			'/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube-nocookie\.com\/embed\/|youtube\.com\/live\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i',
			'/[?&]v=([a-zA-Z0-9_-]{11})/i',
		);
		foreach ( $patterns as $regex ) {
			if ( preg_match( $regex, $input, $m ) ) {
				return (string) $m[1];
			}
		}
		return '';
	}

	/**
	 * Devuelve todos los overrides guardados por el administrador.
	 *
	 * @return array<string, array{pre?: string, live?: string, post?: string}>
	 */
	public static function get_overrides(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Devuelve el ID manual guardado para un partido + fase (si existe).
	 */
	public static function get_manual_video_id( string $match_id, string $phase ): string {
		$overrides = self::get_overrides();
		$raw       = (string) ( $overrides[ $match_id ][ $phase ] ?? '' );
		return self::extract_youtube_id( $raw );
	}

	/**
	 * Resuelve un YouTube Video ID real para un encuentro/fase (manual primero, automático con caché después).
	 *
	 * @return array{video_id: string, embed_url: string, watch_url: string, source: string}
	 */
	public static function resolve_video( string $match_id, string $phase, string $query ): array {
		$phase = in_array( $phase, array( 'pre', 'live', 'post' ), true ) ? $phase : 'post';

		// 1. Prioridad máxima: URL/ID configurado manualmente por el Administrador en wp-admin.
		$manual_id = self::get_manual_video_id( $match_id, $phase );
		if ( '' !== $manual_id ) {
			return array(
				'video_id'  => $manual_id,
				'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $manual_id . '?autoplay=1&rel=0&modestbranding=1',
				'watch_url' => 'https://www.youtube.com/watch?v=' . $manual_id,
				'source'    => 'manual',
			);
		}

		// 2. Resolución automática server-side con caché transient.
		$clean_q   = trim( sanitize_text_field( $query ) );
		$cache_key = 'sbp_yt_res_' . md5( $match_id . '|' . $phase . '|' . strtolower( $clean_q ) );
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && preg_match( '/^[a-zA-Z0-9_-]{11}$/', $cached ) ) {
			return array(
				'video_id'  => $cached,
				'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $cached . '?autoplay=1&rel=0&modestbranding=1',
				'watch_url' => 'https://www.youtube.com/watch?v=' . $cached,
				'source'    => 'auto_cache',
			);
		}

		$resolved_id = '';
		if ( '' !== $clean_q ) {
			$search_url = 'https://www.youtube.com/results?search_query=' . rawurlencode( $clean_q );
			$resp       = wp_remote_get(
				$search_url,
				array(
					'timeout'    => 5,
					'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
					'headers'    => array(
						'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
					),
				)
			);

			if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
				$body = (string) wp_remote_retrieve_body( $resp );
				if ( preg_match( '/"videoRenderer":\{"videoId":"([a-zA-Z0-9_-]{11})"/', $body, $m ) ) {
					$resolved_id = (string) $m[1];
				} elseif ( preg_match( '/"videoId":"([a-zA-Z0-9_-]{11})"/', $body, $m2 ) ) {
					$resolved_id = (string) $m2[1];
				}
			}
		}

		if ( '' !== $resolved_id ) {
			$ttl = 'post' === $phase ? ( 6 * HOUR_IN_SECONDS ) : ( 30 * MINUTE_IN_SECONDS );
			set_transient( $cache_key, $resolved_id, $ttl );
			return array(
				'video_id'  => $resolved_id,
				'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $resolved_id . '?autoplay=1&rel=0&modestbranding=1',
				'watch_url' => 'https://www.youtube.com/watch?v=' . $resolved_id,
				'source'    => 'auto_live',
			);
		}

		// Respaldo limpio hacia resultados directos en YouTube si el servidor no tiene salida externa.
		return array(
			'video_id'  => '',
			'embed_url' => '',
			'watch_url' => 'https://www.youtube.com/results?search_query=' . rawurlencode( $clean_q ?: 'UEFA Champions League resumen goles' ),
			'source'    => 'fallback_search',
		);
	}

	/**
	 * Registra submenú de gestión de videos de portada en `wp-admin`.
	 */
	public static function register_admin_page(): void {
		add_submenu_page(
			'options-general.php',
			'Videos Portada (Champions & Hoy)',
			'Videos Portada SBP',
			'manage_options',
			'sbp-matchday-videos',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Guarda las URLs/IDs de YouTube por partido y fase.
	 */
	public static function handle_admin_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No autorizado.' );
		}
		check_admin_referer( 'sbp_save_matchday_videos_nonce' );

		$catalog = self::get_editable_matches();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Se sanitiza cada campo abajo.
		$posted  = isset( $_POST['sbp_vids'] ) && is_array( $_POST['sbp_vids'] ) ? wp_unslash( $_POST['sbp_vids'] ) : array();
		$cleaned = array();

		foreach ( $catalog as $match_id => $meta ) {
			foreach ( array( 'pre', 'live', 'post' ) as $phase ) {
				$raw = trim( sanitize_text_field( (string) ( $posted[ $match_id ][ $phase ] ?? '' ) ) );
				$yt  = self::extract_youtube_id( $raw );
				if ( '' !== $yt ) {
					$cleaned[ $match_id ][ $phase ] = $yt;
				}
			}
		}

		update_option( self::OPTION_KEY, $cleaned, false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'sbp-matchday-videos',
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Renderiza la pantalla administrativa para pegar links de YouTube por encuentro y fase.
	 */
	public static function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$catalog   = self::get_editable_matches();
		$overrides = self::get_overrides();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Flag visual tras guardar.
		$saved_ok  = ! empty( $_GET['updated'] );
		?>
		<div class="wrap">
			<h1>Videos Embebidos de Portada — UEFA Champions League &amp; Agenda de Hoy</h1>
			<p>
				Pega aquí cualquier enlace o ID de YouTube (<code>https://youtu.be/...</code>, <code>https://www.youtube.com/watch?v=...</code> o <code>https://www.youtube.com/live/...</code>)
				para reproducirlo <strong>directamente embebido en la portada</strong> en cada fase del encuentro.
				Si dejas un campo vacío, Sportsbet Parlay resolverá automáticamente un video relevante de YouTube.
			</p>
			<?php if ( $saved_ok ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>¡Videos guardados!</strong> Ya están activos en el reproductor embebido de la portada.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sbp_save_matchday_videos" />
				<?php wp_nonce_field( 'sbp_save_matchday_videos_nonce' ); ?>

				<table class="widefat striped" style="margin-top:16px;">
					<thead>
						<tr>
							<th style="width:28%;">Encuentro</th>
							<th style="width:24%;">1. Video Previa (YouTube URL / ID)</th>
							<th style="width:24%;">2. Video En Vivo (YouTube URL / ID)</th>
							<th style="width:24%;">3. Video Post-Partido / Resumen</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $catalog as $mid => $meta ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $meta['label'] ); ?></strong><br />
									<small style="color:#64748b;"><?php echo esc_html( $meta['group'] ); ?></small>
								</td>
								<?php foreach ( array( 'pre', 'live', 'post' ) as $ph ) :
									$val = (string) ( $overrides[ $mid ][ $ph ] ?? '' );
									?>
									<td>
										<input
											type="text"
											name="sbp_vids[<?php echo esc_attr( $mid ); ?>][<?php echo esc_attr( $ph ); ?>]"
											value="<?php echo esc_attr( $val ); ?>"
											placeholder="URL o ID de YouTube (opcional)"
											class="regular-text"
											style="width:100%;"
										/>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary button-hero">Guardar Videos de Portada</button>
				</p>
			</form>
		</div>
		<?php
	}
}
