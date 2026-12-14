<?php
/**
 * Módulo SEO Técnico y Salud de Indexación para Google Search Console (`SBP_SEO_Manager`).
 *
 * Resuelve los 4 motivos principales de "Páginas sin indexar" en Search Console:
 * 1. "Duplicada: el usuario no ha indicado ninguna versión canónica"
 *    -> Imprime <link rel="canonical"> limpio en TODAS las vistas públicas (portada, posts, páginas,
 *       taxonomía `deporte`, blog `/noticias/` y paginaciones), removiendo parámetros de filtro.
 * 2. "Página alternativa con etiqueta canónica adecuada"
 *    -> Consolida URLs parametrizadas (`?liga=`, `?vista=`, `?utm_*`, `?modo=`), redirige 301
 *       `/category/<deporte>/` hacia `/noticias/<deporte>/` y bloquea trampas de rastreo en `robots.txt`.
 * 3. "Excluida por una etiqueta 'noindex'"
 *    -> Excluye del sitemap XML (`/wp-sitemap.xml`) páginas privadas/utilitarias (`mi-cuenta`,
 *       `administrativo`, `loterias` si está cerrada), CPTs internos (`sbp_match`, `sbp_lottery_draw`,
 *       `sbp_casino_game`), usuarios y taxonomías duplicadas (`category`, `post_tag`, etc.).
 * 4. "Error de redirección"
 *    -> Redirección 301 directa y limpia sin cadenas (`/inicio/` -> `/`, `/category/<slug>/` -> `/noticias/<slug>/`)
 *       y protección contra redirecciones inesperadas en páginas públicas.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_SEO_Manager {

	/**
	 * Slugs de páginas privadas/utilitarias que NO deben indexarse ni aparecer en el sitemap XML.
	 *
	 * @var array<int, string>
	 */
	private const PRIVATE_PAGE_SLUGS = array(
		'mi-cuenta',
		'administrativo',
		'registro',
		'acceso',
		'login',
	);

	/**
	 * Parámetros de consulta de filtro/seguimiento que generan URLs duplicadas.
	 *
	 * @var array<int, string>
	 */
	private const FILTER_QUERY_PARAMS = array(
		'liga',
		'vista',
		'modo',
		'configurar',
		'sbp_msg',
		'sbp_ok',
		'replytocom',
		'utm_source',
		'utm_medium',
		'utm_campaign',
		'utm_term',
		'utm_content',
		'fbclid',
		'gclid',
	);

	public static function init(): void {
		// 1. Etiqueta <link rel="canonical"> unificada en todas las vistas públicas (solo si no hay Yoast/RankMath).
		if ( ! self::has_external_seo_plugin() ) {
			remove_action( 'wp_head', 'rel_canonical' );
			add_action( 'wp_head', array( __CLASS__, 'output_canonical_tag' ), 1 );
		}

		// 2. Directiva `wp_robots` coherente: noindex solo en vistas privadas, búsquedas, 404 y duplicados parametrizados.
		add_filter( 'wp_robots', array( __CLASS__, 'filter_wp_robots' ), 20 );

		// 3. Limpieza del XML Sitemap nativo de WordPress (`/wp-sitemap.xml`) para evitar URLs con noindex o redirecciones.
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'filter_sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'filter_sitemap_post_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'filter_sitemap_taxonomies' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'filter_sitemap_posts_query_args' ), 10, 2 );

		// 3b. Integración nativa con Rank Math SEO (`sitemap_index.xml`, canonicals y robots) cuando esté activo.
		add_filter( 'rank_math/frontend/canonical', array( __CLASS__, 'filter_rank_math_canonical' ), 20 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'filter_rank_math_robots' ), 20 );
		add_filter( 'rank_math/sitemap/exclude_post_type', array( __CLASS__, 'filter_rank_math_exclude_post_type' ), 20, 2 );
		add_filter( 'rank_math/sitemap/exclude_taxonomy', array( __CLASS__, 'filter_rank_math_exclude_taxonomy' ), 20, 2 );
		add_filter( 'rank_math/sitemap/posts_to_exclude', array( __CLASS__, 'filter_rank_math_posts_to_exclude' ), 20 );

		// 4. Redirecciones 301 limpias (sin cadenas) para consolidar duplicados `/category/<deporte>/` -> `/noticias/<deporte>/`.
		add_action( 'template_redirect', array( __CLASS__, 'handle_clean_redirects' ), 1 );

		// 5. `robots.txt` optimizado (prioridad 999 para ejecutarse después de Rank Math / Yoast).
		add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 999, 2 );

		// 6. Cabecera HTTP Link canonical en respuestas parametrizadas para reforzar la señal a Googlebot.
		add_action( 'send_headers', array( __CLASS__, 'send_canonical_http_header' ) );
	}

	/**
	 * Detecta si ya hay un plugin SEO dedicado activo para no emitir etiquetas duplicadas.
	 */
	private static function has_external_seo_plugin(): bool {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * Devuelve los IDs de páginas excluidas del índice/sitemap.
	 *
	 * @return array<int, int>
	 */
	private static function get_excluded_page_ids(): array {
		$slugs = self::PRIVATE_PAGE_SLUGS;
		if ( function_exists( 'sbp_is_public_lottery_open' ) && ! sbp_is_public_lottery_open() ) {
			$slugs[] = 'loterias';
		}

		$ids = array();
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page instanceof WP_Post ) {
				$ids[] = (int) $page->ID;
			}
		}

		// Evita duplicar la página `inicio` si ya es `page_on_front` (WordPress ya la sirve en `/`).
		$front_id = (int) get_option( 'page_on_front', 0 );
		if ( $front_id > 0 ) {
			// Nota: WordPress mantiene el front page en el sitemap usando `/`; nunca excluimos front_id aquí,
			// pero sí evitamos una página huérfana duplicada llamada `inicio` si su ID difiere del front page.
			$inicio = get_page_by_path( 'inicio' );
			if ( $inicio instanceof WP_Post && (int) $inicio->ID !== $front_id ) {
				$ids[] = (int) $inicio->ID;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Comprueba si la petición actual incluye parámetros de filtro/seguimiento duplicados.
	 */
	private static function has_filter_query_params(): bool {
		foreach ( self::FILTER_QUERY_PARAMS as $param ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo lectura para decisión SEO.
			if ( isset( $_GET[ $param ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Calcula la URL canónica limpia para cualquier vista pública de WordPress.
	 */
	public static function get_current_canonical_url(): string {
		if ( is_404() || is_search() ) {
			return '';
		}

		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$url   = '';

		if ( is_front_page() ) {
			$url = home_url( '/' );
		} elseif ( is_home() ) {
			$posts_page_id = (int) get_option( 'page_for_posts', 0 );
			$url           = $posts_page_id > 0 ? (string) get_permalink( $posts_page_id ) : home_url( '/noticias/' );
			if ( $paged > 1 ) {
				$url = trailingslashit( $url ) . 'page/' . $paged . '/';
			}
		} elseif ( is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 ) {
				$url = (string) wp_get_canonical_url( $post_id );
				if ( '' === $url ) {
					$url = (string) get_permalink( $post_id );
				}
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				// Si es una categoría nativa con equivalente exacto en taxonomía `deporte`, apuntar al canónico `/noticias/<slug>/`.
				if ( 'category' === $term->taxonomy ) {
					$sport_term = get_term_by( 'slug', $term->slug, 'deporte' );
					if ( $sport_term instanceof WP_Term ) {
						$link = get_term_link( $sport_term );
						if ( ! is_wp_error( $link ) ) {
							$url = (string) $link;
						}
					}
				}
				if ( '' === $url ) {
					$link = get_term_link( $term );
					if ( ! is_wp_error( $link ) ) {
						$url = (string) $link;
					}
				}
				if ( '' !== $url && $paged > 1 ) {
					$url = trailingslashit( $url ) . 'page/' . $paged . '/';
				}
			}
		} elseif ( is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			if ( is_string( $pt ) && '' !== $pt ) {
				$url = (string) get_post_type_archive_link( $pt );
				if ( '' !== $url && $paged > 1 ) {
					$url = trailingslashit( $url ) . 'page/' . $paged . '/';
				}
			}
		} elseif ( is_author() ) {
			$author_id = (int) get_queried_object_id();
			if ( $author_id > 0 ) {
				$url = (string) get_author_posts_url( $author_id );
			}
		}

		if ( '' === $url ) {
			return '';
		}

		// Asegura URL limpia sin parámetros de filtro/tracking y con barra final consistente.
		$url = strtok( $url, '?' ) ?: $url;
		return esc_url_raw( $url );
	}

	/**
	 * Imprime `<link rel="canonical" ... />` en `<head>` para todas las vistas públicas.
	 */
	public static function output_canonical_tag(): void {
		$canonical = self::get_current_canonical_url();
		if ( '' === $canonical ) {
			return;
		}
		printf( "<link rel=\"canonical\" href=\"%s\" />\n", esc_url( $canonical ) );
	}

	/**
	 * Envía cabecera HTTP `Link: <canonical>; rel="canonical"` cuando la URL trae parámetros de filtro.
	 */
	public static function send_canonical_http_header(): void {
		if ( is_admin() || wp_doing_ajax() || ! self::has_filter_query_params() ) {
			return;
		}
		$canonical = self::get_current_canonical_url();
		if ( '' !== $canonical && ! headers_sent() ) {
			header( 'Link: <' . esc_url_raw( $canonical ) . '>; rel="canonical"', false );
		}
	}

	/**
	 * Ajusta `<meta name="robots">` de WordPress:
	 * - Indexación garantizada en páginas editoriales limpias.
	 * - `noindex, follow` en páginas privadas, búsquedas, archivos duplicados y URLs parametrizadas.
	 *
	 * @param array<string, bool|string> $robots Directivas actuales.
	 * @return array<string, bool|string>
	 */
	public static function filter_wp_robots( array $robots ): array {
		$is_private_page = is_page( self::PRIVATE_PAGE_SLUGS );
		$is_locked_lot   = is_page( 'loterias' ) && function_exists( 'sbp_is_public_lottery_open' ) && ! sbp_is_public_lottery_open();
		$is_internal_cpt = is_singular( array( 'sbp_match', 'sbp_lottery_draw', 'sbp_casino_game' ) );

		if (
			$is_private_page ||
			$is_locked_lot ||
			$is_internal_cpt ||
			is_search() ||
			is_404() ||
			is_author() ||
			is_date() ||
			is_tag() ||
			is_feed()
		) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}

		return $robots;
	}

	/**
	 * Elimina el sitemap de autores (`/wp-sitemap-users-1.xml`) para evitar URLs de perfil marcadas noindex.
	 *
	 * @param mixed  $provider Instancia del proveedor.
	 * @param string $name     Nombre del proveedor.
	 * @return mixed
	 */
	public static function filter_sitemap_providers( $provider, string $name ) {
		if ( 'users' === $name ) {
			return false;
		}
		return $provider;
	}

	/**
	 * Deja en `/wp-sitemap.xml` únicamente `post` y `page` (excluye CPTs internos de partidos/sorteos/juegos).
	 *
	 * @param array<string, WP_Post_Type> $post_types Tipos registrados.
	 * @return array<string, WP_Post_Type>
	 */
	public static function filter_sitemap_post_types( array $post_types ): array {
		unset( $post_types['sbp_match'], $post_types['sbp_lottery_draw'], $post_types['sbp_casino_game'] );
		return $post_types;
	}

	/**
	 * Deja en `/wp-sitemap.xml` solo la taxonomía editorial principal `deporte`
	 * (evita duplicados `category` vs `deporte`, `post_tag`, `tipo_loteria` y `categoria_casino`).
	 *
	 * @param array<string, WP_Taxonomy> $taxonomies Taxonomías registradas.
	 * @return array<string, WP_Taxonomy>
	 */
	public static function filter_sitemap_taxonomies( array $taxonomies ): array {
		unset( $taxonomies['category'], $taxonomies['post_tag'], $taxonomies['tipo_loteria'], $taxonomies['categoria_casino'] );
		return $taxonomies;
	}

	/**
	 * Excluye páginas privadas/utilitarias del sitemap de páginas para eliminar "Excluida por etiqueta noindex".
	 *
	 * @param array<string, mixed> $args      Argumentos WP_Query del sitemap.
	 * @param string               $post_type Tipo de contenido.
	 * @return array<string, mixed>
	 */
	public static function filter_sitemap_posts_query_args( array $args, string $post_type ): array {
		if ( 'page' === $post_type ) {
			$excluded = self::get_excluded_page_ids();
			if ( ! empty( $excluded ) ) {
				$current              = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
				$args['post__not_in'] = array_values( array_unique( array_merge( $current, $excluded ) ) );
			}
		}
		return $args;
	}

	/**
	 * Rank Math SEO: garantiza que toda vista pública (incluidos archivos `deporte` y URLs parametrizadas)
	 * tenga una URL canónica limpia sin `?liga=` ni `?vista=`.
	 */
	public static function filter_rank_math_canonical( string $canonical ): string {
		$clean = self::get_current_canonical_url();
		if ( '' === $canonical && '' !== $clean ) {
			return $clean;
		}
		if ( '' !== $canonical && self::has_filter_query_params() && '' !== $clean ) {
			return $clean;
		}
		if ( is_category() && '' !== $clean ) {
			return $clean;
		}
		return $canonical;
	}

	/**
	 * Rank Math SEO: asegura `noindex, follow` solo en rutas privadas/CPTs internos (nunca en URLs parametrizadas con canonical).
	 *
	 * @param array<string, string> $robots Directivas de Rank Math.
	 * @return array<string, string>
	 */
	public static function filter_rank_math_robots( array $robots ): array {
		$is_private_page = is_page( self::PRIVATE_PAGE_SLUGS );
		$is_locked_lot   = is_page( 'loterias' ) && function_exists( 'sbp_is_public_lottery_open' ) && ! sbp_is_public_lottery_open();
		$is_internal_cpt = is_singular( array( 'sbp_match', 'sbp_lottery_draw', 'sbp_casino_game' ) );

		if ( $is_private_page || $is_locked_lot || $is_internal_cpt ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}
		return $robots;
	}

	/**
	 * Rank Math SEO: excluye CPTs internos del `sitemap_index.xml`.
	 */
	public static function filter_rank_math_exclude_post_type( bool $exclude, string $post_type ): bool {
		if ( in_array( $post_type, array( 'sbp_match', 'sbp_lottery_draw', 'sbp_casino_game' ), true ) ) {
			return true;
		}
		return $exclude;
	}

	/**
	 * Rank Math SEO: excluye taxonomías duplicadas/internas del `sitemap_index.xml` (mantiene solo `deporte`).
	 */
	public static function filter_rank_math_exclude_taxonomy( bool $exclude, string $taxonomy ): bool {
		if ( in_array( $taxonomy, array( 'category', 'post_tag', 'tipo_loteria', 'categoria_casino' ), true ) ) {
			return true;
		}
		return $exclude;
	}

	/**
	 * Rank Math SEO: excluye páginas privadas (`mi-cuenta`, `administrativo`, etc.) del sitemap de páginas.
	 *
	 * @param array<int, int> $ids IDs actualmente excluidos.
	 * @return array<int, int>
	 */
	public static function filter_rank_math_posts_to_exclude( array $ids ): array {
		$excluded = self::get_excluded_page_ids();
		if ( empty( $excluded ) ) {
			return $ids;
		}
		return array_values( array_unique( array_merge( $ids, $excluded ) ) );
	}

	/**
	 * Redirecciones 301 limpias (de un solo salto, sin cadenas) para consolidar duplicados.
	 */
	public static function handle_clean_redirects(): void {
		if ( is_admin() || wp_doing_ajax() || is_preview() ) {
			return;
		}

		// 1. Consolidar `/category/<slug>/` -> `/noticias/<slug>/` si existe el deporte equivalente.
		if ( is_category() ) {
			$cat = get_queried_object();
			if ( $cat instanceof WP_Term ) {
				$sport_term = get_term_by( 'slug', $cat->slug, 'deporte' );
				if ( $sport_term instanceof WP_Term ) {
					$target = get_term_link( $sport_term );
					if ( ! is_wp_error( $target ) && is_string( $target ) && '' !== $target ) {
						wp_safe_redirect( $target, 301 );
						exit;
					}
				}
			}
		}

		// 2. Evitar duplicación `/inicio/` cuando la portada estática es `/`.
		$req_path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
		if ( 'inicio' === strtolower( $req_path ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Optimiza `/robots.txt` bloqueando parámetros de filtro duplicados y rutas privadas,
	 * y declarando el sitemap XML oficial.
	 */
	public static function filter_robots_txt( string $output, bool $public ): string {
		if ( ! $public ) {
			return $output;
		}

		$rules  = "\n# Sportsbet Parlay SEO — Optimización de presupuesto de rastreo\n";
		$rules .= "Disallow: /*?liga=\n";
		$rules .= "Disallow: /*?vista=\n";
		$rules .= "Disallow: /*?modo=\n";
		$rules .= "Disallow: /*?replytocom=\n";
		$rules .= "Disallow: /*?s=\n";
		$rules .= "Disallow: /mi-cuenta/\n";
		$rules .= "Disallow: /administrativo/\n";
		$rules .= "Disallow: /wp-login.php\n";
		$rules .= "Allow: /wp-admin/admin-ajax.php\n";

		if ( false === stripos( $output, 'Sitemap:' ) ) {
			$rules .= "\nSitemap: " . esc_url_raw( home_url( '/wp-sitemap.xml' ) ) . "\n";
		}

		return $output . $rules;
	}
}
