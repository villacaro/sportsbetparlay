<?php
/**
 * Fase 2 — Catálogo de Juegos de Casino (`sbp_casino_game`) y taxonomía `categoria_casino`.
 * Desactivado visualmente por defecto (`SBP_ENABLE_CASINO_MODULE = false`) hasta Fase 2.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SBP_Casino_CPT {

	public static function init(): void {
		self::register_types();
	}

	public static function register_types(): void {
		$enabled = defined( 'SBP_ENABLE_CASINO_MODULE' ) && SBP_ENABLE_CASINO_MODULE;

		register_taxonomy(
			'categoria_casino',
			array( 'sbp_casino_game' ),
			array(
				'labels'       => array(
					'name'          => __( 'Categorías Casino', 'sportsbet-core' ),
					'singular_name' => __( 'Categoría Casino', 'sportsbet-core' ),
				),
				'public'       => $enabled,
				'show_ui'      => $enabled,
				'hierarchical' => true,
				'show_in_rest' => $enabled,
				'rewrite'      => array( 'slug' => 'casino-categoria' ),
			)
		);

		register_post_type(
			'sbp_casino_game',
			array(
				'labels'       => array(
					'name'          => __( 'Juegos de Casino', 'sportsbet-core' ),
					'singular_name' => __( 'Juego de Casino', 'sportsbet-core' ),
				),
				'public'       => $enabled,
				'show_ui'      => $enabled,
				'show_in_rest' => $enabled,
				'menu_icon'    => 'dashicons-games',
				'supports'     => array( 'title', 'thumbnail' ),
				'taxonomies'   => array( 'categoria_casino' ),
			)
		);
	}
}
