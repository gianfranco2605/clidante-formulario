<?php
/**
 * Minimal QR code generator (byte mode, error correction M, versions 1-10, up to 213 bytes),
 * drawn as SVG on the server: the link never goes to an outside service.
 * Follows ISO/IEC 18004; the structure mirrors Project Nayuki's reference implementation (MIT).
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multiplication in GF(256) with the QR polynomial 0x11D.
 *
 * @param int $x Factor.
 * @param int $y Factor.
 * @return int
 */
function clpt_qr_mul( $x, $y ) {
	$z = 0;
	for ( $i = 7; $i >= 0; $i-- ) {
		$z  = ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D );
		$z ^= ( ( $y >> $i ) & 1 ) * $x;
	}
	return $z & 0xFF;
}

/**
 * Reed-Solomon error correction codewords.
 *
 * @param int[] $data   Data codewords.
 * @param int   $degree Number of error correction codewords.
 * @return int[]
 */
function clpt_qr_ecc( $data, $degree ) {
	$div                = array_fill( 0, $degree, 0 );
	$div[ $degree - 1 ] = 1;
	$root               = 1;
	for ( $i = 0; $i < $degree; $i++ ) {
		for ( $j = 0; $j < $degree; $j++ ) {
			$div[ $j ] = clpt_qr_mul( $div[ $j ], $root );
			if ( $j + 1 < $degree ) {
				$div[ $j ] ^= $div[ $j + 1 ];
			}
		}
		$root = clpt_qr_mul( $root, 2 );
	}
	$res = array_fill( 0, $degree, 0 );
	foreach ( $data as $b ) {
		$factor = $b ^ array_shift( $res );
		$res[]  = 0;
		for ( $i = 0; $i < $degree; $i++ ) {
			$res[ $i ] ^= clpt_qr_mul( $div[ $i ], $factor );
		}
	}
	return $res;
}

/**
 * QR matrix for a text.
 *
 * @param string $text Text (UTF-8), at most 213 bytes.
 * @return array<int,array<int,bool>>|null Rows of modules (true = dark), null if too long.
 */
