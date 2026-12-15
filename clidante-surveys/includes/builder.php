<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builder delle domande nella schermata di modifica del questionario.
 */
add_action(
	'add_meta_boxes_clsv_survey',
	function () {
		add_meta_box( 'clsv_builder', __( 'Domande', 'clidante-surveys' ), 'clsv_builder_box', 'clsv_survey', 'normal', 'high' );
		add_meta_box( 'clsv_link', __( 'Link per gli studenti', 'clidante-surveys' ), 'clsv_link_box', 'clsv_survey', 'side', 'high' );
		add_meta_box( 'clsv_settings', __( 'Impostazioni del questionario', 'clidante-surveys' ), 'clsv_settings_box', 'clsv_survey', 'side', 'default' );
	}
);

function clsv_builder_box( $post ) {
	wp_nonce_field( 'clsv_save_questions', 'clsv_questions_nonce' );
	$questions = clsv_get_questions( $post->ID );
	echo '<textarea name="clsv_questions" id="clsv-questions-json" hidden>' . esc_textarea( wp_json_encode( $questions, JSON_UNESCAPED_UNICODE ) ) . '</textarea>';
	echo '<div id="clsv-builder"></div>';
	echo '<noscript>' . esc_html__( 'Per modificare le domande serve JavaScript.', 'clidante-surveys' ) . '</noscript>';
}

function clsv_link_box( $post ) {
	$url = clsv_survey_url( $post->ID );
	if ( 'publish' !== $post->post_status ) {
		echo '<p>' . esc_html__( 'Pubblica il questionario per ottenere il link da dare agli studenti.', 'clidante-surveys' ) . '</p>';
		return;
	}
	echo '<p><input type="text" class="widefat" readonly value="' . esc_attr( $url ) . '" onclick="this.select()"></p>';
	echo '<p><button type="button" class="button" data-clsv-copy="' . esc_attr( $url ) . '">' . esc_html__( 'Copia link', 'clidante-surveys' ) . '</button> ';
	echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">' . esc_html__( 'Apri', 'clidante-surveys' ) . '</a></p>';
	echo '<div class="clsv-qr-box" data-clsv-qr="' . esc_attr( $url ) . '" data-title="' . esc_attr( get_the_title( $post ) ) . '">';
	echo '<div class="clsv-qr-img" aria-hidden="true"></div>';
	echo '<p><button type="button" class="button" data-clsv-qr-download>' . esc_html__( 'Scarica QR code (PNG)', 'clidante-surveys' ) . '</button> ';
	echo '<button type="button" class="button" data-clsv-qr-print>' . esc_html__( 'Stampa QR code', 'clidante-surveys' ) . '</button></p>';
	echo '<p class="description">' . esc_html__( 'Da proiettare in aula o stampare: gli studenti lo inquadrano con il telefono. Provalo su un telefono prima di stamparlo.', 'clidante-surveys' ) . '</p>';
	echo '</div>';
	echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( add_query_arg( 'prova', '1', $url ) ) . '">' . esc_html__( 'Apri come prova', 'clidante-surveys' ) . '</a><br><span class="description">' . esc_html__( 'Le risposte inviate così non contano nelle statistiche: puoi provare quante volte vuoi.', 'clidante-surveys' ) . '</span></p>';
	$stats = admin_url( 'edit.php?post_type=clsv_survey&page=clsv-stats&survey=' . (int) $post->ID );
	echo '<p><a class="button button-primary" href="' . esc_url( $stats ) . '">' . esc_html__( 'Vedi statistiche', 'clidante-surveys' ) . '</a></p>';
}

/**
 * Impostazioni del questionario: lingue offerte agli studenti.
 */
function clsv_settings_box( $post ) {
	$active = clsv_survey_langs( $post->ID );
	wp_nonce_field( 'clsv_save_settings', 'clsv_settings_nonce' );
	echo '<p><strong>' . esc_html__( 'Lingue offerte agli studenti', 'clidante-surveys' ) . '</strong></p>';
	foreach ( clsv_languages() as $code => $name ) {
		echo '<p style="margin:4px 0"><label><input type="checkbox" name="clsv_langs[]" value="' . esc_attr( $code ) . '"' . checked( in_array( $code, $active, true ), true, false ) . '> ' . esc_html( $name ) . '</label></p>';
	}
	echo '<p class="description">' . esc_html__( 'Almeno una. Con una sola lingua i pulsanti delle lingue non compaiono. Le domande restano scritte in tutte le lingue: qui si sceglie solo cosa mostrare.', 'clidante-surveys' ) . '</p>';
}

