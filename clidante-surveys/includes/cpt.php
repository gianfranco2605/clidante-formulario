<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Questionario = post type privato (non pubblico, non nelle API REST).
 * Le domande vivono in post meta `_clsv_questions` (JSON, testi en/it/fr/de).
 */
function clsv_register_cpt() {
	register_post_type(
		'clsv_survey',
		array(
			'labels'              => array(
				'name'          => __( 'Questionari', 'clidante-surveys' ),
				'singular_name' => __( 'Questionario', 'clidante-surveys' ),
				'add_new_item'  => __( 'Nuovo questionario', 'clidante-surveys' ),
				'edit_item'     => __( 'Modifica questionario', 'clidante-surveys' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-chart-bar',
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'clsv_survey', 'clsv_surveys' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'clsv_register_cpt' );