function clpt_qr_matrix( $text ) {
	$ecc_per_block = array( 1 => 10, 16, 26, 18, 24, 16, 18, 22, 22, 26 );
	$num_blocks    = array( 1 => 1, 1, 1, 2, 2, 4, 4, 4, 5, 5 );
	$align         = array( 1 => array(), array( 6, 18 ), array( 6, 22 ), array( 6, 26 ), array( 6, 30 ), array( 6, 34 ), array( 6, 22, 38 ), array( 6, 24, 42 ), array( 6, 26, 46 ), array( 6, 28, 50 ) );
	$bytes         = array_values( unpack( 'C*', $text ) ? unpack( 'C*', $text ) : array() );
	$len           = count( $bytes );

	$ver = 0;
	for ( $v = 1; $v <= 10; $v++ ) {
		$raw = ( 16 * $v + 128 ) * $v + 64;
		if ( $v >= 2 ) {
			$na   = intdiv( $v, 7 ) + 2;
			$raw -= ( 25 * $na - 10 ) * $na - 55;
			if ( $v >= 7 ) {
				$raw -= 36;
			}
		}
		$raw_cw  = intdiv( $raw, 8 );
		$data_cw = $raw_cw - $ecc_per_block[ $v ] * $num_blocks[ $v ];
		$bits    = 4 + ( $v < 10 ? 8 : 16 ) + 8 * $len;
		if ( $bits <= $data_cw * 8 ) {
			$ver = $v;
			break;
		}
	}
	if ( ! $ver ) {
		return null;
	}

	// Data bits: byte mode, count, bytes, terminator, padding.
	$bb   = array();
	$push = function ( $val, $n ) use ( &$bb ) {
		for ( $i = $n - 1; $i >= 0; $i-- ) {
			$bb[] = ( $val >> $i ) & 1;
		}
	};
	$push( 4, 4 );
	$push( $len, $ver < 10 ? 8 : 16 );
	foreach ( $bytes as $b ) {
		$push( $b, 8 );
	}
	$cap = $data_cw * 8;
	$push( 0, min( 4, $cap - count( $bb ) ) );
	$push( 0, ( 8 - count( $bb ) % 8 ) % 8 );
	for ( $pad = 0xEC; count( $bb ) < $cap; $pad ^= 0xEC ^ 0x11 ) {
		$push( $pad, 8 );
	}
	$data = array();
	for ( $i = 0; $i < count( $bb ); $i += 8 ) { // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found
		$data[] = bindec( implode( '', array_slice( $bb, $i, 8 ) ) );
	}

	// Blocks with error correction, interleaved.
	$nb      = $num_blocks[ $ver ];
	$ecl     = $ecc_per_block[ $ver ];
	$short_n = $nb - $raw_cw % $nb;
	$short_l = intdiv( $raw_cw, $nb );
	$blocks  = array();
	for ( $i = 0, $k = 0; $i < $nb; $i++ ) {
		$dl  = $short_l - $ecl + ( $i < $short_n ? 0 : 1 );
		$dat = array_slice( $data, $k, $dl );
		$k  += $dl;
		$ecc = clpt_qr_ecc( $dat, $ecl );
		if ( $i < $short_n ) {
			$dat[] = 0;
		}
		$blocks[] = array_merge( $dat, $ecc );
	}
	$final = array();
	$width = count( $blocks[0] );
	for ( $i = 0; $i < $width; $i++ ) {
		foreach ( $blocks as $j => $blk ) {
			if ( $i !== $short_l - $ecl || $j >= $short_n ) {
				$final[] = $blk[ $i ];
			}
		}
	}

	// Function patterns.
	$size = 17 + 4 * $ver;
	$mod  = array_fill( 0, $size, array_fill( 0, $size, false ) );
	$fun  = $mod;
	$set  = function ( $x, $y, $dark ) use ( &$mod, &$fun ) {
		$mod[ $y ][ $x ] = (bool) $dark;
		$fun[ $y ][ $x ] = true;
	};
	for ( $i = 0; $i < $size; $i++ ) {
		$set( 6, $i, 0 === $i % 2 );
		$set( $i, 6, 0 === $i % 2 );
	}
	foreach ( array( array( 3, 3 ), array( $size - 4, 3 ), array( 3, $size - 4 ) ) as $c ) {
		for ( $dy = -4; $dy <= 4; $dy++ ) {
			for ( $dx = -4; $dx <= 4; $dx++ ) {
				$x = $c[0] + $dx;
				$y = $c[1] + $dy;
				if ( $x >= 0 && $x < $size && $y >= 0 && $y < $size ) {
					$d = max( abs( $dx ), abs( $dy ) );
					$set( $x, $y, 2 !== $d && 4 !== $d );
				}
			}
		}
	}
	$pos = $align[ $ver ];
	$na  = count( $pos );
	for ( $i = 0; $i < $na; $i++ ) {
		for ( $j = 0; $j < $na; $j++ ) {
			if ( ( 0 === $i && 0 === $j ) || ( 0 === $i && $na - 1 === $j ) || ( $na - 1 === $i && 0 === $j ) ) {
				continue;
			}
			for ( $dy = -2; $dy <= 2; $dy++ ) {
				for ( $dx = -2; $dx <= 2; $dx++ ) {
					$set( $pos[ $i ] + $dx, $pos[ $j ] + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
				}
			}
		}
	}
	$format = function ( $mask ) use ( $set, $size ) {
		$d   = ( 0 << 3 ) | $mask; // Level M = 00.
		$rem = $d;
		for ( $i = 0; $i < 10; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 9 ) * 0x537 );
		}
		$bits = ( ( $d << 10 ) | $rem ) ^ 0x5412;
		$bit  = function ( $i ) use ( $bits ) {
			return ( ( $bits >> $i ) & 1 ) === 1;
		};
		for ( $i = 0; $i <= 5; $i++ ) {
			$set( 8, $i, $bit( $i ) );
		}
		$set( 8, 7, $bit( 6 ) );
		$set( 8, 8, $bit( 7 ) );
		$set( 7, 8, $bit( 8 ) );
		for ( $i = 9; $i < 15; $i++ ) {
			$set( 14 - $i, 8, $bit( $i ) );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$set( $size - 1 - $i, 8, $bit( $i ) );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$set( 8, $size - 15 + $i, $bit( $i ) );
		}
		$set( 8, $size - 8, true );
	};
	$format( 0 ); // Reserve the areas; drawn again with the chosen mask.
	if ( $ver >= 7 ) {
		$rem = $ver;
		for ( $i = 0; $i < 12; $i++ ) {
			$rem = ( $rem << 1 ) ^ ( ( $rem >> 11 ) * 0x1F25 );
		}
		$bits = ( $ver << 12 ) | $rem;
		for ( $i = 0; $i < 18; $i++ ) {
			$dark = ( ( $bits >> $i ) & 1 ) === 1;
			$a    = $size - 11 + $i % 3;
			$b    = intdiv( $i, 3 );
			$set( $a, $b, $dark );
			$set( $b, $a, $dark );
		}
	}

	// Codewords in zigzag.
	$i     = 0;
	$total = count( $final ) * 8;
	for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
		if ( 6 === $right ) {
			$right = 5;
		}
		for ( $vert = 0; $vert < $size; $vert++ ) {
			for ( $j = 0; $j < 2; $j++ ) {
				$x  = $right - $j;
				$up = 0 === ( ( $right + 1 ) & 2 );
				$y  = $up ? $size - 1 - $vert : $vert;
				if ( ! $fun[ $y ][ $x ] && $i < $total ) {
					$mod[ $y ][ $x ] = ( ( $final[ $i >> 3 ] >> ( 7 - ( $i & 7 ) ) ) & 1 ) === 1;
					++$i;
				}
			}
		}
	}

	// Mask with the lowest penalty.
	$apply = function ( $m, $mask ) use ( $fun, $size ) {
		for ( $y = 0; $y < $size; $y++ ) {
			for ( $x = 0; $x < $size; $x++ ) {
				if ( $fun[ $y ][ $x ] ) {
					continue;
				}
				switch ( $mask ) {
					case 0:
						$inv = 0 === ( $x + $y ) % 2;
						break;
					case 1:
						$inv = 0 === $y % 2;
						break;
					case 2:
						$inv = 0 === $x % 3;
						break;
					case 3:
						$inv = 0 === ( $x + $y ) % 3;
						break;
					case 4:
						$inv = 0 === ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2;
						break;
					case 5:
						$inv = 0 === $x * $y % 2 + $x * $y % 3;
						break;
					case 6:
						$inv = 0 === ( $x * $y % 2 + $x * $y % 3 ) % 2;
						break;
					default:
						$inv = 0 === ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2;
				}
				if ( $inv ) {
					$m[ $y ][ $x ] = ! $m[ $y ][ $x ];
				}
			}
		}
		return $m;
	};
	$best      = null;
	$best_mask = 0;
	$best_pen  = PHP_INT_MAX;
	for ( $mask = 0; $mask < 8; $mask++ ) {
		$mod_saved = $mod;
		$fun_saved = $fun;
		$format( $mask );
		$m   = $apply( $mod, $mask );
		$pen = clpt_qr_penalty( $m );
		if ( $pen < $best_pen ) {
			$best_pen  = $pen;
			$best      = $m;
			$best_mask = $mask;
		}
		$mod = $mod_saved;
		$fun = $fun_saved;
	}
	return $best;
}