add_action(
	'save_post_clsv_survey',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['clsv_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clsv_settings_nonce'] ) ), 'clsv_save_settings' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$sent = isset( $_POST['clsv_langs'] ) && is_array( $_POST['clsv_langs'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['clsv_langs'] ) ) : array();
		$list = array_values( array_intersect( array_keys( clsv_languages() ), $sent ) );
		update_post_meta( $post_id, '_clsv_langs', $list ? $list : array_keys( clsv_languages() ) );
	}
);

/**
 * Salvataggio delle domande.
 */
add_action(
	'save_post_clsv_survey',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['clsv_questions_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clsv_questions_nonce'] ) ), 'clsv_save_questions' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['clsv_questions'] ) ) {
			return;
		}
		$data = json_decode( wp_unslash( $_POST['clsv_questions'] ), true ); // phpcs:ignore -- pulito in clsv_save_questions()
		if ( is_array( $data ) ) {
			clsv_save_questions( $post_id, $data );
		}
	}
);

/**
 * Azione "Duplica" nell'elenco dei questionari.
 */
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( 'clsv_survey' === $post->post_type && current_user_can( 'edit_clsv_surveys' ) ) {
			$url                  = wp_nonce_url( admin_url( 'admin-post.php?action=clsv_duplicate&survey=' . (int) $post->ID ), 'clsv_duplicate_' . $post->ID );
			$actions['clsv_dup']  = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplica', 'clidante-surveys' ) . '</a>';
			$stats                = admin_url( 'edit.php?post_type=clsv_survey&page=clsv-stats&survey=' . (int) $post->ID );
			$actions['clsv_stat'] = '<a href="' . esc_url( $stats ) . '">' . esc_html__( 'Statistiche', 'clidante-surveys' ) . '</a>';
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	},
	10,
	2
);

add_action(
	'admin_post_clsv_duplicate',
	function () {
		$id = isset( $_GET['survey'] ) ? (int) $_GET['survey'] : 0;
		check_admin_referer( 'clsv_duplicate_' . $id );
		$src = get_post( $id );
		if ( ! $src || 'clsv_survey' !== $src->post_type || ! current_user_can( 'edit_clsv_surveys' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		$new = wp_insert_post(
			array(
				'post_type'   => 'clsv_survey',
				'post_status' => 'draft',
				/* translators: %s: titolo del questionario */
				'post_title'  => sprintf( __( '%s (copia)', 'clidante-surveys' ), $src->post_title ),
			),
			true
		);
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ) );
		}
		clsv_save_questions( $new, clsv_get_questions( $id ) );
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $new . '&action=edit' ) );
		exit;
	}
);

/**
 * Colonne dell'elenco: numero di risposte.
 */
add_filter(
	'manage_clsv_survey_posts_columns',
	function ( $cols ) {
		$date = isset( $cols['date'] ) ? $cols['date'] : null;
		unset( $cols['date'] );
		$cols['clsv_responses'] = __( 'Risposte', 'clidante-surveys' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}
);

add_action(
	'manage_clsv_survey_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'clsv_responses' === $col ) {
			global $wpdb;
			$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}clsv_responses WHERE survey_id = %d AND is_test = 0", $post_id ) );
			echo esc_html( number_format_i18n( $n ) );
		}
	},
	10,
	2
);

/**
 * Script e stile del builder solo nella schermata del questionario.
 */
add_action(
	'admin_enqueue_scripts',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'clsv_survey' !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_style( 'clsv-builder', CLSV_URL . 'assets/builder.css', array(), CLSV_VERSION );
		// Generatore di QR code (MIT, vedi assets/vendor): si crea qui, senza servizi esterni.
		wp_enqueue_script( 'clsv-qrcode', CLSV_URL . 'assets/vendor/jquery.qrcode.js', array( 'jquery' ), CLSV_VERSION, true );
		wp_enqueue_script( 'clsv-builder', CLSV_URL . 'assets/builder.js', array( 'clsv-qrcode' ), CLSV_VERSION, true );
		wp_localize_script(
			'clsv-builder',
			'CLSV_BUILDER',
			array(
				'languages' => clsv_languages(),
				'types'     => array(
					'rating'      => __( 'Scala 1-5', 'clidante-surveys' ),
					'yesno'       => __( 'Sì / No', 'clidante-surveys' ),
					'choice'      => __( 'Scelta singola', 'clidante-surveys' ),
					'multichoice' => __( 'Scelta multipla', 'clidante-surveys' ),
					'shorttext'   => __( 'Testo breve (una riga)', 'clidante-surveys' ),
					'text'        => __( 'Testo libero', 'clidante-surveys' ),
				),
			)
		);
	}
);
