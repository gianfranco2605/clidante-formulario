<?php
/**
 * Post type clpt_test: private, out of search and of the REST API.
 *
 * Questions and keys live in the post meta `_clpt_questions` and never reach
 * the candidate page.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the post type.
 */
function clpt_register_cpt() {
	register_post_type(
		'clpt_test',
		array(
			'labels'              => array(
				'name'               => __( 'Test di livello', 'clidante-placement' ),
				'singular_name'      => __( 'Test di livello', 'clidante-placement' ),
				'add_new'            => __( 'Nuovo test', 'clidante-placement' ),
				'add_new_item'       => __( 'Nuovo test', 'clidante-placement' ),
				'edit_item'          => __( 'Modifica test', 'clidante-placement' ),
				'all_items'          => __( 'Tutti i test', 'clidante-placement' ),
				'search_items'       => __( 'Cerca test', 'clidante-placement' ),
				'not_found'          => __( 'Nessun test trovato.', 'clidante-placement' ),
				'not_found_in_trash' => __( 'Nessun test nel cestino.', 'clidante-placement' ),
				'menu_name'          => __( 'Test di livello', 'clidante-placement' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => false,
			'menu_icon'           => 'dashicons-welcome-learn-more',
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'clpt_test', 'clpt_tests' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'clpt_register_cpt' );

/**
 * Messages after saving, instead of the generic post ones.
 */
add_filter(
	'post_updated_messages',
	function ( $messages ) {
		$saved                 = __( 'Test salvato.', 'clidante-placement' );
		$messages['clpt_test'] = array(
			0  => '',
			1  => __( 'Test aggiornato.', 'clidante-placement' ),
			4  => __( 'Test aggiornato.', 'clidante-placement' ),
			6  => __( 'Test pubblicato: ora puoi copiare il link per i candidati.', 'clidante-placement' ),
			7  => $saved,
			8  => $saved,
			10 => __( 'Bozza del test aggiornata.', 'clidante-placement' ),
		);
		return $messages;
	}
);

/**
 * Placeholder of the title field.
 */
add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		return 'clpt_test' === $post->post_type ? __( 'Titolo del test (es. Test di livello CLIDA)', 'clidante-placement' ) : $text;
	},
	10,
	2
);

/**
 * A test with candidates cannot be trashed or deleted: their answers need its key.
 * Delete the candidates first (Candidati), then the test.
 *
 * @param mixed   $check Short-circuit value.
 * @param WP_Post $post  Post.
 * @return mixed
 */
function clpt_protect_test_with_attempts( $check, $post ) {
	if ( $post instanceof WP_Post && 'clpt_test' === $post->post_type && clpt_count_attempts( $post->ID ) > 0 ) {
		return false;
	}
	return $check;
}
add_filter( 'pre_trash_post', 'clpt_protect_test_with_attempts', 10, 2 );
add_filter( 'pre_delete_post', 'clpt_protect_test_with_attempts', 10, 2 );