/**
 * Penalty score of a masked matrix (rules N1-N4).
 *
 * @param array $m Matrix.
 * @return int
 */
function clpt_qr_penalty( $m ) {
	$size  = count( $m );
	$pen   = 0;
	$dark  = 0;
	$lines = array();
	for ( $y = 0; $y < $size; $y++ ) {
		$row = array();
		$col = array();
		for ( $x = 0; $x < $size; $x++ ) {
			$row[] = $m[ $y ][ $x ] ? 1 : 0;
			$col[] = $m[ $x ][ $y ] ? 1 : 0;
			$dark += $m[ $y ][ $x ] ? 1 : 0;
			if ( $x < $size - 1 && $y < $size - 1 && $m[ $y ][ $x ] === $m[ $y ][ $x + 1 ] && $m[ $y ][ $x ] === $m[ $y + 1 ][ $x ] && $m[ $y ][ $x ] === $m[ $y + 1 ][ $x + 1 ] ) {
				$pen += 3;
			}
		}
		$lines[] = $row;
		$lines[] = $col;
	}
	foreach ( $lines as $line ) {
		$run = 1;
		for ( $i = 1; $i <= $size; $i++ ) {
			if ( $i < $size && $line[ $i ] === $line[ $i - 1 ] ) {
				++$run;
				continue;
			}
			if ( $run >= 5 ) {
				$pen += 3 + $run - 5;
			}
			$run = 1;
		}
		$s    = implode( '', $line );
		$pen += 40 * ( substr_count( $s, '10111010000' ) + substr_count( $s, '00001011101' ) );
	}
	$pct  = $dark * 100 / ( $size * $size );
	$pen += 10 * intdiv( (int) abs( $pct - 50 ), 5 );
	return $pen;
}

/**
 * QR code as an SVG string (4-module quiet zone).
 *
 * @param string $text  Text.
 * @param int    $px    Width in pixels.
 * @param string $label Accessible label.
 * @return string Empty when the text is too long.
 */
function clpt_qr_svg( $text, $px = 240, $label = '' ) {
	$m = clpt_qr_matrix( $text );
	if ( ! $m ) {
		return '';
	}
	$size = count( $m );
	$full = $size + 8;
	$path = '';
	foreach ( $m as $y => $row ) {
		foreach ( $row as $x => $dark ) {
			if ( $dark ) {
				$path .= 'M' . ( $x + 4 ) . ' ' . ( $y + 4 ) . 'h1v1h-1z';
			}
		}
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $full . ' ' . $full . '" width="' . (int) $px . '" height="' . (int) $px . '" shape-rendering="crispEdges" role="img" aria-label="' . esc_attr( $label ) . '"><rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
}
