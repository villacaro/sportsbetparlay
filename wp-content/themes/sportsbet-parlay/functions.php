<?php
/**
 * Funciones del tema Sportsbet Parlay (`sportbetparley.com`).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SBP_THEME_VERSION', '2.28.0' );

/**
 * Desactiva los scripts/SVG Twemoji de WordPress para mantener tipografía editorial limpia.
 */
function sbp_disable_wp_emojis(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'sbp_disable_wp_emojis' );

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
		'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap',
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
		'tecnologia'       => '💻',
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
 * Valida que una URL externa corresponda a una imagen real (excluye videos .mp4/.m3u8/.webm).
 */
function sbp_is_valid_image_url( string $url ): bool {
	if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
		return false;
	}
	$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	if ( preg_match( '/\.(mp4|m3u8|webm|mov|avi|mkv|mp3|ogg|wav)$/i', $path ) ) {
		return false;
	}
	if ( false !== strpos( $path, '/video' ) || false !== strpos( strtolower( $url ), 'vdmedia.as.com' ) ) {
		return false;
	}
	return true;
}

/**
 * Devuelve la imagen editorial evitando repetir la misma foto en tarjetas vecinas de la misma página.
 */
function sbp_get_editorial_image_url( int $post_id, string $sport_slug = '' ): string {
	static $used_on_page = array();

	if ( has_post_thumbnail( $post_id ) ) {
		$url = (string) get_the_post_thumbnail_url( $post_id, 'large' );
		if ( sbp_is_valid_image_url( $url ) ) {
			$used_on_page[ $url ] = true;
			return $url;
		}
	}
	$external_img = (string) get_post_meta( $post_id, '_sbp_external_image', true );
	if ( '' !== $external_img && sbp_is_valid_image_url( $external_img ) ) {
		$used_on_page[ $external_img ] = true;
		return esc_url( $external_img );
	}
	if ( '' === $sport_slug ) {
		$sport_slug = sbp_get_post_sport( $post_id )['slug'];
	}
	$base = get_template_directory_uri() . '/assets/images/';

	// Coincidencia editorial específica para artículos de La Vinotinto / Selección de Venezuela.
	$title_lc = strtolower( (string) get_the_title( $post_id ) );
	if ( false !== strpos( $title_lc, 'vinotinto' ) || ( 'futbol' === $sport_slug && false !== strpos( $title_lc, 'venezuela' ) ) ) {
		$vino = $base . 'hero-vinotinto.jpg';
		$used_on_page[ $vino ] = true;
		return $vino;
	}

	// Fallback estricto por deporte (nunca mezcla imágenes de otro deporte ni banners de torneos).
	$strict_map = array(
		'futbol'           => array( 'hero-futbol-main.jpg', 'hero-futbol-sub.jpg', 'hero-vinotinto.jpg' ),
		'beisbol'          => array( 'hero-beisbol-sub.jpg' ),
		'tenis'            => array( 'hero-tenis-sub.jpg' ),
		'golf'             => array( 'hero-tenis-sub.jpg' ),
		'atletismo'        => array( 'hero-futbol-sub.jpg' ),
		'formula-1'        => array( 'hero-f1-sub.jpg' ),
		'motogp'           => array( 'hero-f1-sub.jpg' ),
		'nascar-indycar'   => array( 'hero-f1-sub.jpg' ),
		'baloncesto'       => array( 'hero-baloncesto-sub.jpg' ),
		'futbol-americano' => array( 'hero-baloncesto-sub.jpg' ),
		'voleibol'         => array( 'hero-baloncesto-sub.jpg' ),
		'boxeo'            => array( 'hero-combate-sub.jpg' ),
		'mma-ufc'          => array( 'hero-combate-sub.jpg' ),
		'hipica'           => array( 'hero-hipica-sub.jpg' ),
		'ciclismo'         => array( 'hero-hipica-sub.jpg' ),
		'esports'          => array( 'hero-f1-sub.jpg' ),
	);

	$list = $strict_map[ $sport_slug ] ?? array( 'hero-futbol-main.jpg' );
	foreach ( $list as $file ) {
		$candidate = $base . $file;
		if ( ! isset( $used_on_page[ $candidate ] ) ) {
			$used_on_page[ $candidate ] = true;
			return $candidate;
		}
	}

	return $base . $list[ $post_id % count( $list ) ];
}

