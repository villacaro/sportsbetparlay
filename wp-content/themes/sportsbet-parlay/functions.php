<?php
/**
 * Funciones del tema Sportsbet Parlay (`sportbetparley.com`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SBP_THEME_VERSION', '1.0.0' );

/**
 * Configuración base del tema.
 */
function sbp_theme_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo' );

	register_nav_menus(
		array(
			'primary' => __( 'Navegación Principal', 'sportsbet-parlay' ),
			'sports'  => __( 'Barra Superior de Deportes', 'sportsbet-parlay' ),
			'footer'  => __( 'Enlaces Legales del Pie', 'sportsbet-parlay' ),
		)
	);
}
add_action( 'after_setup_theme', 'sbp_theme_setup' );

/**
 * Carga de fuentes, hojas de estilo y scripts.
 */
function sbp_theme_enqueue_assets(): void {
	wp_enqueue_style(
		'sbp-google-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Oswald:wght@600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'sbp-main-style',
		get_template_directory_uri() . '/assets/css/main.css',
		array( 'sbp-google-fonts' ),
		SBP_THEME_VERSION
	);

	wp_enqueue_script(
		'sbp-main-script',
		get_template_directory_uri() . '/assets/js/main.js',
		array(),
		SBP_THEME_VERSION,
		true
	);

	wp_localize_script(
		'sbp-main-script',
		'SBP_CONFIG',
		array(
			'restUrl'    => esc_url_raw( rest_url( 'sbp/v1/' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'isLoggedIn' => is_user_logged_in(),
			'loginUrl'   => esc_url_raw( wp_login_url( home_url( '/loterias/' ) ) ),
			'accountUrl' => esc_url_raw( home_url( '/mi-cuenta/' ) ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sbp_theme_enqueue_assets' );

/**
 * Devuelve el deporte principal de un artículo (`deporte` o categoría).
 *
 * @return array{slug: string, name: string, icon: string}
 */
function sbp_get_post_sport( int $post_id ): array {
	$icons = array(
		'futbol'    => '⚽',
		'beisbol'   => '⚾',
		'tenis'     => '🎾',
		'formula-1' => '🏎️',
	);

	$terms = wp_get_object_terms( $post_id, 'deporte' );
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		$slug = $terms[0]->slug;
		return array(
			'slug' => $slug,
			'name' => $terms[0]->name,
			'icon' => $icons[ $slug ] ?? '🏆',
		);
	}

	$cats = get_the_category( $post_id );
	if ( ! empty( $cats ) ) {
		$slug = $cats[0]->slug;
		return array(
			'slug' => $slug,
			'name' => $cats[0]->name,
			'icon' => $icons[ $slug ] ?? '🏆',
		);
	}

	return array(
		'slug' => 'general',
		'name' => 'Deportes',
		'icon' => '🏆',
	);
}

/**
 * Renderiza imagen destacada o portada editorial estilizada por deporte.
 */
function sbp_render_article_media( int $post_id, string $size = 'large', bool $is_hero = false ): void {
	$sport = sbp_get_post_sport( $post_id );
	$title = strtolower( (string) get_the_title( $post_id ) );
	$class = 'sbp-media sbp-media--' . sanitize_html_class( $sport['slug'] ) . ( $is_hero ? ' sbp-media--hero' : '' );

	$fallback_img = '';
	if ( ! has_post_thumbnail( $post_id ) ) {
		$base = get_template_directory_uri() . '/assets/images/';
		if ( str_contains( $title, 'champions' ) ) {
			$fallback_img = $base . 'banner-champions.jpg';
		} elseif ( 'futbol' === $sport['slug'] ) {
			$fallback_img = ( 0 === $post_id % 2 ) ? $base . 'hero-futbol-main.jpg' : $base . 'hero-futbol-sub.jpg';
		} elseif ( 'beisbol' === $sport['slug'] ) {
			$fallback_img = $base . 'hero-beisbol-sub.jpg';
		} elseif ( 'formula-1' === $sport['slug'] ) {
			$fallback_img = $base . 'hero-f1-sub.jpg';
		}
	}
	?>
	<div class="<?php echo esc_attr( $class ); ?>">
		<?php if ( has_post_thumbnail( $post_id ) ) : ?>
			<?php echo get_the_post_thumbnail( $post_id, $size, array( 'loading' => $is_hero ? 'eager' : 'lazy' ) ); ?>
		<?php elseif ( '' !== $fallback_img ) : ?>
			<img src="<?php echo esc_url( $fallback_img ); ?>" alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>" loading="<?php echo $is_hero ? 'eager' : 'lazy'; ?>" />
		<?php else : ?>
			<div class="sbp-media__artwork" aria-hidden="true">
				<span class="sbp-media__icon"><?php echo esc_html( $sport['icon'] ); ?></span>
				<span class="sbp-media__watermark"><?php echo esc_html( strtoupper( $sport['name'] ) ); ?></span>
			</div>
		<?php endif; ?>
		<span class="sbp-media__badge"><?php echo esc_html( $sport['icon'] . ' ' . $sport['name'] ); ?></span>
	</div>
	<?php
}
