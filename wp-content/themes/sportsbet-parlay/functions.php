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
		'futbol'           => '⚽',
		'baloncesto'       => '🏀',
		'beisbol'          => '⚾',
		'futbol-americano' => '🏈',
		'voleibol'         => '🏐',
		'tenis'            => '🎾',
		'golf'             => '⛳',
		'atletismo'        => '🏃',
		'formula-1'        => '🏎️',
		'motogp'           => '🏍️',
		'nascar-indycar'   => '🏁',
		'boxeo'            => '🥊',
		'mma-ufc'          => '🥋',
		'ciclismo'         => '🚴',
		'hipica'           => '🏇',
		'esports'          => '🎮',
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
 * Devuelve la imagen editorial evitando repetir la misma foto en tarjetas vecinas de la misma página.
 */
function sbp_get_editorial_image_url( int $post_id, string $sport_slug = '' ): string {
	static $used_on_page = array();

	if ( has_post_thumbnail( $post_id ) ) {
		$url = (string) get_the_post_thumbnail_url( $post_id, 'large' );
		$used_on_page[ $url ] = true;
		return $url;
	}
	$external_img = (string) get_post_meta( $post_id, '_sbp_external_image', true );
	if ( '' !== $external_img ) {
		$used_on_page[ $external_img ] = true;
		return esc_url( $external_img );
	}
	if ( '' === $sport_slug ) {
		$sport_slug = sbp_get_post_sport( $post_id )['slug'];
	}
	$base = get_template_directory_uri() . '/assets/images/';

	// Pool ordenado por prioridad del deporte para evitar repeticiones visuales cuando falte foto externa.
	$pools = array(
		'futbol'           => array( 'hero-futbol-main.jpg', 'hero-futbol-sub.jpg', 'banner-champions.jpg', 'hero-baloncesto-sub.jpg', 'hero-tenis-sub.jpg', 'hero-f1-sub.jpg', 'hero-beisbol-sub.jpg', 'hero-combate-sub.jpg', 'hero-hipica-sub.jpg' ),
		'beisbol'          => array( 'hero-beisbol-sub.jpg', 'hero-futbol-main.jpg', 'hero-baloncesto-sub.jpg', 'hero-tenis-sub.jpg', 'hero-f1-sub.jpg', 'hero-combate-sub.jpg', 'hero-hipica-sub.jpg' ),
		'tenis'            => array( 'hero-tenis-sub.jpg', 'hero-baloncesto-sub.jpg', 'hero-futbol-sub.jpg', 'hero-f1-sub.jpg', 'hero-beisbol-sub.jpg', 'hero-hipica-sub.jpg' ),
		'golf'             => array( 'hero-tenis-sub.jpg', 'hero-hipica-sub.jpg', 'hero-futbol-main.jpg' ),
		'formula-1'        => array( 'hero-f1-sub.jpg', 'hero-combate-sub.jpg', 'hero-baloncesto-sub.jpg', 'hero-futbol-sub.jpg', 'hero-tenis-sub.jpg' ),
		'motogp'           => array( 'hero-f1-sub.jpg', 'hero-hipica-sub.jpg', 'hero-combate-sub.jpg' ),
		'baloncesto'       => array( 'hero-baloncesto-sub.jpg', 'hero-futbol-sub.jpg', 'hero-beisbol-sub.jpg', 'hero-combate-sub.jpg', 'hero-tenis-sub.jpg' ),
		'futbol-americano' => array( 'hero-baloncesto-sub.jpg', 'hero-futbol-main.jpg', 'hero-beisbol-sub.jpg' ),
		'boxeo'            => array( 'hero-combate-sub.jpg', 'hero-baloncesto-sub.jpg', 'hero-f1-sub.jpg', 'hero-futbol-sub.jpg' ),
		'mma-ufc'          => array( 'hero-combate-sub.jpg', 'hero-f1-sub.jpg', 'hero-baloncesto-sub.jpg' ),
		'hipica'           => array( 'hero-hipica-sub.jpg', 'hero-f1-sub.jpg', 'hero-tenis-sub.jpg' ),
		'ciclismo'         => array( 'hero-hipica-sub.jpg', 'hero-f1-sub.jpg', 'hero-futbol-sub.jpg' ),
		'esports'          => array( 'hero-f1-sub.jpg', 'hero-combate-sub.jpg', 'hero-baloncesto-sub.jpg' ),
	);

	$list = $pools[ $sport_slug ] ?? array( 'hero-futbol-main.jpg', 'hero-futbol-sub.jpg', 'hero-beisbol-sub.jpg', 'hero-tenis-sub.jpg', 'hero-f1-sub.jpg', 'hero-baloncesto-sub.jpg', 'hero-combate-sub.jpg', 'hero-hipica-sub.jpg' );
	foreach ( $list as $file ) {
		$candidate = $base . $file;
		if ( ! isset( $used_on_page[ $candidate ] ) ) {
			$used_on_page[ $candidate ] = true;
			return $candidate;
		}
	}

	// Si se agotó el pool en páginas muy largas, rotar determinísticamente por ID de entrada.
	$fallback = $base . $list[ $post_id % count( $list ) ];
	return $fallback;
}

/**
 * Renderiza imagen destacada o portada editorial estilizada por deporte.
 */
function sbp_render_article_media( int $post_id, string $size = 'large', bool $is_hero = false ): void {
	$sport        = sbp_get_post_sport( $post_id );
	$class        = 'sbp-media sbp-media--' . sanitize_html_class( $sport['slug'] ) . ( $is_hero ? ' sbp-media--hero' : '' );
	$fallback_img = sbp_get_editorial_image_url( $post_id, $sport['slug'] );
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
