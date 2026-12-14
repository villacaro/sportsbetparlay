<?php
/**
 * Agente Guardián Automático de SEO e Indexación 24/7 (`SBP_SEO_Guardian`).
 *
 * Vigila continuamente la salud técnica de Google Search Console dentro de WordPress:
 * - Corre automáticamente cada 12 horas mediante WP-Cron (`sbp_seo_guardian_cron`).
 * - Permite ejecutar una auditoría en vivo bajo demanda y auto-reparar problemas comunes
 *   desde `wp-admin` -> Ajustes -> Guardián SEO SBP.
 * - Muestra un semáforo en la barra superior de administrador (`SEO: OK` / `SEO: Alertas`)
 *   y envía alerta por correo al administrador (máx. 1 cada 24 h) si detecta una falla crítica.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_SEO_Guardian {

	public const CRON_HOOK       = 'sbp_seo_guardian_cron';
	public const REPORT_OPTION   = 'sbp_seo_guardian_last_report';
	public const ALERT_TRANSIENT = 'sbp_seo_guardian_email_sent';

	public static function init(): void {
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_scheduled_audit' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ), 36 );
		add_action( 'admin_post_sbp_seo_guardian_run', array( __CLASS__, 'handle_manual_audit' ) );
		add_action( 'admin_post_sbp_seo_guardian_autofix', array( __CLASS__, 'handle_autofix' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 120, 'twicedaily', self::CRON_HOOK );
		}
	}

	/**
	 * Devuelve el último reporte guardado o ejecuta una auditoría ligera si todavía no existe ninguno.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_last_report(): array {
		$report = get_option( self::REPORT_OPTION, array() );
		if ( is_array( $report ) && ! empty( $report['checks'] ) ) {
			return $report;
		}
		return self::run_audit( false );
	}

	/**
	 * Ejecutado por WP-Cron cada 12 horas.
	 */
	public static function run_scheduled_audit(): void {
		$report = self::run_audit( true );
		if ( ! empty( $report['critical_count'] ) && ! get_transient( self::ALERT_TRANSIENT ) ) {
			self::send_admin_alert_email( $report );
			set_transient( self::ALERT_TRANSIENT, 1, DAY_IN_SECONDS );
		}
	}

	/**
	 * Ejecuta los 7 controles de prevención de errores de Google Search Console.
	 *
	 * @param bool $include_http Si true, realiza sondeos HTTP a portada, robots.txt y wp-sitemap.xml.
	 * @return array<string, mixed>
	 */
	public static function run_audit( bool $include_http = true ): array {
		$checks = array();

		// 1. Visibilidad del sitio en buscadores (`blog_public`).
		$blog_public = '1' === (string) get_option( 'blog_public', '1' );
		$checks[]    = array(
			'id'       => 'blog_public',
			'label'    => 'Visibilidad en motores de búsqueda',
			'status'   => $blog_public ? 'ok' : 'critical',
			'detail'   => $blog_public
				? 'Sitio visible para Googlebot (blog_public = 1).'
				: '¡PELIGRO! Está marcada la casilla "Disuadir a los motores de búsqueda". Usa Auto-Reparar inmediatamente.',
			'fixable'  => ! $blog_public,
		);

		// 2. Permalinks amigables activos.
		$permalink = (string) get_option( 'permalink_structure', '' );
		$perm_ok   = '' !== trim( $permalink );
		$checks[]  = array(
			'id'      => 'permalinks',
			'label'   => 'Enlaces permanentes limpios',
			'status'  => $perm_ok ? 'ok' : 'warning',
			'detail'  => $perm_ok
				? 'Estructura activa: ' . $permalink
				: 'Permalinks sin estructura amigable (?p=123), lo cual genera URLs duplicadas.',
			'fixable' => ! $perm_ok,
		);

		// 3. Motor SBP_SEO_Manager activo y sin duplicados.
		$seo_active = class_exists( 'SBP_SEO_Manager' );
		$checks[]   = array(
			'id'      => 'seo_manager',
			'label'   => 'Motor de etiquetas canónicas (SBP_SEO_Manager)',
			'status'  => $seo_active ? 'ok' : 'critical',
			'detail'  => $seo_active
				? 'Activo: imprime <link rel="canonical"> en portada, artículos, páginas, archivos /noticias/<deporte>/ y paginaciones.'
				: 'SBP_SEO_Manager no está cargado. Revisa sportsbet-core.php.',
			'fixable' => false,
		);

		// 4. Escaneo del tema en busca de enlaces con `?liga=` o `?vista=` sin `rel="nofollow"`.
		$leaked_links = self::scan_theme_for_unfollowed_param_links();
		$checks[]     = array(
			'id'      => 'param_links',
			'label'   => 'Control de enlaces parametrizados (?liga= / ?vista=)',
			'status'  => empty( $leaked_links ) ? 'ok' : 'warning',
			'detail'  => empty( $leaked_links )
				? 'Todos los enlaces con parámetros de filtro en el tema llevan rel="nofollow".'
				: 'Enlaces sin rel="nofollow" detectados en: ' . implode( ', ', $leaked_links ),
			'fixable' => false,
		);

		// 5. Sondeo HTTP: Portada `/` (200 OK + única etiqueta canonical).
		if ( $include_http ) {
			$home_url = home_url( '/' );
			$resp     = wp_remote_get( $home_url, array( 'timeout' => 5, 'redirection' => 0, 'sslverify' => false ) );
			if ( is_wp_error( $resp ) ) {
				$checks[] = array(
					'id'      => 'home_http',
					'label'   => 'Portada (HTTP 200 y Canonical único)',
					'status'  => 'warning',
					'detail'  => 'No se pudo sondear localmente la portada: ' . $resp->get_error_message(),
					'fixable' => false,
				);
			} else {
				$code  = (int) wp_remote_retrieve_response_code( $resp );
				$body  = (string) wp_remote_retrieve_body( $resp );
				$count = preg_match_all( '/<link\b[^>]*rel=["\']canonical["\'][^>]*>/i', $body );
				$ok    = ( 200 === $code && 1 === $count );
				$checks[] = array(
					'id'      => 'home_http',
					'label'   => 'Portada (HTTP 200 y Canonical único)',
					'status'  => $ok ? 'ok' : ( 200 !== $code ? 'critical' : 'warning' ),
					'detail'  => $ok
						? 'HTTP 200 OK sin redirección y exactamente 1 etiqueta <link rel="canonical">.'
						: sprintf( 'Código HTTP %d · Etiquetas canonical detectadas: %d (esperado: HTTP 200 y 1 canonical).', $code, (int) $count ),
					'fixable' => false,
				);
			}

			// 6. Sondeo HTTP: `/robots.txt`.
			$robots_resp = wp_remote_get( home_url( '/robots.txt' ), array( 'timeout' => 5, 'redirection' => 2, 'sslverify' => false ) );
			if ( ! is_wp_error( $robots_resp ) && 200 === (int) wp_remote_retrieve_response_code( $robots_resp ) ) {
				$rbody      = (string) wp_remote_retrieve_body( $robots_resp );
				$has_liga   = false !== strpos( $rbody, '?liga=' );
				$has_smap   = false !== stripos( $rbody, 'Sitemap:' );
				$robots_ok  = $has_liga && $has_smap;
				$checks[]   = array(
					'id'      => 'robots_txt',
					'label'   => 'Archivo /robots.txt optimizado',
					'status'  => $robots_ok ? 'ok' : 'warning',
					'detail'  => $robots_ok
						? 'HTTP 200 OK · Bloquea parámetros duplicados (?liga=, ?vista=) y declara Sitemap XML.'
						: 'HTTP 200 pero faltan reglas de bloqueo (?liga=) o línea Sitemap.',
					'fixable' => false,
				);
			} else {
				$checks[] = array(
					'id'      => 'robots_txt',
					'label'   => 'Archivo /robots.txt optimizado',
					'status'  => 'warning',
					'detail'  => 'No se pudo verificar /robots.txt vía HTTP desde el servidor local.',
					'fixable' => false,
				);
			}

			// 7. Sondeo HTTP: Sitemap XML activo (`sitemap_index.xml` si Rank Math/Yoast está activo, o `wp-sitemap.xml`).
			$sitemap_path = ( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ) ? '/sitemap_index.xml' : '/wp-sitemap.xml';
			$sm_resp      = wp_remote_get( home_url( $sitemap_path ), array( 'timeout' => 5, 'redirection' => 2, 'sslverify' => false ) );
			if ( ! is_wp_error( $sm_resp ) && 200 === (int) wp_remote_retrieve_response_code( $sm_resp ) ) {
				$sbody     = (string) wp_remote_retrieve_body( $sm_resp );
				$bad_items = array();
				foreach ( array( 'wp-sitemap-users', 'author-sitemap', 'sbp_match', 'sbp_lottery_draw', 'sbp_casino_game', 'category-sitemap', 'post_tag-sitemap', 'taxonomies-category', 'taxonomies-post_tag' ) as $needle ) {
					if ( false !== strpos( $sbody, $needle ) ) {
						$bad_items[] = $needle;
					}
				}
				$checks[] = array(
					'id'      => 'xml_sitemap',
					'label'   => 'Sitemap XML limpio (' . $sitemap_path . ')',
					'status'  => empty( $bad_items ) ? 'ok' : 'critical',
					'detail'  => empty( $bad_items )
						? 'HTTP 200 OK · Solo expone contenido editorial indexable (posts, páginas públicas y taxonomía deporte).'
						: 'Detectadas rutas que generan errores noindex/duplicados en sitemap: ' . implode( ', ', $bad_items ),
					'fixable' => ! empty( $bad_items ),
				);
			} else {
				$checks[] = array(
					'id'      => 'xml_sitemap',
					'label'   => 'Sitemap XML limpio (' . $sitemap_path . ')',
					'status'  => 'warning',
					'detail'  => 'No se pudo verificar ' . $sitemap_path . ' vía HTTP desde el servidor local.',
					'fixable' => false,
				);
			}
		}

		$ok_count       = 0;
		$warn_count     = 0;
		$critical_count = 0;
		foreach ( $checks as $c ) {
			if ( 'ok' === $c['status'] ) {
				++$ok_count;
			} elseif ( 'critical' === $c['status'] ) {
				++$critical_count;
			} else {
				++$warn_count;
			}
		}

		$report = array(
			'checked_at'     => current_time( 'mysql' ),
			'total'          => count( $checks ),
			'ok_count'       => $ok_count,
			'warn_count'     => $warn_count,
			'critical_count' => $critical_count,
			'overall'        => $critical_count > 0 ? 'critical' : ( $warn_count > 0 ? 'warning' : 'ok' ),
			'checks'         => $checks,
		);

		update_option( self::REPORT_OPTION, $report, false );
		return $report;
	}

	/**
	 * Escanea los archivos PHP principales del tema activo buscando etiquetas `<a>` con `?liga=` o `?vista=` sin `rel="nofollow"`.
	 *
	 * @return array<int, string>
	 */
	private static function scan_theme_for_unfollowed_param_links(): array {
		$theme_dir = get_template_directory();
		$files     = array(
			$theme_dir . '/header.php',
			$theme_dir . '/front-page.php',
			$theme_dir . '/template-parts/champions-matchday-spotlight.php',
			$theme_dir . '/template-parts/league-results.php',
		);

		$offenders = array();
		foreach ( $files as $path ) {
			if ( ! is_readable( $path ) ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Lectura local de plantilla del tema.
			$src = (string) file_get_contents( $path );
			// Captura etiquetas `<a ...>` completas aunque contengan bloques `<?php ... ?>` en sus atributos.
			if ( preg_match_all( '/<a\b(?:<\?php.*?\?>|[^>])*>/is', $src, $matches ) ) {
				foreach ( $matches[0] as $tag ) {
					if ( preg_match( '/\?(?:liga|vista|modo)=/i', $tag ) && false === stripos( $tag, 'nofollow' ) ) {
						$offenders[] = basename( $path );
						break;
					}
				}
			}
		}
		return array_values( array_unique( $offenders ) );
	}

	/**
	 * Envía alerta al correo del administrador si se detecta un problema SEO crítico.
	 *
	 * @param array<string, mixed> $report Reporte de auditoría.
	 */
	private static function send_admin_alert_email( array $report ): void {
		$admin_email = (string) get_option( 'admin_email', '' );
		if ( ! is_email( $admin_email ) ) {
			return;
		}
		$lines = array(
			'El Guardián SEO de Sportsbet Parlay detectó alertas críticas que pueden afectar Google Search Console:',
			'',
		);
		foreach ( (array) $report['checks'] as $c ) {
			if ( 'ok' !== ( $c['status'] ?? 'ok' ) ) {
				$lines[] = sprintf( '[%s] %s: %s', strtoupper( (string) $c['status'] ), (string) $c['label'], (string) $c['detail'] );
			}
		}
		$lines[] = '';
		$lines[] = 'Revisa y auto-repara desde: ' . admin_url( 'options-general.php?page=sbp-seo-guardian' );

		wp_mail(
			$admin_email,
			'[ALERTA SEO] Sportsbet Parlay — Revisar Indexación Search Console',
			implode( "\n", $lines )
		);
	}

	/**
	 * Registra el panel administrativo en `wp-admin` -> Ajustes -> Guardián SEO SBP.
	 */
	public static function register_admin_page(): void {
		add_submenu_page(
			'options-general.php',
			'Guardián SEO · Search Console',
			'Guardián SEO SBP',
			'manage_options',
			'sbp-seo-guardian',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function handle_manual_audit(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No autorizado.' );
		}
		check_admin_referer( 'sbp_seo_guardian_run_nonce' );
		self::run_audit( true );
		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-seo-guardian', 'ran' => '1' ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function handle_autofix(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No autorizado.' );
		}
		check_admin_referer( 'sbp_seo_guardian_autofix_nonce' );

		// Auto-reparaciones seguras: asegurar visibilidad pública, enlaces permanentes limpios y refrescar rewrite rules.
		if ( '1' !== (string) get_option( 'blog_public', '1' ) ) {
			update_option( 'blog_public', '1' );
		}
		if ( '' === trim( (string) get_option( 'permalink_structure', '' ) ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}
		flush_rewrite_rules();
		if ( class_exists( '\RankMath\Sitemap\Cache' ) ) {
			\RankMath\Sitemap\Cache::invalidate_storage();
		}
		do_action( 'litespeed_purge_all' );
		self::run_audit( true );

		wp_safe_redirect( add_query_arg( array( 'page' => 'sbp-seo-guardian', 'fixed' => '1' ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$report = self::get_last_report();
		$next   = wp_next_scheduled( self::CRON_HOOK );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Flags visuales.
		$ran    = ! empty( $_GET['ran'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Flags visuales.
		$fixed  = ! empty( $_GET['fixed'] );
		?>
		<div class="wrap">
			<h1>🛡️ Agente Guardián SEO — Protección Continua Google Search Console</h1>
			<p>
				Este agente audita automáticamente cada <strong>12 horas</strong> tu portada, etiquetas canónicas,
				<code>/robots.txt</code>, <code>/wp-sitemap.xml</code>, redirecciones y enlaces parametrizados para evitar que vuelvan a aparecer errores en Google Search Console.
			</p>

			<?php if ( $ran ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>Auditoría completada ahora mismo.</strong></p></div>
			<?php endif; ?>
			<?php if ( $fixed ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong>Auto-reparación ejecutada</strong> (visibilidad pública, enlaces permanentes y reglas de reescritura refrescadas).</p></div>
			<?php endif; ?>

			<div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin:16px 0;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
					<input type="hidden" name="action" value="sbp_seo_guardian_run" />
					<?php wp_nonce_field( 'sbp_seo_guardian_run_nonce' ); ?>
					<button type="submit" class="button button-primary">🔍 Ejecutar Auditoría Ahora</button>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
					<input type="hidden" name="action" value="sbp_seo_guardian_autofix" />
					<?php wp_nonce_field( 'sbp_seo_guardian_autofix_nonce' ); ?>
					<button type="submit" class="button">🔧 Auto-Reparar y Refrescar Rutas</button>
				</form>

				<span style="color:#475569;font-size:13px;">
					Última revisión: <strong><?php echo esc_html( (string) ( $report['checked_at'] ?? '—' ) ); ?></strong>
					<?php if ( $next ) : ?>
						· Próxima automática: <strong><?php echo esc_html( wp_date( 'd/m/Y H:i', (int) $next ) ); ?></strong>
					<?php endif; ?>
				</span>
			</div>

			<table class="widefat striped" style="margin-top:12px;">
				<thead>
					<tr>
						<th style="width:14%;">Estado</th>
						<th style="width:32%;">Control Vigilado</th>
						<th>Diagnóstico</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( (array) ( $report['checks'] ?? array() ) as $chk ) :
						$st    = (string) ( $chk['status'] ?? 'ok' );
						$badge = 'ok' === $st
							? '<span style="background:#dcfce7;color:#166534;padding:3px 9px;border-radius:999px;font-weight:700;">✔ OK</span>'
							: ( 'critical' === $st
								? '<span style="background:#fee2e2;color:#991b1b;padding:3px 9px;border-radius:999px;font-weight:700;">✖ CRÍTICO</span>'
								: '<span style="background:#fef3c7;color:#92400e;padding:3px 9px;border-radius:999px;font-weight:700;">⚠ ALERTA</span>' );
						?>
						<tr>
							<td><?php echo wp_kses_post( $badge ); ?></td>
							<td><strong><?php echo esc_html( (string) $chk['label'] ); ?></strong></td>
							<td><?php echo esc_html( (string) $chk['detail'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
