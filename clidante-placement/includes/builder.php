<?php
/**
 * Test builder: questions, settings, JSON import and export.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'add_meta_boxes_clpt_test',
	function () {
		add_meta_box( 'clpt-questions', __( 'Domande', 'clidante-placement' ), 'clpt_box_questions', 'clpt_test', 'normal', 'high' );
		add_meta_box( 'clpt-settings', __( 'Impostazioni del test', 'clidante-placement' ), 'clpt_box_settings', 'clpt_test', 'normal', 'default' );
		add_meta_box( 'clpt-link', __( 'Link per i candidati', 'clidante-placement' ), 'clpt_box_link', 'clpt_test', 'side', 'high' );
		add_meta_box( 'clpt-tools', __( 'Riepilogo ed esportazione', 'clidante-placement' ), 'clpt_box_tools', 'clpt_test', 'side', 'default' );
	}
);

/**
 * Questions box: the editor is drawn by builder.js from the JSON in the hidden field.
 *
 * @param WP_Post $post Test.
 */
function clpt_box_questions( $post ) {
	wp_nonce_field( 'clpt_save_test', 'clpt_nonce' );
	$questions = clpt_sanitize_questions( clpt_get_questions( $post->ID ) );
	echo '<textarea name="clpt_questions_json" id="clpt-questions-json" hidden>' . esc_textarea( (string) wp_json_encode( $questions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</textarea>';
	echo '<div id="clpt-builder"><p>' . esc_html__( 'Caricamento del costruttore…', 'clidante-placement' ) . '</p></div>';
	echo '<p class="clpt-import-line"><label>' . esc_html__( 'Sostituisci tutte le domande con quelle di un file JSON:', 'clidante-placement' ) . ' <input type="file" accept=".json,application/json" id="clpt-import-file"></label></p>';
	echo '<p class="description">' . esc_html__( 'Il file viene letto nel browser: le domande cambiano davvero solo quando premi Aggiorna o Pubblica.', 'clidante-placement' ) . '</p>';
}

/**
 * Settings box.
 *
 * @param WP_Post $post Test.
 */
function clpt_box_settings( $post ) {
	$s     = clpt_get_settings( $post->ID );
	$langs = clpt_languages();
	$texts = array(
		'intro'         => __( 'Testo introduttivo', 'clidante-placement' ),
		'notice'        => __( 'Informativa sulla privacy (breve)', 'clidante-placement' ),
		'consent_label' => __( 'Testo della casella di presa visione', 'clidante-placement' ),
		'thanks'        => __( 'Messaggio dopo l\'invio', 'clidante-placement' ),
	);
	$lines = array();
	foreach ( $s['thresholds'] as $row ) {
		$lines[] = $row['min'] . ' ' . $row['level'];
	}

	echo '<table class="form-table clpt-settings" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Lingue dell\'interfaccia', 'clidante-placement' ) . '</th><td>';
	foreach ( $langs as $code => $name ) {
		echo '<label class="clpt-inline"><input type="checkbox" name="clpt_settings[langs][]" value="' . esc_attr( $code ) . '"' . checked( in_array( $code, $s['langs'], true ), true, false ) . '> ' . esc_html( $name ) . '</label> ';
	}
	echo '<p class="description">' . esc_html__( 'Le domande restano in italiano: sono il test. Cambia lingua solo l\'interfaccia (istruzioni, pulsanti, informativa).', 'clidante-placement' ) . '</p></td></tr>';

	foreach ( $texts as $field => $label ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>';
		foreach ( $langs as $code => $name ) {
			$id = 'clpt-s-' . $field . '-' . $code;
			echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( strtoupper( $code ) ) . '</strong></label><br>';
			if ( 'consent_label' === $field ) {
				echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="clpt_settings[' . esc_attr( $field ) . '][' . esc_attr( $code ) . ']" value="' . esc_attr( $s[ $field ][ $code ] ) . '">';
			} else {
				echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="clpt_settings[' . esc_attr( $field ) . '][' . esc_attr( $code ) . ']">' . esc_textarea( $s[ $field ][ $code ] ) . '</textarea>';
			}
			echo '</p>';
		}
		echo '</td></tr>';
	}

	echo '<tr><th scope="row"><label for="clpt-s-nv">' . esc_html__( 'Versione dell\'informativa', 'clidante-placement' ) . '</label></th><td><input type="text" class="small-text" id="clpt-s-nv" name="clpt_settings[notice_version]" value="' . esc_attr( $s['notice_version'] ) . '">';
	echo '<p class="description">' . esc_html__( 'Si salva con ogni candidato. Cambiala quando cambi il testo dell\'informativa.', 'clidante-placement' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="clpt-s-pu">' . esc_html__( 'Link alla privacy policy', 'clidante-placement' ) . '</label></th><td><input type="url" class="regular-text" id="clpt-s-pu" name="clpt_settings[policy_url]" value="' . esc_attr( $s['policy_url'] ) . '" placeholder="' . esc_attr( (string) get_privacy_policy_url() ) . '">';
	echo '<p class="description">' . esc_html__( 'Vuoto: la pagina della privacy policy impostata in WordPress.', 'clidante-placement' ) . '</p></td></tr>';

	echo '<tr><th scope="row"><label for="clpt-s-sr">' . esc_html__( 'Cosa vede il candidato alla fine', 'clidante-placement' ) . '</label></th><td><select id="clpt-s-sr" name="clpt_settings[show_result]">';
	foreach (
		array(
			'none'  => __( 'Solo il messaggio di ringraziamento (consigliato)', 'clidante-placement' ),
			'score' => __( 'Anche il punteggio automatico', 'clidante-placement' ),
			'level' => __( 'Anche il livello stimato', 'clidante-placement' ),
		) as $value => $label
	) {
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $s['show_result'], $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'Il punteggio automatico non comprende le risposte lunghe, che si correggono a mano. Punteggio e livello si mostrano solo se la verifica anti-spam (Turnstile) è attiva: senza, uno script potrebbe scoprire le soluzioni una risposta alla volta.', 'clidante-placement' ) . '</p></td></tr>';

	echo '<tr><th scope="row"><label for="clpt-s-th">' . esc_html__( 'Soglie del livello stimato', 'clidante-placement' ) . '</label></th><td><textarea id="clpt-s-th" name="clpt_thresholds" rows="7" class="small-text clpt-mono">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea>';
	echo '<p class="description">' . esc_html__( 'Una riga per livello: percentuale minima del punteggio massimo e livello (es. «35 B1»). Con un test da 100 punti la percentuale è uguale ai punti. Il livello stimato è solo un suggerimento: quello che conta lo assegna il correttore.', 'clidante-placement' ) . '</p></td></tr>';

	echo '<tr><th scope="row"><label for="clpt-s-lv">' . esc_html__( 'Livelli assegnabili', 'clidante-placement' ) . '</label></th><td><input type="text" class="regular-text" id="clpt-s-lv" name="clpt_levels" value="' . esc_attr( implode( ', ', $s['levels'] ) ) . '">';
	echo '<p class="description">' . esc_html__( 'Separati da virgole (es. A1, A2, B1, B1+, …).', 'clidante-placement' ) . '</p></td></tr>';

	echo '<tr><th scope="row"><label for="clpt-s-rm">' . esc_html__( 'Conservazione dei dati', 'clidante-placement' ) . '</label></th><td><input type="number" min="0" max="120" step="1" class="small-text" id="clpt-s-rm" name="clpt_settings[retention_months]" value="' . esc_attr( (string) $s['retention_months'] ) . '"> ' . esc_html__( 'mesi', 'clidante-placement' );
	echo '<p class="description">' . esc_html__( 'I candidati più vecchi vengono eliminati in automatico, una volta al giorno. 0 = non eliminare mai.', 'clidante-placement' ) . '</p></td></tr>';
	echo '</table>';
}

/**
 * Side box: link for the candidates and test mode.
 *
 * @param WP_Post $post Test.
 */
function clpt_box_link( $post ) {
	if ( 'publish' !== $post->post_status ) {
		echo '<p>' . esc_html__( 'Pubblica il test per avere il link da dare ai candidati.', 'clidante-placement' ) . '</p>';
		return;
	}
	$url = clpt_test_url( $post->ID );
	echo '<p><input type="text" class="widefat" readonly value="' . esc_attr( $url ) . '" onfocus="this.select()" aria-label="' . esc_attr__( 'Link per i candidati', 'clidante-placement' ) . '"></p>';
	echo '<p><a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Apri', 'clidante-placement' ) . '</a> ';
	echo '<a class="button" href="' . esc_url( add_query_arg( 'prova', '1', $url ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Apri come prova', 'clidante-placement' ) . '</a></p>';
	echo '<p class="description">' . esc_html__( '«Apri come prova»: l\'invio è segnato come prova, resta fuori da statistiche ed export.', 'clidante-placement' ) . '</p>';
	// QR code drawn here: the link is not sent to any outside service.
	$svg = clpt_qr_svg( $url, 200, __( 'Codice QR del link per i candidati', 'clidante-placement' ) );
	if ( $svg ) {
		echo '<div class="clpt-qr">' . $svg . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from numbers and an escaped label.
		echo '<p><a class="button" download="qr-test-' . (int) $post->ID . '.svg" href="' . esc_attr( 'data:image/svg+xml;base64,' . base64_encode( clpt_qr_svg( $url, 1000 ) ) ) . '">' . esc_html__( 'Scarica il QR (SVG)', 'clidante-placement' ) . '</a></p>'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
}

/**
 * Side box: totals and JSON export.
 *
 * @param WP_Post $post Test.
 */
function clpt_box_tools( $post ) {
	$questions = clpt_sanitize_questions( clpt_get_questions( $post->ID ) );
	$types     = array_count_values( wp_list_pluck( $questions, 'type' ) );
	echo '<p>';
	/* translators: 1: number of questions, 2: total points */
	echo esc_html( sprintf( __( '%1$d domande, %2$s punti in tutto.', 'clidante-placement' ), count( $questions ), clpt_max_points( $questions ) ) );
	echo '</p><ul class="clpt-types">';
	foreach ( clpt_question_types() as $type => $label ) {
		echo '<li>' . esc_html( $label ) . ': ' . (int) ( isset( $types[ $type ] ) ? $types[ $type ] : 0 ) . '</li>';
	}
	echo '</ul>';
	if ( $questions ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=clpt_export&test=' . (int) $post->ID ), 'clpt_export_' . (int) $post->ID );
		echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Esporta in JSON', 'clidante-placement' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Il file contiene le soluzioni: non pubblicarlo e non mandarlo ai candidati.', 'clidante-placement' ) . '</p>';
	}
}

/**
 * Saves questions and settings.
 */
add_action(
	'save_post_clpt_test',
	function ( $post_id ) {
		if ( ! isset( $_POST['clpt_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['clpt_nonce'] ) ), 'clpt_save_test' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$warnings = array();
		if ( isset( $_POST['clpt_questions_json'] ) ) {
			$list = json_decode( wp_unslash( $_POST['clpt_questions_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated field by field in clpt_sanitize_questions().
			if ( is_array( $list ) ) {
				clpt_save_questions( $post_id, clpt_sanitize_questions( $list, $warnings ) );
			}
		}

		$in = isset( $_POST['clpt_settings'] ) && is_array( $_POST['clpt_settings'] ) ? wp_unslash( $_POST['clpt_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated in clpt_sanitize_settings().
		if ( ! isset( $in['langs'] ) ) {
			$in['langs'] = array();
		}
		if ( isset( $_POST['clpt_thresholds'] ) ) {
			$in['thresholds'] = array();
			foreach ( preg_split( '/\R/', sanitize_textarea_field( wp_unslash( $_POST['clpt_thresholds'] ) ) ) as $line ) {
				if ( preg_match( '/^\s*(\d+(?:[.,]\d+)?)\s*%?\s+(\S+)\s*$/u', $line, $m ) ) {
					$in['thresholds'][] = array(
						'min'   => str_replace( ',', '.', $m[1] ),
						'level' => $m[2],
					);
				}
			}
		}
		if ( isset( $_POST['clpt_levels'] ) ) {
			$in['levels'] = array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['clpt_levels'] ) ) ) );
		}
		clpt_save_settings( $post_id, $in );

		if ( $warnings ) {
			set_transient( 'clpt_warn_' . get_current_user_id(), array_slice( $warnings, 0, 20 ), 60 );
		}
	}
);

/**
 * Problems found in the last save (missing key, missing text…).
 */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'clpt_test' !== $screen->id ) {
			return;
		}
		$key      = 'clpt_warn_' . get_current_user_id();
		$warnings = get_transient( $key );
		if ( ! $warnings ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Test salvato, ma alcune domande vanno completate:', 'clidante-placement' ) . '</p><ul>';
		foreach ( (array) $warnings as $w ) {
			echo '<li>' . esc_html( $w ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/**
 * Above the list of tests: example test and import from a JSON file.
 */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-clpt_test' !== $screen->id || ! current_user_can( 'edit_clpt_tests' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only messages after a redirect.
		$errors = array(
			'file'    => __( 'File non ricevuto o troppo grande (massimo 2 MB).', 'clidante-placement' ),
			'format'  => __( 'Il file non è un test di livello valido (JSON di Clidante Test di livello) o non contiene domande.', 'clidante-placement' ),
			'example' => __( 'File di esempio non trovato.', 'clidante-placement' ),
			'save'    => __( 'Impossibile creare il test.', 'clidante-placement' ),
		);
		$code   = isset( $_GET['clpt_error'] ) ? sanitize_key( wp_unslash( $_GET['clpt_error'] ) ) : '';
		if ( isset( $errors[ $code ] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $errors[ $code ] ) . '</p></div>';
		}
		// phpcs:enable
		echo '<div class="notice notice-info clpt-list-tools"><p>';
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=clpt_example' ), 'clpt_example' );
		echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Crea il test di esempio (5 domande finte)', 'clidante-placement' ) . '</a></p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><p>';
		wp_nonce_field( 'clpt_import' );
		echo '<input type="hidden" name="action" value="clpt_import">';
		echo '<label>' . esc_html__( 'Crea un test da un file JSON:', 'clidante-placement' ) . ' <input type="file" name="clpt_file" accept=".json,application/json" required></label> ';
		echo '<button type="submit" class="button button-primary">' . esc_html__( 'Importa', 'clidante-placement' ) . '</button>';
		echo '</p></form></div>';
	}
);

/**
 * Goes back to the list of tests with an error code (the message comes from a fixed list).
 *
 * @param string $code Error code.
 */
function clpt_back_to_list( $code ) {
	wp_safe_redirect( add_query_arg( 'clpt_error', $code, admin_url( 'edit.php?post_type=clpt_test' ) ) );
	exit;
}

add_action(
	'admin_post_clpt_example',
	function () {
		clpt_require_cap( 'edit_clpt_tests' );
		check_admin_referer( 'clpt_example' );
		$id = clpt_create_example_test();
		if ( is_wp_error( $id ) ) {
			clpt_back_to_list( 'example' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) );
		exit;
	}
);

add_action(
	'admin_post_clpt_import',
	function () {
		clpt_require_cap( 'edit_clpt_tests' );
		check_admin_referer( 'clpt_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the temporary path is used, the content is validated by clpt_import_test().
		$file = isset( $_FILES['clpt_file']['tmp_name'] ) ? (string) $_FILES['clpt_file']['tmp_name'] : '';
		if ( '' === $file || ! is_uploaded_file( $file ) || filesize( $file ) > 2 * MB_IN_BYTES ) {
			clpt_back_to_list( 'file' );
		}
		$id = clpt_import_test( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( is_wp_error( $id ) ) {
			clpt_back_to_list( 'clpt_import' === $id->get_error_code() ? 'format' : 'save' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) );
		exit;
	}
);

add_action(
	'admin_post_clpt_export',
	function () {
		$id = isset( $_GET['test'] ) ? absint( $_GET['test'] ) : 0;
		check_admin_referer( 'clpt_export_' . $id );
		if ( ! $id || 'clpt_test' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Non hai il permesso di vedere questa pagina.', 'clidante-placement' ), 403 );
		}
		$name = sanitize_file_name( get_post_field( 'post_title', $id, 'raw' ) . '-' . gmdate( 'Y-m-d' ) . '.json' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		echo clpt_export_json( clpt_export_data( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}
);

/**
 * Columns of the list of tests.
 */
add_filter(
	'manage_clpt_test_posts_columns',
	function ( $cols ) {
		$date = isset( $cols['date'] ) ? $cols['date'] : null;
		unset( $cols['date'] );
		$cols['clpt_questions'] = __( 'Domande', 'clidante-placement' );
		$cols['clpt_points']    = __( 'Punti', 'clidante-placement' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}
);

add_action(
	'manage_clpt_test_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'clpt_questions' === $col ) {
			echo (int) count( clpt_get_questions( $post_id ) );
		} elseif ( 'clpt_points' === $col ) {
			echo esc_html( (string) clpt_max_points( clpt_sanitize_questions( clpt_get_questions( $post_id ) ) ) );
		}
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'clpt_test' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'clpt-builder', CLPT_URL . 'assets/builder.css', array(), CLPT_VERSION );
		wp_enqueue_script( 'clpt-builder', CLPT_URL . 'assets/builder.js', array(), CLPT_VERSION, true );
		wp_localize_script(
			'clpt-builder',
			'CLPT_BUILDER',
			array(
				'types' => clpt_question_types(),
				'i18n'  => array(
					'add'       => __( 'Aggiungi domanda', 'clidante-placement' ),
					'type'      => __( 'Tipo', 'clidante-placement' ),
					'text'      => __( 'Testo della domanda', 'clidante-placement' ),
					'options'   => __( 'Opzioni (una per riga)', 'clidante-placement' ),
					'correct'   => __( 'Risposta giusta', 'clidante-placement' ),
					'accepted'  => __( 'Risposte accettate (una per riga)', 'clidante-placement' ),
					'acceptedH' => __( 'Maiuscole, spazi, punto finale, apostrofi e é/è non contano.', 'clidante-placement' ),
					'noAccent'  => __( 'Accetta anche senza accento (es. «partira» per «partirà»)', 'clidante-placement' ),
					'points'    => __( 'Punti', 'clidante-placement' ),
					'part'      => __( 'Parte', 'clidante-placement' ),
					'band'      => __( 'Fascia', 'clidante-placement' ),
					'key'       => __( 'Codice', 'clidante-placement' ),
					'up'        => __( 'Su', 'clidante-placement' ),
					'down'      => __( 'Giù', 'clidante-placement' ),
					'dup'       => __( 'Duplica', 'clidante-placement' ),
					'del'       => __( 'Elimina', 'clidante-placement' ),
					'delAsk'    => __( 'Eliminare questa domanda?', 'clidante-placement' ),
					'none'      => __( 'Nessuna domanda. Aggiungine una o importa un file JSON.', 'clidante-placement' ),
					'longNote'  => __( 'Nessuna chiave: si corregge a mano nella scheda del candidato.', 'clidante-placement' ),
					'badFile'   => __( 'Il file non è un test di livello valido.', 'clidante-placement' ),
					'replaced'  => __( 'Domande caricate dal file: premi Aggiorna per salvarle.', 'clidante-placement' ),
					'replace'   => __( 'Sostituire tutte le domande con quelle del file?', 'clidante-placement' ),
					'total'     => __( 'Totale: {n} domande, {p} punti', 'clidante-placement' ),
					'missing'   => __( 'da completare', 'clidante-placement' ),
				),
			)
		);
	}
);
