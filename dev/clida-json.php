<?php
/**
 * Builds the private import file of the school's placement test.
 *
 * Reads  _privato/test-clida-domande-soluzioni.md  (private, git-ignored)
 * Writes _privato/clida-85.json                    (private, git-ignored)
 *
 * Usage, from the repository root, with PHP 8.x on the command line:
 *   php dev/clida-json.php
 *
 * It prints only counts, never a question, an option or a key.
 * This file contains no question: it only knows the layout of the private table.
 *
 * @package clidante-placement
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$root = dirname( __DIR__ );
$src  = $root . '/_privato/test-clida-domande-soluzioni.md';
$dest = $root . '/_privato/clida-85.json';

if ( ! is_readable( $src ) ) {
	fwrite( STDERR, "Private file not found: _privato/test-clida-domande-soluzioni.md\n" );
	exit( 1 );
}

// Abbreviations used in the private table, expanded to the full instructions.
// The instructions live in _privato/clida-espansioni.json (not versioned): {"abbreviation": "full text"}.
$expand_file = dirname( $src ) . '/clida-espansioni.json';
$expand      = is_readable( $expand_file ) ? json_decode( (string) file_get_contents( $expand_file ), true, 512, JSON_THROW_ON_ERROR ) : array();
if ( ! is_array( $expand ) ) {
	$expand = array();
}

// Parts of the candidate page (first question of each part) and bands of the profile.
$parts = array( 1 => 1, 16 => 2, 33 => 3, 50 => 4, 64 => 5, 78 => 6 );
$bands = array( 1 => 'A1', 16 => 'A2', 33 => 'B1', 50 => 'B2', 64 => 'C1', 81 => 'C2' );

/**
 * Value of a range table for question number $n.
 *
 * @param array $table First number => value.
 * @param int   $n     Question number.
 * @return mixed
 */
function clida_range( $table, $n ) {
	$value = null;
	foreach ( $table as $from => $v ) {
		if ( $n >= $from ) {
			$value = $v;
		}
	}
	return $value;
}

/**
 * Strips the bold markers of a cell.
 *
 * @param string $s Cell.
 * @return string
 */
function clida_unbold( $s ) {
	return trim( str_replace( '**', '', $s ) );
}

$questions = array();
$errors    = array();
$header    = array( 'it' => '', 'en' => '' );

foreach ( file( $src ) as $line ) {
	$line = rtrim( $line, "\r\n" );

	// Public description of the form, used as introduction.
	if ( 0 === strpos( $line, '- Descrizione:' ) && preg_match_all( '/«([^»]+)»/u', $line, $m ) && count( $m[1] ) >= 2 ) {
		$header['it'] = $m[1][0];
		$header['en'] = $m[1][1];
		continue;
	}

	if ( ! preg_match( '/^\|\s*(\d+)\s*\|/', $line ) ) {
		continue;
	}
	$cells = array_map( 'trim', explode( '|', trim( $line, '|' ) ) );
	if ( count( $cells ) !== 7 ) {
		$errors[] = 'row with ' . count( $cells ) . ' cells';
		continue;
	}
	list( $num, $text, $type, $options, $solution, $points ) = $cells;
	$n    = (int) $num;
	$text = strtr( $text, $expand );
	$q    = array(
		'key'       => 'q' . $n,
		'type'      => '',
		'text'      => $text,
		'options'   => array(),
		'correct'   => null,
		'accepted'  => array(),
		'points'    => (float) $points,
		'part'      => clida_range( $parts, $n ),
		'band'      => clida_range( $bands, $n ),
		'no_accent' => false,
	);

	if ( 'scelta' === $type || 'scelta + Altro' === $type ) {
		$q['type'] = 'choice';
		// «Altro» (free text) is dropped: a free answer can never be right.
		$opts = array_values(
			array_filter(
				array_map( 'trim', explode( ' / ', $options ) ),
				function ( $o ) {
					return '' !== $o && 'Altro' !== $o;
				}
			)
		);
		$key  = clida_unbold( $solution );
		$idx  = array_search( $key, $opts, true );
		if ( false === $idx ) {
			$errors[] = 'q' . $n . ': key not among the options';
		}
		$q['options'] = $opts;
		$q['correct'] = false === $idx ? null : (int) $idx;
	} elseif ( 'breve' === $type ) {
		$q['type'] = 'short';
		$main      = preg_match( '/\*\*([^*]+)\*\*/u', $solution, $m ) ? trim( $m[1] ) : '';
		$accepted  = '' !== $main ? array( $main ) : array();
		if ( preg_match( '/\(accettat[ae] anche:\s*([^)]+)\)/u', $solution, $m ) ) {
			foreach ( explode( ',', $m[1] ) as $variant ) {
				$variant = trim( $variant );
				if ( '' !== $variant && ! in_array( $variant, $accepted, true ) ) {
					$accepted[] = $variant;
				}
			}
		}
		if ( ! $accepted ) {
			$errors[] = 'q' . $n . ': short answer without key';
		}
		$q['accepted'] = $accepted;
	} elseif ( 'lunga' === $type ) {
		$q['type'] = 'long';
	} else {
		$errors[] = 'q' . $n . ': unknown type';
		continue;
	}
	$questions[] = $q;
}

$data = array(
	'format'    => 'clidante-placement',
	'version'   => 1,
	'title'     => 'Test di livello CLIDA',
	'settings'  => array(
		'intro' => $header,
	),
	'questions' => $questions,
);

file_put_contents( $dest, json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n" );

$types = array_count_values( array_column( $questions, 'type' ) );
ksort( $types );
printf(
	"Written _privato/clida-85.json: %d questions, %s points; types %s; %d errors%s\n",
	count( $questions ),
	array_sum( array_column( $questions, 'points' ) ),
	json_encode( $types ),
	count( $errors ),
	$errors ? ' (' . implode( '; ', $errors ) . ')' : ''
);
exit( $errors ? 1 : 0 );
