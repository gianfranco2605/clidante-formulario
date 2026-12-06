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
				'add_new'            => __( 'Nuovo questionario', 'clidante-surveys' ),
				'add_new_item'       => __( 'Nuovo questionario', 'clidante-surveys' ),
				'edit_item'          => __( 'Modifica questionario', 'clidante-surveys' ),
				'all_items'          => __( 'Tutti i questionari', 'clidante-surveys' ),
				'search_items'       => __( 'Cerca questionari', 'clidante-surveys' ),
				'not_found'          => __( 'Nessun questionario trovato.', 'clidante-surveys' ),
				'not_found_in_trash' => __( 'Nessun questionario nel cestino.', 'clidante-surveys' ),
				'menu_name'          => __( 'Questionari', 'clidante-surveys' ),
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

/**
 * Messaggi dopo il salvataggio, al posto di quelli generici degli articoli.
 */
add_filter(
	'post_updated_messages',
	function ( $messages ) {
		$saved                   = __( 'Questionario salvato.', 'clidante-surveys' );
		$messages['clsv_survey'] = array(
			0  => '',
			1  => __( 'Questionario aggiornato.', 'clidante-surveys' ),
			4  => __( 'Questionario aggiornato.', 'clidante-surveys' ),
			6  => __( 'Questionario pubblicato: ora puoi copiare il link per gli studenti.', 'clidante-surveys' ),
			7  => $saved,
			8  => $saved,
			10 => __( 'Bozza del questionario aggiornata.', 'clidante-surveys' ),
		);
		return $messages;
	}
);

add_filter(
	'bulk_post_updated_messages',
	function ( $messages, $counts ) {
		/* translators: %s: numero di questionari */
		$messages['clsv_survey'] = array(
			'updated'   => _n( '%s questionario aggiornato.', '%s questionari aggiornati.', $counts['updated'], 'clidante-surveys' ),
			'locked'    => _n( '%s questionario non aggiornato: qualcuno lo sta modificando.', '%s questionari non aggiornati: qualcuno li sta modificando.', $counts['locked'], 'clidante-surveys' ),
			'deleted'   => _n( '%s questionario eliminato definitivamente.', '%s questionari eliminati definitivamente.', $counts['deleted'], 'clidante-surveys' ),
			'trashed'   => _n( '%s questionario spostato nel cestino.', '%s questionari spostati nel cestino.', $counts['trashed'], 'clidante-surveys' ),
			'untrashed' => _n( '%s questionario ripristinato dal cestino.', '%s questionari ripristinati dal cestino.', $counts['untrashed'], 'clidante-surveys' ),
		);
		return $messages;
	},
	10,
	2
);

/**
 * Titolo segnaposto nel campo del titolo.
 */
add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		return 'clsv_survey' === $post->post_type ? __( 'Titolo del questionario (es. Corso intensivo – gennaio 2027)', 'clidante-surveys' ) : $text;
	},
	10,
	2
);