/**
 * Renderiza barra de iconos de compartir (WhatsApp, X, Facebook, Telegram y Copiar Enlace).
 */
function sbp_render_share_bar( int $post_id, bool $compact = false ): void {
	$url       = (string) get_permalink( $post_id );
	$title     = (string) get_the_title( $post_id );
	$enc_url   = rawurlencode( $url );
	$enc_title = rawurlencode( $title . ' — Sportsbet Parlay' );
	$wa_url    = 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url );
	$x_url     = 'https://twitter.com/intent/tweet?text=' . $enc_title . '&url=' . $enc_url . '&via=SportsbetOficia';
	$fb_url    = 'https://www.facebook.com/sharer/sharer.php?u=' . $enc_url;
	$tg_url    = 'https://t.me/share/url?url=' . $enc_url . '&text=' . $enc_title;
	$cls       = $compact ? 'sbp-share sbp-share--compact' : 'sbp-share';
	?>
	<div class="<?php echo esc_attr( $cls ); ?>" aria-label="Compartir noticia">
		<?php if ( ! $compact ) : ?>
			<span class="sbp-share__label">Compartir:</span>
		<?php endif; ?>
		<a class="sbp-share__btn sbp-share__btn--wa" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" title="Compartir en WhatsApp" aria-label="WhatsApp">
			<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 12 0C5.4 0 0 5.4 0 12c0 2.1.6 4.2 1.6 6L0 24l6.2-1.6A12 12 0 0 0 12 24c6.6 0 12-5.4 12-12 0-3.2-1.2-6.2-3.5-8.5zM12 21.8c-1.8 0-3.6-.5-5.1-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm5.4-7.3c-.3-.1-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6.1-.1.3-.3.4-.5.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.4z"/></svg>
		</a>
		<a class="sbp-share__btn sbp-share__btn--x" href="<?php echo esc_url( $x_url ); ?>" target="_blank" rel="noopener noreferrer" title="Compartir en X" aria-label="X">
			<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
		</a>
		<a class="sbp-share__btn sbp-share__btn--fb" href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer" title="Compartir en Facebook" aria-label="Facebook">
			<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7h-2.4V12h2.4V9.8c0-2.4 1.4-3.7 3.6-3.7 1 0 2.1.2 2.1.2v2.3h-1.2c-1.2 0-1.5.7-1.5 1.5V12h2.6l-.4 2.9h-2.2v7A10 10 0 0 0 22 12z"/></svg>
		</a>
		<a class="sbp-share__btn sbp-share__btn--tg" href="<?php echo esc_url( $tg_url ); ?>" target="_blank" rel="noopener noreferrer" title="Compartir en Telegram" aria-label="Telegram">
			<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M9.9 15.6 9.5 21c.6 0 .8-.2 1.1-.5l2.7-2.6 5.6 4.1c1 .6 1.8.3 2-.9L24 3.5c.3-1.4-.5-2-1.5-1.6L1.1 10.1c-1.4.6-1.4 1.4-.2 1.7l5.5 1.7L19.1 5.6c.6-.4 1.1-.2.7.2z"/></svg>
		</a>
		<button type="button" class="sbp-share__btn sbp-share__btn--copy" data-copy-url="<?php echo esc_url( $url ); ?>" title="Copiar enlace" aria-label="Copiar enlace">
			<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
		</button>
	</div>
	<?php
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
		<span class="sbp-media__badge"><?php echo esc_html( $sport['name'] ); ?></span>
	</div>
	<?php
}
