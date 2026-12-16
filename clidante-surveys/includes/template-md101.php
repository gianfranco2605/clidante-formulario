<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Modello Md-10.1 (Questionario Qualità Percepita CLIDA).
 * Testi IT/EN presi dal modulo originale; FR/DE sono bozze da far controllare.
 * La data di invio non è una domanda: viene salvata in automatico.
 */
function clsv_md101_questions() {
	$s1 = array( 'it' => 'Dati personali', 'en' => 'Personal information', 'fr' => 'Données personnelles', 'de' => 'Persönliche Angaben' );
	$s2 = array( 'it' => 'Valutazione del corso e del metodo', 'en' => 'Course & teaching method', 'fr' => 'Évaluation du cours et de la méthode', 'de' => 'Bewertung des Kurses und der Methode' );
	$s3 = array( 'it' => 'Valutazione dei docenti', 'en' => 'Evaluation of the teachers', 'fr' => 'Évaluation des enseignants', 'de' => 'Bewertung der Lehrkräfte' );
	$s4 = array( 'it' => 'Valutazione staff direttivo', 'en' => 'Evaluation of the staff direction', 'fr' => 'Évaluation de la direction', 'de' => 'Bewertung der Schulleitung' );
	$s5 = array( 'it' => 'Servizi extra e valutazione generale', 'en' => 'Extra services & general evaluation', 'fr' => 'Services supplémentaires et évaluation générale', 'de' => 'Zusatzleistungen und Gesamtbewertung' );

	$q = function ( $key, $type, $section, $it, $en, $fr, $de, $options = array() ) {
		return array(
			'key'      => $key,
			'type'     => $type,
			'section'  => $section,
			'required' => false,
			'skip'     => true,
			'labels'   => array( 'it' => $it, 'en' => $en, 'fr' => $fr, 'de' => $de ),
			'options'  => $options,
		);
	};
	$o = function ( $value, $it, $en, $fr, $de ) {
		return array(
			'value'  => $value,
			'labels' => array( 'it' => $it, 'en' => $en, 'fr' => $fr, 'de' => $de ),
		);
	};

	return array(
		$q( 'sesso', 'choice', $s1, 'Sesso', 'Gender', 'Sexe', 'Geschlecht', array(
			$o( 'm', 'M', 'M', 'M', 'M' ),
			$o( 'f', 'F', 'F', 'F', 'W' ),
		) ),
		$q( 'madrelingua', 'shorttext', $s1, 'Madrelingua', 'Mother tongue', 'Langue maternelle', 'Muttersprache' ),
		$q( 'nazionalita', 'shorttext', $s1, 'Nazionalità', 'Nationality', 'Nationalité', 'Staatsangehörigkeit' ),
		$q( 'alloggio', 'shorttext', $s1, "Indirizzo dell'alloggio (se fornito dalla scuola)", 'Address of your accommodation (if booked by the school)', "Adresse de votre logement (si réservé par l'école)", 'Adresse Ihrer Unterkunft (falls von der Schule gebucht)' ),
		$q( 'eta', 'shorttext', $s1, 'Età', 'Age', 'Âge', 'Alter' ),
		$q( 'altre_lingue', 'shorttext', $s1, 'Quali altre lingue straniere conosci?', 'Which foreign languages do you know?', 'Quelles autres langues étrangères connaissez-vous ?', 'Welche anderen Fremdsprachen sprechen Sie?' ),
		$q( 'conosciuto', 'multichoice', $s1, 'Come hai conosciuto la scuola?', 'How did you hear about the school?', "Comment avez-vous connu l'école ?", 'Wie haben Sie von der Schule erfahren?', array(
			$o( 'internet', 'Internet', 'Internet', 'Internet', 'Internet' ),
			$o( 'pubblicita', 'Pubblicità', 'Advertisement', 'Publicité', 'Werbung' ),
			$o( 'amici', 'Amici', 'Friends', 'Amis', 'Freunde' ),
			$o( 'iic', 'Ist. Italiano di Cultura', 'Italian Institute', 'Institut culturel italien', 'Italienisches Kulturinstitut' ),
			$o( 'agenzia', 'Agenzia', 'Agency', 'Agence', 'Agentur' ),
			$o( 'universita', 'Università', 'University', 'Université', 'Universität' ),
			$o( 'altro', 'Altro', 'Something else', 'Autre', 'Sonstiges' ),
		) ),
		$q( 'motivo', 'multichoice', $s1, 'Perché studi la lingua italiana?', 'Why do you study Italian language?', "Pourquoi étudiez-vous l'italien ?", 'Warum lernen Sie Italienisch?', array(
			$o( 'lavoro', 'Lavoro', 'Work', 'Travail', 'Beruf' ),
			$o( 'studio', 'Studio', 'Studying', 'Études', 'Studium' ),
			$o( 'piacere', 'Piacere', 'Pleasure', 'Plaisir', 'Vergnügen' ),
			$o( 'affettivi', 'Motivi affettivi', 'Personal reasons', 'Raisons personnelles', 'Persönliche Gründe' ),
			$o( 'fascino', "Fascino per l'Italia", 'The charm of Italy', "Le charme de l'Italie", 'Die Faszination Italiens' ),
			$o( 'altro', 'Altro', 'Something else', 'Autre', 'Sonstiges' ),
		) ),

		$q( 'metodo', 'rating', $s2, 'Esprimi un giudizio sul metodo della scuola', "Give your opinion on the school's method", "Donnez votre avis sur la méthode de l'école", 'Wie bewerten Sie die Methode der Schule?' ),
		$q( 'qualita_insegnamento', 'rating', $s2, "Esprimi un giudizio sulla qualità dell'insegnamento", 'How is the quality of the teaching?', "Comment évaluez-vous la qualité de l'enseignement ?", 'Wie bewerten Sie die Qualität des Unterrichts?' ),
		$q( 'materiale_didattico', 'rating', $s2, 'Esprimi un giudizio sui libri ed il materiale didattico', 'How are the books and the teaching material?', 'Comment évaluez-vous les livres et le matériel pédagogique ?', 'Wie bewerten Sie die Bücher und das Lehrmaterial?' ),
		$q( 'altro_materiale', 'yesno', $s2, 'Avresti bisogno di altro materiale didattico?', 'Do you need further teaching material?', "Auriez-vous besoin d'autre matériel pédagogique ?", 'Bräuchten Sie weiteres Lehrmaterial?' ),
		$q( 'soddisfazione_corso', 'rating', $s2, 'Quale livello di soddisfazione, in generale, assegni al corso?', 'How satisfactory do you feel in regards to do this course?', 'Quel est votre niveau de satisfaction générale pour ce cours ?', 'Wie zufrieden sind Sie insgesamt mit dem Kurs?' ),
		$q( 'dubbi_scelta', 'yesno', $s2, 'Durante il corso hai avuto dubbi sulla scelta effettuata?', 'Did you have doubts on your choice during the course?', 'Pendant le cours, avez-vous eu des doutes sur votre choix ?', 'Hatten Sie während des Kurses Zweifel an Ihrer Wahl?' ),
		$q( 'efficacia_esigenze', 'rating', $s2, "Valuta l'efficacia del corso per le tue esigenze", 'Evaluate the efficiency of the course according to your needs', "Évaluez l'efficacité du cours par rapport à vos besoins", 'Bewerten Sie die Wirksamkeit des Kurses für Ihre Bedürfnisse' ),
		$q( 'rispetto_aspettative', 'rating', $s2, 'Valuta il corso rispetto alle tue aspettative', 'Evaluate the course according to your expectations', 'Évaluez le cours par rapport à vos attentes', 'Bewerten Sie den Kurs im Hinblick auf Ihre Erwartungen' ),
		$q( 'suggerimenti_metodo', 'text', $s2, "Suggerimenti per migliorare il metodo e la qualità dell'insegnamento", 'Suggestions to improve the method and the standard of the teaching', "Suggestions pour améliorer la méthode et la qualité de l'enseignement", 'Vorschläge zur Verbesserung der Methode und der Unterrichtsqualität' ),

		$q( 'doc_competenza', 'rating', $s3, 'Competenza', 'Competence', 'Compétence', 'Fachkompetenz' ),
		$q( 'doc_comunicativita', 'rating', $s3, 'Comunicatività', 'Communication', 'Communication', 'Kommunikationsfähigkeit' ),
		$q( 'doc_puntualita', 'rating', $s3, 'Puntualità', 'Punctuality', 'Ponctualité', 'Pünktlichkeit' ),
		$q( 'doc_chiarezza', 'rating', $s3, 'Chiarezza nelle spiegazioni', 'Clearness of explanations', 'Clarté des explications', 'Klarheit der Erklärungen' ),
		$q( 'doc_disponibilita', 'rating', $s3, 'Disponibilità a chiarimenti', 'Availability to explain', 'Disponibilité pour des éclaircissements', 'Bereitschaft zu Erklärungen' ),
		$q( 'doc_interesse', 'rating', $s3, 'Capacità di suscitare interesse', 'Ability to raise interest', "Capacité à susciter l'intérêt", 'Fähigkeit, Interesse zu wecken' ),

		$q( 'staff_correttezza', 'rating', $s4, 'Correttezza delle informazioni', 'Accuracy of the information', 'Exactitude des informations', 'Richtigkeit der Informationen' ),
		$q( 'staff_gentilezza', 'rating', $s4, 'Gentilezza e disponibilità', 'Kindness & availability to help', 'Amabilité et disponibilité', 'Freundlichkeit und Hilfsbereitschaft' ),
		$q( 'staff_puntualita', 'rating', $s4, 'Puntualità', 'Punctuality', 'Ponctualité', 'Pünktlichkeit' ),

		$q( 'attivita_extra', 'rating', $s5, 'Valutazione servizi extra: attività extra', 'Evaluation extra services: extra activities', 'Évaluation des services supplémentaires : activités extra', 'Bewertung der Zusatzleistungen: Freizeitaktivitäten' ),
		$q( 'costo', 'choice', $s5, 'Il costo della scuola e dei corsi è', 'The price for the school and the course is', "Le prix de l'école et des cours est", 'Der Preis für die Schule und die Kurse ist', array(
			$o( 'economico', 'Economico', 'Cheap', 'Bon marché', 'Günstig' ),
			$o( 'adeguato', 'Adeguato', 'Appropriate', 'Adapté', 'Angemessen' ),
			$o( 'costoso', 'Costoso', 'Expensive', 'Cher', 'Teuer' ),
			$o( 'molto_costoso', 'Molto costoso', 'Very expensive', 'Très cher', 'Sehr teuer' ),
		) ),
		$q( 'ritornare', 'yesno', $s5, 'Ti piacerebbe ritornare al CLIDA in futuro?', 'Would you like to come back to CLIDA in the future?', 'Aimeriez-vous revenir au CLIDA à l’avenir ?', 'Möchten Sie in Zukunft wieder zum CLIDA kommen?' ),
		$q( 'consigliare', 'yesno', $s5, 'Consiglieresti la scuola ad un amico?', 'Would you suggest our school to one of your friends?', 'Recommanderiez-vous notre école à un ami ?', 'Würden Sie unsere Schule einem Freund empfehlen?' ),
		$q( 'soddisfazione_generale', 'rating', $s5, 'Grado di soddisfazione generale', 'General satisfaction with the school', "Satisfaction générale envers l'école", 'Allgemeine Zufriedenheit mit der Schule' ),
		$q( 'suggerimenti_gestione', 'text', $s5, 'Suggerimenti per migliorare la gestione generale e la qualità della scuola', 'Suggestions to improve the general management and running of the school', "Suggestions pour améliorer la gestion générale et la qualité de l'école", 'Vorschläge zur Verbesserung der allgemeinen Organisation und Qualität der Schule' ),
	);
}

/**
 * Crea un nuovo questionario (bozza) dal modello Md-10.1.
 */
function clsv_create_from_md101() {
	$id = wp_insert_post(
		array(
			'post_type'   => 'clsv_survey',
			'post_status' => 'draft',
			'post_title'  => 'Questionario Qualità Percepita (Md-10.1)',
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	clsv_save_questions( $id, clsv_md101_questions() );
	return $id;
}
